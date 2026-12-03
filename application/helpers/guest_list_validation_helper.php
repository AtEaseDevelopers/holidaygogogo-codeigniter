<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Required fields for a submitted guest, using the booking's insurance/destination. */
function gl_guest_missing_fields($guest, $insurance, $destination, $country_names)
{
    $g = (array) $guest;
    $required = array('Name' => 'First Name', 'LastName' => 'Last Name',
        'Gender' => 'Gender', 'DateOfBirth' => 'Date Of Birth');
    if (($g['Type'] ?? '') !== 'CHILD') {
        $required += array('Email' => 'Email', 'CountryCodeID' => 'Country Code', 'Mobile' => 'Mobile');
    }
    $nationality = strtoupper(trim($country_names[$g['Nationality'] ?? ''] ?? 'MALAYSIA'));
    $destination = strtoupper(trim((string) $destination));
    if ($nationality === 'MALAYSIA') {
        $required['IdentificationNumber'] = 'Identification Number';
    }
    if ($nationality !== 'MALAYSIA' || ($destination !== '' && $destination !== 'MALAYSIA')) {
        $required['PassportNumber'] = 'Passport Number';
        if ($destination !== 'MALAYSIA') {
            $required += array('PassportIssueDate' => 'Passport Issue Date',
                'PassportExpiryDate' => 'Passport Expiry Date', 'PassportCopy' => 'Passport Copy');
        }
    }
    if ($insurance === 'Y') {
        $required += array('Employment' => 'Employment', 'Address' => 'Address',
            'Postcode' => 'Postcode', 'City' => 'City', 'State' => 'State', 'Country' => 'Country');
    }
    $missing = array();
    foreach ($required as $field => $label) {
        $value = $g[$field] ?? '';
        if (!is_scalar($value) || trim((string) $value) === '') {
            $missing[] = $label;
        }
    }
    return $missing;
}

/** Map parallel form arrays to guest rows, with existing types supplied by the DB. */
function gl_submission_rows($post, $existing_guests)
{
    $fields = array('names' => 'Name', 'last_names' => 'LastName', 'genders' => 'Gender',
        'date_of_births' => 'DateOfBirth', 'nationalities' => 'Nationality',
        'identification_numbers' => 'IdentificationNumber', 'country_codes' => 'CountryCodeID',
        'mobiles' => 'Mobile', 'emails' => 'Email', 'passport_numbers' => 'PassportNumber',
        'passport_issue_dates' => 'PassportIssueDate', 'passport_expiry_dates' => 'PassportExpiryDate',
        'passport_copies' => 'PassportCopy', 'employments' => 'Employment', 'addresses' => 'Address',
        'postcodes' => 'Postcode', 'cities' => 'City', 'states' => 'State', 'countries' => 'Country');
    $rows = array();
    $deleted = explode(',', (string) ($post['deleted_guests'] ?? ''));
    // Deleted cards no longer contribute field values to the parallel arrays.
    $ids = array_values(array_filter((array) ($post['guests'] ?? array()), function ($id) use ($deleted) {
        return !in_array((string) $id, $deleted, true);
    }));
    foreach (array('' => $ids, 'new_' => array_filter(explode(',', (string) ($post['new_guests'] ?? '')), 'strlen')) as $prefix => $guest_ids) {
        foreach (array_values($guest_ids) as $i => $id) {
            $row = array('Type' => $prefix === ''
                ? ($existing_guests[$id]->Type ?? '') : ($post['new_types'][$i] ?? ''));
            foreach ($fields as $input => $column) {
                $row[$column] = $post[$prefix . $input][$i] ?? '';
            }
            $rows[] = $row;
        }
    }
    return $rows;
}
