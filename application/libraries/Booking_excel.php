<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** One booking per workbook; no database writes or formula evaluation. */
class Booking_excel
{
    const MAX_ROWS = 500;
    private $schema;

    public function __construct($data = array())
    {
        $options = function ($rows, $id, $label) {
            $result = array();
            foreach ($rows as $row) {
                $name = is_callable($label) ? $label($row) : $row->$label;
                // Keep database IDs in the mapping, not in the visible Excel labels.
                $result[(string) $row->$id] = trim($name);
            }
            return $result;
        };
        $fields = array(
            'booking_number' => 'Booking Number', 'ReservationNumber' => 'Reservation Number',
            'SalesAgent' => 'Sales Agent 1 (After Sales)', 'SalesAgent2' => 'Sales Agent 2 (Pre Sales)',
            'SalesAgentIsPIC' => 'Sales Agent 1 is Booking PIC', 'SalesAgent2IsPIC' => 'Sales Agent 2 is Booking PIC',
            'BookingOP' => 'Booking OP', 'BookingRemark' => 'Booking Remark', 'Source' => 'Source',
            'ChatLanguage' => 'Chat Language', 'BookingConfirmationTitle' => 'BC Title',
            'Customer' => 'Customer', 'AltName' => 'Alt Name', 'CountryCodeID' => 'Mobile Country Code',
            'Mobile' => 'Mobile', 'Email' => 'Email', 'ic_passport_no' => 'IC / Passport / SSM No.',
            'tin_no' => 'TIN No.', 'Customer2' => 'Alternate Contact Person',
            'CountryCodeID2' => 'Alternate Mobile Country Code', 'Mobile2' => 'Alternate Mobile',
            'StartDate' => 'Travel Start Date', 'EndDate' => 'Travel End Date',
            'Destination' => 'Destination', 'kt_datepicker_4_3' => 'Deposit Deadline',
            'kt_datepicker_4_4' => 'Full Payment Deadline', 'Adult' => 'Adults', 'Children' => 'Children',
            'Infant' => 'Infants', 'Discount' => 'Discount', 'DepositMode' => 'Deposit Mode',
            'DepositPercentage' => 'Deposit Percentage', 'DepositFixedAmount' => 'Deposit Fixed Amount',
            'booking_confirmation_footer' => 'Booking Confirmation Footer', 'travel_voucher_footer' => 'Travel Voucher Footer',
            'kt-tinymce-4' => 'Booking Confirmation Content', 'kt-tinymce-5' => 'Travel Voucher Content',
            'kt-tinymce-6' => 'Key Contacts', 'kt-tinymce-7' => 'Special Remarks',
            'BookingFormText' => 'Booking Form Text', 'ChatSummary' => 'Chat Summary',
            'is_draft_intake_toggle' => 'Save as Draft', 'AllowReview' => 'Allow Customer Review',
        );
        $booking = array();
        foreach ($fields as $id => $label) { $booking[$id] = array('label' => $label, 'type' => 'text'); }
        $admins = array_filter(isset($data['admins']) ? $data['admins'] : array(), function ($row) { return $row->Status !== 'D'; });
        $maps = array(
            'SalesAgent' => $options($admins, 'AdminID', 'Name'),
            'SalesAgent2' => $options($admins, 'AdminID', 'Name'),
            'BookingOP' => $options(isset($data['booking_op_admins']) ? $data['booking_op_admins'] : array(), 'AdminID', 'Name'),
            'Source' => $options(isset($data['sources']) ? $data['sources'] : array(), 'SourceID', 'Name'),
            'Destination' => $options(isset($data['categories']) ? $data['categories'] : array(), 'CategoryID', 'Name'),
            'ChatLanguage' => isset($data['chat_languages']) ? $data['chat_languages'] : array(),
            'BookingConfirmationTitle' => isset($data['bc_titles']) ? $data['bc_titles'] : array(),
            'DepositMode' => array('percentage' => 'Percentage', 'fixed' => 'Fixed Amount'),
        );
        if (!empty($data['restricted_sales_agent'])) { unset($booking['SalesAgent'], $maps['SalesAgent']); }
        foreach (array('CountryCodeID', 'CountryCodeID2') as $id) {
            $maps[$id] = $options(isset($data['country_codes']) ? $data['country_codes'] : array(), 'CountryCodeID', function ($row) { return $row->Country . ' ' . $row->CountryCode; });
        }
        foreach (array('booking_confirmation_footer' => 'BookingConfirmationTitle', 'travel_voucher_footer' => 'TravelVoucherTitle') as $id => $label) {
            $maps[$id] = $options(isset($data['footers']) ? $data['footers'] : array(), 'FooterID', $label);
        }
        foreach (array('SalesAgentIsPIC', 'SalesAgent2IsPIC', 'is_draft_intake_toggle', 'AllowReview') as $id) { $maps[$id] = array('1' => 'Yes', '0' => 'No'); }
        foreach ($maps as $id => $map) { $booking[$id]['options'] = $map; }
        foreach (array('StartDate', 'EndDate', 'kt_datepicker_4_3', 'kt_datepicker_4_4') as $id) { $booking[$id]['type'] = 'date'; }
        foreach (array('Adult', 'Children', 'Infant') as $id) { $booking[$id]['type'] = 'integer'; }
        foreach (array('Discount', 'DepositPercentage', 'DepositFixedAmount') as $id) { $booking[$id]['type'] = 'money'; }
        $booking['ReservationNumber']['max'] = 20;
        $booking['DepositPercentage']['max_value'] = 100;
        $this->schema = array(
            'Booking' => $booking,
            'Products' => array(
                'ProductID' => array('label' => 'Product', 'options' => $options(isset($data['products']) ? $data['products'] : array(), 'ProductID', function ($row) { return $row->Product . ' (' . $row->ProductCode . ')'; })),
                'Description' => array('label' => 'Description', 'max' => 80),
                'Quantity' => array('label' => 'Quantity', 'type' => 'positive_integer'),
                'Price' => array('label' => 'Price', 'type' => 'money'),
                'PaymentOutSupplierDeposit' => array('label' => 'Supplier Deposit Deadline', 'type' => 'date'),
                'PaymentOutSupplierFull' => array('label' => 'Supplier Full Payment Deadline', 'type' => 'date'),
                'DisableChecklistPaymentOut' => array('label' => 'Disable Checklist Payment Out', 'options' => array('1' => 'Yes', '0' => 'No')),
            ),
            'Rooms' => array(
                'room_name' => array('label' => 'Room Name'), 'adult_count' => array('label' => 'Adults', 'type' => 'integer'),
                'child_count' => array('label' => 'Children', 'type' => 'integer'), 'infant_count' => array('label' => 'Infants', 'type' => 'integer'),
            ),
            'Tags' => array('Tag' => array('label' => 'BC Tag', 'options' => $options(isset($data['tags']) ? $data['tags'] : array(), 'TagID', 'Name'))),
            'Customer Types' => array('customer_type' => array('label' => 'Customer Type', 'options' => $options(isset($data['customer_types']) ? $data['customer_types'] : array(), 'CustomerTypeID', 'Name'))),
        );
    }

    public function schema() { return $this->schema; }

    private function field_label($field)
    {
        return $field['label'] . (isset($field['type']) && $field['type'] === 'date' ? ' (DD/MM/YYYY)' : '');
    }

    private function example_value($title, $id, $field)
    {
        $examples = array(
            'booking_number' => 'EXAMPLE-BOOKING', 'ReservationNumber' => 'EXAMPLE-RES-001',
            'SalesAgentIsPIC' => '1', 'SalesAgent2IsPIC' => '0', 'BookingRemark' => 'Example family holiday booking',
            'Customer' => 'EXAMPLE CUSTOMER', 'AltName' => 'Example alternate name', 'Mobile' => '0123456789',
            'Email' => 'customer@example.com', 'ic_passport_no' => 'EXAMPLE-PASSPORT', 'tin_no' => 'EXAMPLE-TIN',
            'Customer2' => 'EXAMPLE CONTACT', 'Mobile2' => '0198765432',
            'StartDate' => date('d/m/Y', strtotime('+30 days')), 'EndDate' => date('d/m/Y', strtotime('+32 days')),
            'kt_datepicker_4_3' => date('d/m/Y', strtotime('+7 days')), 'kt_datepicker_4_4' => date('d/m/Y', strtotime('+21 days')),
            'Adult' => '2', 'Children' => '0', 'Infant' => '0', 'Discount' => '0.00',
            'DepositMode' => 'percentage', 'DepositPercentage' => '50', 'DepositFixedAmount' => '0.00',
            'kt-tinymce-4' => 'Example booking confirmation details', 'kt-tinymce-5' => 'Example travel voucher details',
            'kt-tinymce-6' => 'Example contact: Tour coordinator', 'kt-tinymce-7' => 'Example: Please arrive 30 minutes early',
            'BookingFormText' => 'Example: 2 adults, 3 days and 2 nights', 'ChatSummary' => 'Example: Customer requested a family holiday',
            'is_draft_intake_toggle' => '0', 'AllowReview' => '1',
            'Description' => 'Example package for 2 adults', 'Quantity' => '2', 'Price' => '100.00',
            'PaymentOutSupplierDeposit' => date('d/m/Y', strtotime('+7 days')),
            'PaymentOutSupplierFull' => date('d/m/Y', strtotime('+21 days')), 'DisableChecklistPaymentOut' => '0',
            'room_name' => 'EXAMPLE ROOM 1', 'adult_count' => '2', 'child_count' => '0', 'infant_count' => '0',
        );
        if (isset($field['options'])) {
            $options = $field['options'];
            if (isset($examples[$id], $options[$examples[$id]])) { return $options[$examples[$id]]; }
            if (in_array($id, array('CountryCodeID', 'CountryCodeID2'), true)) {
                foreach ($options as $label) { if (stripos($label, 'MALAYSIA ') === 0) { return $label; } }
            }
            // Only preselect names which the importer can match unambiguously.
            $counts = array_count_values($options);
            foreach ($options as $label) {
                if ($counts[$label] === 1) { return $label; }
            }
            return null;
        }
        return isset($examples[$id]) ? $examples[$id] : null;
    }

    public function template()
    {
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $lists = $book->getActiveSheet()->setTitle('_Options');
        $listColumn = 0;
        foreach ($this->schema as $title => $fields) {
            $sheet = $book->createSheet()->setTitle($title);
            if ($title === 'Booking') {
                $sheet->fromArray(array('Field', 'Value'), null, 'A1');
            } else {
                $sheet->fromArray(array_map(function ($f) { return $this->field_label($f); }, array_values($fields)), null, 'A1');
            }
            $hasExampleProduct = $title !== 'Products' || $this->example_value($title, 'ProductID', $fields['ProductID']) !== null;
            $position = 0;
            foreach ($fields as $id => $field) {
                $position++;
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($position);
                $range = $title === 'Booking' ? 'B' . ($position + 1) : $col . '2:' . $col . (self::MAX_ROWS + 1);
                $sheet->getStyle($range)->getNumberFormat()->setFormatCode('@');
                if ($title === 'Booking') {
                    $sheet->setCellValueExplicit('A' . ($position + 1), $this->field_label($field), 's');
                }
                $example = $this->example_value($title, $id, $field);
                // Leave product rows blank when no product can be selected.
                if (!$hasExampleProduct) { $example = null; }
                if ($example !== null) {
                    $cell = $title === 'Booking' ? 'B' . ($position + 1) : $col . '2';
                    $sheet->setCellValueExplicit($cell, $example, 's');
                }
                if (!empty($field['options'])) {
                    $listColumn++;
                    $listCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($listColumn);
                    $row = 0;
                    foreach ($field['options'] as $option) { $lists->setCellValueExplicit($listCol . (++$row), $option, 's'); }
                    $name = 'BookingOptions' . $listColumn;
                    $book->addNamedRange(new \PhpOffice\PhpSpreadsheet\NamedRange($name, $lists, '$' . $listCol . '$1:$' . $listCol . '$' . $row));
                    $validation = new \PhpOffice\PhpSpreadsheet\Cell\DataValidation();
                    $validation->setType('list')->setErrorStyle('stop')->setAllowBlank(true)->setShowDropDown(true)
                        ->setShowErrorMessage(true)->setErrorTitle('Choose a listed option')->setError('Please select a value from the dropdown.')->setFormula1('=' . $name);
                    if ($title === 'Booking') { $sheet->getCell($range)->setDataValidation($validation); }
                    else { for ($r = 2; $r <= self::MAX_ROWS + 1; $r++) { $sheet->getCell($col . $r)->setDataValidation(clone $validation); } }
                }
                $sheet->getColumnDimension($col)->setWidth(36);
            }
            if ($title === 'Booking') { $sheet->getColumnDimension('A')->setWidth(52); $sheet->getColumnDimension('B')->setWidth(55); }
            $last = $title === 'Booking' ? 'B' : \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($fields));
            $sheet->getStyle('A1:' . $last . '1')->getFont()->setBold(true)->getColor()->setARGB('FF1C3D5A');
            $sheet->getStyle('A1:' . $last . '1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFD7E2F2');
            $sheet->freezePane('B2');
        }
        $lists->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_VERYHIDDEN);
        $book->setActiveSheetIndex($book->getIndex($book->getSheetByName('Booking')));
        return $book;
    }

    private function value($cell, $field, $location)
    {
        if ($cell->getDataType() === 'f') { throw new \InvalidArgumentException($location . ': formulas are not supported.'); }
        $raw = $cell->getValue();
        if ($raw instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) { $raw = $raw->getPlainText(); }
        $value = trim((string) $raw);
        if ($value === '') { return null; }
        if (strlen($value) > 32000) { throw new \InvalidArgumentException($location . ': text is too long.'); }
        if (isset($field['max']) && mb_strlen($value) > $field['max']) { throw new \InvalidArgumentException($location . ': maximum ' . $field['max'] . ' characters.'); }
        if (isset($field['options'])) {
            $keys = array_keys($field['options'], $value, true);
            if (count($keys) === 1) { return (string) $keys[0]; }
            if (count($keys) > 1) {
                throw new \InvalidArgumentException($location . ': multiple records have this name. Give them distinct names before importing.');
            }
            // Continue accepting completed templates downloaded before IDs were hidden.
            foreach ($field['options'] as $key => $label) {
                if ($value === $label . ' [' . $key . ']') { return (string) $key; }
            }
            throw new \InvalidArgumentException($location . ': option is unavailable. Download a fresh template and select from the dropdown.');
        }
        $type = isset($field['type']) ? $field['type'] : 'text';
        if ($type === 'date') {
            if (is_numeric($raw) && \PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($cell)) {
                $value = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($raw)->format('d/m/Y');
            }
            $date = \DateTime::createFromFormat('!d/m/Y', $value);
            if (!$date || $date->format('d/m/Y') !== $value) { throw new \InvalidArgumentException($location . ': enter a valid date as DD/MM/YYYY.'); }
        } elseif (in_array($type, array('integer', 'positive_integer', 'money'))) {
            $pattern = $type === 'money' ? '/^\d{1,10}(\.\d{1,2})?$/' : '/^\d{1,5}$/';
            if (!preg_match($pattern, $value) || ($type === 'positive_integer' && (int) $value < 1) || (isset($field['max_value']) && (float) $value > $field['max_value'])) {
                throw new \InvalidArgumentException($location . ': invalid number.');
            }
        }
        return $value;
    }

    public function parse($book)
    {
        $result = array('booking' => array(), 'products' => array(), 'rooms' => array(), 'tags' => array(), 'customer_types' => array());
        $hasData = false;
        foreach ($this->schema as $title => $fields) {
            $sheet = $book->getSheetByName($title);
            if (!$sheet) { throw new \InvalidArgumentException('Missing sheet: ' . $title . '. Please use the booking template.'); }
            if ($sheet->getHighestDataRow() > self::MAX_ROWS + 1 || \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestDataColumn()) > 10) {
                throw new \InvalidArgumentException($title . ': maximum 500 rows and 10 columns.');
            }
            if ($title === 'Booking') {
                if ($sheet->getCell('A1')->getValue() !== 'Field' || $sheet->getCell('B1')->getValue() !== 'Value') { throw new \InvalidArgumentException('Booking sheet headers were changed.'); }
                $byLabel = array();
                foreach ($fields as $id => $field) {
                    $byLabel[$field['label']] = $id; // Accept older templates too.
                    $byLabel[$this->field_label($field)] = $id;
                }
                $seen = array();
                for ($row = 2; $row <= $sheet->getHighestDataRow(); $row++) {
                    $label = (string) $sheet->getCell('A' . $row)->getValue();
                    if ($label === '' && $sheet->getCell('B' . $row)->getValue() === null) { continue; }
                    // A template downloaded by another staff role may contain Sales Agent 1.
                    if ($label === 'Sales Agent 1 (After Sales)' && !isset($fields['SalesAgent'])) { continue; }
                    if (!isset($byLabel[$label]) || isset($seen[$byLabel[$label]])) { throw new \InvalidArgumentException('Booking row ' . $row . ': unknown or duplicate field.'); }
                    $id = $byLabel[$label];
                    $seen[$id] = true;
                    $value = $this->value($sheet->getCell('B' . $row), $fields[$id], 'Booking / ' . $label);
                    if ($value !== null) { $result['booking'][$id] = $value; $hasData = true; }
                }
                continue;
            }
            foreach (array_values($fields) as $i => $field) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
                if (!in_array($sheet->getCell($col . '1')->getValue(), array($field['label'], $this->field_label($field)), true)) { throw new \InvalidArgumentException($title . ': headers were changed.'); }
            }
            $target = array('Products' => 'products', 'Rooms' => 'rooms', 'Tags' => 'tags', 'Customer Types' => 'customer_types')[$title];
            for ($row = 2; $row <= $sheet->getHighestDataRow(); $row++) {
                $item = array(); $i = 0;
                foreach ($fields as $id => $field) {
                    $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(++$i);
                    $value = $this->value($sheet->getCell($col . $row), $field, $title . ' / ' . $col . $row);
                    if ($value !== null) { $item[$id] = $value; }
                }
                if (!$item) { continue; }
                if ($title === 'Products' && (!isset($item['ProductID'], $item['Quantity'], $item['Price']))) { throw new \InvalidArgumentException('Products row ' . $row . ': Product, Quantity and Price are required.'); }
                if ($title === 'Rooms') {
                    if (empty($item['room_name'])) { throw new \InvalidArgumentException('Rooms row ' . $row . ': Room Name is required.'); }
                    foreach (array('adult_count', 'child_count', 'infant_count') as $id) { if (!isset($item[$id])) { $item[$id] = '0'; } }
                }
                $result[$target][] = $title === 'Tags' || $title === 'Customer Types' ? reset($item) : $item;
                $hasData = true;
            }
        }
        if (!$hasData) { throw new \InvalidArgumentException('The workbook is empty. Fill in the template before importing.'); }
        $booking = $result['booking'];
        if (isset($booking['StartDate']) !== isset($booking['EndDate'])) { throw new \InvalidArgumentException('Enter both travel start and end dates.'); }
        if (isset($booking['StartDate']) && \DateTime::createFromFormat('!d/m/Y', $booking['StartDate']) > \DateTime::createFromFormat('!d/m/Y', $booking['EndDate'])) { throw new \InvalidArgumentException('Travel end date must be on or after the start date.'); }
        if (isset($booking['Email']) && !filter_var($booking['Email'], FILTER_VALIDATE_EMAIL)) { throw new \InvalidArgumentException('Email is invalid.'); }
        if ($result['rooms']) {
            foreach (array('Adult' => 'adult_count', 'Children' => 'child_count', 'Infant' => 'infant_count') as $id => $key) {
                $total = array_sum(array_column($result['rooms'], $key));
                if (isset($booking[$id]) && (int) $booking[$id] !== $total) { throw new \InvalidArgumentException('Room ' . $key . ' total must match the booking passenger count.'); }
                $result['booking'][$id] = (string) $total;
            }
        }
        return $result;
    }
}
