<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Full historical ledger for V2. V1's monthly snapshot and source rules are independent. */
class Monthly_Sales_V2_Source_Model extends CI_Model
{
    public function snapshot($start, $end)
    {
        $this->load->helper('booking_team_group');
        $this->rows('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        if (!$this->db->trans_begin()) { throw new RuntimeException('Could not start the V2 reporting read.'); }
        try {
            // Keep deleted/cancelled booking dimensions for approved cash transactions.
            $bookings = array_column($this->rows(
                "SELECT b.BookingID, b.BookingNumber, DATE(b.InsertDate) AS booked_on, b.NetTotal,
                        b.Status, b.CancelStatus, b.BookingConfirmationTitle, b.EndDate, b.AfterSalesService,
                        a.Name AS agent1, a2.Name AS agent2, c.Name AS destination, s.Name AS source, t.Name AS team
                 FROM booking b LEFT JOIN admin a ON a.AdminID = b.SalesAgent
                 LEFT JOIN admin a2 ON a2.AdminID = b.SalesAgent2
                 LEFT JOIN category c ON c.CategoryID = b.Destination
                 LEFT JOIN source s ON s.SourceID = b.Source LEFT JOIN team t ON t.TeamID = b.TeamID
                 WHERE b.InsertDate < ? OR b.BookingID IN (SELECT BookingID FROM payment WHERE Status = 'Y')
                 ORDER BY b.BookingID", array($end)), null, 'BookingID');
            foreach ($bookings as &$booking) {
                $booking['team'] = booking_team_group($booking['team']);
                $booking['codes'] = array();
                $booking['changes'] = array();
            }
            unset($booking);
            foreach (array_chunk(array_keys($bookings), 500) as $ids) {
                foreach ($this->rows("SELECT BookingID, ProductCode FROM booking_product WHERE BookingID IN ? AND Status = 'Y' ORDER BY BookingID, BookingProductID", array($ids)) as $row) {
                    $bookings[$row['BookingID']]['codes'][] = $row['ProductCode'];
                }
                foreach ($this->rows("SELECT BookingID, `Column` AS field, CurrentData AS old_value, NewData AS new_value, InsertDate AS changed_at
                    FROM booking_log WHERE BookingID IN ? AND `Column` IN ('NetTotal', 'CancelStatus', 'BookingConfirmationTitle', 'Status')
                    ORDER BY BookingID, InsertDate, `Column`, CurrentData, NewData", array($ids)) as $row) {
                    $bookings[$row['BookingID']]['changes'][] = $row;
                }
            }
            $payments = $this->rows("SELECT PaymentID, BookingID, DATE(Date) AS paid_on, Type, Credit, Debit FROM payment
                WHERE Status = 'Y' ORDER BY PaymentID");
            $products = $this->rows("SELECT p.ProductCode AS code, p.Name AS name, c.Name AS category, c.State AS region
                FROM product p LEFT JOIN category c ON c.CategoryID = p.CategoryID
                WHERE p.ProductCode IS NOT NULL AND p.ProductCode <> '' ORDER BY p.ProductCode, p.ProductID");
            $snapshot = array('bookings' => array_values($bookings), 'payments' => $payments, 'products' => $products,
                'metadata' => array('historical_payment_coverage_complete' => false,
                    'full_approved_payment_history_loaded' => true, 'profitability_basis' => 'completed_booking_status'));
            if (!$this->db->trans_commit()) { throw new RuntimeException('Could not complete the V2 reporting read.'); }
            return $snapshot;
        } catch (Throwable $error) {
            $this->db->trans_rollback();
            throw $error;
        }
    }

    private function rows($sql, array $bindings = array())
    {
        $result = $this->db->query($sql, $bindings);
        if ($result === false) { throw new RuntimeException('Could not read V2 booking and payment history.'); }
        return $result === true ? array() : $result->result_array();
    }
}
