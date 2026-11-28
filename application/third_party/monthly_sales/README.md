# Monthly Sales Report

Open **Reports → Monthly Sales Report**. The menu defaults to Owner access and can be configured through the existing navigation permissions. Downloads also require the Reports export permission.

Apply `application/sql/20261126_Create_Monthly_Sales_Reports.sql` through `php index.php run_sql_patches` if the report tables do not exist. The web worker needs Node.js 18+, Python 3.9+, and Chrome or Chromium for direct PDF downloads. Set `MONTHLY_SALES_NODE` and `MONTHLY_SALES_PYTHON` in the web worker environment or the project’s .env file when the binaries aren't on its PATH. Set `MONTHLY_SALES_CHROME` to the browser executable path if Chrome or Chromium is installed outside its standard locations. PDF export renders the selected dashboard sections on the server and downloads the result. Generation runs within the request with a 180-second engine limit, so configure any web proxy and PHP worker timeouts accordingly.

Select a month and click **Generate / Regenerate**. The report reads a consistent database snapshot of booking confirmations, their product links, the product catalogue, approved payment transactions and available booking audit history. Earlier approved customer receipts establish which bookings were previously confirmed, so the immediately preceding report does not need to be generated first. Rebuilding a month marks later published reports stale. Regenerate them from the database when needed.

The application stores one current revision per month, the revision history, source checksums and private calculation state. Comparisons and exports use stored results. Sales targets use the configured monthly agent targets, summed at company level and grouped by current team membership using the existing booking team labels.

The first approved customer receipt establishes the sales month, even if staff created the booking record later. The calculator uses the end-of-day contract value when a receipt and a price edit share a date and flags this in the report. Consecutive, reconciled edits after confirmation contribute their net change to the month. An approved receipt after a known cancellation contributes to cash collections and does not confirm a sale.

The application has no verified retained-fee history for paid cancellations. The report blocks publication when an in-scope cancellation needs that amount, or when a payment or booking value needed for the report cannot be established. Existing published revisions remain available after a failed attempt. Outstanding balances remain unavailable pending verified historical coverage.

This integrates the package's reference calculation path. Before certifying historical balances, reconcile real exports against known months, implement the canonical historical event ledger and verified opening-state import, and establish a durable upload and replay workflow. No separate Express service or PostgreSQL database is required for the CodeIgniter integration.
