<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Calendar boundaries use the same timezone as stored GHL message timestamps. */
function customer_analysis_batch_window($day = null, $now = null)
{
    $zone = new DateTimeZone('Asia/Kuala_Lumpur');
    $now = $now === null ? new DateTimeImmutable('now', $zone) : $now->setTimezone($zone);
    $today = $now->setTime(0, 0, 0);
    $day = $day === null || $day === '' ? $today->modify('-1 day')->format('Y-m-d') : (string) $day;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day)) { throw new InvalidArgumentException('Use a completed calendar day: YYYY-MM-DD.'); }
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $day, $zone);
    if (!$start || $start->format('Y-m-d') !== $day || $start >= $today) { throw new InvalidArgumentException('Analysis day must be a valid past date.'); }
    $end = $start->modify('+1 day');
    return array('day'=>$day, 'start'=>$start->format('Y-m-d H:i:s'), 'end'=>$end->format('Y-m-d H:i:s'),
        'hot_start'=>$end->modify('-5 days')->format('Y-m-d H:i:s'), 'analysis_date'=>$now->format('Y-m-d'));
}

/** Dates gate activity; undated turns stay in full context but never prove recent activity. */
function customer_analysis_batch_timeline($timeline, $window, $hot)
{
    $zone = new DateTimeZone('Asia/Kuala_Lumpur');
    $start = $hot ? new DateTimeImmutable($window['hot_start'], $zone) : null;
    $end = new DateTimeImmutable($window['end'], $zone);
    $out = array();
    foreach ($timeline as $message) {
        $when = isset($message['when']) ? trim((string) $message['when']) : '';
        if ($when === '') { if (!$hot) { $out[] = $message; } continue; }
        try { $date = new DateTimeImmutable($when, $zone); } catch (Exception $e) {
            if (!$hot) { $out[] = $message; }
            continue;
        }
        if ($date >= $end || ($start !== null && $date < $start)) { continue; }
        $out[] = $message;
    }
    return $out;
}
