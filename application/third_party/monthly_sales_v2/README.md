# Monthly Sales Report V2

Open **Reports → Monthly Sales Report** (`Monthly_Sales_Report_V2`). V1 is hidden from the sidebar and Navigation Access grid. Its controller, source model, calculator, published snapshots and history remain independent. This directory adapts the supplied HGGG Reporting v10 reference; its instructions to replace the earlier report do not apply here.

## Setup

Apply `application/sql/20261205_Create_Monthly_Sales_Reports_V2.sql`, `application/sql/20261207_Create_Monthly_Sales_V2_Refresh.sql` and `application/sql/20261207_Track_Monthly_Sales_V2_Changes.sql` to the intended application database through the normal deployment process. They create V2 report tables, the durable refresh queue and database change capture without changing V1 tables. No database migration is run by opening the report. Until setup is applied the API reports that database setup is pending.

The worker needs Python 3.9+, Node 18+ and Chrome/Chromium for PDF. The existing `MONTHLY_SALES_PYTHON`, `MONTHLY_SALES_NODE` and `MONTHLY_SALES_CHROME` settings are shared. PDF reuses the company letterhead and existing FPDI installation. No extra Python packages are required. Owner access is the default; V2 has its own navigation permission and uses Reports export access. Generating needs V2 edit access and the session CSRF token; downloads require export access.

All dashboard and PDF monetary labels show full MYR amounts with thousands separators and two decimal places, including chart labels, KPIs, comparisons and targets. Refresh saved months after calculation changes; the calculator version automatically requests historical validation.

## Reporting bases

1. **Sales & Cash Flow:** approved transactions by payment date, independent of booking status or creation date. Net customer receipts comprise deposits/full/additional payments less customer refunds. Cash directions follow actual Credit/Debit. Other types, including commissions, appear separately as other cash movement with a classification warning; they are not silently treated as customer receipts. Deleted bookings retain cash destination attribution. Invalid dates/directions are excluded with warnings.
2. **Booking Performance:** distinct non-deleted records by booking creation month, using their current document stage and current NetTotal. Only current booking confirmations contribute to New Bookings, booking value, rankings and targets. Current quotations and pro forma invoices contribute only to their respective amount/count categories. Drafts are excluded. A quotation created in November and confirmed in December moves from November's quotation totals to November's booking totals when refreshed; December receives no new booking value for that record. Later amount edits also revise the creation month. Current cancelled confirmations are excluded from booking value, count, averages, rankings and target actuals. Their cancellation count and value remain visible separately; cancellation rates use all non-deleted confirmations in the creation-month cohort as the denominator. Negative amounts retain their sign. Incomplete historical amount logs do not exclude current-stage performance; they still exclude historical closing balances that require those logs. Product value is attributed once to the primary non-auxiliary product. Dimensions use the available current source records.
3. **Completed Booking Profitability:** separate 12-month default period. Per the owner's explicit policy, `booking.Status = 'Y'` and `AfterSalesService = 'COMPLETE'` count as financially finalized. Cancelled bookings are excluded. A separate financial-finalization approval/timestamp is not required. This overrides the attached reference guide's separate approval requirement. Use current final NetTotal less approved net supplier payments and fees across the full booking lifecycle through generation date, attributed once to the trip-end month. Net approved customer receipts must reconcile to final NetTotal; invalid payment histories and unclassified payment directions remain flagged/excluded. Original booked-value audit gaps do not prevent profit when the current final value and lifecycle payments reconcile. Weighted margin is total profit / total finalized value × 100. Zero total value produces N/A margin.

The source loads all approved payment dates, including payments after a historical report month, so late costs update the earlier trip-completion month when rebuilt. `full_approved_payment_history_loaded` enables completed-status profitability and cumulative closing balances. Closing outstanding sums positive unpaid balances of non-deleted booking confirmations as of month-end, using dated value changes, cancellations, reinstatements and approved receipts/refunds through that date. Quotations/pro formas are excluded. Commission receipts settle commission-only bookings; extra supplier commission does not reduce a normal customer's balance. Overpayments are reported separately as customer credits. Bookings with invalid value/payment history are excluded with warnings. Historical corrections also invalidate later closing balances. Existing saved months must be refreshed to publish the newly enabled values. Completion reflects the current booking status at generation time.

### Quotation and pro forma amounts

Section 2 also includes **Top 5 Cancellation Reasons**, selectable for PDF. Like the main dashboard, this card uses booking creation dates, current cancellation status, non-deleted booking confirmations and current NetTotal. It displays total cancellation rate, cancelled/all confirmation counts, lost booking value and the five most frequent matched reasons. Missing/unmatched reasons are excluded from the ranked list, matching the main dashboard, but remain included in total cancellations and lost value. Each reason's percentage uses all confirmations as its denominator and is displayed as a whole percentage; the overall cancellation rate retains one decimal place. Unlike the cancellation-event KPI, it describes currently cancelled bookings created in the selected period. It is read from the current database for the selected and comparison periods when viewing/exporting; it is not a saved financial snapshot and needs no historical regeneration. The main dashboard card remains available.

Section 2 has a separate selectable PDF card and an Excel **Document Amounts** sheet. For each stage, include bookings created in that stage or entering it during the selected month. Count a booking once per stage per month, using its last entry into that stage and the contract value at the end of the entry day. Legacy monetary audit text with valid thousands separators (for example `8,370.00`) is parsed as decimal money; malformed separators are rejected. Exact duplicate audit entries are deduplicated. A booking can occur in both stage totals; these pipeline observations are not added to New Booking Value. Amounts and counts aggregate over period comparisons. Status-N/deleted records are excluded from booking metrics, while approved cash remains in Section 1.

## Publication and corrections

Generation reads a consistent full database history through month-end and keeps every run with its source hashes. Only successful validated results become the active V2 revision. Failed attempts retain the prior published result. Comparisons and downloads use saved results; stale months are rejected. With change tracking installed, source edits record affected months automatically. Without tracking, legacy manual regeneration still marks later months stale when source hashes change. A changed completion status, final booking value or lifecycle payment can require regenerating an earlier trip-completion month.

The full-history source read is intentionally conservative; verify its runtime against the production ledger before deployment. Manual generation still runs in a request with a 180-second calculation limit; automatic Refresh runs through the background worker described below. No original files or synthetic mock data are served in production. The supplied fixtures are used only by tests. Independent profitability comparisons need all requested months generated; missing months show an explanatory message while the sales/booking report stays usable.

## Automatic Refresh

For users with report Edit access, **Refresh** starts or rejoins one durable company job. View-only users reload saved reports. After the initial validation, ordinary Refresh queries the change journal and month versions, and does not extract a source snapshot for every old month. With no pending changes it immediately returns **Reports are up to date**, without creating a generation job.

The tracking migration installs 27 lightweight row triggers on booking, booking_log, payment, booking_product, product, category, source, admin and team. Only fields used by the report are compared. Comparisons are binary and null-safe so case-only text corrections are captured. These triggers also cover scheduled updates, imports and ordinary direct SQL. Unrelated sync flags, notes and attachments do not create report work. Dependencies have indexed lookups; older relationships are retained so deletion and reassignment still invalidate prior results.

A committed change journals minimal old/new reporting values. The worker resolves affected creation, document/event, payment and trip months. For example, a late supplier payment usually updates its payment month and the earlier trip month; a payment that changes creation-month confirmation status also updates that month. A booking/dimension edit can update all months referencing that booking. Date moves include both old and new months. Invalidated months get monotonically increasing versions. Publication clears only its captured version; later changes and failed calculations remain pending. The consumer acknowledges actual committed journal rows individually, never everything below a maximum ID. Processed journal entries older than 30 days are pruned in bounded batches.

There is **one initial background validation** after installing capture or changing calculation/source rules. It bulk-builds dependency indexes, fills missing months from the earliest history, and validates/regenerates the historical range. Changes captured during setup are replayed. Unchanged validated snapshots can be reused without new revisions. Later Refresh clicks select only changed, missing, flagged or failed months. The current month is included when missing or changed and labelled **Month-to-date**. Future trip/payment dates are scheduled for rechecking when those dates arrive, so time-based profitability changes are not missed.

**Full rebuild** is a separate action in Generate And Manage Monthly Reports. It explicitly requests initial validation again and forces fresh calculations, even for unchanged inputs. Use it after a database restore, table replacement, TRUNCATE, disabled capture or journal loss; those operations can bypass row triggers. A changed calculator/source mapping version also requests validation automatically. Missing triggers or non-InnoDB source/tracking tables produce a setup error instead of silently claiming freshness.

The popup shows preparation followed by progress for the selected months, including failures. It can be closed while work continues. Returning restores running progress or an unacknowledged completion result. The browser polls with short requests. A retry selects work still pending and preserves successful reports. Each child step, including preparation, has a hard deadline; worker ownership, per-attempt tokens and database publication locks prevent duplicate or replaced attempts from publishing.

Shared ledger warnings and cumulative status counts are refreshed once per job, separately from financial charts. Comparison, PDF and Excel overlay this shared metadata onto saved reports. An invalid record with no valid month can therefore update its warning without rebuilding historical financial totals. A failed metadata update remains pending for retry while independent financial months continue. Each source extraction uses a consistent read; changes that commit after a preparation or generation read remain in the journal for the next refresh.

### Worker deployment

1. Wait for any old refresh worker to finish, then apply the three SQL files above through the normal deployment process. There is no automatic schema change on page load. Until both refresh/tracking migrations are applied, normal report viewing works and Refresh explains that setup is needed. The account applying tracking needs TRIGGER and index/table creation permissions. The source/tracking tables must use InnoDB. The SQL uses single-statement triggers and supports the project’s semicolon-based patch runner on MariaDB 10.5 and MySQL 8+.
2. Use a PHP CLI binary with the same extensions and configuration needed by the application. Set `PHP_CLI_BIN` if auto-detection chooses the wrong executable. PHP must allow `exec` and `proc_open`; the worker uses the same installation's `.env` and company database.
3. Refresh launches `php index.php Monthly_Sales_V2_Refresh_Job run <job-id>` as a detached process. For reliable recovery even while everyone is away, configure the following server cron entry using absolute paths and the application service user:

```cron
* * * * * cd /path/to/application && /path/to/php index.php Monthly_Sales_V2_Refresh_Job run >> /path/to/worker.log 2>&1
```

The CLI route rejects web requests. With no active job the cron command exits immediately. The worker lock prevents cron and on-demand launches from processing the same job concurrently. Without cron, a lost worker is retried when an authorized user next loads or polls the report; a healthy detached worker continues after the page closes. Failed worker startup is shown as an error rather than falling back to inline calculation.

`MONTHLY_SALES_REFRESH_STEP_TIMEOUT` sets the total seconds allowed for a single month check or generation, default **300**, bounded to **30–1800**. The calculator retains its separate **180-second** limit. Measure production extraction and calculation time before adjusting these limits. Worker PHP memory defaults to 512 MB. Worker errors use the application error log; queue rows store safe user-facing error messages. No production database or cron configuration is changed by committing this code.

## Verification

```sh
python3 -m unittest discover -s tests/monthly_sales_v2 -p 'test_*.py' -v
node --test tests/monthly_sales_v2/aggregate_v7.test.mjs tests/monthly_sales_v2/pdf_chart_selection.test.mjs tests/monthly_sales_v2/refresh_progress.test.mjs
php tests/monthly_sales_v2/refresh_access_test.php
php tests/monthly_sales_v2/refresh_worker_config_test.php
python3 -m unittest discover -s tests/monthly_sales -p 'test_*.py' -v
```

The regression suite covers incomplete-history exclusions with preserved cash, current-stage reclassification by creation month, current amounts and later amendments, duplicate history, multi-product attribution, invalid/other cash directions, deleted-booking cash attribution, XLSX numeric values, lifecycle profitability and period aggregation. Browser checks should cover desktop/mobile, generation permissions, missing-month messages, and selected PDF sections with independent periods. Database-backed acceptance still requires the intended environment and V2 migration.

The refresh integration suite uses an explicitly supplied disposable local MariaDB socket, creates its own random database and drops only that database. It never reads the application `.env`:

```sh
HGGG_REFRESH_TEST_SOCKET=/path/to/disposable/mysql.sock php tests/monthly_sales_v2/refresh_queue_test.php
```

It exercises real detached workers, initial validation, immediate no-op Refresh, selective historical late-cost updates, direct SQL capture, ignored unrelated edits, moved dates, shared warning refresh, hard deletes, out-of-order commits, version fencing, explicit Full rebuild, failure isolation, deadlines and worker crash recovery. The browser suite verifies popup restoration, completion, retries and view-only behavior.
