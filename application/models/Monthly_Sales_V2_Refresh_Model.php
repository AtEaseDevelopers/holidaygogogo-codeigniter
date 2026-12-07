<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Durable company refresh queue. HTTP only enqueues work and retrieves progress. */
class Monthly_Sales_V2_Refresh_Model extends CI_Model
{
    private const JOBS = 'hggg_report_v2_refresh_jobs';
    private const ITEMS = 'hggg_report_v2_refresh_months';
    private const MAX_ATTEMPTS = 2;

    private function query($sql, array $bindings = array())
    {
        $result = $this->db->query($sql, $bindings);
        if ($result === false) { throw new RuntimeException('Could not access the report refresh queue.'); }
        return $result;
    }

    public function available()
    {
        return $this->db->table_exists(self::JOBS) && $this->db->table_exists(self::ITEMS);
    }

    private function lockName($purpose)
    {
        return 'hggg-v2-' . $purpose . '-' . sha1($this->db->database);
    }

    private function lock($purpose)
    {
        return (int) $this->query('SELECT GET_LOCK(?, 0) AS acquired', array($this->lockName($purpose)))->row()->acquired === 1;
    }

    private function unlock($purpose)
    {
        $this->query('SELECT RELEASE_LOCK(?)', array($this->lockName($purpose)));
    }

    public function active()
    {
        return $this->query('SELECT * FROM ' . self::JOBS . ' WHERE active_slot = 1')->row_array();
    }

    private function job($id)
    {
        return $this->query('SELECT * FROM ' . self::JOBS . ' WHERE id = ?', array($id))->row_array();
    }

    public function start($adminId, $fullRebuild = false)
    {
        if (!$this->available()) {
            throw new RuntimeException('Apply the monthly report refresh database migration before using automatic refresh.');
        }
        $this->load->model('Monthly_Sales_V2_Tracking_Model');
        $this->Monthly_Sales_V2_Tracking_Model->assertCapture();
        if (!$this->lock('refresh-create')) {
            throw new InvalidArgumentException('Refresh is starting. Try again in a moment.');
        }
        try {
            $job = $this->active();
            if (!$job) {
                if ($fullRebuild) { $this->Monthly_Sales_V2_Tracking_Model->fullRebuild(); }
                if (!$this->Monthly_Sales_V2_Tracking_Model->hasWork()) {
                    return array('available' => true, 'job' => null, 'up_to_date' => true);
                }
                $id = bin2hex(random_bytes(16));
                $this->query('INSERT INTO ' . self::JOBS . ' (id, active_slot, requested_by, status, created_at)
                    VALUES (?, 1, ?, "pending", UTC_TIMESTAMP(6))', array($id, $adminId));
                $this->query('INSERT INTO hggg_report_v2_refresh_plans (job_id, ready, force_rebuild) VALUES (?, 0, ?)', array($id, (int) $fullRebuild));
            } else { $id = $job['id']; }
        } finally { $this->unlock('refresh-create'); }
        $this->launch($id);
        return $this->status($id);
    }

    public function status($id = null)
    {
        if (!$this->available()) { return array('available' => false, 'job' => null); }
        if ($id !== null && !preg_match('/^[a-f0-9]{32}$/D', $id)) {
            throw new InvalidArgumentException('Invalid refresh job.');
        }
        $job = $id ? $this->job($id) : $this->active();
        if (!$job && !$id) {
            $job = $this->query('SELECT * FROM ' . self::JOBS . ' ORDER BY created_at DESC, id DESC LIMIT 1')->row_array();
        }
        if (!$job) { return array('available' => true, 'job' => null); }
        if ($job['active_slot']) {
            $this->launch($job['id']); // A stale job can resume after navigation or worker loss.
            $job = $this->job($job['id']);
        }
        $months = $this->query('SELECT report_month AS month, status, error_message FROM ' . self::ITEMS . '
            WHERE job_id = ? ORDER BY report_month', array($job['id']))->result_array();
        $counts = array_count_values(array_column($months, 'status'));
        $checked = count($months) - ($counts['pending'] ?? 0) - ($counts['checking'] ?? 0);
        $updated = $counts['succeeded'] ?? 0;
        $skipped = $counts['skipped'] ?? 0;
        $failed = $counts['failed'] ?? 0;
        $current = null;
        foreach ($months as $month) {
            if (in_array($month['status'], array('checking', 'generating'), true)) { $current = $month['month']; break; }
        }
        return array('available' => true, 'job' => array(
            'id' => $job['id'], 'status' => $job['status'], 'active' => (bool) $job['active_slot'],
            'total' => count($months), 'checked' => $checked, 'updated' => $updated, 'skipped' => $skipped,
            'failed' => $failed, 'completed' => $updated + $skipped + $failed, 'current_month' => $current,
            'message' => $job['message'], 'months' => $months,
        ));
    }

    private function phpBinary()
    {
        $configured = getenv('PHP_CLI_BIN') ?: (function_exists('get_env') ? get_env('PHP_CLI_BIN') : null);
        if ($configured) {
            if (strpos($configured, '/') !== false && (!is_file($configured) || !is_executable($configured))) {
                throw new RuntimeException('PHP_CLI_BIN points to a missing or non-executable PHP binary. Correct it in .env, then retry Refresh.');
            }
            return $configured;
        }
        $candidates = array(PHP_BINDIR . '/php', '/opt/homebrew/bin/php', '/usr/local/bin/php', '/usr/bin/php');
        foreach ($candidates as $path) { if (is_executable($path)) { return $path; } }
        return 'php';
    }

    private function command(array $arguments)
    {
        return array_merge(array($this->phpBinary(), '-d', 'memory_limit=512M', FCPATH . 'index.php',
            'Monthly_Sales_V2_Refresh_Job'), $arguments);
    }

    private function launch($id)
    {
        if (!$this->lock('refresh-launch')) { return; }
        try {
            $job = $this->job($id);
            if (!$job || !$job['active_slot']) { return; }
            // A live parent renews its heartbeat while a child extracts or calculates.
            $fresh = $this->query('SELECT id FROM ' . self::JOBS . ' WHERE id = ? AND
                (heartbeat_at > UTC_TIMESTAMP() - INTERVAL 30 SECOND OR launched_at > UTC_TIMESTAMP() - INTERVAL 30 SECOND)', array($id))->row();
            if ($fresh) { return; }
            $owner = $this->query('SELECT IS_USED_LOCK(?) AS owner', array($this->lockName('refresh-worker')))->row();
            if ($owner->owner !== null) { return; }
            if ((int) $job['launch_attempts'] >= 5) {
                $this->failJob($id, 'The report worker stopped repeatedly. Check server configuration and retry Refresh.');
                return;
            }
            if (!function_exists('exec') || !function_exists('proc_open')) {
                $this->failJob($id, 'Background execution is unavailable. Enable PHP CLI, exec and proc_open, then retry Refresh.');
                return;
            }
            $this->query('UPDATE ' . self::JOBS . ' SET launched_at = UTC_TIMESTAMP(), launch_attempts = launch_attempts + 1 WHERE id = ?', array($id));
            try {
                $command = implode(' ', array_map('escapeshellarg', $this->command(array('run', $id))));
            } catch (RuntimeException $error) {
                $this->failJob($id, $error->getMessage());
                return;
            }
            $pid = (int) @exec($command . ' > /dev/null 2>&1 < /dev/null & echo $!');
            if ($pid < 1) { $this->failJob($id, 'Could not start the background report worker. Check PHP_CLI_BIN or run the documented CLI worker.'); }
            // If PHP starts but cannot bootstrap, the UI must eventually show an error.
            if (!$job['started_at'] && strtotime($job['created_at'] . ' UTC') < time() - 90) {
                $this->failJob($id, 'The report worker did not start. Check PHP_CLI_BIN and the server worker configuration, then retry.');
            }
        } finally { $this->unlock('refresh-launch'); }
    }

    public function failJob($id, $message)
    {
        $this->query('UPDATE ' . self::JOBS . ' SET status = "failed", active_slot = NULL,
            message = ?, finished_at = UTC_TIMESTAMP() WHERE id = ? AND active_slot = 1', array(substr($message, 0, 500), $id));
    }

    private function heartbeat($id, $status)
    {
        $this->query('UPDATE ' . self::JOBS . ' SET status = ?, heartbeat_at = UTC_TIMESTAMP(),
            started_at = COALESCE(started_at, UTC_TIMESTAMP()) WHERE id = ? AND active_slot = 1', array($status, $id));
    }

    /** CLI entry point. The advisory lock is authoritative; stale heartbeats alone cannot steal work. */
    public function run($id = null)
    {
        if (!$this->available() || !$this->lock('refresh-worker')) { return; }
        try {
            $job = $id ? $this->job($id) : $this->active();
            if (!$job || !$job['active_slot']) { return; }
            $id = $job['id'];
            $this->heartbeat($id, 'checking');
            $this->query('INSERT IGNORE INTO hggg_report_v2_refresh_plans (job_id, ready) VALUES (?, 0)', array($id));
            if (!$this->planReady($id)) {
                $month = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m');
                $this->query('INSERT IGNORE INTO ' . self::ITEMS . ' (job_id, report_month, status, updated_at)
                    VALUES (?, ?, "pending", UTC_TIMESTAMP())', array($id, $month));
                $this->runItem($id, $month, 'prepare', 'checking');
                if (!$this->planReady($id)) { throw new RuntimeException('Could not prepare incremental refresh.'); }
            }
            // Interrupted children are fenced by replacing their per-attempt token.
            $this->query('UPDATE ' . self::ITEMS . ' SET status = CASE WHEN status = "checking" THEN "pending" ELSE "queued" END,
                attempt_token = NULL WHERE job_id = ? AND status IN ("checking", "generating")', array($id));
            foreach (array('generate' => 'queued') as $phase => $pendingState) {
                $jobStatus = $phase === 'generate' ? 'generating' : 'checking';
                $this->heartbeat($id, $jobStatus);
                $items = $this->query('SELECT report_month FROM ' . self::ITEMS . ' WHERE job_id = ? AND status = ?
                    ORDER BY report_month', array($id, $pendingState))->result_array();
                foreach ($items as $item) { $this->runItem($id, $item['report_month'], $phase, $jobStatus); }
            }
            $failed = (int) $this->query('SELECT COUNT(*) AS n FROM ' . self::ITEMS . ' WHERE job_id = ? AND status = "failed"', array($id))->row()->n;
            $this->query('UPDATE ' . self::JOBS . ' SET status = ?, active_slot = NULL, finished_at = UTC_TIMESTAMP(),
                heartbeat_at = UTC_TIMESTAMP() WHERE id = ? AND active_slot = 1', array(($failed || !empty($this->job($id)['message'])) ? 'completed_with_errors' : 'completed', $id));
        } catch (Throwable $error) {
            log_message('error', 'Monthly report refresh failed: ' . $error->getMessage());
            if ($id) { $this->failJob($id, 'Refresh could not continue. Check server logs, then retry unfinished months.'); }
        } finally { $this->unlock('refresh-worker'); }
    }

    private function planReady($id)
    {
        return (bool) ($this->query('SELECT ready FROM hggg_report_v2_refresh_plans WHERE job_id = ?', array($id))->row()->ready ?? false);
    }

    private function preparePlan($id, $guard)
    {
        $this->load->model('Monthly_Sales_V2_Tracking_Model');
        $tracking = $this->Monthly_Sales_V2_Tracking_Model;
        $tracking->assertCapture();
        $tracking->initialize($guard);
        // Process the committed rows currently available. A later commit remains pending.
        while ($tracking->consume() === 200) { $guard(); }
        $tracking->consumeDueDates();
        $months = $tracking->pendingMonths();
        $metadataError = null;
        try { $tracking->refreshSharedMetadata($guard); }
        catch (Throwable $error) {
            log_message('error', 'Shared reporting metadata failed: ' . $error->getMessage());
            $metadataError = 'Some shared report warnings could not be refreshed. Financial months continue; retry Refresh to update the warnings.';
        }
        $this->db->trans_begin();
        try {
            $guard();
            $this->query('DELETE FROM ' . self::ITEMS . ' WHERE job_id = ?', array($id));
            foreach ($months as $month) {
                $this->query('INSERT INTO ' . self::ITEMS . ' (job_id, report_month, status, updated_at)
                    VALUES (?, ?, "queued", UTC_TIMESTAMP())', array($id, $month));
            }
            $this->query('UPDATE ' . self::JOBS . ' SET message = ? WHERE id = ?', array($metadataError, $id));
            $this->query('UPDATE hggg_report_v2_refresh_plans SET ready = 1 WHERE job_id = ?', array($id));
            if (!$this->db->trans_commit()) { throw new RuntimeException('Could not save refresh plan.'); }
        } catch (Throwable $error) { $this->db->trans_rollback(); throw $error; }
    }

    private function runItem($id, $month, $phase, $jobStatus)
    {
        $running = $phase === 'generate' ? 'generating' : 'checking';
        $saved = $this->query('SELECT attempts FROM ' . self::ITEMS . ' WHERE job_id = ? AND report_month = ?', array($id, $month))->row();
        if ((int) $saved->attempts >= self::MAX_ATTEMPTS) {
            $this->query('UPDATE ' . self::ITEMS . ' SET status = "failed", error_message = ?, updated_at = UTC_TIMESTAMP()
                WHERE job_id = ? AND report_month = ?', array('This month stopped repeatedly. Check server logs and retry Refresh.', $id, $month));
            return;
        }
        for ($attempt = (int) $saved->attempts; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $token = bin2hex(random_bytes(16));
            $this->query('UPDATE ' . self::ITEMS . ' SET status = ?, attempt_token = ?, attempts = attempts + 1,
                error_message = NULL, updated_at = UTC_TIMESTAMP() WHERE job_id = ? AND report_month = ?', array($running, $token, $id, $month));
            try {
                $this->runChild($id, $month, $phase, $token, $jobStatus);
            } catch (Throwable $error) {
                log_message('error', 'Monthly refresh ' . $id . ' ' . $month . ': ' . $error->getMessage());
                $this->itemError($id, $month, $token, 'This month exceeded its processing limit or the worker stopped. Retry it after checking the server.');
            }
            if ($phase === 'prepare' && $this->planReady($id)) { return; }
            $row = $this->query('SELECT status FROM ' . self::ITEMS . ' WHERE job_id = ? AND report_month = ?', array($id, $month))->row();
            if ($row->status !== 'failed') { return; }
            $this->heartbeat($id, $jobStatus);
        }
    }

    protected function stepTimeout()
    {
        $configured = getenv('MONTHLY_SALES_REFRESH_STEP_TIMEOUT') ?: (function_exists('get_env') ? get_env('MONTHLY_SALES_REFRESH_STEP_TIMEOUT') : null);
        return max(30, min(1800, (int) ($configured ?: 300)));
    }

    private function runChild($id, $month, $phase, $token, $jobStatus)
    {
        $process = proc_open('exec ' . implode(' ', array_map('escapeshellarg', $this->command(array('step', $id, $month, $phase, $token)))), array(
            0 => array('file', '/dev/null', 'r'), 1 => array('file', '/dev/null', 'w'), 2 => array('file', '/dev/null', 'w'),
        ), $pipes);
        if (!is_resource($process)) { throw new RuntimeException('Could not start the month worker.'); }
        $deadline = microtime(true) + $this->stepTimeout();
        $nextHeartbeat = 0;
        try {
            while (true) {
                $status = proc_get_status($process);
                if (!$status['running']) {
                    if ($phase === 'prepare' && $this->planReady($id)) { return; }
                    $row = $this->query('SELECT status FROM ' . self::ITEMS . ' WHERE job_id = ? AND report_month = ?', array($id, $month))->row();
                    if (in_array($row->status, array('checking', 'generating'), true)) {
                        $this->itemError($id, $month, $token, 'The month worker exited before finishing. Check PHP CLI and the report dependencies, then retry.');
                    }
                    return;
                }
                if (microtime(true) >= $deadline) { throw new RuntimeException('Month worker timed out.'); }
                if (microtime(true) >= $nextHeartbeat) {
                    $this->heartbeat($id, $jobStatus); $nextHeartbeat = microtime(true) + 2;
                }
                usleep(200000);
            }
        } finally {
            $status = proc_get_status($process);
            if ($status['running']) { proc_terminate($process, 9); }
            proc_close($process);
        }
    }

    private function itemError($id, $month, $token, $message)
    {
        $this->query('UPDATE ' . self::ITEMS . ' SET status = "failed", error_message = ?, updated_at = UTC_TIMESTAMP()
            WHERE job_id = ? AND report_month = ? AND attempt_token = ? AND status IN ("checking", "generating")', array(substr($message, 0, 500), $id, $month, $token));
    }

    /** CLI child. Its token prevents a replaced or timed-out attempt from publishing. */
    public function step($id, $month, $phase, $token)
    {
        $guard = function () use ($id, $month, $token, $phase) {
            $row = $this->query('SELECT m.attempt_token FROM ' . self::ITEMS . ' m JOIN ' . self::JOBS . ' j ON j.id = m.job_id
                WHERE m.job_id = ? AND m.report_month = ? AND m.status = ? AND j.active_slot = 1 FOR UPDATE', array($id, $month, $phase === 'generate' ? 'generating' : 'checking'))->row();
            if (!$row || !hash_equals((string) $row->attempt_token, $token)) { throw new RuntimeException('This attempt has been replaced.'); }
        };
        try {
            $guard();
            $this->load->model('Monthly_Sales_V2_Generation_Model');
            $job = $this->job($id);
            if ($phase === 'prepare') {
                $this->preparePlan($id, $guard);
                return;
            } elseif ($phase === 'check') {
                $needs = $this->Monthly_Sales_V2_Generation_Model->needsRefresh($month);
                $state = $needs ? 'queued' : 'skipped';
            } else {
                $force = (bool) $this->query('SELECT force_rebuild FROM hggg_report_v2_refresh_plans WHERE job_id = ?', array($id))->row()->force_rebuild;
                $result = $this->Monthly_Sales_V2_Generation_Model->generate($month, (int) $job['requested_by'], true, $guard, $force);
                $state = $result['status'] === 'unchanged' ? 'skipped' : 'succeeded';
            }
            $this->query('UPDATE ' . self::ITEMS . ' SET status = ?, attempts = 0, updated_at = UTC_TIMESTAMP()
                WHERE job_id = ? AND report_month = ? AND attempt_token = ? AND status IN ("checking", "generating")', array($state, $id, $month, $token));
        } catch (Throwable $error) {
            log_message('error', 'Monthly refresh step failed: ' . $error->getMessage());
            $message = $error instanceof InvalidArgumentException ? $error->getMessage() : 'This month could not be updated. Its previous valid report has been kept. Check server logs and retry.';
            $this->itemError($id, $month, $token, $message);
        }
    }
}
