<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Shared publication path for manual generation and the CLI refresh worker. */
class Monthly_Sales_V2_Generation_Model extends CI_Model
{
    private const RUNS = 'hggg_report_v2_generation_runs';
    private const MONTHS = 'hggg_report_v2_monthly_results';

    public function validMonth($month)
    {
        if (!is_string($month) || !preg_match('/^(19|20)\d\d-(0[1-9]|1[0-2])$/D', $month)) {
            throw new InvalidArgumentException('Select a valid reporting month.');
        }
        return $month;
    }

    private function monthDate($month)
    {
        return new DateTimeImmutable($month . '-01', new DateTimeZone('Asia/Kuala_Lumpur'));
    }

    private function query($sql, array $bindings = array())
    {
        $result = $this->db->query($sql, $bindings);
        if ($result === false) { throw new RuntimeException('Report database operation failed.'); }
        return $result;
    }

    public function current($month)
    {
        return $this->query('SELECT m.needs_rebuild, r.source_hashes, r.revision FROM ' . self::MONTHS . ' m
            JOIN ' . self::RUNS . ' r ON r.id = m.active_run_id WHERE m.report_month = ?', array($month))->row();
    }

    public function snapshot($month)
    {
        $start = $this->monthDate($this->validMonth($month));
        $this->load->model('Monthly_Sales_V2_Source_Model');
        return $this->Monthly_Sales_V2_Source_Model->snapshot($start->format('Y-m-d'), $start->modify('+1 month')->format('Y-m-d'));
    }

    public function hashes(array $snapshot)
    {
        $hashes = array();
        foreach ($snapshot as $source => $rows) { $hashes[$source] = hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)); }
        // Changing a calculation or its source mapping must invalidate old snapshots too.
        $files = array('models/Monthly_Sales_V2_Source_Model.php', 'models/Monthly_Sales_V2_Generation_Model.php',
            'helpers/booking_team_group_helper.php', 'third_party/monthly_sales_v2/database_report.py',
            'third_party/monthly_sales_v2/calculate_v7.py');
        $versions = array();
        foreach ($files as $file) { $versions[$file] = hash_file('sha256', APPPATH . $file); }
        $hashes['_calculation'] = hash('sha256', json_encode($versions, JSON_THROW_ON_ERROR));
        return $hashes;
    }

    public function needsRefresh($month)
    {
        $hashes = json_encode($this->hashes($this->snapshot($month)), JSON_THROW_ON_ERROR);
        $current = $this->current($month);
        return !$current || $current->needs_rebuild || $current->source_hashes !== $hashes;
    }

    public function generate($month, $adminId, $automatic = false, $guard = null, $force = false)
    {
        $month = $this->validMonth($month);
        $today = new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur'));
        if ($month > $today->format('Y-m')) {
            throw new InvalidArgumentException('Select a current or past month.');
        }
        require_once APPPATH . 'libraries/MonthlySalesV2Engine.php';
        $engine = new MonthlySalesV2Engine();
        // Serialize by company database because revisions can invalidate subsequent months.
        $lock = 'hggg-monthly-sales-v2-' . sha1($this->db->database);
        if (!(int) $this->query('SELECT GET_LOCK(?, 0) AS acquired', array($lock))->row()->acquired) {
            throw new InvalidArgumentException('Another monthly calculation is running. Try again when it finishes.');
        }
        $runId = null;
        try {
            if (!$automatic) {
                $this->load->model('Monthly_Sales_V2_Refresh_Model');
                if ($this->Monthly_Sales_V2_Refresh_Model->available() && $this->Monthly_Sales_V2_Refresh_Model->active()) {
                    throw new InvalidArgumentException('Automatic refresh is running. Open its progress before generating another month.');
                }
            }
            $this->query('UPDATE ' . self::RUNS . ' SET status = "failed", finished_at = UTC_TIMESTAMP() WHERE status = "processing"');
            @set_time_limit(PHP_SAPI === 'cli' ? 0 : 200);
            $this->load->model('Monthly_Sales_V2_Tracking_Model');
            $tracking = $this->Monthly_Sales_V2_Tracking_Model;
            $trackedVersion = $tracking->available() ? $tracking->captureVersion($month) : 0;
            $snapshot = $this->snapshot($month);
            $hashes = $this->hashes($snapshot);
            $encodedHashes = json_encode($hashes, JSON_THROW_ON_ERROR);
            $current = $this->current($month);
            if ($automatic && !$force && $current && !$current->needs_rebuild && $current->source_hashes === $encodedHashes) {
                $this->db->trans_begin();
                try {
                    if ($guard) { $guard(); }
                    $tracking->publishVersion($month, $trackedVersion);
                    if (!$this->db->trans_commit()) { throw new RuntimeException('Could not publish report version.'); }
                } catch (Throwable $error) { $this->db->trans_rollback(); throw $error; }
                return array('status' => 'unchanged', 'revision' => (int) $current->revision);
            }
            $last = $this->query('SELECT MAX(revision) AS value FROM ' . self::RUNS . ' WHERE report_month = ?', array($month))->row();
            $revision = (int) $last->value + 1;
            $priorHashes = $current ? $current->source_hashes : null;
            $this->query(
                'INSERT INTO ' . self::RUNS . ' (report_month, revision, requested_by, requested_at, status, source_hashes)
                 VALUES (?, ?, ?, UTC_TIMESTAMP(), "processing", ?)',
                array($month, $revision, $adminId, $encodedHashes)
            );
            $runId = $this->db->insert_id();
            $engine->write('database.json', json_encode($snapshot, JSON_THROW_ON_ERROR));
            unset($snapshot);
            $arguments = array('--month', $month, '--database', $engine->path('database.json'),
                '--out', $engine->path('report.json'), '--error-out', $engine->path('validation_error.json'));
            $exit = $engine->run('database_report.py', $arguments, 180);
            if ($exit === 2 && is_file($engine->path('validation_error.json'))) {
                $validation = json_decode($engine->read('validation_error.json'), true);
                if (is_string($validation['error'] ?? null)) {
                    throw new InvalidArgumentException($validation['error']);
                }
            }
            if ($exit !== 0) {
                throw new RuntimeException('The V2 calculator could not validate the database records.');
            }
            $result = json_decode($engine->read('report.json'), true, 512, JSON_THROW_ON_ERROR);
            $issues = array_map(static function ($issue) {
                return array_intersect_key($issue, array_flip(array('code', 'severity', 'message',
                    'booking_number', 'excluded_record', 'event_date', 'count', 'affected_booking_numbers', 'affected_payment_ids')));
            }, $result['quality']['issues'] ?? array());
            $result['quality']['issues'] = $issues;
            $status = $result['report_status'] ?? '';
            if ($exit !== 0 || !in_array($status, array('ready', 'ready_with_warnings'), true)) {
                throw new RuntimeException('The calculator did not produce a usable result.');
            }

            $state = null;
            $this->db->trans_begin();
            try {
                if ($guard) { $guard(); }
                $this->finishRun($runId, $status, $issues, json_encode($result, JSON_THROW_ON_ERROR), $state);
                $this->query(
                    'INSERT INTO ' . self::MONTHS . ' (report_month, active_run_id, updated_at) VALUES (?, ?, UTC_TIMESTAMP())
                     ON DUPLICATE KEY UPDATE active_run_id = VALUES(active_run_id), needs_rebuild = 0, updated_at = UTC_TIMESTAMP()',
                    array($month, $runId)
                );
                $tracking->publishVersion($month, $trackedVersion);
                if (!$tracking->available() && !$automatic && $priorHashes !== null && $priorHashes !== $encodedHashes) {
                    $this->query('UPDATE ' . self::MONTHS . ' SET needs_rebuild = 1, updated_at = UTC_TIMESTAMP() WHERE report_month > ?', array($month));
                }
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

}
