<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Message_Log
 *
 * Serves the stored WhatsApp conversation for a single contact (by phone) as
 * JSON, for the "View message log" chat modal opened from the Guest List and
 * Booking listing. Read-only; login is enforced by MY_Controller.
 */
class Message_Log extends MY_Controller
{
    private function conversation($phone, $dedup_key)
    {
        $this->load->model('Ghl_Messages_Model');
        if ($phone === '') {
            return $this->Ghl_Messages_Model->Conversation_By_Dedup_Key($dedup_key);
        }
        $this->load->model('Guests_Model');
        // Keep each export in its original order; synced messages follow the uploads.
        return array_merge(
            $this->Guests_Model->Uploaded_Conversation_By_Phone($phone),
            $this->Ghl_Messages_Model->Conversation_By_Phone($phone)
        );
    }

    public function index()
    {
        $this->load->model('Ghl_Messages_Model');

        $phone     = trim((string) $this->input->get('phone'));
        $name      = trim((string) $this->input->get('name'));
        $dedup_key = trim((string) $this->input->get('dedup_key'));

        // Phone-less GHL contacts ("—" in the listing) carry their WhatsApp
        // history by contact id; look them up by dedup_key instead of phone.
        $messages = $this->conversation($phone, $dedup_key);

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(array(
                'ok'       => true,
                'name'     => $name,
                'phone'    => $phone,
                'count'    => count($messages),
                'messages' => $messages,
            )));
    }

    /**
     * Same conversation as index(), streamed as a CSV download so a user can
     * save the chat log from the "View message log" modal.
     */
    public function csv()
    {
        $this->load->model('Ghl_Messages_Model');

        $phone     = trim((string) $this->input->get('phone'));
        $name      = trim((string) $this->input->get('name'));
        $dedup_key = trim((string) $this->input->get('dedup_key'));

        $messages = $this->conversation($phone, $dedup_key);

        $slug = preg_replace('/[^0-9]/', '', $phone);
        if ($slug === '') { $slug = 'contact'; }
        $filename = 'message-log-' . $slug . '-' . date('Ymd-His') . '.csv';

        // Emit the file directly so the browser downloads it. Send headers with
        // header() (not $this->output) so they land before we stream the body.
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads unicode correctly
        fputcsv($out, array('Contact', 'Phone', 'Date/Time', 'Direction', 'Sender', 'Message'));
        foreach ($messages as $m) {
            fputcsv($out, array(
                $name,
                $phone,
                isset($m['time']) ? $m['time'] : '',
                (isset($m['side']) && $m['side'] === 'out') ? 'Outbound' : 'Inbound',
                isset($m['author']) ? $m['author'] : '',
                isset($m['body']) ? $m['body'] : '',
            ));
        }
        fclose($out);
        exit;
    }
}
