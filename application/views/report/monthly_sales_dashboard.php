<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>HolidayGoGoGo | Monthly Sales Report</title>
<meta name="csrf-token" content="<?php echo html_escape($report_token); ?>">
<meta name="report-api" content="<?php echo html_escape($report_api); ?>">
<?php if (isset($print_payload)) { ?>
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'">
<?php } ?>
<style>
/* HGGG UI v4 — responsive live dashboard (same-origin backend API). */
:root {
  --surface-0:#f3f4f6; --surface-1:#ffffff; --surface-2:#f9fafb;
  --border:#e3e5e9; --grid:#edf0f3;
  --text-primary:#17202b; --text-secondary:#526070; --text-muted:#718095;
  --series-1:#2877cb; --series-1-soft:#b7d3f6; --series-2:#e9753f;
  --good:#17784a; --bad:#c13939; --warn:#b26a00;
  --radius:12px; --gap:14px; --shadow:0 1px 3px rgba(24,39,54,.035);
}
* {box-sizing:border-box}
[hidden]{display:none!important}
body {margin:0;background:var(--surface-0);color:var(--text-primary);font:13px/1.5 'Segoe UI',system-ui,-apple-system,Arial,sans-serif}
header {background:var(--surface-1);border-bottom:1px solid var(--border);padding:16px clamp(16px,3vw,36px);display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}
header h1 {font-size:20px;letter-spacing:-.025em;margin:0;font-weight:720}
header p {margin:3px 0 0;color:var(--text-secondary);font-size:12px}
main {width:100%;max-width:1510px;margin:auto;padding:18px clamp(14px,2.2vw,32px) 35px}
section {margin-bottom:24px}
.section-title {font-size:17px;font-weight:720;letter-spacing:-.015em;margin:20px 0 12px;padding:0 0 9px;border-bottom:1px solid #cad0d7}
.card,.tile {background:var(--surface-1);border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow);min-width:0}
.card {padding:17px 18px}
.card h3 {font-size:14px;letter-spacing:-.01em;margin:0 0 3px;font-weight:720}
.card .desc {font-size:11.5px;color:var(--text-muted);line-height:1.5;margin:0 0 12px}
.card .card-head {display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap}
.card .card-head .desc {margin-bottom:0}
.card .card-head + .card-body {margin-top:12px}
.grid {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:var(--gap);margin:var(--gap) 0;align-items:start}
.grid > *, .analysis-columns > *, .ranking-layout > * {min-width:0}
.wide {grid-column:1/-1}
.analysis-columns {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:var(--gap);align-items:start;margin:var(--gap) 0}
.analysis-stack {display:flex;flex-direction:column;gap:var(--gap);min-width:0}
.analysis-stack>.card {width:100%;height:auto}
.tiles {display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:12px 0}
.tile {padding:13px 15px;display:flex;flex-direction:column;justify-content:space-between;min-height:108px}
.tile .lbl {color:var(--text-secondary);font-size:10.5px;font-weight:650;text-transform:uppercase;letter-spacing:.05em}
.tile .val {font-size:24px;font-weight:760;letter-spacing:-.035em;overflow-wrap:anywhere;line-height:1.35}
.tile .detail {font-size:11px;color:var(--text-secondary);line-height:1.5;padding-top:5px}
.positive,.delta-up {color:var(--good)}.negative,.delta-down {color:var(--bad)}.delta-up,.delta-down {font-weight:700}
.controls {display:flex;flex-wrap:wrap;gap:9px;align-items:end}
.field {display:flex;flex-direction:column;gap:4px;min-width:105px}
.field label {font-size:10.5px;font-weight:650;color:var(--text-secondary)}
button,input,select {font:inherit;border:1px solid #d1d6dd;border-radius:7px;padding:7px 10px;background:white;color:var(--text-primary);min-height:35px}
button {cursor:pointer;transition:background .12s,border-color .12s}
button:hover {background:#f0f4f9}button.primary,button.active {background:#17283c;color:white;border-color:#17283c}
button.primary:hover,button.active:hover {background:#233f5c}
button:disabled {opacity:.5;cursor:not-allowed}
button.small {font-size:11px;min-height:29px;padding:4px 9px}
button:focus-visible,input:focus-visible,select:focus-visible {outline:2px solid var(--series-1);outline-offset:2px}
.notice {background:#fff8e8;border:1px solid #ecd8a9;border-radius:9px;padding:10px 13px;font-size:11.5px;margin:12px 0}
.notice.info {background:#edf4fd;border-color:#ccdff5}.notice.error {background:#fff0f0;border-color:#eebfbe;color:#8b1c1c}
.status {display:inline-block;border-radius:18px;border:1px solid #ddd;padding:2px 8px;font-size:11px;white-space:nowrap}
.status.published {color:#17784a;border-color:#a8d4b7;background:#eef9f0}
.status.blocked,.status.failed {color:#a22424;border-color:#f3b9b9}
.status.processing,.status.queued {color:#1b5fa1;border-color:#b9d4ed}
.status.stale,.status.published_with_issues {color:#8e5804;border-color:#e6cb92}
.tablebox {overflow-x:auto;max-height:320px;overflow-y:auto;margin-top:9px;overscroll-behavior:contain;border:1px solid #edf0f3;border-radius:8px}
.tablebox.tall {max-height:420px}
table {border-collapse:collapse;width:100%;font-size:11.5px}th,td {padding:7px 9px;border-bottom:1px solid var(--grid);text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
th:first-child,td:first-child {text-align:left}th {position:sticky;top:0;background:#f8fafc;color:#596575;font-weight:700;z-index:1}
td.align-left,th.align-left {text-align:left}.sortable {cursor:pointer}th.sortable:hover {color:#111}
tr:last-child td{border-bottom:0}.muted {color:var(--text-muted)}
.flex {display:flex;gap:9px;align-items:center;flex-wrap:wrap}
.two {display:grid;grid-template-columns:1fr 1fr;gap:var(--gap)}
.metricnote {font-size:11.5px;color:var(--text-muted);margin:7px 0}
.legend {font-size:11px;color:var(--text-secondary);margin:10px 0}
.legend i {display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:5px;background:var(--series-1)}.legend i.orange {background:var(--series-2)}
#jobBox {display:none;margin:14px 0}#jobBox.open {display:block}
#generateForm .flex {margin-top:12px}
.validation-list {margin:8px 0 0;padding-inline-start:20px;overflow-wrap:anywhere}
.validation-list li+li {margin-top:6px}
.quality-table th,.quality-table td {text-align:left;vertical-align:top;white-space:normal;overflow-wrap:anywhere}
.quality-table th:first-child {width:32%}
.quality-occurrences {margin-top:4px}
.quality-count.status {width:fit-content;color:#365c97;background:#edf4fd;border-color:#c5dcf7}
.quality-occurrences summary {display:list-item;list-style-position:inside;cursor:pointer}
.quality-occurrences summary:hover {background:#e0edfc}
.quality-occurrences summary:focus-visible {outline:2px solid var(--series-1);outline-offset:2px}
.quality-records {padding-inline-start:18px;margin:4px 0 0;color:var(--text-secondary)}
.quality-records li {break-inside:avoid}
.quality-records a {color:#365c97}
.validation-count {color:var(--text-secondary);font-size:11px;white-space:nowrap}
.history-dialog {width:min(680px,calc(100% - 24px));max-height:calc(100% - 24px);padding:0;border:1px solid var(--border);border-radius:var(--radius);color:var(--text-primary);overflow:auto}
.history-dialog::backdrop {background:rgba(23,32,43,.42)}
.history-heading {position:sticky;top:0;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;background:white;border-bottom:1px solid var(--border)}
.history-heading h2 {margin:0;font-size:16px}
.history-body {padding:12px 16px}
.history-revision {padding:12px;border:1px solid var(--border);border-radius:9px}
.history-revision+.history-revision {margin-top:10px}
.history-revision h3 {margin:0;font-size:13px}
.history-dates {margin:8px 0;color:var(--text-secondary);font-size:11.5px}
.bar-chart {--bar-columns:minmax(0,39%) minmax(0,1fr) max-content;display:grid;grid-template-columns:var(--bar-columns);column-gap:8px;max-width:610px;list-style:none;padding:0;margin:0 auto}
.bar-chart li {display:grid;grid-column:1/-1;grid-template-columns:var(--bar-columns);grid-template-columns:subgrid;align-items:center;gap:8px;padding:5px 0;font-size:11.5px;line-height:1.35}
.bar-label {text-align:right;overflow-wrap:anywhere}
.bar-track {position:relative;height:14px}
.bar-fill {position:absolute;top:0;height:100%;border-radius:3px;background:#2a78d6}
.bar-fill.negative {background:#c62828}
.bar-value {color:var(--text-secondary);text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
@media screen and (max-width:480px){
  .bar-chart {--bar-columns:minmax(0,1fr) max-content}
  .bar-chart li {row-gap:4px}
  .bar-label {grid-column:1/-1;text-align:left}
}
.hint {font-size:11px;color:#766f67}
.metadata-row {display:flex;gap:6px 22px;align-items:center;flex-wrap:wrap;color:#566474;font-size:11.5px}
.metadata-row strong{color:#344459}
/* One chart and one list share the same available width without oversized white space. */
.ranking-card{margin:var(--gap) 0}
.ranking-layout {display:grid;grid-template-columns:minmax(360px,.88fr) minmax(0,1.12fr);gap:18px;align-items:start}
.ranking-plot,.ranking-table {min-width:0}
.ranking-subhead {font-size:11px;text-transform:uppercase;letter-spacing:.065em;color:var(--text-muted);font-weight:720;margin-bottom:5px}
.ranking-table .tablebox {max-height:388px}
.ranking-card .bar-chart {max-width:720px}
.ranking-card .bar-chart li {font-size:10px;padding-block:4px}
/* A single progress track displays both attainment and actual/target values. */
.target-list {display:flex;flex-direction:column;gap:13px;margin:13px 0 2px}
.goal-row {min-width:0}
.goal-label {display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:5px;font-size:11.5px;font-weight:700}
.goal-label .goal-variance {font-size:10.5px;font-weight:600;color:var(--text-muted)}
.goal-progress {height:30px;position:relative;border-radius:7px;background:#edf1f6;border:1px solid #dbe1ea;overflow:hidden}
.goal-fill {position:absolute;left:0;top:0;bottom:0;background:#77b4ed;min-width:0;transition:width .2s}
.goal-progress.goal-hit .goal-fill{background:#81c9a5}
.goal-inside {position:absolute;inset:0;display:flex;justify-content:space-between;align-items:center;gap:7px;padding:0 7px;color:#263549;font-size:11px;font-weight:680;z-index:1;white-space:nowrap}
.goal-inside>span {background:rgba(255,255,255,.87);border-radius:4px;padding:2px 5px;white-space:nowrap}
.goal-inside .goal-amount {font-variant-numeric:tabular-nums;font-weight:640}
.goal-progress.no-goal {background:#f6f7f9;border-style:dashed}
.goal-progress.no-goal .goal-inside {justify-content:center}
.goal-progress.goal-over .goal-fill {background:#78cda0}
.goal-mini {min-width:190px;height:22px;border-radius:5px}
.goal-mini .goal-inside {font-size:10px;padding:0 4px;gap:3px}
.goal-mini .goal-inside>span {padding:1px 3px}
.goal-mini .goal-amount {font-size:9.5px}
.target-card .target-list {gap:12px}
.target-columns {display:grid;grid-template-columns:minmax(0,.85fr) minmax(0,1.15fr);gap:var(--gap);align-items:start;margin:var(--gap) 0}
.target-stack {display:flex;flex-direction:column;gap:var(--gap);min-width:0}
/* Month-by-month: chronological, ONE bar for each month, never paired. */
.trend-card {margin:var(--gap) 0}
.trend-layout {display:grid;grid-template-columns:minmax(0,1fr) minmax(170px,220px);gap:16px;margin-top:13px}
.trend-print-metric {display:none}
.trend-plot {min-width:0;overflow:hidden}
.trend-scroll {max-width:100%;overflow-x:auto;overscroll-behavior-x:contain}
.trend-svg {display:block;margin:auto;height:auto}
.trend-aside {border-left:1px solid var(--grid);padding-left:16px;display:flex;flex-direction:column;gap:9px;justify-content:center}
@media screen and (max-width:700px){
  .trend-layout {grid-template-columns:minmax(0,1fr)}
  .trend-aside {border-left:0;border-top:1px solid var(--grid);padding:10px 0 0;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,140px),1fr))}
}
.trend-stat {background:#f7f9fc;border:1px solid #e9eef5;border-radius:7px;padding:9px 10px}
.trend-stat .tiny {font-size:10px;color:var(--text-muted);margin-bottom:2px}
.trend-stat strong {font-size:14px;font-weight:760;letter-spacing:-.02em}
.trend-stat .dot {display:inline-block;width:8px;height:8px;border-radius:2px;margin-right:5px}
.trend-legend {display:flex;gap:15px;font-size:10.5px;color:var(--text-secondary);margin:9px 0 2px;flex-wrap:wrap}
.trend-legend i {display:inline-block;width:9px;height:9px;border-radius:2px;margin-right:5px}
@media(max-width:1160px){.ranking-layout{grid-template-columns:minmax(0,1fr)}.ranking-plot{max-width:760px}.ranking-card .tablebox{max-height:330px}}
@media(max-width:940px){.analysis-columns,.target-columns,.grid,.two{grid-template-columns:1fr}.tiles{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:700px){main{padding:12px}header{padding:12px}.card{padding:13px}.tiles{gap:8px}.tile{padding:11px;min-height:98px}.tile .val{font-size:20px}.field{min-width:95px;flex:1}.trend-stat{padding:7px 8px}.trend-stat strong{font-size:12px}.goal-inside{font-size:10px}.goal-amount{font-size:10px}}
@media(max-width:430px){.tile .val{font-size:18px}.tiles{grid-template-columns:repeat(2,minmax(0,1fr))}.goal-amount{font-size:9.5px}.ranking-layout{grid-template-columns:minmax(0,1fr)}}

/* Compact two-line report-management panel. Full monthly table is opt-in. */
.report-manager-card{padding:10px 15px;margin:0}
.manager-compact{min-height:53px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.manager-title{min-width:0;display:flex;flex-direction:column;justify-content:center;gap:3px}
.manager-title h3{font-size:13px;margin:0;line-height:1.3;font-weight:720}
.manager-latest{font-size:11.5px;color:var(--text-secondary);display:flex;align-items:center;gap:7px;flex-wrap:wrap;line-height:1.4}
.manager-latest .status{font-size:10px;padding:1px 7px}
.manager-toggle{flex:0 0 auto;min-width:96px;font-weight:650}
#managerDetails{border-top:1px solid var(--border);margin-top:9px;padding-top:13px}
.manager-details-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.manager-details-head .metricnote{margin:0}
#manager .tablebox{margin-top:13px}
@media(max-width:520px){.report-manager-card{padding:10px 12px}.manager-latest{font-size:10.5px}.manager-toggle{min-width:78px}}

/* Selective PDF export checkboxes appear only after loading a report. */
.report-controls {display:grid;gap:12px}
#sales-dashboard-heading {scroll-margin-top:8px}
.back-to-report-controls {
  position:fixed;right:16px;bottom:16px;z-index:5;
  width:44px;height:44px;padding:0;border-radius:50%;
  font-size:23px;line-height:1;box-shadow:0 2px 8px #17283c33
}
.report-filters {display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:10px}
.report-filters .field {min-width:0}
.report-filters .field input,.report-filters .field select {width:100%;min-width:0}
.report-actions,.export-selection {display:flex;align-items:center;flex-wrap:wrap;gap:8px 12px}
.report-actions {padding-top:12px;border-top:1px solid var(--grid)}
.export-selection {margin-inline-start:auto}
.export-selection .metricnote {margin:0}
@media(max-width:600px){.export-selection {flex-basis:100%;margin-inline-start:0}}
.export-overview{display:inline-flex;gap:5px;align-items:center;font-size:11px;color:var(--text-secondary);white-space:nowrap}
.export-overview input,.export-check input{flex:none;width:14px;height:14px;min-height:0;margin:0;padding:0;accent-color:#2877cb;cursor:pointer}
.export-selector{display:flex;justify-content:flex-end;align-items:center;flex-wrap:wrap;gap:6px 12px;margin-bottom:5px;font-size:11px;color:var(--text-secondary)}
.export-check{display:inline-flex;align-items:center;gap:4px;cursor:pointer}
#pdfFeedback {margin:0;color:var(--text-secondary)}
#pdfFeedback.error {color:var(--bad)}
@page {size:A4 landscape;margin:10mm}
@media print {
  body {background:white;print-color-adjust:exact;-webkit-print-color-adjust:exact}
  main {padding:0;max-width:none}
  header {padding:0 0 8px}
  header .flex,.admin-panel,#status,.report-controls,#report-dashboard>.section-title,
  .export-selector,button,dialog {display:none!important}
  #report-dashboard {margin-bottom:10px}
  #dashboard>.section-title {margin-top:0}
  .card {padding:10px;box-shadow:none;break-inside:avoid}
  .section-title,h3,.card .desc,.ranking-subhead {break-after:avoid}
  .tiles {grid-template-columns:repeat(4,minmax(0,1fr));break-inside:avoid}
  .tile {min-height:0;padding:9px}
  .tile .val {font-size:19px}
  .analysis-columns,.target-columns {grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
  .analysis-stack,.target-stack {display:contents}
  .analysis-columns [data-export-id="sales_by_team"] {order:1}
  .analysis-columns [data-export-id="sales_by_agent"] {order:2}
  .analysis-columns [data-export-id="top_destinations"] {order:3}
  .analysis-columns [data-export-id="cash_collections"] {order:4}
  .analysis-columns [data-export-id="product_type"] {order:5}
  .analysis-columns [data-export-id="booking_status"] {order:6}
  .ranking-card,.card.print-long-card,.card:has(.quality-table),.quality-table tr {break-inside:auto}
  .ranking-layout {display:block}
  .ranking-plot {max-width:480px;margin:0 auto 10px}
  #dashboard .bar-chart {max-width:480px}
  .bar-chart li {font-size:10px;padding:4px 0;break-inside:avoid}
  .bar-chart,.trend-card {break-inside:avoid}
  .trend-print-metric {display:inline}
  .pdf-trend-panel {break-inside:avoid}
  .pdf-trend-panel + .pdf-trend-panel {margin-top:12px;border-top:1px solid var(--grid)}
  .pdf-trend-panel h4 {margin:8px 0 0;font-size:12px;break-after:avoid}
  .trend-plot,.trend-scroll,.tablebox,.tablebox.tall,.ranking-card .tablebox {
    max-height:none;overflow:visible
  }
  .trend-svg {max-width:100%!important}
  table {table-layout:fixed;width:100%;font-size:10px}
  th,td {padding:4px;white-space:normal;overflow-wrap:anywhere}
  th {position:static}
  .analysis-columns th:first-child {width:23%}
  .analysis-columns table:has(thead th:nth-child(3):last-child) th:first-child {width:46%}
  tr,.goal-row {break-inside:avoid}
  .goal-mini {min-width:0;height:auto}
  .goal-mini .goal-inside {position:relative;flex-wrap:wrap;white-space:normal}
  .goal-mini .goal-inside>span {white-space:normal;font-size:8px}
  body.print-selected #dashboard [data-export-id]:not(.is-selected-for-export),
  body.print-selected:not(.print-kpis) #dashboard .tiles,
  body.print-selected .print-section-group:not(:has(.is-selected-for-export)) {display:none!important}
}
</style></head><body>
<header><div><h1>Monthly Sales Report</h1><p>Confirmed booking sales, collections and payment-based profitability · Operational reporting, not accounting revenue</p></div><div class="flex"><span class="status published">Monthly Reporting</span><a href="#report-dashboard" style="color:#365c97;font-weight:600;text-decoration:none;font-size:12px">Jump to dashboard ↓</a><button id="refresh" class="small">Refresh</button><button id="print" class="small"<?php echo $can_export ? '' : ' hidden'; ?>>Print</button></div></header>
<main>
<div id="status" role="status" aria-live="polite" class="notice info">Loading reports…</div>
<section class="admin-panel" id="manager" aria-labelledby="managerHeading">
  <div class="card report-manager-card">
    <div class="manager-compact">
      <div class="manager-title">
        <h3 id="managerHeading">Generate and manage monthly reports</h3>
        <div class="manager-latest" id="latestMonthSummary" aria-live="polite">Latest reporting month: checking status…</div>
      </div>
      <button id="toggleManager" type="button" class="small manager-toggle" aria-expanded="false" aria-controls="managerDetails">Expand <span aria-hidden="true">▾</span></button>
    </div>
    <div id="managerDetails" hidden>
      <div class="manager-details-head"><p class="metricnote">Generate or regenerate a month, review validation issues and view all previous revisions.</p><div class="flex"><button id="generateAll" type="button" hidden>Generate all months</button><button id="openJob" type="button" class="primary">Generate / Regenerate</button></div></div>
      <p id="bulkFeedback" class="metricnote" role="status" hidden></p>
      <div id="jobBox" class="notice info">
        <form id="generateForm">
          <div class="controls">
            <div class="field">
              <label for="generateMonth">Report month</label>
              <input type="month" id="generateMonth" required>
            </div>
          </div>
          <div class="flex">
            <button class="primary" type="submit">Generate / Regenerate</button>
            <button type="button" id="cancelJob">Cancel</button>
            <span id="jobFeedback" class="muted" role="status">Uses booking, payment and product records from the database.</span>
          </div>
          <div id="jobValidation"></div>
        </form>
      </div>
 <div class="tablebox"><table><thead><tr><th>Month</th><th>Status</th><th>Revisions</th><th>Last updated</th><th>Booking input dates</th><th>Payment input dates</th><th>Actions</th></tr></thead><tbody id="monthsBody"></tbody></table>
      <p class="metricnote">Not generated does not mean zero sales. Failed attempts never replace the latest valid result.</p>
    </div>
  </div>
</section>
<dialog id="reportHistory" class="history-dialog" aria-labelledby="historyHeading">
  <div class="history-heading">
    <h2 id="historyHeading">Revision history</h2>
    <form method="dialog"><button type="submit" class="small" autofocus>Close</button></form>
  </div>
  <div id="historyBody" class="history-body" aria-live="polite"></div>
</dialog>
<section id="report-dashboard">
  <h2 class="section-title" id="sales-dashboard-heading" tabindex="-1">Sales dashboard</h2>
  <div class="card controls report-controls">
    <div class="report-filters">
      <div class="field"><label for="preset">Period type</label><select id="preset"><option value="month">Month</option><option value="quarter">Quarter</option><option value="year">Year</option><option value="custom">Custom range</option></select></div>
      <div class="field"><label for="periodStart">From</label><input id="periodStart" type="month"></div>
      <div class="field"><label for="periodEnd">To</label><input id="periodEnd" type="month"></div>
      <div class="field"><label for="compareMode">Compare with</label><select id="compareMode"><option value="none">No comparison</option><option value="previous">Previous period (same length)</option><option value="custom">Custom range</option></select></div>
      <div class="field compareField" hidden><label for="compareStart">Compare from</label><input id="compareStart" type="month"></div>
      <div class="field compareField" hidden><label for="compareEnd">Compare to</label><input id="compareEnd" type="month"></div>
    </div>
    <div class="report-actions">
      <button type="button" id="apply" class="primary">Apply comparison</button>
      <button type="button" id="exportSelectedPdf">Export selected PDF</button>
      <div class="export-selection" id="exportSelection">
        <label class="export-overview"><input id="exportKpis" type="checkbox" checked> KPI overview</label>
        <span class="metricnote" id="exportSelectionCount" aria-live="polite">Choose graphs below</span>
      </div>
    </div>
    <p id="pdfFeedback" role="status" hidden></p>
  </div>
  <div id="dashboard" style="margin-top:16px"></div>
</section>
<button type="button" id="backToReportControls" class="primary back-to-report-controls" aria-label="Back to Sales dashboard controls" title="Back to Sales dashboard controls" hidden><span aria-hidden="true">↑</span></button>
<footer class="muted" style="border-top:1px solid var(--border);padding-top:10px;font-size:11px">HolidayGoGoGo internal report · Booked sales and payment-month cash profit are not statutory accounting revenue or final gross margin.</footer>
</main>
<script>
'use strict';

/* This deployment version intentionally contains NO embedded mock records.
 * Serve it from your authenticated application, with the same-origin routes
 * specified in API_CONTRACT.md. Never expose private state_json to a browser.
 */
async function apiCall(url, options={}) {
  const csrf=document.querySelector('meta[name="csrf-token"]')?.content;
  const headers={Accept:'application/json',...(csrf&&options.method==='POST'?{'X-CSRF-Token':csrf}:{})};
  const res=await fetch(url,{credentials:'same-origin',cache:'no-store',...options,headers:{...headers,...options.headers}});
  let result;
  try {result=await res.json()} catch {throw new Error(`Invalid JSON from ${url} (${res.status})`)}
  if(!res.ok) throw new Error(result?.error||result?.message||`Request failed (${res.status})`);
  return result;
}
async function get(url){return apiCall(url)}
async function post(url,formData){return apiCall(url,{method:'POST',body:formData})}

const BASE=document.querySelector('meta[name="report-api"]').content;
const canGenerate=<?php echo json_encode($can_generate); ?>;
const canExport=<?php echo json_encode($can_export); ?>;
const S={months:[],payload:null,appliedRange:null,trendMetric:'sales'};
const $=id=>document.getElementById(id);
const E=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const N=v=>typeof v==='number'&&Number.isFinite(v)?v:null;
const money=v=>N(v)===null?'Unavailable':(v<0?'−RM ':'RM ')+Math.abs(v).toLocaleString('en-MY',{minimumFractionDigits:2,maximumFractionDigits:2});
const compact=v=>N(v)===null?'N/A':(v<0?'−':'')+'RM '+(Math.abs(v)>=1e6?(Math.abs(v)/1e6).toFixed(2)+'m':Math.abs(v)>=1e3?(Math.abs(v)/1e3).toFixed(Math.abs(v)<1e4?1:0)+'k':Math.abs(v).toFixed(0));
const fmt=v=>N(v)===null?'—':v.toLocaleString('en-MY');
const percent=v=>N(v)===null?'N/A':v.toFixed(1)+'%';
const months=x=>/^\d{4}-(0[1-9]|1[0-2])$/.test(x);
const shMonth=m=>{const [y,k]=m.split('-').map(Number);return new Date(Date.UTC(y,k-1,1)).toLocaleString('en-GB',{month:'short',year:'numeric',timeZone:'UTC'})};
const dateIso=v=>v?new Date(v).toLocaleString('en-MY',{dateStyle:'medium',timeStyle:'short',timeZone:'Asia/Kuala_Lumpur'}):'—';
const dateRange=obj=>obj?.min&&obj?.max?obj.min+' to '+obj.max:'—';
const arr=v=>Array.isArray(v)?v:[];
const reportRange=()=>({start:$('periodStart').value,end:$('periodEnd').value,compare_mode:$('compareMode').value,compare_start:$('compareStart').value,compare_end:$('compareEnd').value});
function notify(message,error=false){$('status').hidden=!message;$('status').textContent=message||'';$('status').className='notice '+(error?'error':'info')}

function stat(text){let t=String(text||'not_generated');return '<span class="status '+E(t.replaceAll('_','-'))+'">'+E(t.replaceAll('_',' '))+'</span>'}
function table(rows,cols,opts={}){if(!arr(rows).length)return '<p class="metricnote">No matching records.</p>';
let s='<div class="tablebox '+(opts.tall?'tall':'')+'"><table class="datatable"><thead><tr>'+cols.map(([label])=>`<th class="sortable">${E(label)}</th>`).join('')+'</tr></thead><tbody>';
for(const r of rows)s+='<tr>'+cols.map(([name,fn])=>`<td>${opts.richColumns?.includes(name)?fn(r):E(fn(r))}</td>`).join('')+'</tr>';return s+'</tbody></table></div>'}
function note(text){return `<p class="metricnote">${E(text)}</p>`}
function insightCard(title,description,body){return `<article class="card"><h3>${E(title)}</h3><div class="desc">${E(description)}</div>${body}</article>`}
function tile(name,value,description){return `<div class="tile"><div class="lbl">${E(name)}</div><div class="val">${E(value)}</div><div class="detail">${E(description||'')}</div></div>`}
function chartBars(rows,key,title,limit=10,label='name'){
 const selected=arr(rows).slice(0,limit);
 if(!selected.length)return note('No data for chart.');
 const values=selected.map(r=>N(r[key])??0);
 const min=Math.min(0,...values),max=Math.max(0,...values),range=max-min||1;
 const format=key.includes('book')?fmt:key.includes('margin')?percent:compact;
 const bars=selected.map((row,index)=>{
   const value=values[index];
   const start=(Math.min(0,value)-min)/range*100;
   const width=Math.abs(value)/range*100;
   return `<li><span class="bar-label">${E(row[label]||row.code||'Unknown')}</span><span class="bar-track" aria-hidden="true"><span class="bar-fill${value<0?' negative':''}" style="left:${start}%;width:${width}%"></span></span><span class="bar-value">${E(format(value))}</span></li>`;
 });
 return `<ul class="bar-chart" role="list" aria-label="${E(title)}">${bars.join('')}</ul>`;
}
function compareTable(cur,old,shown='Net sales'){
 const prev=new Map(arr(old).map(x=>[x.name,x]));
 const rows=arr(cur).map(x=>({...x,previous:prev.get(x.name)?.sales??0,delta:x.sales-(prev.get(x.name)?.sales??0),prevCount:prev.get(x.name)?.bookings??0}));
 return table(rows,[['Name',r=>r.name],[shown,r=>money(r.sales)],['Bookings',r=>fmt(r.bookings)],...(old?[['Compared sales',r=>money(r.previous)],['Δ sales',r=>money(r.delta)],['Δ %',r=>r.previous===0?'—':percent(100*r.delta/r.previous)],['Compared bookings',r=>fmt(r.prevCount)],['Δ bookings',r=>fmt(r.bookings-r.prevCount)]]:[])]);
}
function goalProgress(actual,target,label='',mini=false){
 const a=N(actual),t=N(target),known=a!==null&&t!==null&&t>0;
 const achieved=known?100*a/t:null;
 const pct=achieved===null?'N/A':percent(achieved);
 const clamped=known?Math.max(0,Math.min(100,achieved)):0;
 const amount=compact(a)+' / '+compact(t);
 const aria=known?`${pct} achieved; actual ${money(a)} versus target ${money(t)}`:`Target unavailable; actual ${money(a)}`;
 const cls=known?(achieved>=100?'goal-hit '+(achieved>100?'goal-over':''):''):'no-goal';
 const labelContent=known?`<span>${E(pct)}</span><span class="goal-amount">${E(amount)}</span>`:`<span>${E('Target unavailable · '+compact(a)+' actual')}</span>`;
 return `<div class="goal-progress ${cls} ${mini?'goal-mini':''}" role="progressbar" aria-label="${E(label||'Target achievement')}" aria-valuemin="0" aria-valuemax="100" ${known?`aria-valuenow="${Math.round(clamped)}"`:''} aria-valuetext="${E(aria)}" title="${E(aria)}"><span class="goal-fill" style="width:${clamped.toFixed(2)}%"></span><div class="goal-inside">${labelContent}</div></div>`;
}
function targetBar(rows,opts={}){
 if(!arr(rows).length)return note('No target data supplied.');
 const limit=opts.limit??arr(rows).length;
 return '<div class="target-list">'+arr(rows).slice(0,limit).map(r=>{
   const delta=N(r.actual)!==null&&N(r.target)!==null?r.actual-r.target:null;
   return `<div class="goal-row"><div class="goal-label"><span>${E(r.name)}</span><span class="goal-variance">${delta===null?'Target unavailable':E((delta>=0?'+':'−')+compact(Math.abs(delta))+' vs target')}</span></div>${goalProgress(r.actual,r.target,r.name)}</div>`;
 }).join('')+'</div>'+(arr(rows).length>limit?note(`Top ${limit} by sales. See the complete agent list below.`):'');
}
function rankingComponent(id,title,description,rows,footer=''){
 const A=arr(rows).slice();if(!A.length)return `<article class="card"><h3>${E(title)}</h3>${note('No available records.')}${footer}</article>`;
 const buttons=`<div class="flex"><button type="button" class="small active" data-rank="${id}" data-order="sales">Sales amount</button><button type="button" class="small" data-rank="${id}" data-order="bookings">Booking number</button></div>`;
 return `<article class="card ranking-card" id="rank-${E(id)}"><div class="card-head"><div><h3>${E(title)}</h3><div class="desc">${E(description)}</div></div>${buttons}</div><div class="ranking-layout"><div class="ranking-plot"><div class="ranking-subhead">Top 10 chart</div><div id="graph-${E(id)}"></div></div><div class="ranking-table"><div class="ranking-subhead">Complete rankings · scrollable list</div><div id="table-${E(id)}"></div></div></div>${footer}</article>`;
}
const rankingStore={};
function renderRanking(id,order){const entry=rankingStore[id];if(!entry||!$('graph-'+id))return;const {rows,salesKey,countKey,columns,title}=entry;
let sorted=[...rows].sort((a,b)=>(order==='bookings'?(b[countKey]||0)-(a[countKey]||0):(b[salesKey]||0)-(a[salesKey]||0))||String(a.name||a.code).localeCompare(String(b.name||b.code)));
$('graph-'+id).innerHTML=id==='margin'
  ? chartBars(sorted.filter(r=>N(r.margin_pct)!==null),'margin_pct','Cash margin % by destination (sorted by '+(order==='bookings'?'eligible booking count':'net customer receipts')+')',10,'name')
  : chartBars(sorted,order==='bookings'?countKey:salesKey,title,10,'name');
$('table-'+id).innerHTML=table(sorted.map((r,i)=>({...r,rank:i+1})),columns,{tall:true});
document.querySelectorAll(`[data-rank="${id}"]`).forEach(b=>b.classList.toggle('active',b.dataset.order===order));}
function compareKpi(name,a,b,format=compact){
 const valid=N(a)!==null&&N(b)!==null,delta=valid?a-b:null;
 const sign=delta>0?'+':delta<0?'−':'';
 const change=delta===null?'N/A':sign+format(Math.abs(delta));
 const share=valid&&b!==0?`${sign}${Math.abs(delta/b*100).toFixed(1)}%`:valid&&b===0?'New baseline':'N/A';
 const color=delta>0?'delta-up':delta<0?'delta-down':'';
 return `<div class="tile"><div class="lbl">${E(name)}</div><div class="val">${E(format(a))}</div><div class="detail">${valid?`Compared ${E(format(b))}<div class="${color}">${E(change)} (${E(share)})</div>`:'No comparison selected'}</div></div>`;
}
function monthlyTrend(key,compactPrint=false){
 const payload=S.payload,report=payload?.report||{},base=payload?.comparison||{};
 const A=arr(report.monthly),B=arr(base.monthly);
 if(!A.length)return note('Monthly series not available.');
 const monthMap=new Map();
 for(const r of A) monthMap.set(r.month,{month:r.month,value:N(r[key])??0,selected:true,compared:false});
 for(const r of B){
   const row=monthMap.get(r.month);
   if(row)row.compared=true;
   else monthMap.set(r.month,{month:r.month,value:N(r[key])??0,selected:false,compared:true});
 }
 const all=[...monthMap.values()].sort((a,b)=>a.month.localeCompare(b.month));
 const count=all.length;
 const singleYear=new Set(all.map(x=>x.month.slice(0,4))).size===1;
 const min=Math.min(0,...all.map(x=>x.value)),peak=Math.max(1,...all.map(x=>x.value));
 const max=key==='bookings'?Math.ceil(peak/4)*4:peak;
 const W=count>13?90+count*70:Math.max(370,Math.min(1050,90+count*127));
 const H=compactPrint?200:264,TOP=31,BOT=43,L=63,R=20,plotH=H-TOP-BOT;
 const scale=plotH/(max-min||1),y=v=>TOP+(max-v)*scale,zero=y(0),cell=(W-L-R)/count;
 const bw=Math.min(56,cell*.60);
 const f=v=>key==='bookings'?fmt(v):compact(v);
 const labelOf=m=>{const [yr,mo]=m.split('-').map(Number);let lab=new Date(Date.UTC(yr,mo-1,1)).toLocaleString('en-GB',{month:'short',timeZone:'UTC'});return lab+(singleYear?'':` '${String(yr).slice(-2)}`)};
 const steps=4;
 let out=`<svg class="trend-svg" viewBox="0 0 ${W} ${H}" width="${W}" style="width:${W}px;max-width:${W}px" role="img" aria-label="Chronological month-by-month ${E(key)} chart. One bar per calendar month.">`;
 for(let i=0;i<=steps;i++){
   const v=min+(max-min)*i/steps,yy=y(v);
   out+=`<line x1="${L}" y1="${yy}" x2="${W-R}" y2="${yy}" stroke="#e9edf2" stroke-width="1"/><text x="${L-9}" y="${yy+4}" text-anchor="end" font-size="10" fill="#7b8794">${E(f(v))}</text>`;
 }
 all.forEach((r,i)=>{
   const xx=L+cell*(i+.5),x=xx-bw/2,v=r.value,height=Math.max(1,Math.abs(y(v)-zero)),py=Math.min(y(v),zero);
   const col=r.selected&&r.compared?'#695ab3':r.selected?'#2877cb':'#e9753f';
   const fullLabel=`${labelOf(r.month)} ${r.selected&&r.compared?'both ranges':r.selected?'selected':'comparison'}: ${f(v)}`;
   out+=`<g><title>${E(fullLabel)}</title><rect x="${x}" y="${py}" width="${bw}" height="${height}" rx="4" fill="${col}"/><text x="${xx}" y="${H-18}" text-anchor="middle" font-size="${count>16?10:11}" fill="#586778">${E(labelOf(r.month))}</text>`;
   if(count<=8)out+=`<text x="${xx}" y="${Math.max(11,py-7)}" text-anchor="middle" font-size="10" font-weight="650" fill="#435467">${E(f(v))}</text>`;
   out+='</g>';
 });
 out+='</svg>';
 const sTotal=A.reduce((acc,x)=>acc+(N(x[key])||0),0),cTotal=B.length?B.reduce((acc,x)=>acc+(N(x[key])||0),0):null;
 const delta=cTotal!==null?sTotal-cTotal:null;
 const pp=delta!==null&&cTotal!==0?percent(100*delta/cTotal):'N/A';
 const moneyFmt=key==='sales'?money:fmt;
 const stat=(lbl,amount,tint)=>`<div class="trend-stat"><div class="tiny">${tint?`<span class="dot" style="background:${tint}"></span>`:''}${E(lbl)}</div><strong>${E(moneyFmt(amount))}</strong></div>`;
 const labelCurrent=report.selection?.start===report.selection?.end?shMonth(report.selection.start):`${report.selection?.start} – ${report.selection?.end}`;
 const labelCompare=base.selection?(base.selection.start===base.selection.end?shMonth(base.selection.start):`${base.selection.start} – ${base.selection.end}`):'';
 const summary=`<div class="trend-aside">${stat(`Selected · ${labelCurrent}`,sTotal,'#2877cb')}${cTotal===null?'':stat(`Compared · ${labelCompare}`,cTotal,'#e9753f')+`<div class="trend-stat"><div class="tiny">Change across periods</div><strong class="${delta>0?'positive':delta<0?'negative':''}">${E((delta>0?'+':'')+moneyFmt(delta))}</strong><div class="tiny">${E(pp)} versus compared</div></div>`}</div>`;
 return `<div class="trend-layout"><div class="trend-plot"><div class="trend-scroll">${out}</div><div class="trend-legend"><span><i style="background:#2877cb"></i>Selected months</span>${B.length?'<span><i style="background:#e9753f"></i>Compared months</span>':''}${all.some(x=>x.selected&&x.compared)?'<span><i style="background:#695ab3"></i>Both periods</span>':''}</div></div>${summary}</div>`;
}
function renderTrend(metric){
 S.trendMetric=metric;
 $('trendChart').innerHTML=monthlyTrend(metric);
 $('trendPrintMetric').textContent=metric==='bookings'?' · Bookings':' · Sales';
 for(const button of $('dashboard').querySelectorAll('button[data-trend]')){
   const active=button.dataset.trend===metric;
   button.classList.toggle('active',active);
   button.setAttribute('aria-pressed',String(active));
 }
}
function renderDashboard(payload){
S.payload=payload;const current=payload.report||payload,baseline=payload.comparison||null;if(!current?.period)throw Error('Report API returned no report.period');
const unchecked=new Set([...$('dashboard').querySelectorAll('.export-check input:not(:checked)')].map(input=>input.value));
const p=current.period,f=current.finance||{},q=current.quality||{},pr=current.products||{},m=current.metadata||{},profit=current.profitability||{},targets=current.targets||{},pp=baseline?.period;
$('dashboard').innerHTML='';const s=current.selection||{};
let html=`<div class="section-title">${E(s.start===s.end?shMonth(s.start):s.start+' to '+s.end)}${baseline?' compared with '+E(baseline.selection?.start===baseline.selection?.end?shMonth(baseline.selection.start):baseline.selection.start+' to '+baseline.selection.end):''}</div>`;
const dr=m.input_date_ranges||{};
html+=`<div class="card"><div class="flex"><span><strong>Generated:</strong> ${E(dateIso(m.generated_at))}</span><span><strong>Booking input:</strong> ${E(dateRange(dr.booking?.all))}</span><span><strong>Payment input:</strong> ${E(dateRange(dr.payment?.all))}</span></div></div>`;
html+='<div class="tiles">'+compareKpi('Bookings confirmed',p.bookings,pp?.bookings,fmt)+compareKpi('Net booked sales',p.sales,pp?.sales)+compareKpi('Average booking',p.avg,pp?.avg)+compareKpi('Cash collected',f.net_customer_collections,baseline?.finance?.net_customer_collections)+'</div>';
const outstanding=f.outstanding_coverage==='partial'
  ? tile('Outstanding',compact(f.outstanding_end),f.outstanding_end==null?'Insufficient history':'Partial · verified balances only')
  : compareKpi('Outstanding',f.outstanding_end,baseline?.finance?.outstanding_coverage==='complete'?baseline.finance.outstanding_end:null);
html+='<div class="tiles">'+compareKpi('Customer refunds',f.customer_cash_refunded,baseline?.finance?.customer_cash_refunded)+compareKpi('Supplier payments',f.supplier_payments_out,baseline?.finance?.supplier_payments_out)+outstanding+compareKpi('Margin bookings included',profit.included_booking_count??0,baseline?.profitability?.included_booking_count,fmt)+'</div>';
if(baseline){
 const prevSales=baseline.period?.sales,delta=p.sales-prevSales,percentChange=prevSales?100*delta/prevSales:null;
 const cmpLabel=(baseline.selection?.start===baseline.selection?.end?shMonth(baseline.selection?.start):(baseline.selection?.start+' to '+baseline.selection?.end));
 const metrics=[['Confirmed bookings',p.bookings,baseline.period?.bookings,'count'],['Booked sales',p.sales,prevSales,'money'],['Avg booking value',p.avg,baseline.period?.avg,'money'],['Net cash collected',f.net_customer_collections,baseline.finance?.net_customer_collections,'money'],['Customer refunds',f.customer_cash_refunded,baseline.finance?.customer_cash_refunded,'money'],['Cash profit (eligible)',profit.totals?.cash_profit,baseline.profitability?.totals?.cash_profit,'money'],['Cash margin % (eligible)',profit.totals?.margin_pct,baseline.profitability?.totals?.margin_pct,'pct'],['Company target',targets.company?.target,baseline.targets?.company?.target,'money']];
 html+=`<article class="card"><h3>Full period comparison</h3><div class="desc">Same-length periods · calculated from saved monthly report snapshots.</div>${table(metrics.map(([name,cur,prev,type])=>({name,cur,prev,type})),[['Metric',r=>r.name],['Selected period',r=>r.type==='money'?money(r.cur):r.type==='pct'?percent(r.cur):fmt(r.cur)],['Compared period',r=>r.type==='money'?money(r.prev):r.type==='pct'?percent(r.prev):fmt(r.prev)],['Difference',r=>N(r.cur)===null||N(r.prev)===null?'—':r.type==='money'?money(r.cur-r.prev):r.type==='pct'?(r.cur-r.prev).toFixed(1)+' pp':fmt(r.cur-r.prev)],['Change %',r=>r.type==='pct'?'(pp shown)':N(r.cur)===null||N(r.prev)===null||r.prev===0?'—':percent((r.cur-r.prev)/r.prev*100)]])}</article>`;
}

html+=`<div class="card trend-card"><div class="card-head">
  <div><h3>Month by month<span class="trend-print-metric" id="trendPrintMetric"></span></h3><div class="desc">One bar for each calendar month in chronological order.</div></div>
  <div class="flex" role="group" aria-label="Chart metric">
    <button type="button" class="small" data-trend="sales" aria-controls="trendChart">Sales</button>
    <button type="button" class="small" data-trend="bookings" aria-controls="trendChart">Bookings</button>
  </div>
</div><div id="trendChart"></div></div>`;
// Masonry-like independent column stacks eliminate empty grid-row space.
html+='<div class="analysis-columns print-section-group"><div class="analysis-stack">';
html+=insightCard('Sales by source','Net booked sales grouped by booking source',chartBars(p.source,'sales','sales source')+compareTable(p.source,pp?.source));
const agentTargetByName=new Map(arr(targets.agents).map(r=>[r.name,r]));
const allAgentRows=arr(p.agent).map(x=>({...x,target:agentTargetByName.get(x.name)?.target??null,prior:arr(pp?.agent).find(t=>t.name===x.name)?.sales??0}));
html+=insightCard('Sales by sales agent','Target progress in one bar · compare booked sales to target',targetBar(targets.agents,{limit:7})+table(allAgentRows,[['Agent',r=>r.name],['Actual sales',r=>money(r.sales)],['Bookings',r=>fmt(r.bookings)],['Target',r=>money(r.target)],['Target achievement',r=>goalProgress(r.sales,r.target,r.name,true)],...(baseline?[['Compared sales',r=>money(r.prior)],['Δ sales',r=>money(r.sales-r.prior)]]:[])],{richColumns:['Target achievement']}));
const cashMetrics=[['Gross confirmed sales','gross_confirmed_sales',1],['Cancellation reversals','cancellation_reversals',-1],['Net booked sales','net_booked_sales',1],['Customer cash in','customer_cash_in',1],['Customer cash refunds','customer_cash_refunded',-1],['Net collections','net_customer_collections',1],['Supplier cash payments','supplier_payments_out',-1],['Outstanding at end','outstanding_end',1]];
const cashRows=cashMetrics.map(([name,key,sign])=>({name:key==='outstanding_end'&&f.outstanding_end!=null&&f.outstanding_coverage==='partial'?name+' (partial)':name,value:f[key]==null?null:f[key]*sign,prev:key==='outstanding_end'&&(f.outstanding_coverage!=='complete'||baseline?.finance?.outstanding_coverage!=='complete')?null:baseline?.finance?.[key]==null?null:baseline.finance[key]*sign}));
html+=insightCard('Cash collections','Booked sales, receipts and payment outflows',table(cashRows,[['Metric',r=>r.name],['Selected period',r=>money(r.value)],...(baseline?[['Compared period',r=>money(r.prev)],['Δ',r=>r.value===null||r.prev===null?'—':money(r.value-r.prev)]]:[])]));
html+='</div><div class="analysis-stack">';
html+=insightCard('Sales by team','Confirmed sales grouped by sales team',chartBars(p.team,'sales','sales by team')+compareTable(p.team,pp?.team));
html+=insightCard('Top destinations','Operational booked sales by destination',chartBars(p.dest,'sales','destination sales')+compareTable(p.dest,pp?.dest));
html+=insightCard('Product type and region','One booking is attributed to one primary category',chartBars(p.product,'sales','product types')+compareTable(p.product,pp?.product)+`<div class="ranking-subhead" style="margin-top:12px">Sales by region</div>`+chartBars(p.region,'sales','regions')+compareTable(p.region,pp?.region));
html+=insightCard('Booking status','Confirmed booked sales by status',chartBars(p.status,'sales','booking status')+compareTable(p.status,pp?.status));
html+='</div></div>';
// PRODUCT: booking occurrences overlap; sales are fully attributed to a PRIMARY product only.
const ranked=arr(pr.rankings).map(r=>({...r,name:r.name||r.code}));
const prevProd=new Map(arr(baseline?.products?.rankings).map(r=>[r.code,r]));
rankingStore.products={rows:ranked.map(r=>({...r,comp_sales:prevProd.get(r.code)?.attributed_sales??0,comp_bookings:prevProd.get(r.code)?.bookings??0})),salesKey:'attributed_sales',countKey:'bookings',title:'top products',columns:[['#',r=>r.rank],['Product',r=>r.name],['Code',r=>r.code],['Occurrences',r=>fmt(r.bookings)],['Primary bookings',r=>fmt(r.primary_bookings)],['Attributed net sales',r=>money(r.attributed_sales)],...(baseline?[['Compared sales',r=>money(r.comp_sales)],['Δ sales',r=>money(r.attributed_sales-r.comp_sales)],['Compared occurrences',r=>fmt(r.comp_bookings)],['Δ occurrences',r=>fmt(r.bookings-r.comp_bookings)]]:[])]};
html+=rankingComponent('products','Top products by sales / bookings','One booking can contain multiple products. Entire booked sales are attributed to its primary product; occurrence counts may overlap.',ranked);
// DESTINATION MARGIN: approved payment-month cash flow; count is strictly eligible bookings.
const margins=arr(profit.destination_margin).map(r=>({...r,name:r.name||'Unknown'}));
const prevMargins=new Map(arr(baseline?.profitability?.destination_margin).map(r=>[r.name,r]));
rankingStore.margin={rows:margins.map(r=>({...r,comp_receipts:prevMargins.get(r.name)?.net_customer_receipts??0,comp_profit:prevMargins.get(r.name)?.profit??0,comp_margin_pct:prevMargins.get(r.name)?.margin_pct??null,comp_count:prevMargins.get(r.name)?.included_bookings??0})),salesKey:'net_customer_receipts',countKey:'included_bookings',title:'destination cash margin',columns:[['#',r=>r.rank],['Destination',r=>r.name],['Included bookings',r=>fmt(r.included_bookings)],['Net receipts',r=>money(r.net_customer_receipts)],['Supplier net paid',r=>money(r.net_supplier_payments)],['Cash profit',r=>money(r.profit)],['Cash margin',r=>percent(r.margin_pct)],...(baseline?[['Compared bookings',r=>fmt(r.comp_count)],['Compared receipts',r=>money(r.comp_receipts)],['Δ profit',r=>money(r.profit-r.comp_profit)],['Compared margin',r=>percent(r.comp_margin_pct)],['Δ margin',r=>N(r.margin_pct)!==null&&N(r.comp_margin_pct)!==null?(r.margin_pct-r.comp_margin_pct).toFixed(1)+' pp':'—']]:[])]};
const marginNote=`<div class="notice info"><strong>Profit / margin methodology.</strong> ${E(profit.included_booking_count??0)} bookings included in the payment-month calculation. Excluded: ${E(profit.excluded?.unconfirmed_booking_count??0)} unconfirmed; ${E(profit.excluded?.cancelled_booking_count??0)} cancelled; ${E(profit.excluded?.unmatched_payment_booking_ids??0)} unmatched payment booking references. Cash profit = customer receipts − customer refunds − supplier payments + supplier refunds − allocated fees. Margin = cash profit / net customer receipts, when receipts are positive. This is cash-flow margin, NOT final tour or accounting gross margin.${s.months?.length>1?' For multi-month ranges, the booking count sums monthly observations and may repeat the same booking.':''}</div>`;
html+=rankingComponent('margin','Destination cash profit & margin','ONLY confirmed or completed bookings with approved booking-linked payments in this report period. Cancelled and unconfirmed bookings excluded. Toggle sorts destinations by net cash received or included booking count; chart bars show cash margin %.',margins,marginNote);
const comp=targets.company||{};
html+=`<div class="print-section-group"><div class="section-title">Sales target performance</div><p class="metricnote">Targets use saved monthly sales targets. Progress bars compare targets with confirmed booked sales.</p>`;
const companyRows=[{name:'Selected period',actual:comp.actual??p.sales,target:comp.target,attainment_pct:comp.attainment_pct}];
if(baseline)companyRows.push({name:'Compared period',actual:baseline.period?.sales,target:baseline.targets?.company?.target,attainment_pct:baseline.targets?.company?.attainment_pct});
html+=`<div class="target-columns"><div class="target-stack"><div class="card target-card"><h3>Company overall · selected and compared</h3><div class="desc">Actual confirmed sales vs company target</div>${targetBar(companyRows)}</div><div class="card target-card"><h3>By team</h3><div class="desc">Each team's confirmed sales vs its assigned target</div>${targetBar(targets.teams)}</div></div><div class="target-stack"><div class="card target-card"><h3>By sales agent</h3><div class="desc">All agents · achieved % and booked sales against target shown inside the bar</div>${targetBar(targets.agents)}</div></div></div></div>`;
if(q.issues?.length)html+=insightCard('Data quality','Validation warnings for the selected period',qualityIssues(q.issues));
$('dashboard').innerHTML=html;
decorateExportSections(unchecked);
renderTrend(S.trendMetric);
renderRanking('products','sales');renderRanking('margin','sales');}
function qualityRecord(text,url){
 const label=E(text);
 return url?`<a href="${E(url)}" target="_blank" rel="noopener">${label}</a>`:label;
}
function qualityDisclosure(label,details){
 return `<details class="quality-occurrences"><summary class="status quality-count">${label}</summary>${details||note('Record details are unavailable for this report revision.')}</details>`;
}
function qualityIssues(issues){
 const groups=new Map();
 for(const issue of issues){
   const key=JSON.stringify([issue.code,issue.message]);
   if(!groups.has(key))groups.set(key,{code:issue.code,message:issue.message,count:0,affected:null,missingDetails:0,records:new Set()});
   const group=groups.get(key);
   group.count++;
   const affected=N(issue.count);
   if(affected!==null)group.affected=(group.affected??0)+affected;
   const bookings=arr(issue.affected_booking_numbers);
   const payments=arr(issue.affected_payment_ids);
   if(issue.booking_number)group.records.add(qualityRecord(`Booking ${issue.booking_number}`,issue.booking_url));
   for(const number of bookings)group.records.add(qualityRecord(`Booking ${number}`,issue.affected_booking_urls?.[number]));
   for(const id of payments)group.records.add(qualityRecord(`Payment #${id}`,issue.affected_payment_urls?.[id]));
   if(affected!==null&&!issue.booking_number&&!bookings.length&&!payments.length)group.missingDetails+=affected;
 }
 const issuesWithDetails=[...groups.values()].map(group=>({
   ...group,
   details:group.records.size?`<ul class="quality-records">${[...group.records].map(record=>`<li>${record}</li>`).join('')}</ul>`+
     (group.missingDetails?note(`Record details unavailable for ${fmt(group.missingDetails)} affected entries.`):''):''
 }));
 const rows=table(issuesWithDetails,[
   ['Check',r=>{
     const code=E(r.code||'Validation warning');
     if(r.affected!==null)return code+qualityDisclosure(`${fmt(r.affected)} affected`,r.details);
     return code+(r.count>1?qualityDisclosure(`${fmt(r.count)} occurrences`,r.details):'');
   }],
   ['Message',r=>E(r.message)+(r.count===1&&r.affected===null?r.details:'')]
 ],{richColumns:['Check','Message']});
 return `<div class="quality-table">${rows}</div>`;
}
function validationList(issues){
 const counts=new Map();
 for(const issue of arr(issues)){
   const message=issue.message;
   if(message)counts.set(message,(counts.get(message)||0)+1);
 }
 if(!counts.size)return '';
 return '<ul class="validation-list">'+[...counts].map(([message,count])=>
   `<li>${E(message)}${count>1?` <span class="validation-count">(${count} occurrences)</span>`:''}</li>`
 ).join('')+'</ul>';
}

function historyRevision(revision){
 const status=revision.processing_status;
 const publication=String(revision.publication_status||'').replaceAll('_',' ');
 const issues=validationList(revision.validation_issues);
 return `<article class="history-revision">
   <div class="flex"><h3>Revision ${E(revision.revision)}</h3>${stat(status)}<span class="muted">${E(publication)}</span></div>
   <p class="history-dates">Updated ${E(dateIso(revision.updated_at))}${revision.generated_at?` · Generated ${E(dateIso(revision.generated_at))}`:''}</p>
   ${issues?'<strong>Validation reasons</strong>'+issues:'<p class="metricnote">No validation reasons recorded.</p>'}
 </article>`;
}

let historyRequest=0;
async function showHistory(month){
 const request=++historyRequest;
 const dialog=$('reportHistory');
 const body=$('historyBody');
 $('historyHeading').textContent=`History for ${shMonth(month)}`;
 body.textContent='Loading revision history…';
 dialog.showModal();
 dialog.scrollTop=0;
 try{
   const data=await get(BASE+'/history?month='+encodeURIComponent(month));
   if(request!==historyRequest||!dialog.open)return;
   body.innerHTML=arr(data.revisions).map(historyRevision).join('')||'<p class="metricnote">No revisions for this month.</p>';
 }catch(err){
   if(request===historyRequest&&dialog.open)body.textContent=err.message;
 }
}

function lastClosedMYMonth(){
 const d=new Intl.DateTimeFormat('en-CA',{year:'numeric',month:'2-digit',timeZone:'Asia/Kuala_Lumpur'}).format(new Date());
 const [year,mon]=d.split('-').map(Number);
 return mon===1?`${year-1}-12`:`${year}-${String(mon-1).padStart(2,'0')}`;
}
function monthStatus(row){
 if(row?.needs_rebuild)return 'stale';
 if(row?.publication_status==='published')return row.has_issues?'published_with_issues':'published';
 return row?.processing_status||'not_generated';
}
function updateLatestMonthStatus(){
 const closed=lastClosedMYMonth();
 const now=new Intl.DateTimeFormat('en-CA',{year:'numeric',month:'2-digit',timeZone:'Asia/Kuala_Lumpur'}).format(new Date());
 const latestPublished=S.months.filter(r=>r.publication_status==='published'&&(r.month||r.report_month?.slice(0,7))<=now)
    .map(r=>r.month||r.report_month?.slice(0,7)).sort().at(-1);
 const month=latestPublished&&latestPublished>closed?latestPublished:closed;
 const row=S.months.find(r=>(r.month||r.report_month?.slice(0,7))===month);
 const status=monthStatus(row);
 const updated=row?(row.updated_at||row.generated_at):null;
 const label=status==='published_with_issues'?'Generated with issues':status==='published'?'Generated':status==='not_generated'?'Not generated':status.replaceAll('_',' ');
 $('latestMonthSummary').innerHTML=`Latest reporting month: <strong>${E(shMonth(month))}</strong> <span class="status ${E(status)}">${E(label)}</span> · Last updated: <strong>${E(dateIso(updated))}</strong>`;
}
function setManagerExpanded(expanded){
 $('managerDetails').hidden=!expanded;
 $('toggleManager').setAttribute('aria-expanded',String(expanded));
 $('toggleManager').innerHTML=expanded?'Minimize <span aria-hidden="true">▴</span>':'Expand <span aria-hidden="true">▾</span>';
}


const PDF_TRENDS = [
 {id:'monthly_trend_sales',metric:'sales',label:'Sales'},
 {id:'monthly_trend_bookings',metric:'bookings',label:'Bookings'}
];
const PDF_SECTIONS = [
 ['Full period comparison','full_period_comparison'],['Sales by source','sales_by_source'],
 ['Sales by sales agent','sales_by_agent'],['Sales by team','sales_by_team'],
 ['Top destinations','top_destinations'],['Product type and region','product_type'],
 ['Booking status','booking_status'],['Cash collections','cash_collections'],
 ['Top products by sales / bookings','product_rankings'],
 ['Destination cash profit & margin','destination_cash_margin'],
 ['Company overall · selected and compared','company_target'],
 ['By team','team_target'],['By sales agent','agent_target'],['Data quality','data_quality']
];
function selectedPdfSections(){
 const ids=[...document.querySelectorAll('#dashboard .export-check input:checked')].map(e=>e.value);
 if($('exportKpis').checked)ids.unshift('kpi_overview');
 return [...new Set(ids)];
}
function updatePdfCount(){
 $('exportSelectionCount').textContent=`${selectedPdfSections().length} section(s) selected`;
}
function pdfCheckbox(id,text,checked,card){
 const label=document.createElement('label');label.className='export-check';
 const input=document.createElement('input');input.type='checkbox';input.value=id;input.checked=checked;
 input.addEventListener('change',()=>{
   card?.classList.toggle('is-selected-for-export',input.checked);
   updatePdfCount();
 });
 label.append(input,document.createTextNode(text));
 return label;
}
function decorateExportSections(unchecked){
 if(!canExport)return;
 const mapping=new Map(PDF_SECTIONS);
 const dashboard=$('dashboard');
 for(const card of dashboard.querySelectorAll('article.card, .target-card')){
   const title=card.querySelector('h3')?.textContent?.trim();
   const id=mapping.get(title);if(!id)continue;
   card.dataset.exportId=id;
   card.classList.toggle('is-selected-for-export',!unchecked.has(id));
   const wrapper=document.createElement('div');wrapper.className='export-selector';
   wrapper.appendChild(pdfCheckbox(id,'Include in PDF',!unchecked.has(id),card));
   card.prepend(wrapper);
 }
 const trendOptions=document.createElement('div');trendOptions.className='export-selector';
 for(const {id,label} of PDF_TRENDS){
   trendOptions.appendChild(pdfCheckbox(id,`Include ${label.toLowerCase()} in PDF`,!unchecked.has(id)));
 }
 dashboard.querySelector('.trend-card').prepend(trendOptions);
 updatePdfCount();
}
async function downloadExcel(url,filename){
 const response=await fetch(url,{credentials:'same-origin'});
 if(!response.ok){
   const error=await response.json().catch(()=>null);
   throw Error(error?.error||'Excel download failed.');
 }
 const blob=await response.blob();const u=URL.createObjectURL(blob);
 const a=document.createElement('a');a.href=u;a.download=filename;document.body.appendChild(a);a.click();a.remove();
 setTimeout(()=>URL.revokeObjectURL(u),15000);
}

function monthRow(r){const m=r.month||r.report_month?.slice(0,7)||'';const status=monthStatus(r);
return `<tr><td><strong>${E(shMonth(m))}</strong></td><td>${stat(status)}</td><td>${E(fmt(r.revision_count??0))}</td><td>${E(dateIso(r.updated_at||r.generated_at))}</td><td>${E(dateRange(r.input_date_ranges?.booking?.all))}</td><td>${E(dateRange(r.input_date_ranges?.payment?.all))}</td><td><button class="small" data-action="history" data-month="${E(m)}" ${r.revision_count?'':'disabled'}>History</button> <button class="small" data-action="generate" ${canGenerate?'':'hidden'} data-month="${E(m)}"${m>new Intl.DateTimeFormat('en-CA',{year:'numeric',month:'2-digit',timeZone:'Asia/Kuala_Lumpur'}).format(new Date())?' disabled title="Future reporting month"':''}>${r.publication_status==='published'?'Regenerate':'Generate'}</button> ${canExport&&r.publication_status==='published'&&!r.needs_rebuild?`<button class="small" data-action="excel" data-month="${E(m)}">Excel</button>`:''}</td></tr>`}
async function loadMonths(){const x=await get(BASE+'/calendar');S.months=arr(x.months);$('monthsBody').innerHTML=[...S.months].reverse().map(monthRow).join('');updateLatestMonthStatus();
const ready=[...S.months].reverse().find(x=>x.publication_status==='published'&&!x.needs_rebuild);if(ready&&!$('periodStart').value){let m=ready.month||ready.report_month?.slice(0,7);$('periodStart').value=m;$('periodEnd').value=m;}
}
function presets(){const p=$('preset').value;let start=$('periodStart').value;if(!months(start))return;if(p==='month'){$('periodEnd').value=start}
else if(p==='quarter'){let [y,m]=start.split('-').map(Number);const q=Math.floor((m-1)/3)*3+1;$('periodStart').value=y+'-'+String(q).padStart(2,'0');$('periodEnd').value=y+'-'+String(q+2).padStart(2,'0')}
else if(p==='year'){$('periodStart').value=start.slice(0,4)+'-01';$('periodEnd').value=start.slice(0,4)+'-12'}}
async function loadDashboard(){const params=reportRange();if(!months(params.start)||!months(params.end)||params.start>params.end)throw Error('Select a valid report range');
let q=new URLSearchParams({start:params.start,end:params.end,compare_mode:params.compare_mode});if(params.compare_mode==='custom'){if(!months(params.compare_start)||!months(params.compare_end))throw Error('Select a valid custom comparison range');q.set('compare_start',params.compare_start);q.set('compare_end',params.compare_end)}
notify('Loading dashboard…');let x=await get(BASE+'/compare?'+q);renderDashboard(x);S.appliedRange=params;notify('')}
$('monthsBody').addEventListener('click',async e=>{let b=e.target.closest('button[data-action]');if(!b)return;let m=b.dataset.month;
try{if(b.dataset.action==='excel'){await downloadExcel(BASE+'/months/'+encodeURIComponent(m)+'/excel','HGGG_'+m+'_report.xlsx')}else if(b.dataset.action==='history')await showHistory(m);else{$('generateMonth').value=m;setManagerExpanded(true);$('jobBox').classList.add('open');$('jobFeedback').textContent=`Selected ${shMonth(m)}.`;$('jobValidation').replaceChildren();window.scrollTo({top:0,behavior:'smooth'})}}catch(err){notify(err.message,true)}});
$('dashboard').addEventListener('click',e=>{
const trendButton=e.target.closest('button[data-trend]');
if(trendButton)renderTrend(trendButton.dataset.trend);
let btn=e.target.closest('button[data-rank]');if(btn)renderRanking(btn.dataset.rank,btn.dataset.order);
const th=e.target.closest('table.datatable th.sortable');if(th){const t=th.closest('table'),idx=[...th.parentElement.children].indexOf(th),body=t.tBodies[0],rs=[...body.rows],asc=th.dataset.asc!=='true';rs.sort((a,b)=>{let av=a.cells[idx].textContent,bv=b.cells[idx].textContent;let numA=Number(av.replace(/[^\d.-]/g,'')),numB=Number(bv.replace(/[^\d.-]/g,''));let v=Number.isFinite(numA)&&Number.isFinite(numB)&&/\d/.test(av)&&/\d/.test(bv)?numA-numB:av.localeCompare(bv);return v*(asc?1:-1)});rs.forEach(r=>body.appendChild(r));th.dataset.asc=String(asc)}});

function showGeneratedMonth(month){
  $('preset').value='month';$('periodStart').value=month;$('periodEnd').value=month;
  $('compareMode').value='none';$('compareMode').dispatchEvent(new Event('change'));
  return loadDashboard();
}
const generateButton=$('generateForm').querySelector('button[type="submit"]');
$('generateForm').addEventListener('submit',async e=>{
  e.preventDefault();
  const month=$('generateMonth').value;
  if(!months(month)){notify('Select a valid report month',true);return}
  const data=new URLSearchParams({report_month:month});
  if(generateButton.disabled)return;
  generateButton.disabled=true;
  $('generateAll').disabled=true;
  try{
    $('jobValidation').replaceChildren();
    $('jobFeedback').textContent='Reading database records and calculating this month…';
    const result=await post(BASE+'/generate',data);
    $('jobFeedback').textContent=result.status==='blocked'
      ? `Revision ${result.revision} blocked.`
      : `Revision ${result.revision} published${result.has_issues?' with issues':''}.`;
    $('jobValidation').innerHTML=validationList(result.validation_issues);
    await loadMonths();
    if(result.status!=='blocked')await showGeneratedMonth(month);
  }catch(err){$('jobFeedback').textContent=err.message;notify(err.message,true)}
  finally {generateButton.disabled=false;$('generateAll').disabled=false}
});
$('generateAll').addEventListener('click',async()=>{
  const button=$('generateAll'),feedback=$('bulkFeedback');
  button.disabled=true;
  generateButton.disabled=true;
  $('jobBox').classList.remove('open');
  feedback.hidden=false;
  feedback.textContent='Loading report months…';
  const failures=[];
  let published=0,lastPublished=null;
  try{
    await loadMonths();
    const monthsToGenerate=S.months.map(row=>row.month);
    for(const [index,month] of monthsToGenerate.entries()){
      feedback.textContent=`Generating ${shMonth(month)} (${index+1} of ${monthsToGenerate.length})…`;
      try{
        const result=await post(BASE+'/generate',new URLSearchParams({report_month:month}));
        if(result.status==='blocked')failures.push(`${shMonth(month)} blocked`);
        else{published++;lastPublished=month;}
      }catch(error){failures.push(`${shMonth(month)} (${error.message})`);}
    }
    feedback.textContent=`Published ${published} of ${monthsToGenerate.length} months.`+
      (failures.length?` Unsuccessful: ${failures.join(', ')}.`:'');
    await loadMonths();
    if(lastPublished)await showGeneratedMonth(lastPublished);
  }catch(error){notify(error.message,true);}
  finally{button.disabled=false;generateButton.disabled=false;}
});
$('openJob').hidden=!canGenerate;
$('exportSelectedPdf').hidden=!canExport;
$('exportSelection').hidden=!canExport;
$('toggleManager').addEventListener('click',()=>setManagerExpanded($('managerDetails').hidden));
$('openJob').addEventListener('click',()=>$('jobBox').classList.toggle('open'));
$('cancelJob').addEventListener('click',()=>$('jobBox').classList.remove('open'));
$('preset').addEventListener('change',presets);$('periodStart').addEventListener('change',presets);
$('compareMode').addEventListener('change',()=>{document.querySelectorAll('.compareField').forEach(x=>x.hidden=$('compareMode').value!=='custom')});
$('apply').addEventListener('click',async()=>{
  pdfFeedback('');
  try{await loadDashboard()}catch(err){notify('');pdfFeedback(err.message,true)}
});
$('refresh').addEventListener('click',async()=>{try{await loadMonths();await loadDashboard()}catch(e){notify(e.message,true)}});
function preparePrint(selected){
  document.body.classList.toggle('print-selected',selected);
  document.body.classList.toggle('print-kpis',$('exportKpis').checked);
  document.querySelectorAll('#dashboard .analysis-columns .card,#dashboard .target-columns .card').forEach(card=>{
    card.classList.toggle('print-long-card',card.querySelectorAll('tbody tr,.goal-row').length>14);
  });
}
window.addEventListener('beforeprint',()=>{
  for(const details of document.querySelectorAll('.quality-occurrences:not([open])')){
    details.dataset.printOpened='';
    details.open=true;
  }
});
window.addEventListener('afterprint',()=>{
  document.body.classList.remove('print-selected','print-kpis');
  for(const details of document.querySelectorAll('.quality-occurrences[data-print-opened]')){
    details.open=false;
    delete details.dataset.printOpened;
  }
});
$('print').addEventListener('click',()=>{
  preparePrint(false);
  window.print();
});
function pdfFeedback(message,error=false){
  const feedback=$('pdfFeedback');
  feedback.hidden=!message;
  feedback.classList.toggle('error',error);
  feedback.textContent=message;
}
const reportControls=$('report-dashboard').querySelector('.report-controls');
reportControls.addEventListener('change',()=>pdfFeedback(''));
$('exportSelectedPdf').addEventListener('click',async()=>{
  if(!S.appliedRange){pdfFeedback('Apply a report period before exporting.',true);return}
  const current=reportRange();
  const keys=current.compare_mode==='custom'
    ? ['start','end','compare_mode','compare_start','compare_end'] : ['start','end','compare_mode'];
  if(keys.some(key=>current[key]!==S.appliedRange[key])){
    pdfFeedback('Apply the selected dates before exporting.',true);
    return;
  }
  const sections=selectedPdfSections();
  if(!sections.length){pdfFeedback('Select at least one section to export.',true);return}
  const button=$('exportSelectedPdf');
  button.disabled=true;
  pdfFeedback('Preparing PDF…');
  try{
    const response=await fetch(BASE+'/pdf',{
      method:'POST',
      credentials:'same-origin',
      headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="csrf-token"]').content},
      body:JSON.stringify({
        ...S.appliedRange,
        section_ids:sections,
        product_order:document.querySelector('[data-rank="products"].active')?.dataset.order,
        margin_order:document.querySelector('[data-rank="margin"].active')?.dataset.order,
      })
    });
    if(!response.ok){
      const error=await response.json().catch(()=>null);
      throw Error(error?.error||'PDF export failed.');
    }
    if(!response.headers.get('Content-Type')?.toLowerCase().startsWith('application/pdf')){
      throw Error('The server did not return a PDF. Refresh the report and try again.');
    }
    const url=URL.createObjectURL(await response.blob());
    const link=document.createElement('a');
    link.href=url;
    link.download='HGGG_selected_report.pdf';
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(()=>URL.revokeObjectURL(url),15000);
    pdfFeedback('PDF download started.');
  }catch(err){pdfFeedback(err.message,true)}
  finally{button.disabled=false}
});

<?php if (isset($print_payload)) { ?>
const printData=<?php echo json_encode(
    array('payload' => $print_payload, 'sections' => $print_sections,
        'productOrder' => $print_product_order, 'marginOrder' => $print_margin_order),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
); ?>;
renderDashboard(printData.payload);
const included=new Set(printData.sections);
$('exportKpis').checked=included.has('kpi_overview');
for(const input of $('dashboard').querySelectorAll('.export-check input')){
  input.checked=included.has(input.value);
  input.closest('[data-export-id]')?.classList.toggle('is-selected-for-export',input.checked);
}
const printTrends=PDF_TRENDS.filter(({id})=>included.has(id));
$('dashboard').querySelector('.trend-card').hidden=!printTrends.length;
$('trendPrintMetric').textContent='';
$('trendChart').innerHTML=printTrends.map(({metric,label})=>
  `<div class="pdf-trend-panel"><h4>Monthly ${E(label.toLowerCase())}</h4>${monthlyTrend(metric,printTrends.length>1)}</div>`
).join('');
renderRanking('products',printData.productOrder);
renderRanking('margin',printData.marginOrder);
preparePrint(true);
<?php } else { ?>
const backToReportControls=$('backToReportControls');
function updateBackToReportControls(){
  backToReportControls.hidden=reportControls.getBoundingClientRect().bottom>0;
}
window.addEventListener('scroll',updateBackToReportControls,{passive:true});
window.addEventListener('resize',updateBackToReportControls);
backToReportControls.addEventListener('click',()=>{
  const heading=$('sales-dashboard-heading');
  heading.focus({preventScroll:true});
  heading.scrollIntoView({
    block:'start',
    behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'
  });
});
updateBackToReportControls();

/* Initial view uses the newest available published month. No fixed mock dates. */
(async()=>{
  try {
    await loadMonths();
    const latest=[...S.months].reverse().find(r=>r.publication_status==='published'&&!r.needs_rebuild);
    $('preset').value='month';$('compareMode').value='none';
    if(latest){
      const month=latest.month||latest.report_month?.slice(0,7);
      $('periodStart').value=month;$('periodEnd').value=month;
      await loadDashboard();
    }else notify('No published monthly report yet. Generate and publish one to populate this dashboard.');
  }catch(err){notify(err.message,true)}
})();
<?php } ?>
</script></body></html>
