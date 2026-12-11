<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Committed change journal -> affected month versions. No historical snapshot loop on Refresh. */
class Monthly_Sales_V2_Tracking_Model extends CI_Model
{
    private const SOURCES = array('booking', 'booking_log', 'payment', 'booking_product', 'product', 'category', 'source', 'admin', 'team');
    private $version;
    private $sharedMetadata;
    private $sharedMetadataRead = false;

    private function query($sql, array $bindings = array())
    {
        $result = $this->db->query($sql, $bindings);
        if ($result === false) { throw new RuntimeException('Could not access report change tracking.'); }
        return $result;
    }

    public function available()
    {
        return $this->db->table_exists('hggg_report_v2_changes') && $this->db->table_exists('hggg_report_v2_tracking_state')
            && $this->db->table_exists('hggg_report_v2_month_versions') && $this->db->table_exists('hggg_report_v2_booking_months')
            && $this->db->table_exists('hggg_report_v2_booking_refs') && $this->db->table_exists('hggg_report_v2_due_months') && $this->db->table_exists('hggg_report_v2_refresh_plans');
    }

    public function assertCapture()
    {
        if (!$this->available()) { throw new RuntimeException('Apply 20261207_Track_Monthly_Sales_V2_Changes.sql to enable faster Refresh.'); }
        $tables = array_merge(self::SOURCES, array('hggg_report_v2_changes', 'hggg_report_v2_month_versions',
            'hggg_report_v2_booking_months', 'hggg_report_v2_booking_refs', 'hggg_report_v2_tracking_state',
            'hggg_report_v2_due_months', 'hggg_report_v2_refresh_plans'));
        $engines = (int) $this->query("SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME IN ? AND ENGINE = 'InnoDB'", array($tables))->row()->n;
        if ($engines !== count($tables)) { throw new RuntimeException('Report change tracking requires InnoDB on its source and tracking tables.'); }
        $names = array();
        foreach (self::SOURCES as $table) { foreach (array('ai', 'au', 'ad') as $event) { $names[] = 'hggg_v2_' . $table . '_' . $event; } }
        $n = (int) $this->query('SELECT COUNT(*) AS n FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()
            AND TRIGGER_NAME IN ?', array($names))->row()->n;
        if ($n !== count($names)) { throw new RuntimeException('Report change capture is incomplete. Reapply the tracking migration and run initial validation.'); }
    }

    public function calculationVersion()
    {
        if ($this->version !== null) { return $this->version; }
        $files = array('models/Monthly_Sales_V2_Source_Model.php', 'helpers/booking_team_group_helper.php',
            'third_party/monthly_sales_v2/database_report.py', 'third_party/monthly_sales_v2/calculate_v7.py');
        $hashes = array('tracking_contract' => 1);
        foreach ($files as $file) { $hashes[$file] = hash_file('sha256', APPPATH . $file); }
        return $this->version = hash('sha256', json_encode($hashes, JSON_THROW_ON_ERROR));
    }

    public function state($includeMetadata = false)
    {
        return $this->query('SELECT ' . ($includeMetadata ? '*' : 'id, initialized, calculation_version, metadata_dirty_version, metadata_published_version') . ' FROM hggg_report_v2_tracking_state WHERE id = 1')->row_array();
    }

    public function needsBaseline()
    {
        $state = $this->state();
        return !$state || !$state['initialized'] || $state['calculation_version'] !== $this->calculationVersion();
    }

    public function hasWork()
    {
        $this->assertCapture();
        if ($this->needsBaseline()) { return true; }
        $state = $this->state();
        if ($state['metadata_dirty_version'] > $state['metadata_published_version']) { return true; }
        if ($this->query('SELECT id FROM hggg_report_v2_changes WHERE processed = 0 LIMIT 1')->row()) { return true; }
        $latest = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m');
        if ($this->query('SELECT v.report_month FROM hggg_report_v2_month_versions v
            LEFT JOIN hggg_report_v2_monthly_results m ON m.report_month = v.report_month
            WHERE v.report_month <= ? AND (v.dirty_version > v.published_version OR m.report_month IS NULL) LIMIT 1', array($latest))->row()) { return true; }
        if ($this->query('SELECT report_month FROM hggg_report_v2_monthly_results WHERE needs_rebuild = 1 LIMIT 1')->row()) { return true; }
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d');
        if ($this->query('SELECT due_date FROM hggg_report_v2_due_months WHERE due_date <= ? LIMIT 1', array($today))->row()) { return true; }
        return !$this->query('SELECT report_month FROM hggg_report_v2_month_versions WHERE report_month = ?', array($latest))->row();
    }

    private function month($date)
    {
        $month = substr((string) $date, 0, 7);
        return preg_match('/^(19|20)\d\d-(0[1-9]|1[0-2])$/D', $month) ? $month : null;
    }

    public function markMonths(array $months)
    {
        foreach (array_unique(array_filter($months)) as $month) {
            if (!$this->month($month)) { continue; }
            $this->query('INSERT INTO hggg_report_v2_month_versions (report_month, dirty_version, published_version) VALUES (?, 1, 0)
                ON DUPLICATE KEY UPDATE dirty_version = dirty_version + 1', array($month));
        }
    }

    /** Small retained index also resolves deleted/reassigned records and old dimension links. */
    private function indexBooking($id)
    {
        if (!$id) { return; }
        $booking = $this->query('SELECT BookingID, InsertDate, EndDate, SalesAgent, SalesAgent2, Destination, Source, TeamID
            FROM booking WHERE BookingID = ?', array($id))->row_array();
        $dates = array(); $refs = array();
        if ($booking) {
            $dates[] = array($booking['InsertDate'], 'created'); $dates[] = array($booking['EndDate'], 'trip');
            foreach (array('SalesAgent' => 'admin', 'SalesAgent2' => 'admin', 'Destination' => 'category', 'Source' => 'source', 'TeamID' => 'team') as $field => $kind) {
                if ($booking[$field]) { $refs[] = array($kind, (string) $booking[$field]); }
            }
        }
        foreach ($this->query("SELECT InsertDate FROM booking_log WHERE BookingID = ?
            AND `Column` IN ('NetTotal','CancelStatus','BookingConfirmationTitle','Status')", array($id))->result_array() as $row) {
            $dates[] = array($row['InsertDate'], 'event');
        }
        foreach ($this->query('SELECT Date FROM payment WHERE BookingID = ?', array($id))->result_array() as $row) { $dates[] = array($row['Date'], 'payment'); }
        foreach ($this->query('SELECT bp.ProductCode, p.CategoryID FROM booking_product bp
            LEFT JOIN product p ON p.ProductCode = bp.ProductCode WHERE bp.BookingID = ?', array($id))->result_array() as $row) {
            if ($row['ProductCode']) { $refs[] = array('product', $row['ProductCode']); }
            if ($row['CategoryID']) { $refs[] = array('category', (string) $row['CategoryID']); }
        }
        foreach ($dates as list($date, $kind)) {
            $month = $this->month($date);
            if ($month) { $this->query('INSERT IGNORE INTO hggg_report_v2_booking_months (booking_id, report_month, kind) VALUES (?, ?, ?)', array($id, $month, $kind)); }
        }
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d');
        $relatedMonths = $this->bookingMonths($id);
        foreach ($dates as list($date, $kind)) {
            $day = substr((string) $date, 0, 10);
            if (in_array($kind, array('trip', 'payment'), true) && $this->month($day) && $day >= $today) {
                foreach ($relatedMonths as $related) {
                    $this->query('INSERT IGNORE INTO hggg_report_v2_due_months (due_date, report_month) VALUES (?, ?)', array($day, $related));
                }
            }
        }
        foreach ($refs as list($kind, $key)) {
            $this->query('INSERT IGNORE INTO hggg_report_v2_booking_refs (entity_kind, entity_key, booking_id) VALUES (?, ?, ?)', array($kind, $key, $id));
        }
    }

    private function bookingMonths($id, $kind = null)
    {
        $sql = 'SELECT report_month FROM hggg_report_v2_booking_months WHERE booking_id = ?'; $args = array($id);
        if ($kind) { $sql .= ' AND kind = ?'; $args[] = $kind; }
        return array_column($this->query($sql, $args)->result_array(), 'report_month');
    }

    /** Indexed source history is built once, before replaying changes captured during initialization. */
    public function initialize($guard = null)
    {
        $this->assertCapture();
        if (!$this->needsBaseline()) { return false; }
        // Bulk index once. Captured row changes are replayed afterwards, so concurrent edits are retained.
        foreach (array(
            array('booking', 'BookingID', 'InsertDate', 'created'),
            array('booking', 'BookingID', 'EndDate', 'trip'),
            array('payment', 'BookingID', 'Date', 'payment'),
            array('booking_log', 'BookingID', 'InsertDate', 'event'),
        ) as list($table, $id, $date, $kind)) {
            $filter = $table === 'booking_log' ? " AND `Column` IN ('NetTotal','CancelStatus','BookingConfirmationTitle','Status')" : '';
            $this->query("INSERT IGNORE INTO hggg_report_v2_booking_months (booking_id, report_month, kind)
                SELECT `$id`, DATE_FORMAT(`$date`, '%Y-%m'), ? FROM `$table`
                WHERE `$id` IS NOT NULL AND `$date` >= '1900-01-01'" . $filter, array($kind));
        }
        foreach (array('SalesAgent' => 'admin', 'SalesAgent2' => 'admin', 'Destination' => 'category', 'Source' => 'source', 'TeamID' => 'team') as $field => $kind) {
            $this->query("INSERT IGNORE INTO hggg_report_v2_booking_refs (entity_kind, entity_key, booking_id)
                SELECT ?, CAST(`$field` AS CHAR), BookingID FROM booking WHERE `$field` IS NOT NULL", array($kind));
        }
        $this->query("INSERT IGNORE INTO hggg_report_v2_booking_refs (entity_kind, entity_key, booking_id)
            SELECT 'product', ProductCode, BookingID FROM booking_product WHERE BookingID IS NOT NULL AND ProductCode IS NOT NULL");
        $this->query("INSERT IGNORE INTO hggg_report_v2_booking_refs (entity_kind, entity_key, booking_id)
            SELECT 'category', CAST(p.CategoryID AS CHAR), bp.BookingID FROM booking_product bp
            JOIN product p ON p.ProductCode = bp.ProductCode WHERE bp.BookingID IS NOT NULL AND p.CategoryID IS NOT NULL");
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d');
        foreach (array('booking' => 'EndDate', 'payment' => 'Date') as $table => $date) {
            $this->query("INSERT IGNORE INTO hggg_report_v2_due_months (due_date, report_month)
                SELECT DATE(s.`$date`), m.report_month FROM `$table` s JOIN hggg_report_v2_booking_months m ON m.booking_id = s.BookingID
                WHERE s.`$date` >= ?", array($today));
        }
        $first = $this->query("SELECT MIN(d) AS d FROM (
            SELECT MIN(InsertDate) AS d FROM booking WHERE InsertDate >= '1900-01-01'
            UNION ALL SELECT MIN(Date) FROM payment WHERE Date >= '1900-01-01'
            UNION ALL SELECT MIN(CONCAT(report_month, '-01')) FROM hggg_report_v2_monthly_results
            ) report_dates")->row()->d;
        $end = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m');
        $start = $this->month($first) ?: $end;
        $months = array();
        for ($date = new DateTimeImmutable(min($start, $end) . '-01'); $date->format('Y-m') <= $end; $date = $date->modify('+1 month')) { $months[] = $date->format('Y-m'); }
        $this->db->trans_begin();
        try {
            if ($guard) { $guard(); }
            $this->markMonths($months);
            $this->query('UPDATE hggg_report_v2_tracking_state SET initialized = 1, calculation_version = ?, metadata_dirty_version = metadata_dirty_version + 1 WHERE id = 1', array($this->calculationVersion()));
            if (!$this->db->trans_commit()) { throw new RuntimeException('Could not initialize change tracking.'); }
        } catch (Throwable $error) { $this->db->trans_rollback(); throw $error; }
        return true;
    }

    /** One bounded batch; ack only the actual committed rows read, never MAX(id). */
    public function consume($limit = 200)
    {
        $limit = max(1, min(500, (int) $limit));
        $events = $this->query('SELECT id, source_table, old_row, new_row FROM hggg_report_v2_changes
            WHERE processed = 0 ORDER BY id LIMIT ' . $limit)->result_array();
        foreach ($events as $event) {
            $old = json_decode($event['old_row'] ?: 'null', true, 512, JSON_THROW_ON_ERROR);
            $new = json_decode($event['new_row'] ?: 'null', true, 512, JSON_THROW_ON_ERROR);
            $this->db->trans_begin();
            try {
                $locked = $this->query('SELECT processed FROM hggg_report_v2_changes WHERE id = ? FOR UPDATE', array($event['id']))->row();
                if (!$locked->processed) {
                    $months = $this->affectedMonths($event['source_table'], $old, $new);
                    $this->markMonths($months);
                    $this->query('UPDATE hggg_report_v2_tracking_state SET metadata_dirty_version = metadata_dirty_version + 1 WHERE id = 1');
                    $this->query('UPDATE hggg_report_v2_changes SET processed = 1 WHERE id = ?', array($event['id']));
                }
                if (!$this->db->trans_commit()) { throw new RuntimeException('Could not acknowledge report changes.'); }
            } catch (Throwable $error) { $this->db->trans_rollback(); throw $error; }
        }
        $this->query('DELETE FROM hggg_report_v2_changes WHERE processed = 1 AND created_at < UTC_TIMESTAMP() - INTERVAL 30 DAY LIMIT 1000');
        return count($events);
    }

    private function affectedMonths($source, $old, $new)
    {
        $rows = array_filter(array($old, $new)); $ids = array(); $months = array();
        if (in_array($source, array('booking', 'booking_log', 'booking_product', 'payment'), true)) {
            foreach ($rows as $row) {
                $id = $row['BookingID'] ?? null;
                if ($id) { $ids[] = $id; }
                if ($source === 'booking') { $months[] = $this->month($row['InsertDate']); $months[] = $this->month($row['EndDate']); }
                if ($source === 'booking_log') { $months[] = $this->month($row['InsertDate']); }
                if ($source === 'payment') { $months[] = $this->month($row['Date']); }
            }
        } else {
            $keyField = array('product' => 'ProductCode', 'category' => 'CategoryID', 'source' => 'SourceID', 'admin' => 'AdminID', 'team' => 'TeamID')[$source] ?? null;
            if (!$keyField) { throw new RuntimeException('Unknown report journal source.'); }
            foreach ($rows as $row) {
                $keys = $this->query('SELECT booking_id FROM hggg_report_v2_booking_refs WHERE entity_kind = ? AND entity_key = ?', array($source, (string) $row[$keyField]))->result_array();
                $ids = array_merge($ids, array_column($keys, 'booking_id'));
            }
        }
        foreach (array_unique($ids) as $id) {
            $this->indexBooking($id);
            $months = array_merge($months, $this->bookingMonths($id, $source === 'payment' ? 'trip' : null));
            // A receipt correction may change the creation-month Confirmed/Unconfirmed grouping.
            if ($source === 'payment') {
                foreach ($this->bookingMonths($id, 'created') as $created) {
                    foreach ($rows as $row) { if (($paid = $this->month($row['Date'])) && $paid <= $created) { $months[] = $created; } }
                }
            }
        }
        $months = array_unique(array_filter($months));
        // A historical balance correction changes every later month-end balance.
        if ($months && in_array($source, array('booking', 'booking_log', 'payment'), true)) {
            $later = $this->query('SELECT report_month FROM hggg_report_v2_month_versions WHERE report_month >= ?', array(min($months)))->result_array();
            $months = array_unique(array_merge($months, array_column($later, 'report_month')));
        }
        return $months;
    }

    public function consumeDueDates()
    {
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d');
        $this->db->trans_begin();
        try {
            $rows = $this->query('SELECT due_date, report_month FROM hggg_report_v2_due_months WHERE due_date <= ? FOR UPDATE', array($today))->result_array();
            $this->markMonths(array_column($rows, 'report_month'));
            if ($rows) { $this->query('UPDATE hggg_report_v2_tracking_state SET metadata_dirty_version = metadata_dirty_version + 1 WHERE id = 1'); }
            foreach ($rows as $row) {
                $this->query('DELETE FROM hggg_report_v2_due_months WHERE due_date = ? AND report_month = ?', array($row['due_date'], $row['report_month']));
            }
            if (!$this->db->trans_commit()) { throw new RuntimeException('Could not acknowledge scheduled report changes.'); }
        } catch (Throwable $error) { $this->db->trans_rollback(); throw $error; }
    }

    public function pendingMonths()
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')); $end = $now->format('Y-m');
        $known = array_column($this->query('SELECT report_month FROM hggg_report_v2_month_versions WHERE report_month <= ? ORDER BY report_month', array($end))->result_array(), 'report_month');
        $lookup = array_fill_keys($known, true);
        for ($date = new DateTimeImmutable(($known[0] ?? $end) . '-01'); $date->format('Y-m') <= $end; $date = $date->modify('+1 month')) {
            if (!isset($lookup[$date->format('Y-m')])) { $this->markMonths(array($date->format('Y-m'))); }
        }
        return array_column($this->query('SELECT v.report_month FROM hggg_report_v2_month_versions v
            LEFT JOIN hggg_report_v2_monthly_results m ON m.report_month = v.report_month
            WHERE v.report_month <= ? AND (v.dirty_version > v.published_version OR m.report_month IS NULL OR m.needs_rebuild = 1)
            ORDER BY v.report_month', array($end))->result_array(), 'report_month');
    }

    /** Version is captured BEFORE extraction. An unconsumed later event still remains in the journal. */
    public function captureVersion($month)
    {
        $this->query('INSERT IGNORE INTO hggg_report_v2_month_versions (report_month) VALUES (?)', array($month));
        return (int) ($this->query('SELECT dirty_version FROM hggg_report_v2_month_versions WHERE report_month = ?', array($month))->row()->dirty_version ?? 0);
    }

    public function publishVersion($month, $version)
    {
        if (!$version) { return; }
        $this->query('UPDATE hggg_report_v2_month_versions SET published_version = GREATEST(published_version, ?)
            WHERE report_month = ?', array($version, $month));
    }

    public function fullRebuild()
    {
        $this->query('UPDATE hggg_report_v2_tracking_state SET initialized = 0 WHERE id = 1');
    }

    public function applySharedMetadata(array $report)
    {
        if (!$this->available()) { return $report; }
        if (!$this->sharedMetadataRead) {
            $state = $this->state(true);$this->sharedMetadata = json_decode($state['shared_metadata'] ?? 'null', true);$this->sharedMetadataRead = true;
        }
        $metadata = $this->sharedMetadata;
        if (!$metadata) { return $report; }
        $codes = array('INVALID_BOOKING_DATE', 'UNDATED_CANCELLATION', 'INVALID_PAYMENT', 'UNCLASSIFIED_PAYMENT_TYPE');
        $issues = array_values(array_filter($report['quality']['issues'] ?? array(), static function ($issue) use ($codes) { return !in_array($issue['code'] ?? '', $codes, true); }));
        $report['quality']['issues'] = array_merge($issues, $metadata['issues']);
        $report['quality']['has_exclusions'] = count(array_filter($report['quality']['issues'], static function ($issue) { return ($issue['code'] ?? '') !== 'HISTORICAL_PAYMENT_COVERAGE_INCOMPLETE'; })) > 0;
        $report['quality']['status'] = $report['quality']['issues'] ? 'warning' : 'passed';
        $report['report_status'] = $report['quality']['issues'] ? 'ready_with_warnings' : 'ready';
        if (isset($metadata['months'][$report['report_month']])) {
            $report['profitability'] = array_merge($report['profitability'], $metadata['months'][$report['report_month']]);
        }
        $report['metadata']['quality_updated_at'] = $metadata['generated_at'];
        return $report;
    }

    public function refreshSharedMetadata($guard = null)
    {
        $version = $this->state()['metadata_dirty_version'];
        $this->load->model('Monthly_Sales_V2_Generation_Model');
        $current = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m');
        require_once APPPATH . 'libraries/MonthlySalesV2Engine.php';
        $engine = new MonthlySalesV2Engine();
        $engine->write('database.json', json_encode($this->Monthly_Sales_V2_Generation_Model->snapshot($current), JSON_THROW_ON_ERROR));
        $months = array_column($this->query('SELECT report_month FROM hggg_report_v2_month_versions WHERE report_month <= ? ORDER BY report_month', array($current))->result_array(), 'report_month');
        $engine->write('months.json', json_encode($months, JSON_THROW_ON_ERROR));
        if ($engine->run('database_report.py', array('--month', $current, '--database', $engine->path('database.json'),
            '--out', $engine->path('metadata.json'), '--shared-metadata', $engine->path('months.json')), 180) !== 0) {
            throw new RuntimeException('Could not refresh shared reporting warnings.');
        }
        $data = $engine->read('metadata.json'); json_decode($data, true, 512, JSON_THROW_ON_ERROR);
        $this->db->trans_begin();
        try {
            if ($guard) { $guard(); }
            $this->query('UPDATE hggg_report_v2_tracking_state SET shared_metadata = ?, metadata_published_version = GREATEST(metadata_published_version, ?) WHERE id = 1', array($data, $version));
            if (!$this->db->trans_commit()) { throw new RuntimeException('Could not publish shared report metadata.'); }
            $this->sharedMetadataRead = false;
        } catch (Throwable $error) { $this->db->trans_rollback(); throw $error; }
    }
}
