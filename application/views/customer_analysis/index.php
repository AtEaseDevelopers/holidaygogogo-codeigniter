<?php
/**
 * Customer Profile — per-customer page reached from the listing Action menu.
 * Shows the available chat sources (GHL + uploaded WhatsApp), an "AI Analysis"
 * button for profile editors, the latest report, and only preferences and
 * expectations from prior successful reports.
 *
 * Renders a customer character profile from customer_analysis_parse_ai_response():
 *   summary (characteristics / mood / communication style) · temperature (hot/warm/cold).
 */
$total_msgs  = (int) $ghl_count + (int) $upload_count;
$can_analyse = $total_msgs > 0;
// The approach message is shown only when the profile is opened from the
// Hot/Cold Customers page (which passes show_approach=1); the normal listing entry
// shows just the character profile.
$show_approach = ! empty($show_approach);

$preference_history = array();
foreach (array_slice($analyses, 1) as $past) {
    if ($past->status !== 'done') { continue; }
    $past_profile = isset($past->profile) && is_array($past->profile) ? $past->profile : array();
    $preferences = isset($past_profile['preferences']) && is_array($past_profile['preferences']) ? $past_profile['preferences'] : array();
    $expectations = isset($past_profile['expectations']) && is_array($past_profile['expectations']) ? $past_profile['expectations'] : array();
    if (empty($preferences) && empty($expectations)) { continue; }
    $preference_history[] = array('date'=>$past->created_at, 'preferences'=>$preferences, 'expectations'=>$expectations);
}

/** A short, literal preview for legacy evidence; full text stays available below. */
if (!function_exists('ca_travel_preview')) {
function ca_travel_preview($text, $limit = 135)
{
    $text = preg_replace('/\s+/u', ' ', trim((string) $text));
    if (!preg_match('/^(.{' . (int) $limit . '})(.+)$/us', $text, $parts)) { return $text; }
    $preview = preg_replace('/\s+\S*$/u', '', $parts[1]);
    return rtrim($preview) . '…';
}
}

/** Render one saved analysis row (object from Customer_Analysis_Model). */
if ( ! function_exists('ca_render_analysis')) {
function ca_render_analysis($a, $expanded, $show_approach, $can_edit_profile, $has_preference_history = false)
{
    $si = is_array($a->sales_intel) ? $a->sales_intel : array();
    $profile = isset($a->profile) && is_array($a->profile) ? $a->profile : array();
    $chip = function ($label, $items, $tone = 'primary') {
        if (empty($items)) { return ''; }
        $out = '<div class="mb-3"><div class="font-weight-bold text-dark-75 mb-2" style="font-size:12px;">' . htmlspecialchars($label) . '</div><div>';
        foreach ($items as $it) {
            $out .= '<span class="label label-light-' . $tone . ' label-inline font-weight-bold mr-2 mb-2" style="font-size:12px;">' . htmlspecialchars($it) . '</span>';
        }
        return $out . '</div></div>';
    };
    $ca_traits = array(
        'character'            => array('Personality', 'user-circle', 'blue'),
        'mood'                 => array('Mood', 'smile', 'rose'),
        'behavior'             => array('Buying style', 'comments', 'purple'),
        'reply_pattern'        => array('Replies', 'reply', 'teal'),
        'response_expectation' => array('Service needs', 'clock', 'amber'),
        'language'             => array('Language', 'language', 'blue'),
        'journey'              => array('Trip journey', 'route', 'purple'),
        'family_needs'         => array('Travel needs', 'users', 'teal'),
        'source'               => array('Lead source', 'bullhorn', 'amber'),
    );
    ?>
    <div class="card card-custom mb-5">
        <div class="card-header py-3">
            <div class="card-title">
                <h3 class="card-label">
                    <?php echo $expanded ? 'Latest Analysis' : 'Analysis'; ?>
                    <?php $temp = strtolower(trim((string) $a->temperature));
                    if ($temp === 'hot') { ?>
                        <span class="label label-danger label-inline font-weight-bolder ml-2" data-toggle="tooltip" title="<?php echo htmlspecialchars($a->temperature_reason ?: ''); ?>"><i class="la la-fire mr-1"></i>HOT</span>
                    <?php } elseif ($temp === 'warm') { ?>
                        <span class="label label-warning label-inline font-weight-bolder ml-2" data-toggle="tooltip" title="<?php echo htmlspecialchars($a->temperature_reason ?: ''); ?>">WARM</span>
                    <?php } elseif ($temp === 'cold') { ?>
                        <span class="label label-info label-inline font-weight-bolder ml-2" data-toggle="tooltip" title="<?php echo htmlspecialchars($a->temperature_reason ?: ''); ?>"><i class="la la-snowflake mr-1"></i>COLD</span>
                    <?php } elseif ($temp === 'completed') { ?>
                        <span class="label label-success label-inline font-weight-bolder ml-2" data-toggle="tooltip" title="<?php echo htmlspecialchars($a->temperature_reason ?: '', ENT_QUOTES); ?>">COMPLETED</span>
                    <?php } ?>
                    <span class="text-muted font-weight-normal ml-2" style="font-size:12px;">
                        <?php echo date('d M Y, H:i', strtotime($a->created_at)); ?>
                    </span>
                </h3>
            </div>
            <?php if ($can_edit_profile) { ?>
                <div class="card-toolbar">
                    <button type="button" class="btn btn-icon btn-light-danger btn-sm js-ca-delete" data-id="<?php echo (int) $a->id; ?>" data-toggle="tooltip" title="Delete this analysis">
                        <i class="la la-trash"></i>
                    </button>
                </div>
            <?php } ?>
        </div>
        <div class="card-body">
            <?php if ($a->status === 'error') { ?>
                <div class="alert alert-custom alert-light-danger fade show" role="alert">
                    <div class="alert-icon"><i class="la la-warning"></i></div>
                    <div class="alert-text"><strong>Analysis failed:</strong> <?php echo htmlspecialchars($a->error_message ?: 'Unknown error'); ?></div>
                </div>
            <?php } else { ?>
                <?php if (!empty($a->booking_completion)) { ?>
                    <div class="mb-4">
                        <strong><?php echo $a->temperature === 'completed' ? 'Confirmed booking and payment completed' : 'Current enquiry / payment assessment'; ?></strong>
                        <div><?php echo htmlspecialchars($a->booking_completion['evidence']); ?></div>
                    </div>
                <?php } ?>
                <?php if (!empty($a->travel_assessment)) {
                    $ta = $a->travel_assessment;
                    $unknown = array();
                    foreach (customer_analysis_travel_criteria() as $key => $label) {
                        if (isset($ta['criteria'][$key]['status']) && $ta['criteria'][$key]['status'] === 'unknown') { $unknown[] = $label; }
                    }
                ?>
                    <section class="ca-travel mb-5" aria-label="T.R.A.V.E.L qualification">
                        <div class="ca-travel-heading">
                            <div class="ca-travel-score"><strong><?php echo (int) $ta['met_count']; ?><small>/6</small></strong><div><h4>T.R.A.V.E.L</h4><span>criteria met · Hot requires 3</span></div></div>
                            <?php if (!empty($ta['analysis_date'])) { ?><span class="ca-travel-date">Assessed <?php echo date('d M Y', strtotime($ta['analysis_date'])); ?></span><?php } ?>
                        </div>
                        <?php if (!empty($unknown)) { ?><div class="ca-travel-focus"><strong>Needs confirmation</strong><span><?php echo htmlspecialchars(implode(' · ', $unknown)); ?></span></div><?php } ?>
                        <div class="ca-travel-grid">
                            <?php foreach (customer_analysis_travel_criteria() as $key => $label) {
                                $criterion = isset($ta['criteria'][$key]) && is_array($ta['criteria'][$key]) ? $ta['criteria'][$key] : array();
                                $status = isset($criterion['status']) && in_array($criterion['status'], array('met', 'not_met'), true) ? $criterion['status'] : 'unknown';
                                $status_label = $status === 'met' ? 'Met' : ($status === 'not_met' ? 'Not met' : 'Unknown');
                                $status_icon = $status === 'met' ? 'check-circle' : ($status === 'not_met' ? 'times-circle' : 'question-circle');
                                $evidence = isset($criterion['evidence']) ? (string) $criterion['evidence'] : 'No supporting evidence available.';
                                $short = !empty($criterion['summary']) && is_string($criterion['summary']) ? $criterion['summary'] : $evidence;
                            ?>
                                <div class="ca-travel-card ca-travel-<?php echo $status; ?>">
                                    <div class="ca-travel-card-heading"><span class="ca-travel-letter"><?php echo $key; ?></span><strong><?php echo htmlspecialchars($label); ?></strong><span class="ca-travel-status" data-toggle="tooltip" title="<?php echo $status_label; ?>" role="img" aria-label="<?php echo $status_label; ?>"><i class="la la-<?php echo $status_icon; ?>" aria-hidden="true"></i></span></div>
                                    <p class="ca-travel-main"><?php echo htmlspecialchars(ca_travel_preview($short)); ?></p>
                                </div>
                            <?php } ?>
                        </div>
                        <?php if (!empty($ta['purchase_intent'])) {
                            $intent = $ta['purchase_intent'];
                            $intent_summary = !empty($intent['summary']) && is_string($intent['summary']) ? $intent['summary'] : $intent['evidence'];
                        ?>
                            <div class="ca-travel-intent"><div class="ca-travel-intent-heading"><strong>Purchase intent</strong><span class="label label-light-primary label-inline font-weight-bold"><?php echo htmlspecialchars(ucfirst($intent['level'])); ?></span></div>
                                <p class="ca-travel-main"><?php echo htmlspecialchars(ca_travel_preview($intent_summary, 160)); ?></p>
                            </div>
                        <?php } ?>
                    </section>
                <?php } else { ?>
                    <div class="text-muted mb-4">Run AI Analysis to assess T.R.A.V.E.L criteria.</div>
                <?php } ?>
                <?php if (trim((string) $a->summary) !== '') { ?>
                    <div class="ca-character-overview mb-4">
                        <span class="ca-character-overview-icon"><i class="la la-user-circle" aria-hidden="true"></i></span>
                        <div><h4>Customer at a glance</h4><p><?php echo nl2br(htmlspecialchars($a->summary)); ?></p></div>
                    </div>
                <?php } ?>

                <?php
                $has_traits = false;
                foreach ($ca_traits as $key => $trait) { if (!empty($profile[$key])) { $has_traits = true; break; } }
                if ($has_traits) { ?>
                    <div class="ca-character-grid mb-4">
                        <?php foreach ($ca_traits as $key => $trait) {
                            $val = isset($profile[$key]) ? trim((string) $profile[$key]) : '';
                            if ($val === '') { continue; }
                            // Older profiles retain all details; show their first sentence as the main point.
                            $sentences = preg_split('/(?<=[.!?])\s+(?=[A-Z])/u', $val, 2);
                            $main_point = ca_travel_preview($sentences[0], 160);
                            $has_more = $main_point !== $val;
                        ?>
                            <?php if ($has_more) { ?><details open class="ca-character-card ca-character-<?php echo $trait[2]; ?>"><summary><?php }
                            else { ?><div class="ca-character-card ca-character-<?php echo $trait[2]; ?>"><div class="ca-character-static"><?php } ?>
                                <div class="ca-character-heading">
                                    <span class="ca-character-icon"><i class="la la-<?php echo $trait[1]; ?>" aria-hidden="true"></i></span>
                                    <span><?php echo htmlspecialchars($trait[0]); ?></span>
                                    <?php if ($has_more) { ?><i class="la la-angle-down ca-character-chevron" aria-hidden="true"></i><?php } ?>
                                </div>
                                <div class="ca-character-main"><?php echo htmlspecialchars($main_point); ?></div>
                            <?php if ($has_more) { ?></summary><div class="ca-character-full"><?php echo nl2br(htmlspecialchars($val)); ?></div></details><?php }
                            else { ?></div></div><?php } ?>
                        <?php } ?>
                    </div>
                <?php }

                $has_lists = ! empty($profile['preferences']) || ! empty($profile['expectations']) || ! empty($profile['complaints']) || $has_preference_history;
                if ($has_lists) { ?>
                    <div class="separator separator-dashed my-4"></div>
                    <?php
                    echo $chip('Preferences', isset($profile['preferences']) ? $profile['preferences'] : array(), 'primary');
                    echo $chip('Expectations', isset($profile['expectations']) ? $profile['expectations'] : array(), 'info');
                    if ($has_preference_history) {
                        if (empty($profile['expectations'])) { ?><div class="font-weight-bold text-dark-75 mb-2" style="font-size:12px;">Expectations</div><?php }
                        ?>
                        <button type="button" class="btn btn-link p-0 mb-3 font-weight-bold" style="font-size:12px; white-space:normal; text-align:left;" data-toggle="modal" data-target="#caPreferenceHistoryModal">
                            <i class="la la-history mr-1" aria-hidden="true"></i>View Preferences &amp; Expectations history
                        </button>
                        <?php
                    }
                    echo $chip('Complaints', isset($profile['complaints']) ? $profile['complaints'] : array(), 'danger');
                }

                $justification = isset($profile['justification']) ? trim((string) $profile['justification']) : '';
                if ($justification !== '') { ?>
                    <div class="separator separator-dashed my-4"></div>
                    <div class="text-muted" style="font-size:12px; line-height:1.6;">
                        <span class="font-weight-bolder"><i class="la la-quote-left mr-1"></i>Justification:</span>
                        <?php echo nl2br(htmlspecialchars($justification)); ?>
                    </div>
                <?php } ?>

                <?php // Sales Intelligence section disabled for now — flip to true to re-enable.
                $show_sales_intel = false;
                if ($show_sales_intel) { ?>
                <div class="separator separator-dashed my-4"></div>
                <div class="font-weight-bolder text-dark mb-3">Sales Intelligence</div>
                <div class="row mb-2">
                    <div class="col-md-4 mb-3">
                        <div class="text-muted font-weight-bold" style="font-size:11px;">Stage</div>
                        <div class="font-weight-bolder text-primary" style="font-size:14px;"><?php echo htmlspecialchars($si['stage'] !== '' ? $si['stage'] : '—'); ?></div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="text-muted font-weight-bold" style="font-size:11px;">Sentiment</div>
                        <div class="font-weight-bolder" style="font-size:14px;"><?php echo htmlspecialchars($si['sentiment'] !== '' ? $si['sentiment'] : '—'); ?></div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="text-muted font-weight-bold" style="font-size:11px;">Language</div>
                        <div class="font-weight-bolder" style="font-size:14px;"><?php echo htmlspecialchars($si['language'] !== '' ? $si['language'] : '—'); ?></div>
                    </div>
                </div>
                <?php
                echo $chip('Interested Destinations', $si['interested_destinations']);
                echo $chip('Travel Dates', $si['interested_dates']);
                echo $chip('Budget Signals', $si['budget_signals']);
                echo $chip('Objections / Concerns', $si['objections']);
                } ?>

                <?php // Approach message: Hot/Cold-entry only (sales follow-up flow).
                if ($show_approach) { ?>
                <?php
                $rec       = isset($a->recommendation) && is_array($a->recommendation) ? $a->recommendation : array();
                $intro     = isset($rec['intro']) ? trim((string) $rec['intro']) : '';
                $has_structured_message = $intro !== '' || !empty($rec['options']) || !empty($rec['decision_guide']) || !empty($rec['follow_up']);
                // Keep the short approach message. Detailed comparisons and selection
                // guidance are omitted from both the page and its copyable message.
                $approach  = $has_structured_message ? $intro : (isset($a->approach_suggestion) ? trim((string) $a->approach_suggestion) : '');
                // Saved messages also get a greeting without needing a new analysis.
                if ($approach !== '' && !preg_match('/^(?:hi|hello|hey|dear|good\s+(?:morning|afternoon|evening|day)|salam|assalamualaikum|selamat\s+(?:pagi|petang|malam))\b/iu', $approach)) {
                    $approach = 'Hi! ' . $approach;
                }
                $tc_notes  = isset($rec['tc_notes']) && is_array($rec['tc_notes']) ? $rec['tc_notes'] : array();
                if ($approach !== '') { ?>
                    <div class="separator separator-dashed my-4"></div>
                    <div class="js-ca-approach">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="font-weight-bolder text-dark"><i class="la la-comments-o mr-1 text-primary"></i>How to Approach This Customer</span>
                            <button type="button" class="btn btn-sm btn-light-primary font-weight-bold js-ca-copy-approach" data-toggle="tooltip" title="Copy the ready-to-send message">
                                <i class="la la-copy"></i> Copy message
                            </button>
                        </div>
                        <textarea class="js-ca-approach-text" readonly style="position:absolute; left:-9999px; top:0; opacity:0;"><?php echo htmlspecialchars($approach); ?></textarea>
                        <div class="text-dark-75" style="font-size:13px; line-height:1.7; white-space:pre-wrap;"><?php echo htmlspecialchars($approach); ?></div>
                    </div>
                <?php } ?>
                <?php if (!empty($tc_notes)) { ?>
                    <div class="d-flex align-items-start border rounded p-4 mt-3 mb-0 text-dark-75">
                        <div class="mr-3 text-muted"><i class="la la-info-circle icon-lg" aria-hidden="true"></i></div>
                        <div style="font-size:12px; line-height:1.6;">
                            <span class="font-weight-bolder text-dark">Notes for you (do not send to the customer):</span>
                            <ul class="mb-0 mt-1 pl-4">
                                <?php foreach ($tc_notes as $note) {
                                    $note = (string) $note;
                                    $is_closing_hint = strpos($note, 'Close:') === 0;
                                ?><li><?php if ($is_closing_hint) { ?><strong>Close:</strong> <?php echo htmlspecialchars(trim(substr($note, 6))); ?><?php } else { echo htmlspecialchars($note); } ?></li><?php } ?>
                            </ul>
                        </div>
                    </div>
                <?php } ?>

                <?php } // end show_approach ?>
            <?php } ?>
        </div>
    </div>
    <?php
}
}
?>

<style>
.ca-character-overview { display:flex; align-items:flex-start; gap:14px; padding:18px 20px; border:1px solid #dce9f9; border-radius:10px; background:#f1f7ff; }
.ca-character-overview-icon { display:inline-flex; align-items:center; justify-content:center; flex-shrink:0; width:20px; height:20px; color:#4a88c8; }
.ca-character-overview-icon i { font-size:20px; line-height:1; color:inherit; }
.ca-character-overview h4 { font-size:13px; line-height:20px; color:#38618d; font-weight:600; margin:0 0 7px; }
.ca-character-overview p { font-size:13px; line-height:1.7; color:#405673; font-weight:500; margin:0; overflow-wrap:anywhere; }
.ca-character-grid { display:grid; grid-template-columns:minmax(0,1fr); gap:14px; align-items:start; }
.ca-character-card { border:1px solid #e5eaf2; border-radius:10px; background:#fff; min-width:0; overflow:hidden; }
.ca-character-card > summary, .ca-character-static { padding:16px; list-style:none; }
.ca-character-card > summary { cursor:pointer; }
.ca-character-card > summary::-webkit-details-marker { display:none; }
.ca-character-card > summary:focus-visible { outline:2px solid #3699ff; outline-offset:-3px; border-radius:10px; }
.ca-character-heading { display:flex; gap:10px; align-items:center; color:#778298; font-size:13px; font-weight:600; margin-bottom:12px; }
.ca-character-icon { display:inline-flex; align-items:center; justify-content:center; width:26px; height:26px; border-radius:7px; flex-shrink:0; }
.ca-character-icon i { font-size:17px; color:inherit; }
.ca-character-blue .ca-character-icon { background:#e6f1ff; color:#397fbd; }
.ca-character-rose .ca-character-icon { background:#ffebf0; color:#ce6585; }
.ca-character-purple .ca-character-icon { background:#efe9ff; color:#8864c1; }
.ca-character-teal .ca-character-icon { background:#e1f6ef; color:#248d76; }
.ca-character-amber .ca-character-icon { background:#fff3db; color:#a77b27; }
.ca-character-main { font-size:13px; color:#35455f; font-weight:600; line-height:1.7; overflow-wrap:anywhere; }
.ca-character-chevron { margin-left:auto; color:#8c9ab0; font-size:12px; }
.ca-character-card[open] { border-color:#b7cde7; }
.ca-character-card[open] .ca-character-main { display:none; }
.ca-character-card[open] .ca-character-heading { margin-bottom:0; }
.ca-character-card[open] .ca-character-chevron { transform:rotate(180deg); }
.ca-character-full { padding:0 16px 16px; color:#54637b; font-size:12px; line-height:1.7; overflow-wrap:anywhere; }
@media(max-width:600px) { .ca-character-overview { padding:16px; } }
.ca-travel { border:1px solid #e5eaf2; border-radius:10px; padding:22px; background:#fbfcfe; }
.ca-travel-heading { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:18px; }
.ca-travel-score { display:flex; align-items:center; gap:14px; }
.ca-travel-score > strong { color:#26334d; font-size:32px; line-height:1.2; }
.ca-travel-score small { color:#8792a5; font-size:17px; font-weight:400; }
.ca-travel-score h4 { margin:0 0 3px; font-size:15px; font-weight:600; color:#34425c; }
.ca-travel-score span, .ca-travel-date { font-size:11px; color:#748198; }
.ca-travel-focus { display:flex; flex-wrap:wrap; gap:5px 14px; background:#fff5df; border-radius:7px; padding:11px 14px; margin-bottom:16px; color:#80601d; font-size:12px; line-height:1.6; }
.ca-travel-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; align-items:start; }
.ca-travel-card { border:1px solid #e5eaf2; border-top:3px solid #a7afbe; border-radius:8px; padding:16px; background:#fff; min-width:0; }
.ca-travel-met { border-top-color:#25a88a; }
.ca-travel-not_met { border-top-color:#ed6477; }
.ca-travel-card-heading { display:flex; align-items:center; gap:9px; margin-bottom:12px; }
.ca-travel-card-heading > strong { color:#3c4960; font-size:12px; }
.ca-travel-letter { display:inline-flex; align-items:center; justify-content:center; border-radius:7px; width:30px; height:30px; flex-shrink:0; background:#edf0f5; color:#6b778e; font-size:14px; font-weight:700; }
.ca-travel-met .ca-travel-letter { background:#dff6ee; color:#17846b; }
.ca-travel-not_met .ca-travel-letter { background:#ffe7eb; color:#c94559; }
.ca-travel-status { margin-left:auto; color:#758196; font-size:10px; white-space:nowrap; }
.ca-travel-status i { font-size:19px; color:inherit; vertical-align:middle; }
.ca-travel-met .ca-travel-status { color:#17846b; }
.ca-travel-not_met .ca-travel-status { color:#c94559; }
.ca-travel-main { font-size:12px; line-height:1.7; color:#4c5b73; overflow-wrap:anywhere; margin:0 0 10px; }
.ca-travel-intent { border-top:1px solid #e5eaf2; padding-top:16px; margin-top:18px; }
.ca-travel-intent-heading { display:flex; gap:12px; align-items:center; flex-wrap:wrap; color:#34425c; font-size:12px; margin-bottom:8px; }
@media(max-width:1100px) { .ca-travel-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media(max-width:600px) { .ca-travel { padding:16px; } .ca-travel-grid { grid-template-columns:minmax(0,1fr); } }
</style>

<div class="d-flex flex-column-fluid">
    <div class="container-fluid">

        <!-- Header / source summary -->
        <div class="card card-custom mb-5">
            <div class="card-header flex-wrap py-3" style="background-color:#D7E2F2;">
                <div class="card-title">
                    <h3 class="card-label" style="color:#6082B6;">
                        <i class="la la-user-circle" style="color:#6082B6;"></i>
                        <strong>Customer Profile</strong>
                        <?php if (trim((string) $guest_name) !== '') { ?>
                            <span class="text-dark-50 font-weight-normal ml-2">&mdash; <?php echo htmlspecialchars($guest_name); ?></span>
                        <?php } ?>
                    </h3>
                </div>
                <div class="card-toolbar">
                    <button type="button" class="btn btn-light-primary font-weight-bold mr-3" onclick="history.back();">
                        <i class="la la-arrow-left"></i> Back
                    </button>
                    <?php if ($can_edit_profile) { ?>
                        <button type="button" id="ca_run" class="btn btn-primary font-weight-bold" <?php echo $can_analyse ? '' : 'disabled'; ?>>
                            <i class="la la-robot"></i> AI Analysis
                        </button>
                    <?php } ?>
                </div>
            </div>
            <div class="card-body py-4">
                <span class="text-muted font-weight-bold mr-2">Chat sources for this customer:</span>
                <span class="label label-light-success label-inline font-weight-bold mr-2" style="font-size:12px;">GHL messages: <?php echo (int) $ghl_count; ?></span>
                <span class="label label-light-info label-inline font-weight-bold mr-2" style="font-size:12px;">Uploaded chat: <?php echo (int) $upload_count; ?></span>
                <?php if ($can_edit_profile && ! $can_analyse) { ?>
                    <div class="text-danger font-weight-bold mt-3" style="font-size:12px;">
                        <i class="la la-info-circle"></i> No chat messages found for this customer. Add a GHL conversation or upload a WhatsApp export (Action &raquo; Chat History) before analysing.
                    </div>
                <?php } elseif ($can_edit_profile) { ?>
                    <div class="text-muted mt-2" style="font-size:11px;">
                        <?php if (empty($has_prior)) { ?>
                            <strong>AI Analysis</strong> reads the full chat and assesses the six T.R.A.V.E.L criteria.
                        <?php } else { ?>
                            Last analysed <?php echo date('d M Y, H:i', strtotime($last_analysed_at)); ?>.
                            <strong>AI Analysis</strong> reassesses the full chat using today's date and latest requirements, even without new messages.
                        <?php } ?>
                        <span class="ml-1">Full transcript: <?php echo number_format($transcript_chars); ?> characters.</span>
                        <?php if ($transcript_chars > $warn_chars) { ?>
                            <span class="text-danger font-weight-bold"><i class="la la-exclamation-triangle"></i> A full run may exceed the AI limit — you'll be warned before it runs.</span>
                        <?php } ?>
                    </div>
                <?php } ?>
                <div id="ca_status" class="mt-3" style="display:none;"></div>
            </div>
        </div>

        <?php if (empty($analyses)) { ?>
            <div class="card card-custom mb-5">
                <div class="card-body text-center text-muted py-10">
                    <i class="la la-comments" style="font-size:42px; opacity:.4;"></i>
                    <div class="mt-3 font-weight-bold">No analysis yet</div>
                    <?php if ($can_edit_profile) { ?>
                        <div style="font-size:12px;">Click <strong>AI Analysis</strong> to generate the first report for this customer.</div>
                    <?php } ?>
                </div>
            </div>
        <?php } else { ?>
            <?php ca_render_analysis($analyses[0], true, $show_approach, $can_edit_profile, !empty($preference_history)); ?>

        <?php } ?>

    </div>
</div>

<?php if (!empty($preference_history)) { ?>
<div class="modal fade" id="caPreferenceHistoryModal" tabindex="-1" role="dialog" aria-labelledby="caPreferenceHistoryTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="caPreferenceHistoryTitle">Preferences &amp; Expectations History</h5>
                <button type="button" class="btn btn-icon btn-light btn-sm" data-dismiss="modal" aria-label="Close"><i class="la la-times" aria-hidden="true"></i></button>
            </div>
            <div class="modal-body">
                <p class="text-muted" style="font-size:12px;"><?php echo count($preference_history); ?> past <?php echo count($preference_history) === 1 ? 'analysis' : 'analyses'; ?></p>
                        <div class="table-responsive">
                            <table class="table table-head-custom mb-0">
                                <thead><tr><th style="min-width:150px;">Analysed</th><th style="min-width:220px;">Preferences</th><th style="min-width:220px;">Expectations</th></tr></thead>
                                <tbody>
                                    <?php foreach ($preference_history as $entry) { ?>
                                        <tr>
                                            <td class="text-muted" style="font-size:12px; white-space:nowrap;"><?php echo date('d M Y, H:i', strtotime($entry['date'])); ?></td>
                                            <?php foreach (array('preferences', 'expectations') as $field) { ?>
                                                <td class="text-dark-75" style="font-size:12px; line-height:1.6;">
                                                    <?php if (!empty($entry[$field])) { ?>
                                                        <?php foreach ($entry[$field] as $item) { ?>
                                                            <span class="label label-light-<?php echo $field === 'preferences' ? 'primary' : 'info'; ?> label-inline font-weight-bold mr-2 mb-2" style="font-size:12px; height:auto; white-space:normal; line-height:1.6; padding:4px 10px; overflow-wrap:anywhere;"><?php echo htmlspecialchars((string) $item, ENT_QUOTES); ?></span>
                                                        <?php } ?>
                                                    <?php } else { ?><span class="text-muted">—</span><?php } ?>
                                                </td>
                                            <?php } ?>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>

            </div>
        </div>
    </div>
</div>
<?php } ?>

<script>
(function () {
    var RUN_URL    = '<?php echo base_url('Customer_Analysis/Analyze'); ?>';
    var DELETE_URL = '<?php echo base_url('Customer_Analysis/Delete'); ?>';
    var PARAMS = {
        dedup_key:   <?php echo json_encode($dedup_key); ?>,
        phone:       <?php echo json_encode($phone); ?>,
        name:        <?php echo json_encode($guest_name); ?>,
        source_type: <?php echo json_encode(isset($source_type) ? $source_type : ''); ?>
    };
    var TRANSCRIPT_CHARS = <?php echo (int) $transcript_chars; ?>;
    var WARN_CHARS       = <?php echo (int) $warn_chars; ?>;
    var RUN_MODE         = <?php echo json_encode(isset($run_mode) ? $run_mode : 'full'); ?>;

    var $status = $('#ca_status');
    function setStatus(html, cls) {
        $status.attr('class', 'mt-3 alert alert-custom alert-light-' + (cls || 'primary') + ' fade show')
               .html('<div class="alert-text">' + html + '</div>').show();
    }

    // Warn only when a FULL run will actually happen (a full run sends the whole
    // transcript); an incremental update only sends the small delta.
    function confirmIfLong() {
        if (TRANSCRIPT_CHARS <= WARN_CHARS) { return true; }
        return window.confirm('This conversation is very long — about '
            + TRANSCRIPT_CHARS.toLocaleString() + ' characters.\n\n'
            + 'It may exceed the AI\'s limit and fail, or be slow and more costly.\n\n'
            + 'Proceed with the full analysis anyway?');
    }

    function run($btn) {
        // A full run happens on the first-ever run or when the chat changed in a
        // way that needs a full re-read; otherwise it's an incremental update.
        var isFull = RUN_MODE === 'full';
        if (isFull && !confirmIfLong()) { return; }

        var buttons = $('#ca_run');
        var orig = $btn.html();
        buttons.prop('disabled', true);
        $btn.html('<i class="la la-spinner la-spin"></i> Analysing…');
        setStatus(isFull
            ? 'Re-reading the full conversation and running AI analysis…'
            : 'Updating the profile from the latest messages…', 'primary');

        $.post(RUN_URL, PARAMS, function (res) {
            if (res && res.success && res.unchanged) {
                setStatus((res.message || 'Already up to date.'), 'success');
                buttons.prop('disabled', false);
                $btn.html(orig);
            } else if (res && res.success) {
                setStatus('Analysis ready. Reloading…', 'success');
                window.location.reload();
            } else {
                setStatus((res && res.message) ? res.message : 'Analysis failed. Please try again.', 'danger');
                buttons.prop('disabled', false);
                $btn.html(orig);
            }
        }, 'json').fail(function () {
            setStatus('The analysis request could not be completed. Please try again.', 'danger');
            buttons.prop('disabled', false);
            $btn.html(orig);
        });
    }

    $('#ca_run').on('click', function () { run($(this)); });

    $(document).on('click', '.js-ca-delete', function () {
        if (!confirm('Delete this analysis? This cannot be undone.')) { return; }
        var id = $(this).attr('data-id');
        $.post(DELETE_URL, { id: id }, function () { window.location.reload(); }, 'json');
    });

    // Copy the ready-to-send approach message to the clipboard.
    $(document).on('click', '.js-ca-copy-approach', function () {
        var $btn = $(this);
        var $src = $btn.closest('.js-ca-approach').find('.js-ca-approach-text');
        var text = $src.is('textarea, input') ? $src.val() : $src.text();
        var done = function () {
            var $icon = $btn.find('i');
            var prev = $icon.attr('class');
            $icon.attr('class', 'la la-check');
            setTimeout(function () { $icon.attr('class', prev); }, 1500);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done, done);
        } else {
            var $t = $('<textarea>').val(text).css({ position: 'fixed', opacity: 0 }).appendTo('body');
            $t[0].select();
            try { document.execCommand('copy'); } catch (e) {}
            $t.remove();
            done();
        }
    });
})();
</script>
