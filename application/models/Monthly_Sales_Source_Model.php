<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Monthly_Sales_Source_Model extends CI_Model
{
    public function snapshot($start, $end)
    {
        $this->load->helper(array('booking_team_group', 'payment_type'));
        $this->rows('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        if (!$this->db->trans_begin()) {
            throw new RuntimeException('Could not start a consistent reporting read.');
        }
        try {
            $snapshot = $this->readSnapshot($start, $end);
            if (!$this->db->trans_commit()) {
                throw new RuntimeException('Could not complete the reporting read.');
            }
            return $snapshot;
        } catch (Throwable $error) {
            $this->db->trans_rollback();
            throw $error;
        }
    }

    private function readSnapshot($start, $end)
    {
        // Build the month's booking IDs once. The audit log has no BookingID index.
        $bookings = $this->rows(
            "SELECT b.BookingID, b.BookingNumber, DATE(b.InsertDate) AS booked_on,
                    b.NetTotal, b.Status, b.CancelStatus, a.Name AS agent1, a2.Name AS agent2,
                    c.Name AS destination, s.Name AS source, t.Name AS team
             FROM booking b
             LEFT JOIN admin a ON a.AdminID = b.SalesAgent
             LEFT JOIN admin a2 ON a2.AdminID = b.SalesAgent2
             LEFT JOIN category c ON c.CategoryID = b.Destination
             LEFT JOIN source s ON s.SourceID = b.Source
             LEFT JOIN team t ON t.TeamID = b.TeamID
             JOIN (
                 SELECT BookingID FROM booking WHERE InsertDate >= ? AND InsertDate < ?
                 UNION DISTINCT
                 SELECT BookingID FROM payment WHERE Status = 'Y' AND Date >= ? AND Date < ?
                 UNION DISTINCT
                 SELECT BookingID FROM booking_log WHERE `Column` IN ('NetTotal', 'CancelStatus')
                    AND InsertDate >= ? AND InsertDate < ?
             ) AS candidates ON candidates.BookingID = b.BookingID
             WHERE b.BookingConfirmationTitle = 'BOOKING CONFIRMATION' AND b.Status <> 'N'
             ORDER BY b.BookingID",
            array($start, $end, $start, $end, $start, $end)
        );
        $bookings = array_column($bookings, null, 'BookingID');
        foreach ($bookings as &$booking) {
            $booking['team'] = booking_team_group($booking['team']);
            $booking['codes'] = array();
            $booking['changes'] = array();
            $booking['first_receipt'] = null;
            $booking['undated_receipt'] = false;
        }
        unset($booking);
        foreach (array_chunk(array_keys($bookings), 500) as $ids) {
            foreach ($this->rows(
                "SELECT BookingID, ProductCode FROM booking_product
                 WHERE BookingID IN ? AND Status = 'Y' ORDER BY BookingID, ProductCode",
                array($ids)
            ) as $row) {
                $bookings[$row['BookingID']]['codes'][] = $row['ProductCode'];
            }
            foreach ($this->rows(
                "SELECT BookingID, `Column` AS field, CurrentData AS old_value, NewData AS new_value, InsertDate AS changed_at
                 FROM booking_log WHERE BookingID IN ?
                   AND (`Column` = 'CancelStatus' OR (`Column` IN ('NetTotal', 'Status') AND InsertDate >= ?))
                 ORDER BY BookingID, InsertDate, `Column`, CurrentData, NewData",
                array($ids, $start)
            ) as $row) {
                $bookings[$row['BookingID']]['changes'][] = $row;
            }
            foreach ($this->rows(
                "SELECT BookingID, MIN(CASE WHEN Date >= '1900-01-01' THEN DATE(Date) END) AS first_receipt,
                        MAX(CASE WHEN Date IS NULL OR Date < '1900-01-01' THEN 1 ELSE 0 END) AS undated_receipt
                 FROM payment WHERE BookingID IN ? AND Status = 'Y' AND Credit > 0 AND COALESCE(Debit, 0) = 0
                   AND Type IN ? AND (Date < ? OR Date IS NULL) AND (InsertDate < ? OR Date >= '1900-01-01')
                 GROUP BY BookingID",
                array($ids, payment_normal_customer_credit_types(), $end, $end)
            ) as $row) {
                $bookings[$row['BookingID']]['first_receipt'] = $row['first_receipt'];
                $bookings[$row['BookingID']]['undated_receipt'] = (bool) $row['undated_receipt'];
            }
        }
        $payments = $this->rows(
            "SELECT p.PaymentID, p.BookingID, DATE(p.Date) AS paid_on, p.Type, p.Credit, p.Debit
             FROM payment p WHERE p.Status = 'Y' AND (
                (p.Date >= ? AND p.Date < ?)
                OR ((p.Date IS NULL OR p.Date < '1900-01-01') AND p.InsertDate >= ? AND p.InsertDate < ?)
             ) ORDER BY p.PaymentID",
            array($start, $end, $start, $end)
        );
        $products = $this->rows(
            "SELECT p.ProductCode AS `PRODUCT CODE`, p.Name AS NAME, c.Name AS CATEGORY
             FROM product p LEFT JOIN category c ON c.CategoryID = p.CategoryID
             WHERE p.ProductCode IS NOT NULL AND p.ProductCode <> ''
             ORDER BY p.ProductCode, p.ProductID"
        );
        return array('bookings' => array_values($bookings), 'payments' => $payments, 'products' => $products,
            'outstanding_bookings' => $this->readOutstandingBookings($end));
    }

    private function readOutstandingBookings($end)
    {
        $customerTypes = payment_normal_customer_credit_types();
        $bookings = array_column($this->rows(
            "SELECT b.BookingID, b.BookingNumber, b.NetTotal, b.CancelStatus,
                    SUM(CASE WHEN p.Date >= '1900-01-01' AND p.Type IN ? AND p.Credit > 0 AND COALESCE(p.Debit, 0) = 0
                             THEN p.Credit ELSE 0 END) AS collected,
                    SUM(CASE WHEN p.Date >= '1900-01-01' AND p.Type = 'CUSTOMER REFUND' AND p.Debit > 0 AND COALESCE(p.Credit, 0) = 0
                             THEN p.Debit ELSE 0 END) AS refunded,
                    MAX(CASE WHEN p.Date IS NULL OR p.Date < '1900-01-01' THEN 1
                             WHEN p.Type IN ? AND (COALESCE(p.Credit, 0) <= 0 OR COALESCE(p.Debit, 0) <> 0) THEN 1
                             WHEN p.Type = 'CUSTOMER REFUND' AND (COALESCE(p.Debit, 0) <= 0 OR COALESCE(p.Credit, 0) <> 0) THEN 1
                             ELSE 0 END) AS uncertain_payment,
                    MAX(CASE WHEN (p.Date IS NULL OR p.Date < '1900-01-01') AND p.Type IN ? AND p.Credit > 0
                             THEN 1 ELSE 0 END) AS undated_receipt
             FROM booking b JOIN payment p ON p.BookingID = b.BookingID
             WHERE b.BookingConfirmationTitle = 'BOOKING CONFIRMATION' AND b.Status <> 'N' AND b.InsertDate < ?
               AND p.Status = 'Y' AND (p.Type IN ? OR p.Type = 'CUSTOMER REFUND')
               AND ((p.Date >= '1900-01-01' AND p.Date < ?)
                 OR ((p.Date IS NULL OR p.Date < '1900-01-01') AND p.InsertDate < ?))
             GROUP BY b.BookingID, b.BookingNumber, b.NetTotal, b.CancelStatus
             HAVING collected > 0 OR undated_receipt = 1",
            array($customerTypes, $customerTypes, $customerTypes, $end, $customerTypes, $end, $end)
        ), null, 'BookingID');
        if (!$bookings) {
            return array();
        }
        foreach ($bookings as &$booking) {
            $booking['changes'] = array();
        }
        unset($booking);
        foreach ($this->rows(
            "SELECT BookingID, `Column` AS field, CurrentData AS old_value, NewData AS new_value, InsertDate AS changed_at
             FROM booking_log WHERE (`Column` = 'NetTotal' AND InsertDate >= ?) OR `Column` = 'CancelStatus'
             ORDER BY BookingID, InsertDate, `Column`, CurrentData, NewData", array($end)
        ) as $change) {
            if (isset($bookings[$change['BookingID']])) {
                $bookings[$change['BookingID']]['changes'][] = $change;
            }
        }
        return array_values($bookings);
    }

    private function rows($sql, array $bindings = array())
    {
        $result = $this->db->query($sql, $bindings);
        if ($result === false) {
            throw new RuntimeException('Could not read the booking, payment and product data for this report.');
        }
        return $result === true ? array() : $result->result_array();
    }
}
