<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** CLI only. Normally launched by the existing GHL midnight sync. */
class Customer_Analysis_Job extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->input->is_cli_request()) { show_404(); exit; }
        if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
        @set_time_limit(0);
        $this->db->db_debug = false;
        $this->load->library('CustomerAnalysisBatchService');
    }

    public function run($day = null, $mode = '')
    {
        if ($day === '--dry-run') { $day = null; $mode = '--dry-run'; }
        if ($mode !== '' && $mode !== '--dry-run') { fwrite(STDERR, "Usage: php index.php Customer_Analysis_Job run [YYYY-MM-DD] [--dry-run]\n"); exit(1); }
        try {
            $result = $this->customeranalysisbatchservice->run($day, $mode === '--dry-run');
            echo json_encode($result, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            if (!empty($result['failed']) || !empty($result['locked'])) { exit(1); }
        } catch (Throwable $e) {
            fwrite(STDERR, 'Customer analysis job failed: ' . $e->getMessage() . PHP_EOL);
            exit(1);
        }
    }
}
