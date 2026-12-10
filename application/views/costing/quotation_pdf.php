<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Customer-facing Quotation PDF (Dompdf). Layout mirrors the Booking Confirmation
 * PDF (application/views/booking/booking_confirmation.php): embedded logo header,
 * company block, title + No. row, a details table, itemised rows (here: the per-day
 * itinerary), a per-item "Package Includes" list with each line's selling price,
 * and a totals footer. All prices are the customer-facing selling price in MYR —
 * raw cost, margin %, currency snapshot, and profit stay internal and are NOT rendered.
 *
 * When the package has hotel-pricing / flight-schedule data (the 9 Sep 2026
 * feedback screenshot), an ADDITIONAL page is appended showing those tables — it
 * augments this quotation, it does not replace the item/itinerary layout above.
 */
$company    = isset($company) && is_array($company) ? $company : array();
$booking    = isset($booking) ? $booking : array();
$package    = isset($package) ? $package : array();
$itinerary    = isset($itinerary) ? $itinerary : array();
$items        = isset($items) ? $items : array();
$combinations = isset($combinations) ? $combinations : array();
$financials   = isset($financials) ? $financials : array();
$quote_hotels  = isset($quote_hotels) && is_array($quote_hotels) ? $quote_hotels : array();
$quote_flights = isset($quote_flights) && is_array($quote_flights) ? $quote_flights : array();
$quote_flight_options = isset($quote_flight_options) && is_array($quote_flight_options) ? $quote_flight_options : array();
$quote_meta    = isset($quote_meta) && is_array($quote_meta) ? $quote_meta : array();
$public_ref   = isset($public_ref) ? $public_ref : '';

$CompanyName    = isset($company['Name']) ? $company['Name'] : 'HolidayGoGoGo';
$CompanyReg     = isset($company['RegistrationNumber']) ? $company['RegistrationNumber'] : '';
$CompanyLicense = isset($company['LicenseNumber']) ? $company['LicenseNumber'] : '';
// Prefer the dated address (matches Booking Confirmation PDF); fall back to DB.
$CompanyAddress = isset($CompanyAddress) && $CompanyAddress !== ''
    ? $CompanyAddress
    : (isset($company['Address']) ? $company['Address'] : '');
$CompanyWebsite = isset($company['Website']) ? $company['Website'] : '';

$PackageName   = isset($package['name']) ? $package['name'] : '-';
// #9 Sales Person replaces the internal Tour Code on the customer quotation.
$SalesPerson   = isset($package['sales_person']) && $package['sales_person'] !== '' ? $package['sales_person'] : '-';
// Sales person's contact number, shown beside their name on the quotation.
$SalesPersonContact = isset($package['sales_person_contact']) ? trim((string) $package['sales_person_contact']) : '';
// Quotation validity date ("Valid until"), set on the wizard's step 1. Blank = hidden.
$ValidUntil = !empty($package['validity_date']) && strtotime($package['validity_date'])
    ? strtoupper(date('d M Y', strtotime($package['validity_date'])))
    : '';
// Step 1 free-text description, shown under the Pricing per person table. Blank = hidden.
$PackageDescription = isset($package['description']) ? trim((string) $package['description']) : '';
$TourIntro = isset($itinerary_tour_intro) ? (string) $itinerary_tour_intro : '';
$DurationDays  = (int) (isset($package['duration_days']) ? $package['duration_days'] : 0);
$DurationNights = (int) (isset($package['duration_nights']) ? $package['duration_nights'] : 0);
$TotalPax      = (int) (isset($booking['total_pax']) ? $booking['total_pax'] : 0);
// Total shown to the customer: additive combination total when combinations
// exist, else the legacy internal revenue (passed as total_selling by the model).
$TotalSelling  = isset($total_selling)
    ? (float) $total_selling
    : (float) (isset($financials['total_revenue']) ? $financials['total_revenue'] : 0);
$HasCombinations = !empty($combinations);

// #2 / #9 Travel Date as a start–end range.
$TravelStart = !empty($booking['travel_date']) && strtotime($booking['travel_date'])
    ? strtoupper(date('d M Y', strtotime($booking['travel_date'])))
    : '-';
$TravelEnd = !empty($booking['travel_date_end']) && strtotime($booking['travel_date_end'])
    ? strtoupper(date('d M Y', strtotime($booking['travel_date_end'])))
    : '';
$TravelDate = ($TravelEnd !== '' && $TravelEnd !== $TravelStart)
    ? ($TravelStart . ' – ' . $TravelEnd)
    : $TravelStart;
$InsertDate = strtoupper(date('d M Y'));

// Embedded logo (same asset the Booking Confirmation uses).
$logoSrc = '';
$logoPath = FCPATH . 'assets/image/pdflogo-new.jpeg';
if (is_file($logoPath)) {
    $logoSrc = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));
}

// ---- Hotel / flight extra page (screenshot layout). Only rendered when the
// package carries any of this data, so legacy quotations are untouched. --------
$this->load->helper('costing_quote');
$this->load->helper('voucher_image');
$qm = $quote_meta;
$qv = function ($key) use ($qm) {
    return isset($qm[$key]) && $qm[$key] !== null ? trim((string) $qm[$key]) : '';
};
// #9 (16 Oct 2026): the customer quotation "No :" shows the internal tour code
// (qu-YYMM-XXXX). Legacy packages with no tour code fall back to the booking-based
// public ref so the field is never blank.
$TourCode       = isset($package['tour_code']) && $package['tour_code'] !== '' ? $package['tour_code'] : $public_ref;
$CustomerName   = isset($package['customer_name']) && $package['customer_name'] !== '' ? $package['customer_name'] : '-';
$PricingBasis   = $qv('quote_pricing_basis');
$TravelDateNote = $qv('quote_travel_date_note');
// Hotel note is rich-text (TinyMCE) HTML now — blank editor markup renders nothing.
$HotelNote      = costing_itinerary_html_is_blank($qv('quote_hotel_note')) ? '' : $qv('quote_hotel_note');
// 5 Oct 2026: first-column title (Hotel / Room Type) + Single Supp on/off.
$HotelTitleLabel = costing_quote_normalize_hotel_title_label($qv('quote_hotel_title_label'));
$ShowSingleSupp  = costing_quote_single_supp_enabled(
    isset($qm['quote_show_single_supp']) ? $qm['quote_show_single_supp'] : null
);
$money2 = function ($value) {
    return 'RM ' . number_format((float) $value, 2, '.', ',');
};

// 4.3 Flight mode: none hides the flight section, include shows schedule only,
// FIT/GIT show schedule + pricing.
$FlightMode    = costing_quote_normalize_flight_mode($qv('quote_flight_mode'));
$ShowFlight    = costing_quote_flight_mode_shows_section($FlightMode);
$FlightPricing = costing_quote_flight_mode_shows_pricing($FlightMode);

// 4.2 Hotel pricing columns + per-column prices per hotel row (fallback to the
// legacy single twin/triple column for pre-rework data).
$HotelColumns = costing_quote_hotel_columns_normalize($qv('quote_hotel_columns'));
$HotelColCount = count($HotelColumns);
$HotelRows = array();
foreach ($quote_hotels as $h) {
    $hname = trim((string) (isset($h['hotel_name']) ? $h['hotel_name'] : ''));
    $prices = costing_quote_hotel_prices_normalize(
        (isset($h['prices_json']) && $h['prices_json'] !== null && $h['prices_json'] !== '')
            ? $h['prices_json']
            : array(isset($h['twin_triple_price']) ? $h['twin_triple_price'] : null),
        $HotelColCount
    );
    $single = isset($h['single_supp_price']) && $h['single_supp_price'] !== null && $h['single_supp_price'] !== '' ? $h['single_supp_price'] : null;
    $all_null = ($single === null);
    foreach ($prices as $p) { if ($p !== null) { $all_null = false; break; } }
    if ($hname === '' && $all_null) { continue; }
    $HotelRows[] = array('name' => $hname, 'prices' => $prices, 'single' => $single);
}
// Auto-collapse the Single Supp column when no hotel actually provided a value
// (5 Oct 2026: some hotels don't give single supp — drop the all-dash column).
$ShowSingleSupp = $ShowSingleSupp && costing_quote_hotel_rows_have_single_supp($HotelRows);

// Keep the original pricing table first, followed by independent add-on tables.
$PricingTables = array(array(
    'title' => costing_quote_normalize_pricing_title($qv('quote_pricing_title')), 'primary' => true,
    'columns' => $HotelColumns, 'title_label' => $HotelTitleLabel,
    'show_single' => $ShowSingleSupp, 'rows' => $HotelRows, 'note' => $HotelNote,
));
foreach (costing_quote_extra_tables_normalize($qv('quote_extra_tables')) as $table) {
    $rows = array();
    foreach ($table['hotels'] as $row) {
        $rows[] = array('name' => $row['hotel_name'], 'prices' => $row['prices'], 'single' => $row['single_supp_price']);
    }
    $note_html = $table['note'];
    if ($note_html === strip_tags($note_html)) { $note_html = nl2br(html_escape($note_html)); }
    $PricingTables[] = array(
        'title' => $table['title'] !== '' ? $table['title'] : 'Additional pricing', 'primary' => false,
        'columns' => $table['columns'], 'title_label' => $table['titleLabel'],
        'show_single' => $table['showSingleSupp'] && costing_quote_hotel_rows_have_single_supp($rows),
        'rows' => $rows, 'note' => inline_voucher_images_html(sanitize_voucher_content_html($note_html)),
    );
}

// 4.4 Flight OPTIONS (each: title/airline + own schedule + pricing). Legacy data
// without options falls back to a single option built from the package-level
// flight fields + the flat flight rows.
$FlightOptions = array();
foreach ($quote_flight_options as $opt) {
    $rows = array();
    foreach ((array) (isset($opt['flights']) ? $opt['flights'] : array()) as $f) {
        $cells = array(
            isset($f['travel_date']) ? $f['travel_date'] : '',
            isset($f['sector']) ? $f['sector'] : '',
            isset($f['flight_no']) ? $f['flight_no'] : '',
            isset($f['timing']) ? $f['timing'] : '',
            isset($f['duration']) ? $f['duration'] : '',
        );
        $blank = true;
        foreach ($cells as $c) { if (trim((string) $c) !== '') { $blank = false; break; } }
        if (!$blank) { $rows[] = $cells; }
    }
    $FlightOptions[] = array(
        'title'         => trim((string) (isset($opt['title']) ? $opt['title'] : '')),
        'airline'       => trim((string) (isset($opt['airline']) ? $opt['airline'] : '')),
        'price'         => (isset($opt['price']) && $opt['price'] !== null && $opt['price'] !== '') ? (float) $opt['price'] : null,
        'fare_includes' => trim((string) (isset($opt['fare_includes']) ? $opt['fare_includes'] : '')),
        'fare_expiry'   => trim((string) (isset($opt['fare_expiry']) ? $opt['fare_expiry'] : '')),
        'rows'          => $rows,
    );
}
if (empty($FlightOptions)) {
    // Legacy fallback: one option from the old package-level flight fields.
    $legacy_rows = array();
    foreach ($quote_flights as $f) {
        $cells = array(
            isset($f['travel_date']) ? $f['travel_date'] : '',
            isset($f['sector']) ? $f['sector'] : '',
            isset($f['flight_no']) ? $f['flight_no'] : '',
            isset($f['timing']) ? $f['timing'] : '',
            isset($f['duration']) ? $f['duration'] : '',
        );
        $blank = true;
        foreach ($cells as $c) { if (trim((string) $c) !== '') { $blank = false; break; } }
        if (!$blank) { $legacy_rows[] = $cells; }
    }
    $FlightOptions[] = array(
        'title'         => $qv('quote_flight_title'),
        'airline'       => '',
        'price'         => (isset($qm['quote_flight_price']) && $qm['quote_flight_price'] !== null && $qm['quote_flight_price'] !== '') ? (float) $qm['quote_flight_price'] : null,
        'fare_includes' => $qv('quote_flight_fare_note'),
        'fare_expiry'   => $qv('quote_flight_expiry'),
        'rows'          => $legacy_rows,
    );
}

// The hotel/flight page is always appended to the quotation. Empty tables show a
// "to be confirmed" placeholder row. The footer falls back to the default
// boilerplate only when it was never saved (NULL); a deliberately cleared footer
// ('') renders nothing. Pass the raw value (NOT $qv, which collapses NULL to '')
// so never-saved and deliberately-cleared stay distinct. Footer is rich-text HTML.
$ShowLogisticsPage = true;
$FooterNotesHtml = costing_quote_footer_notes_html(
    array_key_exists('quote_footer_notes', $qm) ? $qm['quote_footer_notes'] : null
);
?>
<html><head>
    <meta charset="utf-8">
    <title>Quotation <?php echo html_escape($TourCode); ?></title>
</head><style type="text/css">
    /* Use one font for mixed-language text, including pasted rich text. */
    body, body * {
        font-family: cjk, "DejaVu Sans", sans-serif !important;
        /* An italic request would fall back to a different font. */
        font-style: normal !important;
    }
    body {
        font-size: 13px;
        font-weight: 400;
        padding-left: 10px;
        padding-right: 10px;
        /* break-word is inherited, so this makes every rich-text block (tour intro,
           footer notes, Notes & Terms) wrap long Chinese (CJK) runs — which have no
           whitespace for DomPDF to break on — instead of overflowing the page edge. */
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    h1 { font-size: 24px; text-align: center; margin-top: 0px; margin-bottom: 5px; }
    h3 { font-size: 16px; margin: 0px; margin-bottom: 5px; }
    p { margin-top: 0px; margin-bottom: 2px; }
    ul, ol { text-align: left; }
    /* Dompdf's drawn bullets sit above the CJK text baseline. Render markers as
       text in the same font instead, keeping wrapped lines and nested lists indented. */
    ul > li { list-style-type: none; position: relative; }
    ul > li:before { content: "\2022"; position: absolute; left: -1em; top: 0; }
    ul ul > li:before, ol ul > li:before { content: "\25E6"; }
    ul ul ul > li:before, ul ol ul > li:before,
    ol ul ul > li:before, ol ol ul > li:before { content: "\25AA"; }
    .margin-top-10 { margin-top: 10px; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .small-font { font-size: 13px; }
    .red { color: #c0392b; }
    table.kv, table.data { width: 100%; border-collapse: collapse; }
    /* break-word so CJK (Chinese) text wraps inside a cell. DomPDF's line-break
       pattern only splits on whitespace/hyphens, and Chinese runs have neither, so
       a whole sentence is one unbreakable "word" that overflows the cell/page edge
       unless break-word lets it wrap between characters (verified multibyte-safe). */
    table.kv td { border: 1px solid #444; padding: 5px 8px; font-size: 12px; vertical-align: top; word-wrap: break-word; overflow-wrap: break-word; }
    table.kv td.k { width: 26%; background: #f2f2f2; }
    table.data th, table.data td { border: 1px solid #444; padding: 5px 8px; font-size: 12px; word-wrap: break-word; overflow-wrap: break-word; }
    table.data th { background: #d9d9d9; text-align: center; }
    .section-title { text-align: center; margin: 14px 0 6px 0; page-break-after: avoid; }
    .note-row td { background: #f7f7f7; }
    /* Hotel note is rich-text now; drop the editor's <p> margins so it stays a tight note line. */
    .note-row td p { margin: 0; }
    .pricing-description { margin-top: 6px; font-size: 11px; line-height: 1.4; }
    .tour-intro { margin-top: 8px; font-size: 11px; page-break-inside: avoid; }
    .tour-intro, .tour-intro *,
    .hotel-pricing, .hotel-pricing * { color: #000 !important; }
    .flight-option { page-break-inside: avoid; }
    .flight-option .section-title { page-break-after: avoid; }
    .footer-notes { margin-top: 14px; }
    .footer-notes p { font-size: 11px; margin-bottom: 4px; }
    body * { font-weight: inherit; }
    h1, h3, th, strong, b, table.kv td.k, .section-title,
    .itinerary-table thead, .fare-price-label { font-weight: 900 !important; }
    .quote-content, .quote-content *,
    .tour-intro, .tour-intro *,
    .hotel-pricing .note-row td { font-weight: 400 !important; }
    /* Leave room for the company address to wrap above the repeating divider. */
    @page { margin: 182px 40px 95px 40px; }
    #pdf-header { position: fixed; top: -162px; left: 0px; right: 0px; height: 152px; }
    #pdf-footer { position: fixed; bottom: -78px; left: 0px; right: 0px; height: 68px; }
</style><body>
    <!-- Repeats on every page (fixed) -->
    <div id="pdf-header">
        <table>
            <tr>
                <?php if ($logoSrc !== '') { ?>
                    <td style="width:15%"><img src="<?php echo $logoSrc; ?>" style="width:160px;"></td>
                <?php } ?>
                <td style="width:85%; text-align: center;">
                    <h1><?php echo html_escape($CompanyName); ?></h1>
                    <small>(Co. Reg. No. - <?php echo html_escape($CompanyReg); ?> | Travel Agent License No. - <?php echo html_escape($CompanyLicense); ?>)</small>
                    <p class="text-center small-font"><small>Address : <?php echo html_escape($CompanyAddress); ?></small></p>
                    <p class="text-center small-font"><small>Website : <?php echo html_escape($CompanyWebsite); ?></small></p>
                </td>
            </tr>
        </table>
        <hr class="margin-top-10">
    </div>

    <!-- Repeats on every page (fixed) -->
    <div id="pdf-footer">
        <hr style="margin-bottom:5px;">
        <p style="font-size:12px; text-align:center;">This Is A Computer Generated Quotation. No Signature Required.</p>
    </div>

    <table style="width:100%;">
        <tr>
            <th style="width:30%;"></th>
            <th style="width:40%;"><h3 class="text-center">Tour Quotation</h3></th>
            <th style="width:30%; text-align:right;">No : <span class="quote-content"><?php echo html_escape($TourCode); ?></span></th>
        </tr>
    </table>

    <?php
    // Feedback 28 Sep 2026: the "Custom Quotation" title + No. row is kept, but the
    // Tour Package / Duration / Date / Travel Date / No. Of Pax / Sales Person
    // details table below it is NOT rendered — with the pricing breakdown gone it
    // left a near-empty first page, and every one of those fields is repeated on
    // the Hotel & Flight logistics page's key/value table below. $PackageName /
    // $TravelDate / $InsertDate remain available for internal callers.
    ?>

    <?php
    // Feedback 18 Sep 2026 (item 5): the per-item PRICING BREAKDOWN (the "Package
    // Options" list with each combination's per-pax/total price and its cost-item
    // names, and the legacy flat "Package Includes" price list) is intentionally
    // NOT rendered on the customer quotation. The detailed pricing stays internal
    // in the Costing Template; the customer sees prices only on the Hotel & Flight
    // table below, alongside the Itinerary, Inclusions, Exclusions and T&C.
    // $combinations / $items / $TotalSelling remain available for internal callers.
    ?>

    <!-- EXTRA PAGE: Hotel pricing + flight schedule (screenshot layout). Appended
         only when the package carries this data — augments, never replaces. -->
    <?php if ($ShowLogisticsPage) { ?>
    <div>
        <!-- Key / value details -->
        <table class="kv">
            <tr>
                <td class="k">SALES PERSON</td>
                <td><?php
                    echo html_escape($SalesPerson);
                    if ($SalesPersonContact !== '') {
                        echo ' (' . html_escape($SalesPersonContact) . ')';
                    }
                ?></td>
            </tr>
            <tr>
                <td class="k">TOUR PACKAGE</td>
                <td><?php echo html_escape($PackageName); ?></td>
            </tr>
            <tr>
                <td class="k">CUSTOMER NAME</td>
                <td><?php echo html_escape($CustomerName); ?></td>
            </tr>
            <tr>
                <td class="k">TRAVEL DATE</td>
                <td>
                    <?php echo html_escape($TravelDate); ?>
                    <?php if ($TravelDateNote !== '') { ?>
                        <span class="red">Note: <?php echo html_escape($TravelDateNote); ?></span>
                    <?php } ?>
                </td>
            </tr>
            <tr>
                <td class="k">TOTAL PAX</td>
                <td><?php echo $PricingBasis !== '' ? html_escape($PricingBasis) : ($TotalPax > 0 ? ($TotalPax . 'pax') : '-'); ?></td>
            </tr>
            <?php if ($ValidUntil !== '') { ?>
            <tr>
                <td class="k">VALID UNTIL</td>
                <td><?php echo html_escape($ValidUntil); ?></td>
            </tr>
            <?php } ?>
        </table>

        <?php if (!costing_itinerary_html_is_blank($TourIntro)) { ?>
            <div class="tour-intro"><?php echo $TourIntro; ?></div>
        <?php } ?>

        <!-- Hotel pricing (dynamic columns — 4.2) -->
        <?php foreach ($PricingTables as $pricing_table) {
            $HotelColumns = $pricing_table['columns'];
            $HotelColCount = count($HotelColumns);
            $HotelTitleLabel = $pricing_table['title_label'];
            $ShowSingleSupp = $pricing_table['show_single'];
            $HotelRows = $pricing_table['rows'];
            $HotelNote = $pricing_table['note'];
        ?>
        <div class="section-title">
            <?php echo html_escape($pricing_table['title']); ?><?php if ($pricing_table['primary'] && $PricingBasis !== '') { ?> <span class="quote-content">(Quoted based on <span class="red"><?php echo html_escape($PricingBasis); ?></span>)</span><?php } ?>
        </div>
        <?php $hotel_colspan = 1 + $HotelColCount + ($ShowSingleSupp ? 1 : 0); ?>
        <table class="data hotel-pricing">
            <thead>
                <tr>
                    <th style="text-align:left;"><?php echo html_escape($HotelTitleLabel); ?></th>
                    <?php foreach ($HotelColumns as $col_label) { ?>
                        <th><?php echo html_escape($col_label); ?> (RM)</th>
                    <?php } ?>
                    <?php if ($ShowSingleSupp) { ?><th>Single Supp (RM)</th><?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($HotelRows)) { ?>
                    <tr><td colspan="<?php echo $hotel_colspan; ?>" class="text-center"><?php echo $pricing_table['primary'] ? 'Hotel pricing to be confirmed.' : 'Pricing to be confirmed.'; ?></td></tr>
                <?php } else { foreach ($HotelRows as $h) { ?>
                    <tr>
                        <td><?php
                            // A row may list several hotels (one per line) sharing one price — stack them.
                            $hotel_names = costing_quote_hotel_names_split($h['name']);
                            echo $hotel_names ? implode('<br>', array_map('html_escape', $hotel_names)) : '-';
                        ?></td>
                        <?php foreach ($h['prices'] as $price) { ?>
                            <td class="text-center"><?php echo $price !== null ? $money2($price) : '-'; ?></td>
                        <?php } ?>
                        <?php if ($ShowSingleSupp) { ?><td class="text-center"><?php echo $h['single'] !== null ? $money2($h['single']) : '-'; ?></td><?php } ?>
                    </tr>
                <?php } } ?>
                <?php if ($HotelNote !== '') { ?>
                    <tr class="note-row"><td colspan="<?php echo $hotel_colspan; ?>" class="text-center"><?php echo $HotelNote; ?></td></tr>
                <?php } ?>
            </tbody>
        </table>

        <?php } ?>

        <?php if ($PackageDescription !== '') { ?>
            <div class="pricing-description"><?php echo nl2br(html_escape($PackageDescription)); ?></div>
        <?php } ?>

        <!-- Flight (mode-driven; multiple airline options — 4.3 / 4.4) -->
        <?php if ($ShowFlight) { $opt_no = 0; foreach ($FlightOptions as $opt) { $opt_no++;
            $opt_heading = $opt['title'] !== '' ? $opt['title'] : ('Flight Option ' . $opt_no);
            if ($opt['airline'] !== '') { $opt_heading .= ' — ' . $opt['airline']; }
        ?>
        <div class="flight-option">
            <div class="section-title"><?php echo html_escape(strtoupper($opt_heading)); ?></div>
            <table class="data">
                <thead>
                    <tr>
                        <th>Travel Date</th>
                        <th>Sector</th>
                        <th>Flight No</th>
                        <th>Timing</th>
                        <th>Duration</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($opt['rows'])) { ?>
                        <tr><td colspan="5" class="text-center">Flight schedule to be confirmed.</td></tr>
                    <?php } else { foreach ($opt['rows'] as $cells) { ?>
                        <tr>
                            <?php foreach ($cells as $c) { ?>
                                <td class="text-center"><?php echo html_escape(trim((string) $c) !== '' ? $c : '-'); ?></td>
                            <?php } ?>
                        </tr>
                    <?php } } ?>
                    <?php if ($FlightPricing) { ?>
                        <?php if ($opt['price'] !== null) { ?>
                            <tr>
                                <td colspan="4" class="fare-price-label text-right">Price per person (Adult / Child)</td>
                                <td class="text-center"><?php echo $money2($opt['price']); ?></td>
                            </tr>
                        <?php } ?>
                        <?php if ($opt['fare_includes'] !== '') { ?>
                            <tr class="note-row"><td colspan="5" class="text-center">Fare quote includes <?php echo html_escape($opt['fare_includes']); ?></td></tr>
                        <?php } ?>
                        <?php if ($opt['fare_expiry'] !== '') { ?>
                            <tr class="note-row"><td colspan="5" class="text-center"><?php echo html_escape($opt['fare_expiry']); ?></td></tr>
                        <?php } ?>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } } ?>

        <!-- Rich-text footer notes -->
        <?php if ($FooterNotesHtml !== '') { ?>
            <div class="footer-notes quote-content"><?php echo $FooterNotesHtml; ?></div>
        <?php } ?>
    </div>
    <?php } ?>

    <!-- PAGE: Itinerary -->
    <div style="page-break-before: always;">
        <h3 class="text-center" style="margin-bottom:5px;"><?php echo html_escape($PackageName); ?> — Itinerary</h3>
        <p class="text-center small-font" style="margin-bottom:8px;"><?php echo $DurationDays; ?> Days / <?php echo $DurationNights; ?> Nights</p>
        <!-- ONE table for the whole itinerary (header row in <thead> so it repeats
             on every page). Rendering each day as its OWN table made any day that
             flowed onto a continuation page recompute its column widths on its own
             and get them wrong — the Day cell ballooned and shoved the Itinerary /
             Details columns right, so days on later pages no longer lined up with
             days on the first. A single fixed-layout table keeps one column model
             across page breaks; page-break-inside:avoid on each <tr> keeps a day
             from splitting mid-row. The content cells set word-wrap:break-word so
             long Chinese (CJK) itinerary text — which has no spaces for DomPDF to
             break on — wraps inside the column instead of overflowing the page. -->
        <table class="itinerary-table" style="width:100%; table-layout:fixed; border-collapse:collapse;">
            <thead>
                <tr style="font-size:13px;">
                    <td style="width:8%; border-top:1px solid #000; border-bottom:1px solid #000; padding:4px 5px;">Day</td>
                    <td style="width:32%; border-top:1px solid #000; border-bottom:1px solid #000; padding:4px 5px;">Itinerary</td>
                    <td style="width:60%; border-top:1px solid #000; border-bottom:1px solid #000; padding:4px 5px;">Details</td>
                </tr>
            </thead>
            <tbody>
        <?php if (empty($itinerary)) { ?>
                <tr><td colspan="3" style="text-align:center; padding:10px; font-size:11px;">Itinerary details to be confirmed.</td></tr>
        <?php } else {
            $this->load->helper('costing_itinerary');
            foreach ($itinerary as $day) {
                $meals = costing_meal_plan_labels(isset($day['meal_plan']) ? $day['meal_plan'] : ''); ?>
                <tr style="vertical-align:baseline; font-size:11px; page-break-inside:avoid;">
                    <td style="padding:6px 5px;"><strong>Day <?php echo (int) $day['day_number']; ?></strong></td>
                    <td style="padding:6px 5px; word-wrap:break-word; overflow-wrap:break-word;"><strong><?php echo html_escape(isset($day['title']) ? $day['title'] : ''); ?></strong></td>
                    <td style="padding:6px 5px; word-wrap:break-word; overflow-wrap:break-word;">
                        <div class="quote-content"><?php echo isset($day['description']) ? $day['description'] : ''; ?></div>
                        <?php if (!empty($meals)) { ?>
                            <div style="margin-top:4px;">Meal Plan: <?php echo html_escape(implode(', ', $meals)); ?></div>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        <?php } ?>
            </tbody>
        </table>
        <?php

        // Itinerary-wide Notes & Terms — four separate sections (Include / Exclude
        // / Important Notes / Terms & Conditions) shown once beneath the day-by-day
        // plan. Each section supplies its own heading here; only non-blank sections
        // print.
        $itin_meta = isset($itinerary_meta) ? $itinerary_meta : array();
        $itin_sections = array(
            'include'         => 'Include',
            'exclude'         => 'Exclude',
            'important_notes' => 'Important Notes',
            'terms'           => 'Terms &amp; Conditions',
        );
        $itin_section_rows = array();
        foreach ($itin_sections as $sec_key => $sec_label) {
            $sec_html = isset($itin_meta[$sec_key]) ? (string) $itin_meta[$sec_key] : '';
            if (trim(strip_tags($sec_html, '<img>')) !== '' || stripos($sec_html, '<img') !== false) {
                // Each section is its OWN page-break-inside:avoid block so its bullet
                // list is kept whole on a single page instead of spilling across a
                // page boundary (e.g. "Exclude" splitting mid-list). If a section is
                // genuinely taller than a page DomPDF still splits it (block divs
                // flow/split, unlike an unbreakable one-row table), so no blank pages.
                $itin_section_rows[] = '<div style="page-break-inside:avoid; margin-top:8px;">'
                    . '<p style="margin:6px 0 2px;"><strong>' . $sec_label . '</strong></p>'
                    . '<div class="quote-content">' . $sec_html . '</div></div>';
            }
        }
        // Render as plain block divs, NOT a single-row table. A one-<tr> table holding
        // all four sections is an unbreakable unit to DomPDF: when the notes are taller
        // than a page it keeps advancing to the next page trying to fit the whole row,
        // leaving blank pages behind before finally splitting it. Block divs flow and
        // page-break naturally.
        if (!empty($itin_section_rows)) { ?>
            <div style="font-size:11px;"><?php echo implode('', $itin_section_rows); ?></div>
        <?php } ?>
    </div>
</body></html>
