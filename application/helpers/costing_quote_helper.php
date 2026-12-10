<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pure helpers for the Costing Quotation hotel-pricing + flight-schedule tables
 * (the customer-facing Quotation PDF, screenshot layout from the 9 Sep 2026
 * feedback). Each HOTEL row is a name + twin/triple price + single supplement;
 * each FLIGHT row is a travel date + sector + flight no + timing + duration. The
 * surrounding free-text (pricing basis, notes, expiry, flight fare price) applies
 * to the WHOLE quote and lives on costing_packages.
 *
 * Kept free of the CI super-object so the model can reuse them and PHPUnit can
 * drive them directly. Most values are plain text; the Hotel note and Footer
 * notes are rich-text (TinyMCE) HTML and reuse the itinerary blank-detector, so
 * an empty editor ("<p></p>") counts as blank rather than content.
 */

// Hotel note + Footer notes share the itinerary's rich-text blank-detector
// (costing_itinerary_html_is_blank). Both helpers are function_exists-guarded,
// so this require is safe under CI's loader and under PHPUnit.
require_once __DIR__ . '/costing_itinerary_helper.php';

if (!function_exists('costing_quote_price_normalize')) {
    /**
     * Normalise a posted price into a float, or null when blank/non-numeric.
     * Accepts "1,999", "RM 1999", "1999.00", etc.
     *
     * @param mixed $value
     * @return float|null
     */
    function costing_quote_price_normalize($value)
    {
        if (is_array($value)) {
            return null;
        }
        $clean = preg_replace('/[^0-9.\-]/', '', (string) $value);
        if ($clean === '' || $clean === '-' || $clean === '.') {
            return null;
        }
        if (!is_numeric($clean)) {
            return null;
        }
        return round((float) $clean, 2);
    }
}

if (!function_exists('costing_quote_hotel_names_split')) {
    /**
     * Split a hotel-name cell into its individual hotel names (14 Oct 2026: a
     * single price row can list MULTIPLE interchangeable hotels, one per line,
     * all sharing that row's prices). Splits on CRLF / CR / LF, trims each line
     * and drops blanks. Single render/normalise source of truth for both the
     * editor round-trip and the stacked PDF cell.
     *
     * @param mixed $value
     * @return string[]
     */
    function costing_quote_hotel_names_split($value)
    {
        if (is_array($value)) {
            $value = implode("\n", $value);
        }
        $out = array();
        foreach (preg_split('/\r\n|\r|\n/', (string) $value) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $out[] = $line;
            }
        }
        return $out;
    }
}

if (!function_exists('costing_quote_hotel_prepare_row')) {
    /**
     * Normalise one posted hotel row into an insert-ready shape. 'is_empty' is
     * true only when the name AND both prices are blank, so the caller can skip
     * the row entirely.
     *
     * @param array $row
     * @return array {hotel_name:?string, twin_triple_price:?float, single_supp_price:?float, is_empty:bool}
     */
    function costing_quote_hotel_prepare_row($row, $col_count = 1)
    {
        $row = (array) $row;

        // A hotel cell may list multiple hotels (one per line); store a clean
        // newline-joined list so blank interior lines never reach the PDF.
        $name  = implode("\n", costing_quote_hotel_names_split(isset($row['hotel_name']) ? $row['hotel_name'] : ''));
        $single = costing_quote_price_normalize(isset($row['single_supp_price']) ? $row['single_supp_price'] : null);

        // Feedback 18 Sep 2026 (4.2): a hotel row can carry a price per configurable
        // pricing column (Twin / Triple / 2–4 Pax …). Prefer the explicit per-column
        // 'prices' array; fall back to the single legacy twin_triple_price column.
        if (array_key_exists('prices', $row)) {
            $prices = costing_quote_hotel_prices_normalize($row['prices'], $col_count);
        } else {
            $prices = costing_quote_hotel_prices_normalize(
                array(isset($row['twin_triple_price']) ? $row['twin_triple_price'] : null),
                $col_count
            );
        }
        $twin = $prices[0]; // legacy first column + PDF fallback

        $all_prices_null = true;
        foreach ($prices as $p) {
            if ($p !== null) { $all_prices_null = false; break; }
        }

        return array(
            'hotel_name'        => $name !== '' ? $name : null,
            'twin_triple_price' => $twin,
            'single_supp_price' => $single,
            'prices_json'       => json_encode($prices),
            'is_empty'          => ($name === '' && $single === null && $all_prices_null),
        );
    }
}

if (!function_exists('costing_quote_hotel_title_presets')) {
    /**
     * Selectable pricing-column titles for the hotel table (feedback 4.2). Users
     * can also type their own; these are just the quick-pick presets.
     *
     * @return string[]
     */
    function costing_quote_hotel_title_presets()
    {
        return array('Twin or Triple', 'Twin', 'Triple', '2–4 Pax', '5–6 Pax', '6–8 Pax');
    }
}

if (!function_exists('costing_quote_normalize_pricing_title')) {
    /** Main pricing table heading, with the legacy title as the default. */
    function costing_quote_normalize_pricing_title($value)
    {
        $value = is_scalar($value) ? trim((string) $value) : '';
        if ($value === '') { return 'Pricing per person'; }
        return function_exists('mb_substr') ? mb_substr($value, 0, 120, 'UTF-8') : substr($value, 0, 120);
    }
}

if (!function_exists('costing_quote_normalize_hotel_title_label')) {
    /**
     * Keep a custom first-column title within the stored VARCHAR(40) limit,
     * defaulting to "Hotel" for blank / legacy values.
     *
     * @param mixed $value
     * @return string
     */
    function costing_quote_normalize_hotel_title_label($value)
    {
        $value = is_scalar($value) ? trim((string) $value) : '';
        if ($value === '') { return 'Hotel'; }
        return function_exists('mb_substr') ? mb_substr($value, 0, 40, 'UTF-8') : substr($value, 0, 40);
    }
}

if (!function_exists('costing_quote_single_supp_enabled')) {
    /**
     * Whether the Single Supplement column is shown on the hotel pricing table
     * (5 Oct 2026 feedback: it can be added on or removed). Defaults to ENABLED so
     * legacy packages (NULL / missing column) keep showing it; only an explicit
     * "0" / "false" turns it off.
     *
     * @param mixed $value
     * @return bool
     */
    function costing_quote_single_supp_enabled($value)
    {
        $value = strtolower(trim((string) $value));
        return $value !== '0' && $value !== 'false';
    }
}

if (!function_exists('costing_quote_hotel_rows_have_single_supp')) {
    /**
     * Whether ANY hotel row actually carries a single-supplement value. The PDF
     * uses this to auto-collapse the Single Supp column when no hotel provided a
     * price (5 Oct 2026 feedback: some hotels don't give single supp, so a column
     * full of dashes is dropped rather than shown). A row's single supp is read
     * from the normalised 'single' key or the raw 'single_supp_price' field;
     * blank / null / '-' all count as "no value".
     *
     * @param array $rows list of hotel rows (normalised {single:?float} or raw)
     * @return bool
     */
    function costing_quote_hotel_rows_have_single_supp($rows)
    {
        if (!is_array($rows)) {
            return false;
        }
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $value = array_key_exists('single', $row)
                ? $row['single']
                : (isset($row['single_supp_price']) ? $row['single_supp_price'] : null);
            if (costing_quote_price_normalize($value) !== null) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('costing_quote_hotel_columns_normalize')) {
    /**
     * Normalise the hotel pricing-column labels (a JSON string or array) into a
     * clean list of at least one label. Blank labels are dropped; an all-blank set
     * falls back to the default single "Twin / Triple" column.
     *
     * @param mixed $value JSON string, array of strings, or array of {label}
     * @return string[]
     */
    function costing_quote_hotel_columns_normalize($value)
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : array($value);
        }
        $out = array();
        foreach ((array) $value as $label) {
            if (is_array($label)) {
                $label = isset($label['label']) ? $label['label'] : '';
            }
            $label = trim((string) $label);
            if ($label !== '') {
                $out[] = $label;
            }
        }
        if (empty($out)) {
            $out = array('Twin / Triple');
        }
        return $out;
    }
}

if (!function_exists('costing_quote_hotel_prices_normalize')) {
    /**
     * Normalise a hotel row's per-column prices (JSON string or array) into exactly
     * $count floats-or-nulls, aligned to the configured pricing columns.
     *
     * @param mixed $value JSON string or array of prices
     * @param int   $count number of pricing columns
     * @return array<int, float|null>
     */
    function costing_quote_hotel_prices_normalize($value, $count)
    {
        $count = max(1, (int) $count);
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : array($value);
        }
        $value = array_values((array) $value);
        $out = array();
        for ($i = 0; $i < $count; $i++) {
            $out[] = costing_quote_price_normalize(isset($value[$i]) ? $value[$i] : null);
        }
        return $out;
    }
}

if (!function_exists('costing_quote_flight_modes')) {
    /**
     * Flight section modes (feedback 4.3), code => label:
     *   none    — no flight details or pricing required
     *   include — flight details only (no pricing table)
     *   fit     — flight details + pricing table
     *   git     — flight details + pricing table
     *
     * @return array<string,string>
     */
    function costing_quote_flight_modes()
    {
        return array(
            'none'    => 'No Flight',
            'include' => 'Include Flight (details only)',
            'fit'     => 'FIT Flight (details + pricing)',
            'git'     => 'GIT Flight (details + pricing)',
        );
    }
}

if (!function_exists('costing_quote_normalize_flight_mode')) {
    /**
     * Clamp a flight mode to a known code. Legacy/unknown defaults to 'fit' so
     * existing quotations (which showed schedule + pricing) are unchanged.
     *
     * @param mixed $mode
     * @return string one of none|include|fit|git
     */
    function costing_quote_normalize_flight_mode($mode)
    {
        $mode = strtolower(trim((string) $mode));
        return array_key_exists($mode, costing_quote_flight_modes()) ? $mode : 'fit';
    }
}

if (!function_exists('costing_quote_flight_mode_shows_section')) {
    /**
     * Whether the flight section is shown at all (everything except 'none').
     *
     * @param mixed $mode
     * @return bool
     */
    function costing_quote_flight_mode_shows_section($mode)
    {
        return costing_quote_normalize_flight_mode($mode) !== 'none';
    }
}

if (!function_exists('costing_quote_flight_mode_shows_pricing')) {
    /**
     * Whether the flight section shows a pricing table (FIT / GIT only).
     *
     * @param mixed $mode
     * @return bool
     */
    function costing_quote_flight_mode_shows_pricing($mode)
    {
        return in_array(costing_quote_normalize_flight_mode($mode), array('fit', 'git'), true);
    }
}

if (!function_exists('costing_quote_airlines')) {
    /**
     * Common airline quick-picks for a flight option (feedback item 3). Users can
     * still type any airline; these are the presets. Code => label.
     *
     * @return array<string,string>
     */
    function costing_quote_airlines()
    {
        return array(
            'MH' => 'Malaysia Airlines (MH)',
            'AK' => 'AirAsia (AK)',
            'D7' => 'AirAsia X (D7)',
            'OD' => 'Batik Air (OD)',
            'SQ' => 'Singapore Airlines (SQ)',
            'TR' => 'Scoot (TR)',
            'VN' => 'Vietnam Airlines (VN)',
            'VJ' => 'VietJet Air (VJ)',
            'TG' => 'Thai Airways (TG)',
            'SL' => 'Thai Lion Air (SL)',
            'CX' => 'Cathay Pacific (CX)',
            'EK' => 'Emirates (EK)',
        );
    }
}

if (!function_exists('costing_quote_flight_option_prepare')) {
    /**
     * Normalise one posted flight OPTION's meta (feedback 4.4 — multiple airline
     * options in a single quotation). The option's schedule rows are handled
     * separately (costing_quote_flight_prepare_row). 'is_empty' is true only when
     * every meta field is blank — the caller keeps the option anyway if it still
     * has schedule rows.
     *
     * @param array $row
     * @return array {title, airline, price, fare_includes, fare_expiry, is_empty}
     */
    function costing_quote_flight_option_prepare($row)
    {
        $row = (array) $row;
        $title   = trim((string) (isset($row['title']) ? $row['title'] : ''));
        $airline = trim((string) (isset($row['airline']) ? $row['airline'] : ''));
        $price   = costing_quote_price_normalize(isset($row['price']) ? $row['price'] : null);
        $fare    = trim((string) (isset($row['fare_includes']) ? $row['fare_includes'] : ''));
        $expiry  = trim((string) (isset($row['fare_expiry']) ? $row['fare_expiry'] : ''));

        return array(
            'title'         => $title !== '' ? $title : null,
            'airline'       => $airline !== '' ? $airline : null,
            'price'         => $price,
            'fare_includes' => $fare !== '' ? $fare : null,
            'fare_expiry'   => $expiry !== '' ? $expiry : null,
            'is_empty'      => ($title === '' && $airline === '' && $price === null && $fare === '' && $expiry === ''),
        );
    }
}

if (!function_exists('costing_quote_hotel_pcts_normalize')) {
    /**
     * Normalise the per-column percentages for the hotel pricing table (20 Oct 2026):
     * the 2nd+ columns can be auto-filled as a % of the first column, and that %
     * is remembered so the editor shows it back. Returns exactly $count values
     * aligned to the pricing columns — a float (percent) or null when blank. Index 0
     * (the first column) is always null; it has no percentage.
     *
     * @param mixed $value JSON string, or array keyed by column index (sparse OK)
     * @param int   $count number of pricing columns
     * @return array<int, float|null>
     */
    function costing_quote_hotel_pcts_normalize($value, $count)
    {
        $count = max(1, (int) $count);
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : array();
        }
        $value = (array) $value;
        $out = array();
        for ($i = 0; $i < $count; $i++) {
            $out[] = ($i === 0 || !isset($value[$i]))
                ? null
                : costing_quote_price_normalize($value[$i]);
        }
        return $out;
    }
}

if (!function_exists('costing_quote_prepare_extra_level')) {
    /**
     * Normalise the NEW package-level quote fields introduced by the 18 Sep 2026
     * feedback (flight mode + hotel pricing columns). Kept separate from
     * costing_quote_prepare_level so that helper's stable 8-field contract holds.
     *
     * @param array $post
     * @return array {quote_flight_mode:string, quote_hotel_columns:string(JSON),
     *                quote_hotel_pcts:string(JSON), quote_hotel_title_label:string,
     *                quote_show_single_supp:int, quote_pricing_title:string}
     */
    function costing_quote_prepare_extra_level($post)
    {
        $post = (array) $post;
        $columns = costing_quote_hotel_columns_normalize(isset($post['quote_hotel_columns']) ? $post['quote_hotel_columns'] : null);
        return array(
            'quote_flight_mode'       => costing_quote_normalize_flight_mode(isset($post['quote_flight_mode']) ? $post['quote_flight_mode'] : null),
            'quote_hotel_columns'     => json_encode($columns),
            'quote_hotel_pcts'        => json_encode(costing_quote_hotel_pcts_normalize(isset($post['quote_hotel_pcts']) ? $post['quote_hotel_pcts'] : null, count($columns))),
            'quote_pricing_title'     => costing_quote_normalize_pricing_title(isset($post['quote_pricing_title']) ? $post['quote_pricing_title'] : null),
            'quote_hotel_title_label' => costing_quote_normalize_hotel_title_label(isset($post['quote_hotel_title_label']) ? $post['quote_hotel_title_label'] : null),
            'quote_show_single_supp'  => costing_quote_single_supp_enabled(isset($post['quote_show_single_supp']) ? $post['quote_show_single_supp'] : null) ? 1 : 0,
        );
    }
}

if (!function_exists('costing_quote_flight_prepare_row')) {
    /**
     * Normalise one posted flight row into an insert-ready shape. 'is_empty' is
     * true only when every field is blank.
     *
     * @param array $row
     * @return array {travel_date:?string, sector:?string, flight_no:?string, timing:?string, duration:?string, is_empty:bool}
     */
    function costing_quote_flight_prepare_row($row)
    {
        $row = (array) $row;
        $fields = array('travel_date', 'sector', 'flight_no', 'timing', 'duration');

        $out = array();
        $all_blank = true;
        foreach ($fields as $field) {
            $val = trim((string) (isset($row[$field]) ? $row[$field] : ''));
            $out[$field] = $val !== '' ? $val : null;
            if ($val !== '') {
                $all_blank = false;
            }
        }
        $out['is_empty'] = $all_blank;
        return $out;
    }
}

if (!function_exists('costing_quote_level_fields')) {
    /**
     * The quote-level free-text columns on costing_packages, in a stable order.
     * quote_flight_price is a decimal; the rest are text.
     *
     * @return string[]
     */
    function costing_quote_level_fields()
    {
        return array(
            'quote_pricing_basis',
            'quote_travel_date_note',
            'quote_hotel_note',
            'quote_flight_title',
            'quote_flight_price',
            'quote_flight_fare_note',
            'quote_flight_expiry',
            'quote_footer_notes',
        );
    }
}

if (!function_exists('costing_quote_prepare_level')) {
    /**
     * Normalise the posted quote-level fields into a package-update shape. Text
     * fields are trimmed and nulled when blank; quote_flight_price is normalised
     * to a float (or null). Only known columns are returned, so arbitrary posted
     * keys can never reach the update.
     *
     * @param array $post
     * @return array
     */
    function costing_quote_prepare_level($post)
    {
        $post = (array) $post;
        $out  = array();
        foreach (costing_quote_level_fields() as $column) {
            if ($column === 'quote_flight_price') {
                $out[$column] = costing_quote_price_normalize(isset($post[$column]) ? $post[$column] : null);
                continue;
            }
            $val = trim((string) (isset($post[$column]) ? $post[$column] : ''));
            if ($column === 'quote_footer_notes') {
                // Rich-text (TinyMCE) now. A visually blank editor is persisted as
                // '' (not NULL) so the quote renders no footer; NULL stays reserved
                // for "never saved" → default boilerplate (costing_quote_footer_notes_html()).
                $out[$column] = costing_itinerary_html_is_blank($val) ? '' : $val;
                continue;
            }
            if ($column === 'quote_hotel_note') {
                // Rich-text (TinyMCE) now — null when the editor is visually blank.
                $out[$column] = costing_itinerary_html_is_blank($val) ? null : $val;
                continue;
            }
            $out[$column] = $val !== '' ? $val : null;
        }
        return $out;
    }
}

if (!function_exists('costing_quote_default_footer_notes')) {
    /**
     * The default footer notes shown at the bottom of the quote, with one <p>
     * per note. Seeded into the editor and rendered in the PDF when the field
     * has never been saved.
     *
     * @return string
     */
    function costing_quote_default_footer_notes()
    {
        return implode("\n", array(
            '<p>Note: Pricing quoted as Group Rate. Please verify the fare breakdown before you accept the fare quote. Seats are limited and subject to availability.</p>',
            '<p>*Fares available on a first-come-first serve basis or it will expire. Seats are not guaranteed until booked. Taxes are subject to change.</p>',
            '<p>*All flight schedules are correct at the time of publication and dissemination; however, these are subject to change without prior notice.</p>',
            '<p>*Each flight sector quote reduction or increase for the number of passengers will affect the air fare &amp; need to re-quote accordingly.</p>',
            '<p>*Seat subject to availability &amp; fare subject to change without prior notice; NO seat HOLD on this stage.</p>',
        ));
    }
}

if (!function_exists('costing_quote_footer_notes_html')) {
    /**
     * The rich-text footer-notes HTML to render on the quotation. NULL (never
     * saved) falls back to the default boilerplate; a visually blank editor
     * ("<p></p>") means the user cleared it → render nothing.
     *
     * @param string|null $stored
     * @return string
     */
    function costing_quote_footer_notes_html($stored)
    {
        if ($stored === null) {
            return costing_quote_default_footer_notes();
        }
        return costing_itinerary_html_is_blank($stored) ? '' : (string) $stored;
    }
}


if (!function_exists('costing_quote_extra_tables_normalize')) {
    /** Additional independent pricing tables, stored as package-level JSON. */
    function costing_quote_extra_tables_normalize($value)
    {
        if (is_string($value)) { $value = json_decode($value, true); }
        if (!is_array($value)) { return array(); }
        $tables = array();
        foreach ($value as $table) {
            if (!is_array($table)) { continue; }
            $columns = costing_quote_hotel_columns_normalize(isset($table['columns']) ? $table['columns'] : null);
            $rows = array();
            foreach ((array) (isset($table['hotels']) ? $table['hotels'] : array()) as $row) {
                if (!is_array($row)) { continue; }
                $prepared = costing_quote_hotel_prepare_row($row, count($columns));
                if ($prepared['is_empty']) { continue; }
                $rows[] = array(
                    'hotel_name' => $prepared['hotel_name'],
                    'prices' => costing_quote_hotel_prices_normalize($prepared['prices_json'], count($columns)),
                    'single_supp_price' => $prepared['single_supp_price'],
                );
            }
            $title = isset($table['title']) && is_scalar($table['title']) ? trim((string) $table['title']) : '';
            $note = isset($table['note']) && is_scalar($table['note']) ? trim((string) $table['note']) : '';
            if (costing_itinerary_html_is_blank($note)) { $note = ''; }
            if (!$rows && $title === '' && $note === '') { continue; }
            $show_single = isset($table['showSingleSupp']) && is_scalar($table['showSingleSupp']) ? $table['showSingleSupp'] : 0;
            if (is_bool($show_single)) { $show_single = (int) $show_single; }
            $tables[] = array(
                'title' => function_exists('mb_substr') ? mb_substr($title, 0, 120) : substr($title, 0, 120),
                'titleLabel' => costing_quote_normalize_hotel_title_label(isset($table['titleLabel']) ? $table['titleLabel'] : 'Item'),
                'columns' => $columns,
                'columnPcts' => costing_quote_hotel_pcts_normalize(isset($table['columnPcts']) ? $table['columnPcts'] : null, count($columns)),
                'showSingleSupp' => costing_quote_single_supp_enabled($show_single),
                'hotels' => $rows,
                'note' => $note,
            );
        }
        return $tables;
    }
}
