<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** CLI only. Schedule `php index.php Monthly_Sales_V2_Refresh_Job run` every minute for recovery. */
class Monthly_Sales_V2_Refresh_Job extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->input->is_cli_request()) { show_404(); exit; }
        if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
        @set_time_limit(0);
        $this->db->db_debug = false;
        $this->load->model('Monthly_Sales_V2_Refresh_Model');
    }

    public function run($id = null)
    {
        if ($id !== null && !preg_match('/^[a-f0-9]{32}$/D', $id)) { return; }
        $this->Monthly_Sales_V2_Refresh_Model->run($id);
    }

    public function step($id = '', $month = '', $phase = '', $token = '')
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $id) || !preg_match('/^[a-f0-9]{32}$/D', $token)
            || !preg_match('/^(19|20)\d\d-(0[1-9]|1[0-2])$/D', $month) || !in_array($phase, array('prepare', 'check', 'generate'), true)) { return; }
        $this->Monthly_Sales_V2_Refresh_Model->step($id, $month, $phase, $token);
    }
}
