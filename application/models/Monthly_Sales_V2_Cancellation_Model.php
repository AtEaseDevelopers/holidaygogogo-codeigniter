<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Current cancellation status by booking creation period, matching the main dashboard. */
class Monthly_Sales_V2_Cancellation_Model extends CI_Model
{
    public function summary($start, $end)
    {
        $until = (new DateTimeImmutable($end . '-01'))->modify('+1 month')->format('Y-m-d');
        // One grouped read keeps the numerator, denominator and lost value consistent.
        $result = $this->db->query("SELECT b.CancellationReasonID, cr.CancellationReasonID AS matched_reason_id,
                cr.Name AS name,
                COUNT(*) AS total_bookings,
                SUM(CASE WHEN b.CancelStatus = 'Y' THEN 1 ELSE 0 END) AS cancelled_bookings,
                SUM(CASE WHEN b.CancelStatus = 'Y' THEN COALESCE(b.NetTotal, 0) ELSE 0 END) AS revenue_lost
            FROM booking b LEFT JOIN cancellation_reason cr ON cr.CancellationReasonID = b.CancellationReasonID
            WHERE b.BookingConfirmationTitle = 'BOOKING CONFIRMATION' AND b.Status != 'N'
                AND b.InsertDate >= ? AND b.InsertDate < ?
            GROUP BY b.CancellationReasonID, cr.Name", array($start . '-01', $until));
        if ($result === false) { throw new RuntimeException('Could not read cancellation reasons.'); }
        $total = 0; $cancelled = 0; $lost = 0.0; $ranked = array();
        foreach ($result->result_array() as $row) {
            $total += (int) $row['total_bookings'];
            $count = (int) $row['cancelled_bookings'];
            $cancelled += $count; $lost += (float) $row['revenue_lost'];
            // Match the dashboard's INNER JOIN ranking; unmatched reasons still count in totals.
            if ($count && $row['matched_reason_id'] !== null) {
                $ranked[] = array('name' => (string) $row['name'], 'bookings' => $count);
            }
        }
        foreach ($ranked as &$reason) { $reason['rate_pct'] = $total ? 100 * $reason['bookings'] / $total : null; }
        unset($reason);
        usort($ranked, static function ($a, $b) { return ($b['bookings'] <=> $a['bookings']) ?: strcmp($a['name'], $b['name']); });
        return array('total_bookings' => $total, 'cancelled_bookings' => $cancelled,
            'rate_pct' => $total ? 100 * $cancelled / $total : null,
            'revenue_lost' => round($lost, 2), 'reasons' => array_slice($ranked, 0, 5));
    }
}
