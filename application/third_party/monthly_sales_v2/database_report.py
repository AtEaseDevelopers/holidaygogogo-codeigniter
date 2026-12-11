#!/usr/bin/env python3
"""Adapt the application's database snapshot to the V2 historical-facts contract."""
import argparse
import json
import re
import sys
from datetime import date, datetime
from decimal import Decimal, InvalidOperation
from pathlib import Path
from zoneinfo import ZoneInfo
from calculate_v7 import period_report, dec, cash


def iso(value):
    try:
        text = str(value or '')[:10]
        return date.fromisoformat(text).isoformat() if text >= '1900-01-01' else None
    except ValueError:
        return None


def norm(value):
    return ' '.join(str(value or '').upper().split())


def database_money(value):
    """Legacy audit text uses display formatting; accept only valid comma groups."""
    text = str(value if value is not None else 0).strip()
    if not re.fullmatch(r'[+-]?(?:[0-9]+|[0-9]{1,3}(?:,[0-9]{3})+)(?:\.[0-9]+)?', text):
        raise ValueError('A booking or payment amount has invalid monetary formatting.')
    try:
        return dec(text.replace(',', ''))
    except InvalidOperation as error:
        raise ValueError('A booking or payment amount is outside the supported monetary range.') from error


def normalize(snapshot, period):
    issues, bookings, payments = [], [], []
    catalog = {p['code']: p for p in snapshot['products']}
    for row in snapshot['bookings']:
        bid = str(row['BookingID'])
        created = iso(row['booked_on'])
        if not created:
            issues.append({'code': 'INVALID_BOOKING_DATE', 'severity': 'warning', 'message': 'A booking with an invalid creation date is excluded from booking metrics.'})
            # Retain linked payment attribution without counting it as a new booking.
            created = '1900-01-01'
        changes = sorted({json.dumps(c, sort_keys=True): c for c in row['changes']}.values(), key=lambda c: c['changed_at'])
        price_changes = [c for c in changes if c['field'] == 'NetTotal']
        value = database_money(row['NetTotal'])
        value_history_verified = True
        for c in reversed(price_changes):
            if database_money(c['new_value']) != value:
                value_history_verified = False
                break
            value = database_money(c['old_value'])
        # A missing monetary edit cannot establish original or stage-entry value.
        # Preserve the booking's dimensions for cash attribution, without guessing value.
        if not value_history_verified and (created[:7] == period or any(
                c['field'] in ('NetTotal', 'CancelStatus', 'BookingConfirmationTitle') and c['changed_at'][:7] == period
                for c in changes)):
            issues.append({'code': 'BOOKING_VALUE_HISTORY_INCOMPLETE', 'severity': 'warning',
                'booking_number': row.get('BookingNumber'), 'excluded_record': True,
                'message': 'Booking ' + bid + ' has incomplete value history and is excluded from historical balances. Current-stage booking performance and approved cash payments remain included.'})
        events = []
        for i, c in enumerate(changes):
            when = iso(c['changed_at'])
            if not when:
                raise ValueError('Invalid booking audit date for booking ' + bid)
            if c['field'] == 'NetTotal':
                events.append({'id': str(i), 'type': 'value_adjustment', 'date': when, 'new_value': cash(database_money(c['new_value']))})
            elif c['field'] == 'CancelStatus' and norm(c['old_value']) != norm(c['new_value']):
                events.append({'id': str(i), 'type': 'cancellation' if norm(c['new_value']) == 'Y' else 'reinstatement', 'date': when, 'retained_fee': 0})
        if row['CancelStatus'] == 'Y' and not any(e['type'] == 'cancellation' for e in events):
            issues.append({'code': 'UNDATED_CANCELLATION', 'severity': 'warning', 'message': 'A cancellation has no effective date; excluded from dated cancellation totals.'})
        titles = [c for c in changes if c['field'] == 'BookingConfirmationTitle']
        document_events = [{'date': created, 'title': norm(titles[0]['old_value'] if titles else row['BookingConfirmationTitle'])}]
        document_events += [{'date': iso(c['changed_at']), 'title': norm(c['new_value'])} for c in titles if norm(c['new_value']) != norm(c['old_value'])]
        codes = list(dict.fromkeys(row['codes']))
        primary = next((code for code in codes if not any(word in norm(catalog.get(code, {}).get('name', code)) for word in ('INSURANCE', 'PORT CHARGE', 'MARINE PARK', 'TOURISM TAX', 'MISC CHARGE', 'SERVICE FEE'))), codes[0] if codes else None)
        product = catalog.get(primary, {})
        name = norm(product.get('name', primary))
        kind = 'Unknown / Unmatched'
        if primary:
            kind = ('Flight ticket' if norm(primary).startswith(('AIRTIC', 'FLIGHT')) or 'FLIGHT TICKET' in name else
                    'Transfer' if norm(primary).startswith(('TRANSPORT', 'TRANSFER', 'TRSF')) or 'LAND TRANSFER' in name else
                    'Holiday voucher' if norm(primary).startswith('VOUCHER') else 'Tour / hotel package')
        # Preserve the existing company's Jan–May 2026 agent attribution rules.
        agent1, agent2 = norm(row['agent1']), norm(row['agent2'])
        agent = (agent2 if agent1 in {'HC CS', 'CHEN', 'HANI', 'EMA'} else agent1) if '2026-01' <= created[:7] <= '2026-05' else (agent2 or agent1)
        statuses = [c for c in changes if c['field'] == 'Status' and c['changed_at'][:7] > period]
        status = statuses[0]['old_value'] if statuses else row['Status']
        closing_title = next((e['title'] for e in reversed(document_events) if e['date'][:7] <= period), None)
        bookings.append({'id': bid, 'booking_date': created, 'booked_value': cash(value) if value_history_verified else None, 'events': events,
            'value_history_verified': value_history_verified,
            'current_document_title': norm(row['BookingConfirmationTitle']),
            'current_cancelled': norm(row['CancelStatus']) == 'Y',
            'include_in_current_stage_performance': norm(row['Status']) != 'N' and iso(row['booked_on']) is not None,
            'source': row['source'], 'agent': agent, 'team': row['team'], 'destination': row['destination'],
            'region': product.get('region'), 'product_type': kind, 'product_codes': codes, 'primary_product_code': primary,
            'completed_status': norm(row['Status']) == 'Y' and norm(row.get('AfterSalesService')) == 'COMPLETE' and norm(row['CancelStatus']) != 'Y',
            'final_booking_value': cash(database_money(row['NetTotal'])),
            'trip_end_date': iso(row['EndDate']), 'financial_finalized_at': None, 'costs_finalized': False,
            'include_in_booking_performance': value_history_verified and status != 'N' and iso(row['booked_on']) is not None,
            'include_in_outstanding': status != 'N' and closing_title == 'BOOKING CONFIRMATION' and iso(row['booked_on']) is not None,
            'undated_cancelled': row['CancelStatus'] == 'Y' and not any(e['type'] == 'cancellation' for e in events),
            'document_events': document_events})
    invalid_payment_booking_ids = set()
    for row in snapshot['payments']:
        when = iso(row['paid_on'])
        credit, debit = database_money(row['Credit']), database_money(row['Debit'])
        if not when or min(credit, debit) < 0 or (credit > 0) == (debit > 0):
            invalid_payment_booking_ids.add(str(row['BookingID']))
            issues.append({'code': 'INVALID_PAYMENT', 'severity': 'warning', 'message': 'An approved payment has an invalid date or cash direction and was excluded.'})
            continue
        typ = norm(row['Type'])
        incoming = credit > 0
        if typ in {'DEPOSIT', 'FULL', 'ADDITIONAL PAYMENT'}:
            kind = 'customer_in' if incoming else 'customer_refund'
        elif typ.startswith('SUPPLIER PAYMENT') or typ == 'SUPPLIER REFUND':
            kind = 'supplier_refund' if incoming else 'supplier_out'
        elif typ == 'CUSTOMER REFUND' and not incoming:
            kind = 'customer_refund'
        elif typ in {'CREDIT CARD CHARGES', 'BANK CHARGES'} and not incoming:
            kind = 'fees'
        else:
            # Preserve actual cash direction without inventing a customer/cost classification.
            kind = 'other_in' if incoming else 'other_out'
            issues.append({'code': 'UNCLASSIFIED_PAYMENT_TYPE', 'severity': 'warning', 'message': 'An unclassified payment is included in destination cash flow as other cash movement.'})
        payments.append({'id': str(row['PaymentID']), 'booking_id': str(row['BookingID']), 'date': when,
                         'kind': kind, 'amount': cash(credit if incoming else debit), 'approved': True,
                         'commission_receipt': incoming and typ == 'AGENT COMMISSION FROM SUPPLIER'})
    for booking in bookings:
        booking['payment_history_valid'] = booking['id'] not in invalid_payment_booking_ids
    def input_range(values):
        values = sorted(v for v in values if v and v[:7] == period)
        return {'min': values[0] if values else None, 'max': values[-1] if values else None}
    return {'bookings': bookings, 'payments': payments, 'products': snapshot['products'],
            'metadata': {'historical_payment_coverage_complete': snapshot.get('metadata', {}).get('full_approved_payment_history_loaded') is True,
                         'profitability_basis': 'completed_booking_status',
                         'booking_performance_basis': 'creation_month_current_stage',
                         'profitability_payment_coverage_complete': snapshot.get('metadata', {}).get('full_approved_payment_history_loaded') is True,
                         'booking_input_range': input_range(iso(r['booked_on']) for r in snapshot['bookings']),
                         'payment_input_range': input_range(iso(r['paid_on']) for r in snapshot['payments'])}}, issues


def calculate(snapshot, period, generated_at=None):
    facts, issues = normalize(snapshot, period)
    report = period_report(facts, period, generated_at or datetime.now(ZoneInfo('Asia/Kuala_Lumpur')).isoformat())
    report['quality']['issues'] += issues
    report['quality']['has_exclusions'] = bool(issues)
    if report['quality']['issues']:
        report['report_status'] = 'ready_with_warnings'
        report['quality']['status'] = 'warning'
    report['metadata']['input_date_ranges'] = {key: {'all': report['metadata'][key + '_input_range']} for key in ('booking', 'payment')}
    return report


def shared_metadata(snapshot, months, generated_at=None):
    """Shared warnings and cumulative status counts, without recalculating financial charts."""
    generated_at = generated_at or datetime.now(ZoneInfo('Asia/Kuala_Lumpur')).isoformat()
    cutoff = generated_at[:10]
    facts, issues = normalize(snapshot, cutoff[:7])
    global_codes = {'INVALID_BOOKING_DATE', 'UNDATED_CANCELLATION', 'INVALID_PAYMENT', 'UNCLASSIFIED_PAYMENT_TYPE'}
    approved_booking_ids = {str(p['BookingID']) for p in snapshot['payments']}
    payments = {}
    for payment in facts['payments']:
        payments.setdefault(payment['booking_id'], []).append(payment)
    result = {}
    for month in months:
        year, number = map(int, month.split('-'))
        final = date(year + 1, 1, 1) if number == 12 else date(year, number + 1, 1)
        end = date.fromordinal(final.toordinal() - 1).isoformat()
        pending, costs, cancelled_count = 0, 0, 0
        for booking in facts['bookings']:
            if booking['booking_date'] > end and booking['id'] not in approved_booking_ids:
                continue
            cancelled = booking['undated_cancelled']
            for event in sorted(booking['events'], key=lambda event: event['date']):
                if event['date'] <= end and event['type'] in ('cancellation', 'reinstatement'):
                    cancelled = event['type'] == 'cancellation'
            if cancelled:
                cancelled_count += 1
                continue
            trip_end = booking['trip_end_date']
            if not trip_end or trip_end > end or trip_end > cutoff:
                if booking['booking_date'] <= end:
                    pending += 1
                continue
            if not booking['completed_status'] or not booking['payment_history_valid']:
                costs += 1
                continue
            if trip_end[:7] != month:
                continue
            relevant = [p for p in payments.get(booking['id'], []) if p['date'] <= cutoff]
            receipt = sum((dec(p['amount']) if p['kind'] == 'customer_in' else -dec(p['amount']))
                          for p in relevant if p['kind'] in ('customer_in', 'customer_refund'))
            if receipt <= 0 or receipt != dec(booking['final_booking_value']) or any(p['kind'] in ('other_in', 'other_out') for p in relevant):
                costs += 1
        result[month] = {'pending_completion_count': pending, 'pending_cost_finalization_count': costs,
                         'excluded_cancelled_count': cancelled_count}
    return {'generated_at': generated_at, 'issues': [issue for issue in issues if issue['code'] in global_codes], 'months': result}


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--database', required=True)
    parser.add_argument('--month', required=True)
    parser.add_argument('--out', required=True)
    parser.add_argument('--error-out')
    parser.add_argument('--shared-metadata')
    args = parser.parse_args()
    try:
        snapshot = json.loads(Path(args.database).read_text())
        result = shared_metadata(snapshot, json.loads(Path(args.shared_metadata).read_text())) if args.shared_metadata else calculate(snapshot, args.month)
    except ValueError as error:
        # Pass safe validation messages to PHP; never expose raw records or a traceback.
        if args.error_out:
            Path(args.error_out).write_text(json.dumps({'error': str(error)}), encoding='utf-8')
        print(str(error), file=sys.stderr)
        sys.exit(2)
    Path(args.out).write_text(json.dumps(result), encoding='utf-8')
