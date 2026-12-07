<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Monthly_Sales_Report extends MY_Controller
{
    private const RUNS = 'hggg_report_generation_runs';
    private const MONTHS = 'hggg_report_monthly_results';

    public function __construct()
    {
        parent::__construct();
        if (!nav_can_view('monthly_sales_report')) {
            show_error('Monthly Sales Report access is required.', 403);
        }
        $this->output->set_header('Cache-Control: no-store');
    }

    public function index()
    {
        $this->load->view('layout/header', array(
            'tab_title' => 'HolidayGoGoGo | Monthly Sales Report',
            'breadcrumb_title' => 'Reports >> Monthly Sales Report',
        ));
        $this->load->view('report/monthly_sales');
        $this->load->view('layout/footer');
    }

    public function dashboard()
    {
        $token = $this->session->userdata('monthly_sales_csrf');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $this->session->set_userdata('monthly_sales_csrf', $token);
        }
        $this->load->view('report/monthly_sales_dashboard', array(
            'report_token' => $token,
            'report_api' => site_url('Monthly_Sales_Report/api'),
            'can_generate' => nav_can_edit('monthly_sales_report'),
            'can_export' => nav_can_export_data('Monthly_Sales_Report'),
        ));
    }

    public function api($action = '', $month = '', $format = '')
    {
        $method = $this->input->method();
        $posts = array('generate', 'pdf');
        $gets = array('calendar', 'history', 'compare', 'months');
        if (!in_array($action, array_merge($posts, $gets), true)) {
            return $this->json(array('error' => 'Unknown report action.'), 404);
        }
        if ($method !== (in_array($action, $posts, true) ? 'post' : 'get')) {
            return $this->json(array('error' => 'Method is not allowed.'), 405);
        }
        if ($method === 'post') {
            $token = $this->session->userdata('monthly_sales_csrf');
            if (!$token || !hash_equals($token, (string) $this->input->get_request_header('X-CSRF-Token'))) {
                return $this->json(array('error' => 'Reload the report before trying again.'), 403);
            }
        }
        if ($action === 'generate' && !nav_can_edit('monthly_sales_report')) {
            return $this->json(array('error' => 'Report generation access is required.'), 403);
        }
        if (in_array($action, array('pdf', 'months'), true) && !nav_can_export_data('Monthly_Sales_Report')) {
            return $this->json(array('error' => 'Report export access is required.'), 403);
        }

        $adminId = (int) $this->session->userdata('admin_id');
        session_write_close();
        if (!$this->db->table_exists(self::RUNS) || !$this->db->table_exists(self::MONTHS)) {
            return $this->json(array('error' => 'Monthly Sales Report database setup is pending.'), 503);
        }
        $this->db->db_debug = false;
        try {
            switch ($action) {
                case 'calendar':
                    return $this->json($this->calendar());
                case 'history':
                    return $this->json($this->history($this->input->get('month')));
                case 'compare':
                    return $this->json($this->withQualityRecordLinks($this->comparison($this->input->get())));
                case 'generate':
                    return $this->json($this->generate($adminId));
                case 'pdf':
                    return $this->pdf(json_decode($this->input->raw_input_stream, true));
                case 'months':
                    if ($format !== 'excel') {
                        return $this->json(array('error' => 'Unknown report export.'), 404);
                    }
                    return $this->excel($month);
            }
        } catch (InvalidArgumentException $error) {
            return $this->json(array('error' => $error->getMessage()), 422);
        } catch (Throwable $error) {
            log_message('error', 'Monthly Sales Report failed: ' . $error->getMessage());
            return $this->json(array('error' => 'The report could not be processed. Check the report setup or try again.'), 500);
        }
    }

    private function json(array $data, $status = 200)
    {
        return $this->output->set_status_header($status)->set_content_type('application/json')
            ->set_output(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE));
    }

    private function query($sql, array $bindings = array())
    {
        $result = $this->db->query($sql, $bindings);
        if ($result === false) {
            throw new RuntimeException('Report database operation failed.');
        }
        return $result;
    }

    private function month($value)
    {
        if (!is_string($value) || !preg_match('/^20\d\d-(0[1-9]|1[0-2])$/D', $value)) {
            throw new InvalidArgumentException('Select a valid reporting month.');
        }
        return $value;
    }

    private function monthDate($month)
    {
        return new DateTimeImmutable($month . '-01', new DateTimeZone('Asia/Kuala_Lumpur'));
    }

    private function utc($timestamp)
    {
        return $timestamp ? str_replace(' ', 'T', $timestamp) . 'Z' : null;
    }

    private function calendar()
    {
        $today = new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur'));
        $end = $today->format('Y-m');
        $closed = $this->monthDate($end)->modify('-1 month')->format('Y-m');
        $runs = array_column($this->query(
            'SELECT r.report_month, r.revision, r.status, r.requested_at
             FROM ' . self::RUNS . ' r
             JOIN (SELECT report_month, MAX(revision) AS revision FROM ' . self::RUNS . ' GROUP BY report_month) last_run
               ON last_run.report_month = r.report_month AND last_run.revision = r.revision'
        )->result_array(), null, 'report_month');
        $published = array_column($this->query(
            'SELECT m.*, r.revision, r.finished_at,
                    JSON_UNQUOTE(JSON_EXTRACT(r.result_snapshot, "$.quality.has_exclusions")) AS has_exclusions,
                    JSON_EXTRACT(r.result_snapshot, "$.metadata.input_date_ranges") AS input_date_ranges
             FROM ' . self::MONTHS . ' m JOIN ' . self::RUNS . ' r ON r.id = m.active_run_id'
        )->result_array(), null, 'report_month');

        $sourceDate = $this->query(
            "SELECT MIN(first_date) AS first_date FROM (
                SELECT MIN(InsertDate) AS first_date FROM booking
                 WHERE BookingConfirmationTitle = 'BOOKING CONFIRMATION' AND Status <> 'N' AND InsertDate >= '1900-01-01'
                UNION ALL SELECT MIN(Date) FROM payment WHERE Status = 'Y' AND Date >= '1900-01-01'
             ) AS source_dates"
        )->row()->first_date;
        $sourceMonth = $sourceDate ? substr($sourceDate, 0, 7) : $closed;
        $start = min(array_merge(array($today->format('Y') . '-01', $closed, $sourceMonth), array_keys($runs)));
        $months = array();
        for ($date = $this->monthDate($start); ($month = $date->format('Y-m')) <= $end; $date = $date->modify('+1 month')) {
            $run = $runs[$month] ?? array();
            $current = $published[$month] ?? array();
            $months[] = array(
                'month' => $month,
                'publication_status' => $current ? 'published' : 'not_generated',
                'processing_status' => $run['status'] ?? 'not_generated',
                'revision_count' => (int) ($run['revision'] ?? 0),
                'active_revision' => isset($current['revision']) ? (int) $current['revision'] : null,
                'has_issues' => ($current['has_exclusions'] ?? '') === 'true',
                'needs_rebuild' => !empty($current['needs_rebuild']),
                'updated_at' => $this->utc($current['updated_at'] ?? $run['requested_at'] ?? null),
                'generated_at' => $this->utc($current['finished_at'] ?? null),
                'input_date_ranges' => json_decode($current['input_date_ranges'] ?? '{}', true),
            );
        }
        return array('months' => $months);
    }

    private function history($month)
    {
        $month = $this->month($month);
        $rows = $this->query(
            'SELECT r.revision, r.status, r.requested_at, r.finished_at, r.validation_issues, m.active_run_id = r.id AS active
             FROM ' . self::RUNS . ' r LEFT JOIN ' . self::MONTHS . ' m ON m.report_month = r.report_month
             WHERE r.report_month = ? ORDER BY r.revision DESC', array($month)
        )->result_array();
        $revisions = array();
        foreach ($rows as $row) {
            $valid = in_array($row['status'], array('ready', 'ready_with_warnings'), true);
            $revisions[] = array(
                'revision' => (int) $row['revision'],
                'processing_status' => $row['status'],
                'publication_status' => $row['active'] ? 'published' : ($valid ? 'superseded' : 'not_published'),
                'generated_at' => $valid ? $this->utc($row['finished_at']) : null,
                'updated_at' => $this->utc($row['finished_at'] ?: $row['requested_at']),
                'validation_issues' => json_decode($row['validation_issues'] ?: '[]', true),
            );
        }
        return array('month' => $month, 'revisions' => $revisions);
    }

    private function generate($adminId)
    {
        $month = $this->month($this->input->post('report_month'));
        $today = new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur'));
        if ($month > $today->format('Y-m')) {
            throw new InvalidArgumentException('Select a current or past month.');
        }
        require_once APPPATH . 'libraries/MonthlySalesEngine.php';
        $engine = new MonthlySalesEngine();
        // Serialize by company database because revisions can invalidate subsequent months.
        $lock = 'hggg-monthly-sales-' . sha1($this->db->database);
        if (!(int) $this->query('SELECT GET_LOCK(?, 0) AS acquired', array($lock))->row()->acquired) {
            throw new InvalidArgumentException('Another monthly calculation is running. Try again when it finishes.');
        }
        $runId = null;
        try {
            $this->query('UPDATE ' . self::RUNS . ' SET status = "failed", finished_at = UTC_TIMESTAMP() WHERE status = "processing"');
            $last = $this->query('SELECT MAX(revision) AS value FROM ' . self::RUNS . ' WHERE report_month = ?', array($month))->row();
            $revision = (int) $last->value + 1;
            $this->query(
                'INSERT INTO ' . self::RUNS . ' (report_month, revision, requested_by, requested_at, status, source_hashes)
                 VALUES (?, ?, ?, UTC_TIMESTAMP(), "processing", ?)',
                array($month, $revision, $adminId, json_encode(array()))
            );
            $runId = $this->db->insert_id();
            @set_time_limit(200);
            $this->load->model('Monthly_Sales_Source_Model');
            $start = $this->monthDate($month);
            $snapshot = $this->Monthly_Sales_Source_Model->snapshot(
                $start->format('Y-m-d'),
                $start->modify('+1 month')->format('Y-m-d')
            );
            $hashes = array();
            foreach ($snapshot as $source => $rows) {
                $hashes[$source] = hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
            }
            $this->query('UPDATE ' . self::RUNS . ' SET source_hashes = ? WHERE id = ?',
                array(json_encode($hashes, JSON_THROW_ON_ERROR), $runId));
            $engine->write('database.json', json_encode($snapshot, JSON_THROW_ON_ERROR));
            unset($snapshot);
            $arguments = array('--period', $month, '--database', $engine->path('database.json'),
                '--output', $engine->path('report.json'), '--state-out', $engine->path('state.json'));
            $exit = $engine->run('calculator.py', $arguments, 180);
            if (!in_array($exit, array(0, 2), true)) {
                throw new RuntimeException('The calculator could not process the database records.');
            }
            $result = json_decode($engine->read('report.json'), true);
            $issues = array_map(static function ($issue) {
                return array_intersect_key($issue, array_flip(array('code', 'severity', 'message',
                    'booking_number', 'event_date', 'count', 'affected_booking_numbers', 'affected_payment_ids')));
            }, $result['quality']['issues'] ?? array());
            $result['quality']['issues'] = $issues;
            $status = $result['report_status'] ?? '';
            if ($exit === 2 && $status === 'blocked') {
                $this->finishRun($runId, $status, $issues);
                return array('status' => $status, 'revision' => $revision, 'validation_issues' => $issues);
            }
            if ($exit !== 0 || !in_array($status, array('ready', 'ready_with_warnings'), true)) {
                throw new RuntimeException('The calculator did not produce a usable result.');
            }

            $state = $engine->read('state.json');
            $this->db->trans_begin();
            try {
                $this->finishRun($runId, $status, $issues, json_encode($result, JSON_THROW_ON_ERROR), $state);
                $this->query(
                    'INSERT INTO ' . self::MONTHS . ' (report_month, active_run_id, updated_at) VALUES (?, ?, UTC_TIMESTAMP())
                     ON DUPLICATE KEY UPDATE active_run_id = VALUES(active_run_id), needs_rebuild = 0, updated_at = UTC_TIMESTAMP()',
                    array($month, $runId)
                );
                $this->query('UPDATE ' . self::MONTHS . ' SET needs_rebuild = 1, updated_at = UTC_TIMESTAMP() WHERE report_month > ?', array($month));
                if (!$this->db->trans_commit()) {
                    throw new RuntimeException('The report could not be published.');
                }
            } catch (Throwable $error) {
                $this->db->trans_rollback();
                throw $error;
            }
            return array('status' => $status, 'revision' => $revision, 'validation_issues' => $issues,
                'has_issues' => !empty($result['quality']['has_exclusions']));
        } catch (Throwable $error) {
            if ($runId) {
                $issues = $error instanceof InvalidArgumentException ? array(array('message' => $error->getMessage())) : array();
                $this->finishRun($runId, 'failed', $issues);
            }
            throw $error;
        } finally {
            $this->query('SELECT RELEASE_LOCK(?)', array($lock));
        }
    }

    private function finishRun($id, $status, array $issues, $report = null, $state = null)
    {
        $this->query(
            'UPDATE ' . self::RUNS . ' SET status = ?, validation_issues = ?, result_snapshot = ?,
             private_state_json = ?, finished_at = UTC_TIMESTAMP() WHERE id = ?',
            array($status, json_encode($issues, JSON_THROW_ON_ERROR), $report, $state, $id)
        );
    }

    private function comparison($input)
    {
        if (!is_array($input)) {
            throw new InvalidArgumentException('Select a report period.');
        }
        $start = $this->month($input['start'] ?? null);
        $end = $this->month($input['end'] ?? null);
        $mode = $input['compare_mode'] ?? 'none';
        $params = array('start' => $start, 'end' => $end, 'compare_mode' => $mode);
        $ranges = array(array($start, $end));
        if ($mode === 'custom') {
            $params['compare_start'] = $this->month($input['compare_start'] ?? null);
            $params['compare_end'] = $this->month($input['compare_end'] ?? null);
            $ranges[] = array($params['compare_start'], $params['compare_end']);
        } elseif ($mode === 'previous') {
            $date = $this->monthDate($start);
            $diff = $date->diff($this->monthDate($end));
            $count = 1 + $diff->y * 12 + $diff->m;
            $ranges[] = array($date->modify('-' . $count . ' months')->format('Y-m'), $date->modify('-1 month')->format('Y-m'));
        } elseif ($mode !== 'none') {
            throw new InvalidArgumentException('Select a valid comparison mode.');
        }

        $rows = array();
        foreach ($ranges as list($from, $to)) {
            if ($from > $to || $this->monthDate($from)->modify('+120 months')->format('Y-m') <= $to) {
                throw new InvalidArgumentException('Select an ordered range of at most 120 months.');
            }
            foreach ($this->query(
                'SELECT m.report_month, m.needs_rebuild, r.result_snapshot
                 FROM ' . self::MONTHS . ' m JOIN ' . self::RUNS . ' r ON r.id = m.active_run_id
                 WHERE m.report_month BETWEEN ? AND ?', array($from, $to)
            )->result_array() as $row) {
                $snapshot = json_decode($row['result_snapshot'], true, 512, JSON_THROW_ON_ERROR);
                $rows[$row['report_month']] = array(
                    'report_month' => $row['report_month'],
                    'needs_rebuild' => (bool) $row['needs_rebuild'],
                    'report_json' => $snapshot,
                );
            }
        }

        require_once APPPATH . 'libraries/MonthlySalesEngine.php';
        $engine = new MonthlySalesEngine();
        $engine->write('input.json', json_encode(array(
            'rows' => array_values($rows),
            'params' => $params,
            'targets' => $this->targets(array_keys($rows)),
        ), JSON_THROW_ON_ERROR));
        if ($engine->run('compare.mjs', array($engine->path('input.json'), $engine->path('output.json'))) !== 0) {
            throw new RuntimeException('Report comparison failed.');
        }
        $result = json_decode($engine->read('output.json'), true, 512, JSON_THROW_ON_ERROR);
        if (isset($result['error'])) {
            throw new InvalidArgumentException($result['error']);
        }
        return $result['payload'];
    }

    private function withQualityRecordLinks(array $payload)
    {
        $issues = $payload['report']['quality']['issues'] ?? array();
        $numbers = array_column($issues, 'booking_number');
        $paymentIds = array();
        foreach ($issues as $issue) {
            foreach ($issue['affected_booking_numbers'] ?? array() as $number) {
                $numbers[] = $number;
            }
            foreach ($issue['affected_payment_ids'] ?? array() as $id) {
                if ((int) $id > 0) {
                    $paymentIds[(int) $id] = (int) $id;
                }
            }
        }
        $numbers = array_unique(array_filter($numbers));
        $links = array();
        foreach (array_chunk($numbers, 500) as $batch) {
            $bookings = $this->query(
                'SELECT BookingNumber, MIN(BookingID) AS BookingID, COUNT(*) AS matches
                 FROM booking WHERE BookingNumber IN ? GROUP BY BookingNumber', array($batch)
            )->result_array();
            foreach ($bookings as $booking) {
                $number = mb_strtoupper(trim($booking['BookingNumber']), 'UTF-8');
                $links[$number] = (int) $booking['matches'] === 1 && !array_key_exists($number, $links)
                    ? base_url('Booking/View?booking_id=') . (int) $booking['BookingID'] : null;
            }
        }
        $paymentLinks = $this->qualityPaymentLinks($paymentIds);
        foreach ($issues as $index => $issue) {
            $url = $links[$issue['booking_number'] ?? ''] ?? null;
            if ($url !== null) {
                $payload['report']['quality']['issues'][$index]['booking_url'] = $url;
            }
            foreach ($issue['affected_booking_numbers'] ?? array() as $number) {
                if (isset($links[$number])) {
                    $payload['report']['quality']['issues'][$index]['affected_booking_urls'][$number] = $links[$number];
                }
            }
            foreach ($issue['affected_payment_ids'] ?? array() as $id) {
                if (isset($paymentLinks[$id])) {
                    $payload['report']['quality']['issues'][$index]['affected_payment_urls'][$id] = $paymentLinks[$id];
                }
            }
        }
        return $payload;
    }

    private function qualityPaymentLinks(array $ids)
    {
        if (!$ids || !in_array('VP', (array) $this->session->userdata('access_control'), true)) {
            return array();
        }
        $this->load->helper('booking_flow');
        $level = (int) $this->session->userdata('level');
        $adminId = (int) $this->session->userdata('admin_id');
        $links = array();
        foreach (array_chunk($ids, 500) as $batch) {
            $payments = $this->query(
                'SELECT p.PaymentID, b.SalesAgent, b.Status, b.AfterSalesService
                 FROM payment p LEFT JOIN booking b ON b.BookingID = p.BookingID WHERE p.PaymentID IN ?', array($batch)
            )->result_array();
            foreach ($payments as $payment) {
                if (($level === 20 && (int) $payment['SalesAgent'] !== $adminId)
                    || is_completed_booking_payment_blocked($level, $payment['Status'], $payment['AfterSalesService'])) {
                    continue;
                }
                $links[$payment['PaymentID']] = base_url('Payment/View?payment_id=') . (int) $payment['PaymentID'];
            }
        }
        return $links;
    }

    private function targets(array $months)
    {
        if (!$months || !$this->db->table_exists('sales_target')) {
            return array();
        }
        $this->load->helper('booking_team_group');
        $records = $this->query(
            'SELECT CONCAT(s.target_year, "-", LPAD(s.target_month, 2, "0")) AS month,
                    a.Name AS agent, t.Name AS team, s.target_amount
             FROM sales_target s JOIN admin a ON a.AdminID = s.AdminID
             LEFT JOIN team t ON t.TeamID = a.TeamID AND t.Status = "Y"
             WHERE CONCAT(s.target_year, "-", LPAD(s.target_month, 2, "0")) IN ?',
            array($months)
        )->result_array();
        $targets = array();
        foreach ($records as $record) {
            $month = $record['month'];
            $amount = (float) $record['target_amount'];
            $agent = preg_replace('/\s+/u', ' ', mb_strtoupper(trim($record['agent']), 'UTF-8'));
            $team = booking_team_group($record['team']);
            $targets[$month]['company'] = ($targets[$month]['company'] ?? 0) + $amount;
            $targets[$month]['agents'][$agent] = ($targets[$month]['agents'][$agent] ?? 0) + $amount;
            if ($team !== '') {
                $targets[$month]['teams'][$team] = ($targets[$month]['teams'][$team] ?? 0) + $amount;
            }
        }
        return $targets;
    }

    private function excel($month)
    {
        $month = $this->month($month);
        $row = $this->query(
            'SELECT r.result_snapshot FROM ' . self::MONTHS . ' m JOIN ' . self::RUNS . ' r ON r.id = m.active_run_id
             WHERE m.report_month = ? AND m.needs_rebuild = 0', array($month)
        )->row();
        if (!$row) {
            throw new InvalidArgumentException('No up-to-date report is available for that month.');
        }
        return $this->export('excel_export.py', $row->result_snapshot, 'HGGG_' . $month . '_report.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    private function pdf($input)
    {
        $allowed = array('kpi_overview', 'full_period_comparison', 'monthly_trend', 'monthly_trend_sales',
            'monthly_trend_bookings', 'sales_by_source', 'sales_by_agent',
            'sales_by_team', 'top_destinations', 'product_type', 'booking_status',
            'product_rankings', 'destination_cash_margin', 'company_target', 'team_target', 'agent_target', 'data_quality');
        $sections = $input['section_ids'] ?? null;
        if (!is_array($sections) || !$sections || count($sections) > count($allowed)) {
            throw new InvalidArgumentException('Select at least one valid PDF section.');
        }
        foreach ($sections as $section) {
            if (!in_array($section, $allowed, true)) {
                throw new InvalidArgumentException('Invalid PDF section.');
            }
        }
        $legacyTrend = ($input['trend_metric'] ?? '') === 'bookings' ? 'monthly_trend_bookings' : 'monthly_trend_sales';
        $sections = array_map(static function ($section) use ($legacyTrend) {
            return $section === 'monthly_trend' ? $legacyTrend : $section;
        }, $sections);
        require_once APPPATH . 'libraries/MonthlySalesEngine.php';
        $engine = new MonthlySalesEngine();
        $browser = $engine->pdfBrowser();
        if (!$browser) {
            return $this->json(array('error' => 'PDF export needs Chrome or Chromium on the server. Configure MONTHLY_SALES_CHROME.'), 503);
        }
        $payload = $this->comparison($input);
        $this->load->model('Company_Model');
        $this->load->helper('company_address');
        $company = $this->Company_Model->Read();
        if (!$company) {
            throw new RuntimeException('Company details are required for the PDF letterhead.');
        }
        $company['Address'] = pdf_company_address_for_date(null);
        $html = $this->load->view('report/monthly_sales_dashboard', array(
            'report_token' => '',
            'report_api' => '',
            'can_generate' => false,
            'can_export' => true,
            'print_payload' => $payload,
            'print_company' => $company,
            'print_sections' => array_values(array_unique($sections)),
            'print_product_order' => ($input['product_order'] ?? '') === 'bookings' ? 'bookings' : 'sales',
            'print_margin_order' => ($input['margin_order'] ?? '') === 'bookings' ? 'bookings' : 'sales',
        ), true);
        $letterhead = $this->load->view('report/monthly_sales_letterhead', array('print_company' => $company), true);
        $pdf = $engine->renderDashboardPdf($browser, $html, $letterhead);
        return $this->output->set_content_type('application/pdf')
            ->set_header('Content-Disposition: attachment; filename="HGGG_selected_report.pdf"')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_output($pdf);
    }

    private function export($script, $input, $name, $type, array $options = array())
    {
        require_once APPPATH . 'libraries/MonthlySalesEngine.php';
        $engine = new MonthlySalesEngine();
        $engine->write('input.json', $input);
        $arguments = array('--input', $engine->path('input.json'), '--output', $engine->path($name));
        $exit = $engine->run($script, array_merge($arguments, $options));
        if ($exit !== 0) {
            throw new RuntimeException('Report export failed.');
        }
        return $this->output->set_content_type($type)
            ->set_header('Content-Disposition: attachment; filename="' . $name . '"')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_output($engine->read($name));
    }
}
