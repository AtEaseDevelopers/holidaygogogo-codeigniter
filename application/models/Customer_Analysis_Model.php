<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Customer_Analysis_Model — thin persistence for the customer_analyses table.
 * The chat gathering + OpenAI work happens in the controller/service; this layer
 * only stores one finished analysis and reads it back for the per-customer page.
 * Analyses are keyed by the listing row's dedup_key so the whole history for a
 * customer lives together regardless of which booking/lead row it was run from.
 *
 * The flat record from customer_analysis_parse_ai_response() is stored with its
 * list/assoc fields as JSON; Read_* decode them back onto the row object.
 */
class Customer_Analysis_Model extends CI_Model
{
	/**
	 * Insert one analysis. $data carries the parsed AI record (summary,
	 * sales_intel, next_actions, key_facts) plus context (dedup_key, guest_name,
	 * source_counts, message_count, model, tokens, cost, status, created_by).
	 * Returns the new row id.
	 */
	function Create($data)
	{
		$sales_intel  = isset($data['sales_intel']) && is_array($data['sales_intel']) ? $data['sales_intel'] : array();
		$next_actions = isset($data['next_actions']) && is_array($data['next_actions']) ? $data['next_actions'] : array();
		$key_facts    = isset($data['key_facts']) && is_array($data['key_facts']) ? $data['key_facts'] : array();
		// The structured character profile lives in details_json.
		$profile      = isset($data['profile']) && is_array($data['profile']) ? $data['profile'] : array();
		if ( ! empty($data['travel_assessment'])) {
			$profile['travel_assessment'] = $data['travel_assessment'];
		}
		if (!empty($data['booking_completion'])) {
			$profile['booking_completion'] = $data['booking_completion'];
		}
		$rec_tours    = isset($data['recommended_tours']) && is_array($data['recommended_tours']) ? $data['recommended_tours'] : array();
		// The structured customer-facing comparison (intro/options/decision_guide/…).
		$recommendation = isset($data['recommendation']) && is_array($data['recommendation']) ? $data['recommendation'] : array();

		$row = array(
			'dedup_key'     => (string) (isset($data['dedup_key']) ? $data['dedup_key'] : ''),
			'guest_name'    => isset($data['guest_name']) ? $data['guest_name'] : null,
			'source_type'   => ! empty($data['source_type']) ? $data['source_type'] : null,
			'source_counts' => isset($data['source_counts']) ? $data['source_counts'] : null,
			'message_count' => isset($data['message_count']) ? (int) $data['message_count'] : 0,
			'last_message_at' => ! empty($data['last_message_at']) ? $data['last_message_at'] : null,
			'covered_ghl'    => isset($data['covered_ghl']) ? (int) $data['covered_ghl'] : 0,
			'covered_upload' => isset($data['covered_upload']) ? (int) $data['covered_upload'] : 0,
			'temperature'   => ! empty($data['temperature']) ? $data['temperature'] : null,
			'temperature_reason' => isset($data['temperature_reason']) ? $data['temperature_reason'] : null,
			'approach_suggestion' => isset($data['approach_suggestion']) ? $data['approach_suggestion'] : null,
			'recommended_tours' => $rec_tours ? json_encode($rec_tours, JSON_UNESCAPED_UNICODE) : null,
			'recommendation_json' => $recommendation ? json_encode($recommendation, JSON_UNESCAPED_UNICODE) : null,
			'summary'       => isset($data['summary']) ? $data['summary'] : null,
			'sales_intel'   => json_encode($sales_intel, JSON_UNESCAPED_UNICODE),
			'next_actions'  => json_encode($next_actions, JSON_UNESCAPED_UNICODE),
			'key_facts'     => json_encode($key_facts, JSON_UNESCAPED_UNICODE),
			'details_json'  => $profile ? json_encode($profile, JSON_UNESCAPED_UNICODE) : (isset($data['details_json']) ? $data['details_json'] : null),
			'raw_json'      => isset($data['raw_json']) ? $data['raw_json'] : null,
			'model'         => isset($data['model']) ? $data['model'] : null,
			'input_tokens'  => isset($data['input_tokens']) ? (int) $data['input_tokens'] : 0,
			'output_tokens' => isset($data['output_tokens']) ? (int) $data['output_tokens'] : 0,
			'cost_usd'      => isset($data['cost_usd']) ? $data['cost_usd'] : 0,
			'status'        => isset($data['status']) ? $data['status'] : 'done',
			'error_message' => isset($data['error_message']) ? $data['error_message'] : null,
			'created_by'    => isset($data['created_by']) ? $data['created_by'] : null,
			'created_at'    => date('Y-m-d H:i:s'),
		);
		$this->db->insert('customer_analyses', $row);
		return $this->db->insert_id();
	}

	/**
	 * Every analysis for one customer (dedup_key), newest first, fully decoded for
	 * rendering. The latest one is shown expanded; the rest form the history list.
	 */
	function Read_By_Dedup($dedup_key)
	{
		$rows = $this->db
			->where('dedup_key', (string) $dedup_key)
			->order_by('created_at', 'DESC')
			->order_by('id', 'DESC')
			->get('customer_analyses')
			->result();
		foreach ($rows as $row) {
			$this->decode_row($row);
		}
		return $rows;
	}

	/**
	 * The latest successful analysis for one customer, decoded — the "memory" a
	 * follow-up run updates (carries summary/key_facts + watermark columns).
	 */
	function Read_Latest_Done($dedup_key)
	{
		$row = $this->db
			->where('dedup_key', (string) $dedup_key)
			->where('status', 'done')
			->order_by('created_at', 'DESC')
			->order_by('id', 'DESC')
			->limit(1)
			->get('customer_analyses')
			->row();
		if ($row) {
			$this->decode_row($row);
		}
		return $row;
	}

	/** One analysis by id, decoded. Null when missing. */
	function Read_One($id)
	{
		$row = $this->db->get_where('customer_analyses', array('id' => (int) $id))->row();
		if ( ! $row) {
			return null;
		}
		$this->decode_row($row);
		return $row;
	}

	function Delete($id)
	{
		$this->db->where('id', (int) $id)->delete('customer_analyses');
	}

	/**
	 * The LATEST analysis per customer (dedup_key) whose current classification is
	 * hot, warm, cold or completed — powers the customer classification listing. Takes each customer's
	 * most recent done analysis and includes it only when that row is classified,
	 * so a later un-classified re-run doesn't resurrect a stale label.
	 * Optionally filter to one bucket ('hot' | 'warm' | 'cold' | 'completed').
	 */
	function Read_Classified($temperature = null, $q = '', $type = '')
	{
		$sql = "SELECT ca.*
			FROM customer_analyses ca
			JOIN (
				SELECT dedup_key, MAX(id) AS max_id
				FROM customer_analyses
				WHERE status = 'done'
				GROUP BY dedup_key
			) latest ON latest.max_id = ca.id
			WHERE ca.temperature IN ('hot','warm','cold','completed')";
		$bind = array();
		if (in_array($temperature, array('hot', 'warm', 'cold', 'completed'), true)) {
			$sql .= " AND ca.temperature = ?";
			$bind[] = $temperature;
		}
		$q = trim((string) $q);
		if ($q !== '') {
			$sql .= " AND ca.guest_name LIKE ?";
			$bind[] = '%' . $q . '%';
		}
		$type = trim((string) $type);
		if ($type !== '') {
			$sql .= " AND ca.source_type = ?";
			$bind[] = $type;
		}
		$sql .= " ORDER BY ca.created_at DESC, ca.id DESC";
		return $this->db->query($sql, $bind)->result();
	}

	/** Batch-resolve current contact and salesperson details for classified rows by source. */
	function Attach_Listing_Contacts($rows)
	{
		$groups = array();
		foreach ($rows as $row) {
			$row->ContactNum = '';
			$row->CallingCode = '';
			$row->SalesPerson = '';
			$row->Type = $row->source_type === 'GHL Lead' ? 'GHL' : $row->source_type;
			$groups[(string) $row->source_type][] = (string) $row->dedup_key;
		}
		foreach ($groups as $type => $keys) {
			$keys = array_values(array_unique($keys));
			$in = implode(',', array_fill(0, count($keys), '?'));
			if ($type === 'GHL Lead' || $type === 'Manual Lead') {
				$sql = "SELECT COALESCE(gc.dedup_key, CONCAT('ghl:', gc.id)) AS dedup_key,
					gc.phone AS ContactNum, '' AS CallingCode,
					COALESCE(NULLIF(TRIM(a.Name), ''), NULLIF(TRIM(gu.Name), ''), NULLIF(TRIM(gc.assigned_to), '')) AS SalesPerson
					FROM ghl_contacts gc LEFT JOIN admin a ON a.AdminID = gc.sales_person_id
					LEFT JOIN ghl_users gu ON gu.UserID = gc.assigned_to AND gu.LocationID = gc.location_id
					WHERE COALESCE(gc.dedup_key, CONCAT('ghl:', gc.id)) IN ({$in})
					AND " . ($type === 'Manual Lead' ? "gc.lead_source = 'manual'" : "(gc.lead_source IS NULL OR gc.lead_source != 'manual')") . "
					ORDER BY gc.id DESC";
			} elseif ($type === 'Customer') {
				$sql = "SELECT RIGHT(REGEXP_REPLACE(c.phone_number, '[^0-9]', ''), 9) AS dedup_key,
					c.phone_number AS ContactNum, cc.CountryCode AS CallingCode, a.Name AS SalesPerson
					FROM customer c
					LEFT JOIN booking b ON b.BookingID = (SELECT b2.BookingID FROM booking b2
						WHERE b2.CustomerID = c.CustomerID AND b2.Status != 'N'
						ORDER BY (b2.CancelStatus = 'N') DESC, b2.InsertDate DESC, b2.BookingID DESC LIMIT 1)
					LEFT JOIN country_code cc ON cc.CountryCodeID = b.CountryCodeID
					LEFT JOIN admin a ON a.AdminID = b.SalesAgent
					WHERE RIGHT(REGEXP_REPLACE(c.phone_number, '[^0-9]', ''), 9) IN ({$in})
					ORDER BY c.CustomerID DESC";
			} elseif ($type === 'Guest List') {
				$sql = "SELECT gl.dedup_key, gl.Mobile AS ContactNum, cc.CountryCode AS CallingCode, a.Name AS SalesPerson
					FROM guest_list gl JOIN booking b ON b.BookingID = gl.BookingID
					LEFT JOIN country_code cc ON cc.CountryCodeID = gl.CountryCodeID
					LEFT JOIN admin a ON a.AdminID = b.SalesAgent
					WHERE gl.Status = 'Y' AND b.Status != 'N' AND b.CancelStatus = 'N' AND gl.dedup_key IN ({$in})
					ORDER BY b.InsertDate DESC, b.BookingID DESC, gl.GuestListID ASC";
			} else {
				continue;
			}
			$contacts = array();
			foreach ($this->db->query($sql, $keys)->result() as $contact) {
				if (!isset($contacts[$contact->dedup_key])) { $contacts[$contact->dedup_key] = $contact; }
			}
			// The Guest List also includes booking leaders with no guest_list row.
			$missing = array_values(array_diff($keys, array_keys($contacts)));
			if ($type === 'Guest List' && !empty($missing)) {
				$in = implode(',', array_fill(0, count($missing), '?'));
				$key = "RIGHT(REGEXP_REPLACE(COALESCE(b.Mobile, c.phone_number), '[^0-9]', ''), 9)";
				$sql = "SELECT {$key} AS dedup_key, COALESCE(b.Mobile, c.phone_number) AS ContactNum,
					cc.CountryCode AS CallingCode, a.Name AS SalesPerson
					FROM booking b LEFT JOIN customer c ON c.CustomerID = b.CustomerID
					LEFT JOIN country_code cc ON cc.CountryCodeID = b.CountryCodeID
					LEFT JOIN admin a ON a.AdminID = b.SalesAgent
					WHERE b.Status != 'N' AND b.CancelStatus = 'N' AND {$key} IN ({$in})
					ORDER BY b.InsertDate DESC, b.BookingID DESC";
				foreach ($this->db->query($sql, $missing)->result() as $contact) {
					if (!isset($contacts[$contact->dedup_key])) { $contacts[$contact->dedup_key] = $contact; }
				}
			}
			foreach ($rows as $row) {
				if ((string) $row->source_type !== $type || !isset($contacts[$row->dedup_key])) { continue; }
				$contact = $contacts[$row->dedup_key];
				$row->ContactNum = (string) $contact->ContactNum;
				$row->CallingCode = (string) $contact->CallingCode;
				$row->SalesPerson = (string) $contact->SalesPerson;
			}
		}
	}

	/** Decode the stored JSON columns back onto the row object in place. */
	private function decode_row($row)
	{
		// Structured character profile (details_json) — normalised to a stable shape.
		$this->load->helper('customer_analysis');
		$prof = json_decode((string) $row->details_json, true);
		$row->profile = customer_analysis_normalize_profile(is_array($prof) ? $prof : array());
		$row->travel_assessment = isset($prof['travel_assessment']) && is_array($prof['travel_assessment'])
			? $prof['travel_assessment'] : null;

		$row->booking_completion = customer_analysis_normalize_booking_completion(isset($prof['booking_completion']) ? $prof['booking_completion'] : null);

		// Recommended tours (real products the AI matched to this customer).
		$rt = isset($row->recommended_tours) ? json_decode((string) $row->recommended_tours, true) : array();
		$row->recommended_tours = customer_analysis_normalize_recommended_tours(is_array($rt) ? $rt : array());

		// Structured customer-facing comparison (may be absent on legacy rows).
		$rc = (isset($row->recommendation_json) && $row->recommendation_json !== null)
			? json_decode((string) $row->recommendation_json, true) : array();
		$row->recommendation = customer_analysis_normalize_recommendation(is_array($rc) ? $rc : array());

		$si = json_decode((string) $row->sales_intel, true);
		if ( ! is_array($si)) {
			$si = array();
		}
		$row->sales_intel = array(
			'stage'                   => isset($si['stage']) ? (string) $si['stage'] : '',
			'sentiment'               => isset($si['sentiment']) ? (string) $si['sentiment'] : '',
			'language'                => isset($si['language']) ? (string) $si['language'] : '',
			'budget_signals'          => isset($si['budget_signals']) && is_array($si['budget_signals']) ? $si['budget_signals'] : array(),
			'interested_destinations' => isset($si['interested_destinations']) && is_array($si['interested_destinations']) ? $si['interested_destinations'] : array(),
			'interested_dates'        => isset($si['interested_dates']) && is_array($si['interested_dates']) ? $si['interested_dates'] : array(),
			'objections'              => isset($si['objections']) && is_array($si['objections']) ? $si['objections'] : array(),
		);
		$na = json_decode((string) $row->next_actions, true);
		$row->next_actions = is_array($na) ? $na : array();
		$kf = json_decode((string) $row->key_facts, true);
		$row->key_facts = is_array($kf) ? $kf : array();
	}
}
