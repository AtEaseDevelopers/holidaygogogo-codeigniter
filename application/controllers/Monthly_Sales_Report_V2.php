<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Monthly_Sales_Report_V2 extends MY_Controller
{
    private const RUNS = 'hggg_report_v2_generation_runs';
    private const MONTHS = 'hggg_report_v2_monthly_results';

    public function __construct()
    {
        parent::__construct();
        if (!nav_can_view('monthly_sales_report_v2')) {
            show_error('Monthly Sales Report V2 access is required.', 403);
        }
        $this->output->set_header('Cache-Control: no-store');
    }

    public function index()
    {
        $this->load->view('layout/header', array(
            'tab_title' => 'HolidayGoGoGo | Monthly Sales Report V2',
            'breadcrumb_title' => 'Reports >> Monthly Sales Report V2',
        ));
        $this->load->view('report/monthly_sales_v2');
        $this->load->view('layout/footer');
    }

    public function dashboard()
    {
        $token = $this->session->userdata('monthly_sales_v2_csrf');
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $this->session->set_userdata('monthly_sales_v2_csrf', $token);
        }
        $this->load->view('report/monthly_sales_v2_dashboard', array(
            'report_token' => $token,
            'report_api' => site_url('Monthly_Sales_Report_V2/api'),
            'can_generate' => nav_can_edit('monthly_sales_report_v2'),
            'can_export' => nav_can_export_data('Monthly_Sales_Report_V2'),
        ));
    }

    public function api($action = '', $month = '', $format = '')
    {
        $method = $this->input->method();
        $posts = array('generate', 'pdf', 'refresh', 'rebuild');
        $gets = array('calendar', 'history', 'compare', 'months', 'refresh_status');
        if (!in_array($action, array_merge($posts, $gets), true)) {
            return $this->json(array('error' => 'Unknown report action.'), 404);
        }
        if ($method !== (in_array($action, $posts, true) ? 'post' : 'get')) {
            return $this->json(array('error' => 'Method is not allowed.'), 405);
        }
        if ($method === 'post') {
            $token = $this->session->userdata('monthly_sales_v2_csrf');
            if (!$token || !hash_equals($token, (string) $this->input->get_request_header('X-CSRF-Token'))) {
                return $this->json(array('error' => 'Reload the report before trying again.'), 403);
            }
        }
        if (in_array($action, array('generate', 'refresh', 'rebuild'), true) && !nav_can_edit('monthly_sales_report_v2')) {
            return $this->json(array('error' => 'Report generation access is required.'), 403);
        }
        if (in_array($action, array('pdf', 'months'), true) && !nav_can_export_data('Monthly_Sales_Report_V2')) {
            return $this->json(array('error' => 'Report export access is required.'), 403);
        }

        $adminId = (int) $this->session->userdata('admin_id');
        session_write_close();
        if (!$this->db->table_exists(self::RUNS) || !$this->db->table_exists(self::MONTHS)) {
            return $this->json(array('error' => 'Monthly Sales Report V2 database setup is pending.'), 503);
        }
        $this->db->db_debug = false;
        try {
            switch ($action) {
                case 'refresh':
                case 'rebuild':
                case 'refresh_status':
                    $this->load->model('Monthly_Sales_V2_Refresh_Model');
                    if ($action !== 'refresh_status' && !$this->Monthly_Sales_V2_Refresh_Model->available()) {
                        return $this->json(array('error' => 'Automatic refresh needs database setup. Apply 20261207_Create_Monthly_Sales_V2_Refresh.sql.'), 503);
                    }
                    if ($action !== 'refresh_status') {
                        $this->load->model('Monthly_Sales_V2_Tracking_Model');
                        try { $this->Monthly_Sales_V2_Tracking_Model->assertCapture(); }
                        catch (RuntimeException $error) { return $this->json(array('error' => $error->getMessage()), 503); }
                    }
                    return $this->json($action !== 'refresh_status'
                        ? $this->Monthly_Sales_V2_Refresh_Model->start($adminId, $action === 'rebuild')
                        : $this->Monthly_Sales_V2_Refresh_Model->status());
                case 'calendar':
                    return $this->json($this->calendar());
                case 'history':
                    return $this->json($this->history($this->input->get('month')));
                case 'compare':
                    return $this->json($this->comparison($this->input->get()));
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
            log_message('error', 'Monthly Sales Report V2 failed: ' . $error->getMessage());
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
        if (!is_string($value) || !preg_match('/^(19|20)\d\d-(0[1-9]|1[0-2])$/D', $value)) {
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
                 WHERE Status <> 'N' AND InsertDate >= '1900-01-01'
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
        $this->load->model('Monthly_Sales_V2_Refresh_Model');
        if ($this->Monthly_Sales_V2_Refresh_Model->available() && $this->Monthly_Sales_V2_Refresh_Model->active()) {
            throw new InvalidArgumentException('Automatic refresh is running. Open its progress before generating another month.');
        }
        $this->load->model('Monthly_Sales_V2_Generation_Model');
        return $this->Monthly_Sales_V2_Generation_Model->generate($this->input->post('report_month'), $adminId);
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

        $this->load->model('Monthly_Sales_V2_Tracking_Model');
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
                $snapshot = $this->Monthly_Sales_V2_Tracking_Model->applySharedMetadata(json_decode($row['result_snapshot'], true, 512, JSON_THROW_ON_ERROR));
                $rows[$row['report_month']] = array(
                    'report_month' => $row['report_month'],
                    'needs_rebuild' => (bool) $row['needs_rebuild'],
                    'report_json' => $snapshot,
                );
            }
        }

        require_once APPPATH . 'libraries/MonthlySalesV2Engine.php';
        $engine = new MonthlySalesV2Engine();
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
        $payload = $result['payload'];
        $this->load->model('Monthly_Sales_V2_Cancellation_Model');
        foreach (array('report', 'comparison') as $key) {
            if (empty($payload[$key])) { continue; }
            $selection = $payload[$key]['selection'];
            $payload[$key]['bookings']['cancellation_reasons'] = $this->Monthly_Sales_V2_Cancellation_Model->summary($selection['start'], $selection['end']);
        }
        return $payload;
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
        $this->load->model('Monthly_Sales_V2_Tracking_Model');
        $snapshot = $this->Monthly_Sales_V2_Tracking_Model->applySharedMetadata(json_decode($row->result_snapshot, true, 512, JSON_THROW_ON_ERROR));
        return $this->export('excel_export_v7.py', json_encode($snapshot, JSON_THROW_ON_ERROR), 'HGGG_V2_' . $month . '_report.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    private function pdf($input)
    {
        $allowed = array('cashflow_metrics', 'sales_monthly_trend', 'cash_movement', 'destination_cash_flow',
            'booking_summary', 'booking_document_amounts', 'booking_cancellation_reasons', 'booking_monthly_trend', 'booking_value_targets_company',
            'booking_value_targets_team', 'booking_value_targets_agent', 'bookings_by_source', 'bookings_by_agent',
            'bookings_by_team', 'bookings_by_product_type', 'bookings_by_region', 'bookings_by_status',
            'bookings_by_destination', 'booking_products', 'profit_monthly_trend', 'finalized_destination_profit');
        $chartVariants = array(
            'booking_monthly_trend' => array('new_value', 'new_count'),
            'bookings_by_destination' => array('value', 'bookings'),
            'booking_products' => array('attributed_value', 'occurrences'),
            'profit_monthly_trend' => array('profit', 'finalized_count'),
            'finalized_destination_profit' => array('amount', 'pct'),
        );
        foreach ($chartVariants as $section => $modes) {
            foreach ($modes as $mode) { $allowed[] = $section . ':' . $mode; }
        }
        $sections = $input['section_ids'] ?? null;
        if (!is_array($input) || !is_array($sections) || !$sections || count($sections) > count($allowed)
            || array_diff($sections, $allowed)) {
            throw new InvalidArgumentException('Select valid PDF sections.');
        }
        $payload = array('section_ids' => array_values(array_unique($sections)),
            'chart_modes' => array_intersect_key((array) ($input['chart_modes'] ?? array()),
                array_flip(array('booking_monthly', 'completed_monthly', 'finalized_destination_profit', 'rankings'))));
        // Re-read saved snapshots on the server. Never trust browser-supplied financial totals.
        $baseSections = array_map(static function ($section) { return explode(':', $section, 2)[0]; }, $sections);
        $needsMain = count(array_diff($baseSections, array('profit_monthly_trend', 'finalized_destination_profit'))) > 0;
        $needsProfit = count(array_intersect($baseSections, array('profit_monthly_trend', 'finalized_destination_profit'))) > 0;
        if ($needsMain) { $payload['main'] = $this->comparison($input['main'] ?? null); }
        if ($needsProfit) { $payload['profit'] = $this->comparison($input['profit'] ?? null); }
        if (!$needsMain) { $payload['main'] = $payload['profit']; }
        if (!$needsProfit) { $payload['profit'] = $payload['main']; }
        require_once APPPATH . 'libraries/MonthlySalesV2Engine.php';
        $engine = new MonthlySalesV2Engine();
        $browser = $engine->pdfBrowser();
        if (!$browser) {
            return $this->json(array('error' => 'PDF export needs Chrome or Chromium. Configure MONTHLY_SALES_CHROME.'), 503);
        }
        $this->load->model('Company_Model');
        $this->load->helper('company_address');
        $company = $this->Company_Model->Read();
        if (!$company) { throw new RuntimeException('Company details are required for the PDF letterhead.'); }
        $company['Address'] = pdf_company_address_for_date(null);
        $html = $this->load->view('report/monthly_sales_v2_dashboard', array(
            'report_token' => '', 'report_api' => '', 'can_generate' => false, 'can_export' => false,
            'print_payload' => $payload,
        ), true);
        $letterhead = $this->load->view('report/monthly_sales_letterhead', array('print_company' => $company), true);
        return $this->output->set_content_type('application/pdf')
            ->set_header('Content-Disposition: attachment; filename="HGGG_V2_selected_report.pdf"')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_output($engine->renderDashboardPdf($browser, $html, $letterhead));
    }

    private function export($script, $input, $name, $type, array $options = array())
    {
        require_once APPPATH . 'libraries/MonthlySalesV2Engine.php';
        $engine = new MonthlySalesV2Engine();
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
