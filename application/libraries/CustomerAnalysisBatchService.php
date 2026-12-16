<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Nightly, append-only analysis. A failure for one customer never stops the rest. */
class CustomerAnalysisBatchService
{
    protected $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->helper(array('customer_analysis', 'customer_analysis_batch', 'chat_history', 'guest_contact', 'competitor_analysis', 'faq_search'));
        foreach (array('Customer_Analysis_Model', 'Customer_Analysis_Job_Model', 'Ghl_Messages_Model', 'Guests_Model', 'Product_Model', 'Faq_Model', 'Competitor_Analysis_Model') as $model) {
            $this->CI->load->model($model);
        }
        $this->CI->load->library('CustomerAnalysisService');
    }

    public function run($day = null, $dry_run = false)
    {
        $window = $this->window($day);
        $stats = array('day'=>$window['day'], 'dry_run'=>(bool) $dry_run, 'candidates'=>0, 'analysed'=>0, 'skipped'=>0, 'failed'=>0);
        if (!$this->CI->Customer_Analysis_Job_Model->acquire_lock()) {
            $stats['locked'] = true;
            return $stats;
        }
        try {
            $candidates = $this->CI->Customer_Analysis_Job_Model->Read_Candidates($window);
            $stats['candidates'] = count($candidates);
            if (empty($candidates)) { return $stats; }
            $context = $dry_run ? null : $this->references();
            foreach ($candidates as $candidate) {
                try {
                    $result = $this->process($candidate, $window, $context, $dry_run);
                    $stats[$result]++;
                } catch (Throwable $e) {
                    $stats['failed']++;
                    $this->report('failed', $candidate->dedup_key, substr(str_replace(array("\r", "\n"), ' ', $e->getMessage()), 0, 500));
                }
            }
        } finally {
            $this->CI->Customer_Analysis_Job_Model->release_lock();
        }
        return $stats;
    }

    protected function window($day)
    {
        return customer_analysis_batch_window($day);
    }

    protected function process($candidate, $window, $context, $dry_run)
    {
        $key = (string) $candidate->dedup_key;
        $prior = $this->CI->Customer_Analysis_Model->Read_Latest_Done($key);
        $checkpoint = $this->CI->Customer_Analysis_Job_Model->Read_Scheduled_For_Day($key, $window['day']);
        // Do not overwrite a newer manual analysis or a more recent scheduled day.
        if ($prior && $prior->created_at >= $window['end'] && (!$checkpoint || (int) $prior->id !== $checkpoint['id'])) {
            $this->report('skip', $key, 'Newer analysis already exists.');
            return 'skipped';
        }
        if ($prior) {
            if (trim((string) $prior->guest_name) !== '') { $candidate->guest_name = $prior->guest_name; }
            if (trim((string) $prior->source_type) !== '') { $candidate->source_type = $prior->source_type; }
        } elseif ($candidate->source_type === '') {
            $resolved = $this->CI->Customer_Analysis_Job_Model->Resolve_Upload_Customer($key);
            $candidate->guest_name = $resolved ? $resolved->guest_name : '(unnamed)';
            $candidate->source_type = $resolved ? $resolved->source_type : 'Guest List';
        }
        $hot = $checkpoint ? !empty($checkpoint['metadata']['was_hot']) : ($prior && $prior->temperature === 'hot');
        $phone = trim((string) $candidate->phone);
        if ($phone === '') {
            $this->CI->Customer_Analysis_Model->Attach_Listing_Contacts(array($candidate));
            $phone = guest_contact_wa_digits($candidate->CallingCode, $candidate->ContactNum);
        }
        $since = $hot ? (new DateTimeImmutable($window['hot_start'], new DateTimeZone('Asia/Kuala_Lumpur')))->modify('-1 second')->format('Y-m-d H:i:s') : null;
        $ghl = $phone !== ''
            ? $this->CI->Ghl_Messages_Model->Conversation_By_Phone($phone, 1000000, $since)
            : $this->CI->Ghl_Messages_Model->Conversation_By_Dedup_Key($key, 1000000, $since);
        $uploads = array();
        foreach ($this->CI->Guests_Model->Read_Chat_History($key) as $file) {
            if ($file->CreatedAt >= $window['end']) { continue; }
            $path = FCPATH . 'assets/upload/chat_history/' . basename($file->StoredName);
            if (!is_file($path) || !is_readable($path)) { throw new RuntimeException('A stored chat export is unavailable; analysis skipped to avoid incomplete evidence.'); }
            $parsed = chat_history_parse(file_get_contents($path));
            if (is_array($parsed)) { $uploads = array_merge($uploads, $parsed); }
        }
        if ($hot) {
            $recent = customer_analysis_batch_timeline(customer_analysis_merge_timeline($ghl, $uploads), $window, true);
            if (empty($recent)) {
                $this->report('skip', $key, 'No chat activity in the latest five completed days.');
                return 'skipped';
            }
            // Five days determines eligibility only. Earlier payments, trip details
            // and customer preferences remain primary evidence in the full analysis.
            $ghl = $phone !== ''
                ? $this->CI->Ghl_Messages_Model->Conversation_By_Phone($phone, 1000000)
                : $this->CI->Ghl_Messages_Model->Conversation_By_Dedup_Key($key, 1000000);
        }
        $timeline = customer_analysis_batch_timeline(customer_analysis_merge_timeline($ghl, $uploads), $window, false);
        if (empty($timeline)) {
            $this->report('skip', $key, 'No readable dated messages before the cutoff.');
            return 'skipped';
        }
        $snapshot = array_map(function ($message) {
            return array('when'=>$message['when'], 'speaker'=>$message['speaker'], 'body'=>$message['body'], 'origin'=>$message['origin']);
        }, $timeline);
        $fingerprint = hash('sha256', json_encode(array('hot'=>$hot, 'timeline'=>$snapshot), JSON_UNESCAPED_UNICODE));
        if ($checkpoint && isset($checkpoint['metadata']['fingerprint']) && hash_equals($checkpoint['metadata']['fingerprint'], $fingerprint)) {
            $this->report('skip', $key, 'This day and chat snapshot were already analysed.');
            return 'skipped';
        }
        if ($dry_run) {
            $this->report('dry-run', $key, count($timeline) . ' messages; ' . ($hot ? 'Hot review: activity within five days; full conversation' : 'yesterday activity; full conversation'));
            return 'skipped';
        }
        $references = $context['references'];
        $references['analysis_date'] = $window['analysis_date'];
        $references['evidence_window'] = array('start'=>'', 'end'=>$window['end']);
        $references['competitor_products'] = customer_analysis_filter_products_by_destination($context['competitors'], customer_analysis_render_transcript($timeline, 0), 20);
        $record = $this->CI->customeranalysisservice->analyze($candidate->guest_name, $timeline, $context['products'], $references);
        $counts = array('ghl'=>0, 'upload'=>0);
        $latest = null;
        foreach ($timeline as $message) {
            $counts[$message['origin']]++;
            if ($message['sort'] > 0) { $latest = date('Y-m-d H:i:s', $message['sort']); }
        }
        $record['dedup_key'] = $key;
        $record['guest_name'] = $candidate->guest_name;
        $record['source_type'] = $candidate->source_type;
        $record['source_counts'] = 'ghl:' . $counts['ghl'] . ',upload:' . $counts['upload'];
        $record['message_count'] = count($timeline);
        $record['covered_ghl'] = $counts['ghl'];
        $record['covered_upload'] = $counts['upload'];
        $record['last_message_at'] = $latest;
        $record['status'] = 'done';
        $record['created_by'] = null;
        $record['profile']['scheduled_review'] = array('day'=>$window['day'], 'was_hot'=>(bool) $hot, 'activity_start'=>$hot ? $window['hot_start'] : $window['start'], 'window_start'=>null,
            'window_end'=>$window['end'], 'fingerprint'=>$fingerprint);
        if (!$this->CI->Customer_Analysis_Model->Create($record)) { throw new RuntimeException('Could not save the completed customer analysis.'); }
        $this->report('done', $key, $record['temperature']);
        return 'analysed';
    }

    protected function references()
    {
        $context = array('products'=>competitor_format_our_products($this->CI->Product_Model->Read_For_Comparison()),
            'references'=>array('faq_corpus'=>''), 'competitors'=>array());
        try {
            $library = array();
            foreach ($this->CI->Faq_Model->Read_Faqs() as $faq) {
                if ($faq->Type !== 'internal') { continue; }
                $library[] = array('title'=>(string) $faq->Title, 'destinations'=>empty($faq->Destinations) ? array() : explode('||', $faq->Destinations), 'items'=>Faq_Model::Decode_Items($faq->Description));
            }
            $context['references']['faq_corpus'] = faq_search_build_corpus($library);
        } catch (Throwable $e) { /* FAQ context is best effort, as in manual analysis. */ }
        try {
            $context['competitors'] = customer_analysis_format_competitor_products($this->CI->Competitor_Analysis_Model->Read_All());
        } catch (Throwable $e) { /* Competitor context is best effort. */ }
        return $context;
    }

    protected function report($status, $key, $message)
    {
        echo '[' . $status . '] ' . $key . ' ' . $message . PHP_EOL;
    }
}
