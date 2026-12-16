<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Hot_Cold_Customers — an Owner-only (level 10) listing that buckets customers
 * into Hot, Warm and Cold based on their latest AI chat analysis. The
 * classification itself is produced on-demand when the "AI Analysis" button is
 * run on a customer's Customer Profile page (see Customer_Analysis); this page
 * only reads the stored labels, so it shows customers already analysed.
 */
class Hot_Cold_Customers extends MY_Controller
{
	function __construct()
	{
		parent::__construct();
		if (function_exists('nav_block_view') && nav_block_view('hot_cold_customers')) {
			return;
		}
		$this->load->model('Customer_Analysis_Model');
		$this->load->model('Ghl_Messages_Model');
		$this->load->helper(array('guest_contact', 'customer_analysis'));
	}

	function index()
	{
		$q    = trim((string) $this->input->get('q'));
		$type = trim((string) $this->input->get('type'));
		$allowed = array('Customer', 'Guest List', 'GHL Lead', 'Manual Lead');
		if ( ! in_array($type, $allowed, true)) { $type = ''; }

		$data = array(
			'f_q'    => $q,
			'f_type' => $type,
			'hot'    => $this->Customer_Analysis_Model->Read_Classified('hot', $q, $type),
			'warm'   => $this->Customer_Analysis_Model->Read_Classified('warm', $q, $type),
			'cold'   => $this->Customer_Analysis_Model->Read_Classified('cold', $q, $type),
			'completed' => $this->Customer_Analysis_Model->Read_Classified('completed', $q, $type),
		);
		$rows = array_merge($data['hot'], $data['warm'], $data['cold'], $data['completed']);
		$this->Customer_Analysis_Model->Attach_Listing_Contacts($rows);
		$data['msg_log_phones'] = $this->Ghl_Messages_Model->Phones_With_Messages_For_Guests($rows);
		$data['msg_log_contacts'] = $this->Ghl_Messages_Model->Contacts_With_Messages_For_Guests($rows);
		$titles = array(
			'tab_title'        => 'HolidayGoGoGo | Hot / Warm / Cold Customers',
			'breadcrumb_title' => 'Hot / Warm / Cold Customers',
		);
		$this->load->view('layout/header', $titles);
		$this->load->view('hot_cold_customers/index', $data);
		$this->load->view('layout/footer');
	}
}
