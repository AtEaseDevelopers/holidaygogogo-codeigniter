<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Customer_Analysis_Job_Model extends CI_Model
{
    public function acquire_lock()
    {
        $row = $this->db->query("SELECT GET_LOCK('customer_analysis_nightly', 0) AS acquired")->row();
        return $row && (int) $row->acquired === 1;
    }

    public function release_lock()
    {
        $this->db->query("SELECT RELEASE_LOCK('customer_analysis_nightly')");
    }

    /** Select people, not individual messages. Daily activity uses message timestamps. */
    public function Read_Candidates($window)
    {
        $sql = "SELECT gc.id, COALESCE(gc.dedup_key, CONCAT('ghl:', gc.id)) AS dedup_key,
                COALESCE(NULLIF(TRIM(CONCAT_WS(' ', gc.first_name, gc.last_name)), ''), gc.contact_name, '') AS guest_name,
                gc.phone, CASE WHEN gc.lead_source = 'manual' THEN 'Manual Lead' ELSE 'GHL Lead' END AS source_type
            FROM ghl_contacts gc
            JOIN (
                SELECT DISTINCT contact_id FROM ghl_messages WHERE date_added >= ? AND date_added < ?
            ) changed ON changed.contact_id = gc.contact_id
            ORDER BY gc.id DESC";
        $rows = $this->db->query($sql, array($window['start'], $window['end']))->result();
        $candidates = array();
        foreach ($rows as $row) {
            if (!isset($candidates[$row->dedup_key])) { $candidates[$row->dedup_key] = $row; }
        }
        // Existing Hot customers are reviewed even without a message yesterday.
        $hot = $this->db->query("SELECT ca.dedup_key, ca.guest_name, ca.source_type, '' AS phone
            FROM customer_analyses ca
            JOIN (SELECT dedup_key, MAX(id) AS id FROM customer_analyses WHERE status = 'done' GROUP BY dedup_key) latest ON latest.id = ca.id
            WHERE ca.temperature = 'hot'")->result();
        foreach ($hot as $row) {
            if (!isset($candidates[$row->dedup_key])) { $candidates[$row->dedup_key] = $row; }
        }
        $uploads = $this->db->query("SELECT DISTINCT dedup_key FROM chat_history_files
            WHERE Status = 'Y' AND CreatedAt >= ? AND CreatedAt < ?", array($window['start'], $window['end']))->result();
        foreach ($uploads as $row) {
            if (!isset($candidates[$row->dedup_key])) {
                $row->guest_name = ''; $row->source_type = ''; $row->phone = '';
                $candidates[$row->dedup_key] = $row;
            }
        }
        return array_values($candidates);
    }

    /** Customer/guest uploads may not have a synced GHL contact or a previous analysis. */
    public function Resolve_Upload_Customer($key)
    {
        $row = $this->db->query("SELECT gl.Name AS guest_name, 'Guest List' AS source_type
            FROM guest_list gl WHERE gl.dedup_key = ? AND gl.Status = 'Y'
            ORDER BY gl.GuestListID DESC LIMIT 1", array($key))->row();
        if ($row) { return $row; }
        return $this->db->query("SELECT c.name AS guest_name, 'Customer' AS source_type
            FROM customer c WHERE RIGHT(REGEXP_REPLACE(COALESCE(c.phone_number, ''), '[^0-9]', ''), 9) = ?
            ORDER BY c.CustomerID DESC LIMIT 1", array($key))->row();
    }

    /** Durable per-person checkpoint in the existing analysis JSON; no schema change. */
    public function Read_Scheduled_For_Day($key, $day)
    {
        $rows = $this->db->query("SELECT id, details_json FROM customer_analyses
            WHERE dedup_key = ? AND status = 'done' AND created_at >= ? ORDER BY id DESC", array($key, $day . ' 00:00:00'))->result();
        foreach ($rows as $row) {
            $details = json_decode((string) $row->details_json, true);
            if (isset($details['scheduled_review']['day']) && $details['scheduled_review']['day'] === $day) {
                return array('id'=>(int) $row->id, 'metadata'=>$details['scheduled_review']);
            }
        }
        return null;
    }
}
