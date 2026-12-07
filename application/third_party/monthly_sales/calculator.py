#!/usr/bin/env python3
"""Deterministic HGGG monthly report calculator. No AI, no model calls.
Excel inputs use an OOXML reader built with Python standard library.
Use historical booking/payment data and dated events to establish correct metrics.
"""
import argparse
from collections import Counter, defaultdict
from copy import deepcopy
from datetime import datetime, timedelta, timezone
from decimal import Decimal, InvalidOperation, ROUND_HALF_UP
import hashlib
import json
from pathlib import Path
import re
import sys
import xml.etree.ElementTree as ET
import zipfile

NS = '{http://schemas.openxmlformats.org/spreadsheetml/2006/main}'
PENNY = Decimal('0.01')
ZERO = Decimal('0.00')
NONDATA = {'TOTAL', 'DIFFERENCE', '%'}


def norm(value):
    return re.sub(r'\s+', ' ', str(value or '').strip()).upper()


def mval(value, default=None):
    if value is None or str(value).strip() == '':
        return default
    if isinstance(value, Decimal):
        return value.quantize(PENNY, rounding=ROUND_HALF_UP)
    s = str(value).strip().replace(',', '').replace('RM', '').strip()
    if s.startswith('(') and s.endswith(')'):
        s = '-' + s[1:-1]
    try:
        amount = Decimal(s)
        if not amount.is_finite():
            raise InvalidOperation
        return amount.quantize(PENNY, rounding=ROUND_HALF_UP)
    except InvalidOperation as exc:
        raise ValueError(f'Invalid money: {value!r}') from exc


def num(value):
    return None if value is None else float(value.quantize(PENNY))


def fdate(value):
    if value is None or str(value).strip() == '':
        return None
    if isinstance(value, Decimal):
        return (datetime(1899, 12, 30) + timedelta(days=float(value))).date().isoformat()
    if isinstance(value, (int, float)):
        return (datetime(1899, 12, 30) + timedelta(days=float(value))).date().isoformat()
    raw = str(value).strip()
    for pattern in ('%d %b %Y', '%d %B %Y', '%Y-%m-%d', '%d/%m/%Y', '%Y/%m/%d'):
        try:
            return datetime.strptime(raw.title(), pattern).date().isoformat()
        except ValueError:
            pass
    raise ValueError(f'Invalid date: {value!r}')


def month(value):
    return value[:7] if value else None


def columns_to_index(cellref):
    letters = re.match(r'[A-Z]+', cellref).group(0)
    pos = 0
    for ch in letters:
        pos = pos * 26 + (ord(ch) - 64)
    return pos - 1


def excel_rows(path):
    """Return one-sheet rows as dictionaries with uppercase headers and _row."""
    with zipfile.ZipFile(path) as archive:
        names = archive.namelist()
        if 'xl/worksheets/sheet1.xml' not in names:
            raise ValueError('XLSX first worksheet is not available')
        strings = []
        if 'xl/sharedStrings.xml' in names:
            root = ET.fromstring(archive.read('xl/sharedStrings.xml'))
            strings = [''.join(t.text or '' for t in si.iter(NS + 't')) for si in root.findall(NS + 'si')]
        root = ET.fromstring(archive.read('xl/worksheets/sheet1.xml'))
        raw_rows = []
        sheet_data = root.find(NS + 'sheetData')
        if sheet_data is None:
            return []
        for el in sheet_data.findall(NS + 'row'):
            cells = {}
            for c in el.findall(NS + 'c'):
                if not c.get('r'):
                    continue
                idx = columns_to_index(c.get('r'))
                typ = c.get('t')
                v = c.find(NS + 'v')
                if typ == 'inlineStr':
                    val = ''.join(t.text or '' for t in c.iter(NS + 't'))
                elif v is None or v.text is None:
                    val = None
                elif typ == 's':
                    val = strings[int(v.text)]
                elif typ in {'str', 'e'}:
                    val = v.text
                elif typ == 'b':
                    val = v.text == '1'
                else:
                    try:
                        val = Decimal(v.text)
                    except InvalidOperation:
                        val = v.text
                cells[idx] = val
            raw_rows.append((int(el.get('r', 0)), cells))
    if not raw_rows:
        return []
    head_row, head_cells = next(((n, d) for n, d in raw_rows if d), (0, {}))
    headers = {i: norm(v) for i, v in head_cells.items() if norm(v)}
    if len(set(headers.values())) != len(headers):
        raise ValueError('Duplicate Excel column headers')
    out = []
    for n, cells in raw_rows:
        if n <= head_row or not cells:
            continue
        obj = {key: cells.get(i) for i, key in headers.items()}
        if not any(value is not None and str(value).strip() for value in obj.values()):
            continue
        obj['_row'] = n
        out.append(obj)
    return out


def issue(code, severity, message, **info):
    return {'code': code, 'severity': severity, 'message': message, **info}


def cols(rows, required, kind, issues):
    if not rows:
        issues.append(issue('EMPTY_' + kind.upper(), 'error', kind + ' export has no rows'))
        return
    missing = sorted(set(required) - set(rows[0]) - {'_row'})
    if missing:
        issues.append(issue('MISSING_COLUMNS', 'error', f'{kind} export missing columns', columns=missing))


def parse_codes(val):
    seen, result = set(), []
    for part in re.split(r'[\r\n;]+', str(val or '')):
        code = norm(part)
        if code and code not in seen:
            result.append(code)
            seen.add(code)
    return result


def source_date_range(rows, field, selected_month):
    dates=[]; in_month=[]; invalid=0
    for r in rows:
        if r.get(field) is None or not str(r.get(field)).strip():
            continue
        try:
            date=fdate(r[field])
        except ValueError:
            if norm(r[field]) not in NONDATA:
                invalid+=1
            continue
        dates.append(date)
        if month(date)==selected_month:
            in_month.append(date)
    return {'all': {'min': min(dates) if dates else None,
                    'max': max(dates) if dates else None, 'dated_rows':len(dates)},
            'in_report_month': {'min':min(in_month) if in_month else None,
                                'max':max(in_month) if in_month else None, 'dated_rows':len(in_month)},
            'invalid_date_rows':invalid}

def load_catalog(rows, issues, database=False):
    catalog = {}
    duplicates = set()
    for r in rows:
        code = norm(r.get('PRODUCT CODE'))
        if not code or code in NONDATA:
            continue
        if code in duplicates:
            continue
        if code in catalog:
            issues.append(issue('DUPLICATE_PRODUCT_CODE', 'warning' if database else 'error',
                                f'Product master code {code} is duplicated.', row=r['_row'], excluded_record=database))
            if database:
                duplicates.add(code)
                del catalog[code]
        else:
            catalog[code] = {'code': code, 'name': str(r.get('NAME') or '').strip(),
                             'category': str(r.get('CATEGORY') or '').strip(),
                             'category_state': norm(r.get('CATEGORY STATE')),
                             'supplier': str(r.get('SUPPLIER') or '').strip()}
    return catalog


def load_bookings(rows, catalog, issues):
    bookings, invalid = {}, []
    for r in rows:
        raw_id = norm(r.get('BOOKING NUMBER'))
        if norm(r.get('BOOKING DATE')) in NONDATA or norm(r.get('DESTINATION')) in NONDATA:
            continue
        if not (r.get('NET TOTAL') is not None or raw_id or r.get('STATUS') or r.get('PRODUCT CODE')):
            continue
        raw_date = r.get('BOOKING DATE')
        if not raw_id or not raw_date:
            invalid.append(r['_row'])
            continue
        try:
            dt = fdate(raw_date)
            val = mval(r.get('NET TOTAL'))
            if val is None:
                raise ValueError('missing NET TOTAL')
        except ValueError as exc:
            issues.append(issue('INVALID_BOOKING_ROW', 'error', str(exc), row=r['_row'], booking_id=raw_id))
            continue
        codes = parse_codes(r.get('PRODUCT CODE'))
        for code in codes:
            if code not in catalog:
                issues.append(issue('UNMATCHED_PRODUCT', 'warning', f'Product code {code} is absent from the usable product master.', booking_number=raw_id))
        status = norm(r.get('STATUS'))
        if raw_id in bookings:
            existing = bookings[raw_id]
            if existing['net_total'] != val or existing['booking_date'] != dt or existing['status'] != status:
                issues.append(issue('CONFLICTING_BOOKING_ROWS', 'error', 'Repeated booking ID has conflicting header values; cannot know if NET TOTAL is header or line-item total', booking_id=raw_id, row=r['_row']))
            existing['codes'] = list(dict.fromkeys(existing['codes'] + codes))
            continue
        try:
            cancel_dt = fdate(r.get('CANCELLATION DATE'))
            adjust_dt = fdate(r.get('ADJUSTMENT DATE'))
        except ValueError as exc:
            issues.append(issue('INVALID_EVENT_DATE', 'error', str(exc), row=r['_row'], booking_id=raw_id))
            cancel_dt, adjust_dt = None, None
        bookings[raw_id] = {
            'booking_id': raw_id, 'booking_date': dt, 'net_total': val,
            'status': status, 'codes': codes, 'destination_raw': str(r.get('DESTINATION') or '').strip(),
            'source': norm(r.get('SOURCE')) or 'Not recorded',
            'sales_agent_1': norm(r.get('SALES AGENT 1')),
            'sales_agent_2': norm(r.get('SALES AGENT 2')),
            'team_tag': str(r.get('TAG') or '').strip(),
            'cancel_date': cancel_dt,
            'cancel_fee': mval(r.get('CANCELLATION FEE RETAINED')),
            'adjust_date': adjust_dt, 'revised_total': mval(r.get('REVISED NET TOTAL')),
            'row': r['_row']
        }
    if invalid:
        issues.append(issue('BOOKING_IDENTIFIER_MISSING', 'error', 'Booking rows missing BOOKING DATE and/or BOOKING NUMBER', count=len(invalid), sample_rows=invalid[:20]))
    return bookings


def payments_by_period(rows, target, cfg, issues, database=False):
    all_items, unmatched_months, duplicates = [], Counter(), {}
    counts = Counter()
    rejected = set()
    out_of_period_payments = []

    def reject(code, message, row, **details):
        issues.append(issue(code, 'warning' if database else 'error', message, row=row['_row'], excluded_record=database,
                            booking_number=norm(row.get('BOOKING NUMBER')),
                            affected_payment_ids=[row['_row']] if database else [], **details))
        if database:
            counts['invalid_payment_rows_excluded'] += 1

    for r in rows:
        first = norm(r.get('TRANSACTION DATE'))
        if first in NONDATA or not first:
            continue
        try:
            date = fdate(r.get('TRANSACTION DATE'))
        except ValueError as exc:
            reject('INVALID_PAYMENT_DATE', str(exc), r)
            continue
        if month(date) != target:
            unmatched_months[month(date)] += 1
            if database:
                out_of_period_payments.append(r['_row'])
            continue
        status = norm(r.get('STATUS'))
        if status not in cfg['approved_payment_status']:
            counts['unapproved_rows_excluded'] += 1
            continue
        typ = norm(r.get('PAYMENT TYPE'))
        try:
            inc = mval(r.get('PAYMENT IN'), ZERO) or ZERO
            out = mval(r.get('PAYMENT OUT'), ZERO) or ZERO
        except ValueError as exc:
            reject('INVALID_PAYMENT_AMOUNT', 'An approved payment contains an invalid amount.' if database else str(exc), r)
            continue
        if inc < 0 or out < 0:
            reject('NEGATIVE_PAYMENT_AMOUNT', 'Use positive PAYMENT IN/OUT with explicit payment type', r)
            if database:
                continue
        if not ((inc > ZERO and out == ZERO) or (out > ZERO and inc == ZERO)):
            reject('PAYMENT_DIRECTION_ERROR', 'Enter an amount in either PAYMENT IN or PAYMENT OUT, not both.', r, type=typ)
            continue
        incoming = inc > ZERO
        # Direction determines the cash effect; labels only group the movement.
        if incoming:
            if typ in cfg['payment_types_customer_in']:
                kind = 'customer_in'
            elif typ in cfg['payment_types_supplier_refund'] or any(typ.startswith(prefix) for prefix in cfg['payment_types_supplier_out_prefix']):
                kind = 'supplier_refund'
            else:
                kind = 'other_in'
        else:
            if typ in cfg['payment_types_customer_refund'] or typ in cfg['payment_types_customer_in']:
                kind = 'customer_refund'
            elif any(typ.startswith(prefix) for prefix in cfg['payment_types_supplier_out_prefix']) or typ in cfg['payment_types_supplier_refund']:
                kind = 'supplier_out'
            elif typ in cfg['payment_types_fees']:
                kind = 'fees'
            else:
                kind = 'other_out'
        tx_id = norm(r.get('AUTOCOUNT REFERENCE')) or norm(r.get('REFERENCE NUMBER'))
        if not tx_id:
            reject('PAYMENT_STABLE_ID_MISSING',
                   'Approved payment requires a stable, unique AUTOCOUNT REFERENCE or REFERENCE NUMBER', r)
            continue
        ident = tx_id
        record = {'id': ident, 'date': date, 'booking_id': norm(r.get('BOOKING NUMBER')),
                  'kind': kind, 'payment_type': typ, 'amount': inc if incoming else out}
        if database:
            record['payment_id'] = r['_row']
        if tx_id and tx_id in duplicates:
            if duplicates[tx_id] != record:
                reject('PAYMENT_ID_COLLISION', 'Transaction reference appears with different data', r, id=tx_id)
                if database:
                    rejected.add(tx_id)
            else:
                counts['duplicate_transaction_rows_excluded'] += 1
            continue
        if tx_id:
            duplicates[tx_id] = record
        all_items.append(record)
    if rejected:
        all_items = [record for record in all_items if record['id'] not in rejected]
        counts['invalid_payment_rows_excluded'] += len(rejected)
    if unmatched_months and cfg['require_strict_monthly_payment_export']:
        issues.append(issue('PAYMENT_PERIOD_MISMATCH', 'warning' if database else 'error',
                            'Payment input contains transactions outside the report month.' if database
                            else 'Payment file contains transactions outside report_month',
                            other_months=dict(unmatched_months), report_month=target, excluded_record=database,
                            affected_payment_ids=out_of_period_payments))
    return all_items, counts


def selected_agent(b, cfg):
    override = cfg['agent_overrides_by_booking_id'].get(b['booking_id'])
    if override:
        return norm(override)
    if b['booking_date'][5:7] in {'01', '02', '03', '04', '05'} and b['booking_date'][:4] == '2026':
        if b['sales_agent_1'] in cfg['jan_to_may_agent2_overrides']:
            return b['sales_agent_2'] or 'Not recorded'
        return b['sales_agent_1'] or 'Not recorded'
    return b['sales_agent_2'] or b['sales_agent_1'] or 'Not recorded'


def product_primary(b, catalog, cfg):
    choices = b['codes']
    if not choices:
        return None
    for code in choices:
        desc = norm(catalog.get(code, {}).get('name') or code)
        if not any(token in desc for token in cfg['auxiliary_product_keywords']):
            return code
    return choices[0]


def product_type(code, catalog, cfg):
    if not code:
        return 'Unknown'
    prefix = norm(code).split('-')[0]
    name = norm(catalog.get(code, {}).get('name', ''))
    if any(prefix.startswith(k) for k in cfg['flight_code_prefixes']) or 'FLIGHT TICKET' in name:
        return 'Flight ticket'
    if any(prefix.startswith(k) for k in cfg['transfer_code_prefixes']) or 'LAND TRANSFER' in name:
        return 'Transfer'
    if any(prefix.startswith(k) for k in cfg['voucher_code_prefixes']) or 'HOLIDAY VOUCHER' in name:
        return 'Holiday voucher'
    return 'Tour / hotel package'


def destination(b, cfg):
    raw = norm(b['destination_raw'])
    for key, value in cfg['destination_aliases'].items():
        if norm(key) in raw:
            return value
    return b['destination_raw'].title() if raw else 'Unknown'


def region(b, catalog, cfg):
    # Attribute the booking once, preferring its primary product's category state.
    primary = product_primary(b, catalog, cfg)
    for code in [primary] + [code for code in b['codes'] if code != primary]:
        state = catalog.get(code, {}).get('category_state')
        if state:
            return state
    return 'Unknown'


def status_group(value, cfg):
    if value in cfg['status_cancelled']:
        return 'Cancelled'
    if value in cfg['status_completed']:
        return 'Completed'
    if value in cfg['status_overdue']:
        return 'Payment overdue'
    return 'Booking in process'


def grouped_events(events, key):
    sums = defaultdict(lambda: {'bookings': 0, 'sales': ZERO, 'gross_sales': ZERO, 'reversals': ZERO})
    for ev in events:
        label = ev[key]
        rec = sums[label]
        rec['bookings'] += int(ev['booking_increment'])
        rec['sales'] += ev['signed_sale']
        if ev['signed_sale'] >= 0:
            rec['gross_sales'] += ev['signed_sale']
        else:
            rec['reversals'] += -ev['signed_sale']
    return [{'name': label, 'bookings': r['bookings'], 'sales': num(r['sales']),
             'gross_sales': num(r['gross_sales']), 'reversals': num(r['reversals'])}
            for label, r in sorted(sums.items(), key=lambda x: (-x[1]['sales'], x[0]))]



def compute_cash_margin(states, all_payments_for_booking, unmatched_ids, cfg):
    """Actual approved payment movements, only for confirmed/completed bookings.

    This is a *cash-flow margin for the reporting month*, not accrual profit,
    final booking margin, or a measure of cash collected from new bookings.
    """
    buckets = defaultdict(lambda: {'ids': set(), 'customer_cash_in': ZERO,
             'customer_refunded': ZERO, 'supplier_paid': ZERO,
             'supplier_refunded': ZERO, 'allocated_fees': ZERO, 'other_in': ZERO, 'other_out': ZERO})
    included = set()
    excluded_unconfirmed = set()
    excluded_cancelled = set()
    payment_kinds = {'customer_in','customer_refund','supplier_out','supplier_refund','fees','other_in','other_out'}
    for bid, payments in all_payments_for_booking.items():
        if not payments:
            continue
        state = states[bid]
        status = state.get('status')
        if state.get('cancelled_at') or status == 'Cancelled' or norm(state.get('raw_status')) in cfg['status_cancelled']:
            excluded_cancelled.add(bid)
            continue
        if 'confirmation_date' in state and (not state['confirmation_date'] or month(state['confirmation_date']) > month(payments[0]['date'])):
            excluded_unconfirmed.add(bid)
            continue
        if not state.get('confirmed_at') and status != 'Completed' and norm(state.get('raw_status')) not in cfg['status_completed']:
            excluded_unconfirmed.add(bid)
            continue
        linked = [p for p in payments if p['kind'] in payment_kinds]
        if not linked:
            continue
        included.add(bid)
        name = state.get('dest') or 'Unknown'
        bucket = buckets[name]
        bucket['ids'].add(bid)
        for pay in linked:
            k = pay['kind']
            amount = pay['amount']
            key = {'customer_in':'customer_cash_in', 'customer_refund':'customer_refunded',
                   'supplier_out':'supplier_paid', 'supplier_refund':'supplier_refunded',
                   'fees':'allocated_fees', 'other_in':'other_in', 'other_out':'other_out'}[k]
            bucket[key] += amount

    result=[]
    totals=defaultdict(lambda:ZERO)
    for name,v in sorted(buckets.items()):
        receipts=v['customer_cash_in']-v['customer_refunded']
        supplier=v['supplier_paid']-v['supplier_refunded']
        other_net=v['other_in']-v['other_out']
        cash_profit=receipts-supplier-v['allocated_fees']+other_net
        for key,numval in [('net_customer_receipts',receipts),('net_supplier_payments',supplier),
                           ('allocated_fees',v['allocated_fees']),('other_net_cash',other_net),('cash_profit',cash_profit)]:
            totals[key]+=numval
        result.append({'name':name, 'bookings':len(v['ids']),
                       'included_bookings':len(v['ids']),
                       'sales':num(receipts), # backward-compatible sorting alias; CASH receipts
                       'net_customer_receipts':num(receipts),
                       'net_supplier_payments':num(supplier),
                       'allocated_fees':num(v['allocated_fees']),
                       'other_net_cash':num(other_net),
                       'profit':num(cash_profit),
                       'margin_pct':round(float(cash_profit/receipts*100),2) if receipts>ZERO else None,
                       'margin_status':'cash_flow' if receipts>ZERO else 'undefined_no_positive_receipts',
                       'profit_coverage':{'included_bookings':len(v['ids']),'total_bookings':len(v['ids'])}})
    result.sort(key=lambda x:(-x['net_customer_receipts'],-x['bookings'],x['name']))
    profitability = {'destination_margin':result,
            'included_booking_count':len(included),
            'destinations_included':len(result),
            'totals':{k:num(totals[k]) for k in ('net_customer_receipts','net_supplier_payments','allocated_fees','other_net_cash','cash_profit')}
              | {'margin_pct':round(float(totals['cash_profit']/totals['net_customer_receipts']*100),2) if totals['net_customer_receipts']>ZERO else None},
            'excluded':{'unconfirmed_booking_count':len(excluded_unconfirmed),
                        'cancelled_booking_count':len(excluded_cancelled),
                        'unmatched_payment_booking_ids':len(unmatched_ids)},
            'basis':'all approved booking-linked payment types, signed by payment in/out, DURING the report month',
            'eligibility':'BC Title confirmed by the payment month for database reports; cancelled bookings excluded',
            'limitations':'Cash-flow margin only, not accounting revenue or final tour profit. Customer and supplier payment timing can differ. Only bookings with matched approved payment movements are included; report number of included bookings. Booking PROFIT estimate is deliberately ignored.'}
    return profitability, sorted(excluded_unconfirmed)


def flag_excluded_booking(issues, start, booking_number):
    errors = [entry for entry in issues[start:] if entry['severity'] == 'error']
    for entry in errors:
        entry.update(severity='warning', booking_number=booking_number, excluded_record=True)
        entry['message'] += ' The booking was excluded from booking-based totals.'
    return bool(errors)


def unique_price_changes(changes):
    """Keep one copy of each exact NetTotal audit event within a booking.

    Preserve order and all other history. Different timestamps or values must
    still be reconciled, even when the amounts appear to repeat.
    """
    seen = set()
    for change in changes:
        if change['field'] == 'NetTotal':
            key = (change['field'], change['changed_at'], change['old_value'], change['new_value'])
            if key in seen:
                continue
            seen.add(key)
        yield change


def title_entries(row):
    """Dated BC-title entries, including the title at booking creation."""
    changes = sorted((c for c in row['changes'] if c['field'] == 'BookingConfirmationTitle'),
                     key=lambda c: c['changed_at'])
    initial = norm(changes[0]['old_value'] if changes else row.get('BookingConfirmationTitle'))
    entries = [(row['booked_on'] + ' 00:00:00', initial)] if initial else []
    for change in changes:
        title = norm(change['new_value'])
        if title != norm(change['old_value']):
            entries.append((change['changed_at'], title))
    return entries


def confirmation_date(row):
    return next((at[:10] for at, title in title_entries(row) if title == 'BOOKING CONFIRMATION'), None)


def document_stage_totals(snapshot, target, issues):
    result = {key: {'amount': 0.0, 'bookings': 0, 'records': []}
              for key in ('quotation', 'proforma_invoice')}
    titles = {'QUOTATION': 'quotation', 'PROFORMA INVOICE': 'proforma_invoice'}
    numbers = Counter(norm(row['BookingNumber']) for row in snapshot['bookings'])
    for row in snapshot['bookings']:
        number = norm(row['BookingNumber'])
        if not number or numbers[number] > 1:
            continue
        selected = {}
        for at, title in title_entries(row):
            if month(at) == target and title in titles:
                selected[titles[title]] = at
        for key, at in selected.items():
            try:
                value = mval(row['NetTotal'])
                # Use the contract value at the end of the stage-entry day.
                for change in reversed(list(unique_price_changes(row['changes']))):
                    if change['field'] != 'NetTotal' or change['changed_at'][:10] <= at[:10]:
                        continue
                    old, new = mval(change['old_value']), mval(change['new_value'])
                    if old is None or new is None or new != value:
                        raise ValueError('Incomplete price history')
                    value = old
                if value is None or value < ZERO:
                    raise ValueError('Invalid stage amount')
            except ValueError:
                issues.append(issue('DOCUMENT_VALUE_HISTORY_INCOMPLETE', 'warning',
                                    'A quotation or proforma amount could not be verified from its price history.',
                                    booking_number=number, excluded_record=True))
                continue
            result[key]['records'].append({'booking_number': number, 'date': at[:10], 'amount': num(value)})
    for item in result.values():
        item['amount'] = num(sum((mval(r['amount']) for r in item['records']), ZERO))
        item['bookings'] = len(item['records'])
    return result


def database_rows(snapshot, target, cfg, issues):
    """Map a consistent database read to calculator rows and opening facts."""
    start = target + '-01'
    booking_rows, payment_rows, opening = [], [], {}
    booking_numbers = {str(row['BookingID']): norm(row['BookingNumber']) for row in snapshot['bookings']}
    duplicate_numbers = {number for number, count in Counter(booking_numbers.values()).items() if number and count > 1}
    excluded_bookings = set(duplicate_numbers)
    for number in sorted(duplicate_numbers):
        issues.append(issue('DUPLICATE_BOOKING_NUMBER', 'warning',
                            'Bookings sharing this number were excluded from booking-based totals.',
                            booking_number=number, excluded_record=True))
    statuses = {
        'Y': 'COMPLETED', 'PR': 'PENDING REVIEW', 'P': 'PENDING PAYMENT',
        'PP': 'PARTIAL PAYMENT', 'PTV': 'PENDING TRAVEL VOUCHER',
        'PGL': 'PENDING GUEST LIST', 'PT': 'PENDING TRAVEL',
        'OG': 'ON-GOING', 'PO': 'PAYMENT OVERDUE',
    }

    for row in snapshot['bookings']:
        booking_id = booking_numbers[str(row['BookingID'])]
        if booking_id in duplicate_numbers:
            continue
        try:
            booked_on = fdate(row['booked_on'])
        except ValueError:
            booked_on = None
        if not booking_id or not booked_on:
            issues.append(issue('BOOKING_IDENTIFIER_MISSING', 'warning',
                                'A booking without a valid booking number or date was excluded from booking-based totals.',
                                booking_number=booking_id, excluded_record=True))
            excluded_bookings.add(booking_id)
            continue
        issue_start = len(issues)
        confirmed_on = confirmation_date(row)
        cancellation_changes = [e for e in row['changes'] if e['field'] == 'CancelStatus']
        cancellations = [e for e in cancellation_changes if month(e['changed_at']) == target]
        future_cancellations = [e for e in cancellation_changes if month(e['changed_at']) > target]
        cancelled = (future_cancellations[0]['old_value'] if future_cancellations
                     else row['CancelStatus']) == 'Y'
        prior_cancellations = [e for e in cancellation_changes if e['changed_at'] < start]
        cancelled_before = bool(prior_cancellations and prior_cancellations[-1]['new_value'] == 'Y')
        cancel_date = (prior_cancellations[-1]['changed_at'][:10] if cancelled_before else None)
        if confirmed_on and (len(cancellations) > 1 or any(e['new_value'] != 'Y' for e in cancellations)):
            issues.append(issue('CANCELLATION_SEQUENCE_UNSUPPORTED', 'error',
                                'A confirmed booking has multiple cancellation changes or a reactivation this month.'))
        if cancellations and cancelled:
            cancel_date = cancellations[-1]['changed_at'][:10]
            if confirmed_on and confirmed_on <= cancel_date:
                issues.append(issue('CANCELLATION_FEE_MISSING', 'error',
                                    'A confirmed booking was cancelled this month without a recorded retained fee.'))
        elif cancelled and not cancelled_before and confirmed_on:
            issues.append(issue('CANCELLATION_DATE_MISSING', 'error',
                                'A confirmed booking linked to this month has no reliable cancellation date.'))
        cancelled_before_confirmation = bool(cancel_date and confirmed_on and cancel_date < confirmed_on)

        # Reverse future edits from the live total so they don't change an older report.
        try:
            net_total = mval(row['NetTotal'])
        except ValueError:
            net_total = None
        if net_total is None:
            issues.append(issue('INVALID_BOOKING_ROW', 'error', 'A booking has a missing or invalid contract value.'))
        if flag_excluded_booking(issues, issue_start, booking_id):
            excluded_bookings.add(booking_id)
            continue
        status = row['Status']
        edits = [e for e in unique_price_changes(row['changes'])
                 if e['field'] == 'NetTotal' and e['changed_at'] >= start]
        # A value is needed for this month's first booking sale, or for a dated
        # amendment to a previously confirmed booking. Cash uses payment amounts.
        needs_value = confirmed_on and not cancelled_before and not cancelled_before_confirmation and (
            confirmed_on >= start or any(month(e['changed_at']) == target for e in edits)
        )
        in_month = []
        for edit in reversed(edits if needs_value else []):
            try:
                old_value, new_value = mval(edit['old_value']), mval(edit['new_value'])
            except ValueError:
                old_value, new_value = None, None
            if old_value is not None and old_value == new_value:
                continue
            if old_value is None or new_value is None or new_value != net_total:
                issues.append(issue('BOOKING_VALUE_HISTORY_GAP', 'error',
                                    'A booking total cannot be reconciled with its audit history.'))
                break
            if month(edit['changed_at']) == target:
                in_month.append((edit['changed_at'][:10], old_value, new_value))
            net_total = old_value
        if flag_excluded_booking(issues, issue_start, booking_id):
            excluded_bookings.add(booking_id)
            continue

        future_status = next((e for e in row['changes']
                              if e['field'] == 'Status' and month(e['changed_at']) > target), None)
        if future_status and future_status['old_value']:
            status = future_status['old_value']
        adjustment = None
        for date, old_value, new_value in reversed(in_month):
            if not confirmed_on:
                break
            if date <= confirmed_on:
                # Confirmation-day price changes use their end-of-day value.
                net_total = new_value
            else:
                # Consecutive, reconciled changes telescope to their net effect for the month.
                adjustment = (date, new_value)

        booking_rows.append({
            '_row': row['BookingID'], 'BOOKING NUMBER': booking_id, 'BOOKING DATE': booked_on,
            'NET TOTAL': str(net_total) if net_total is not None else None,
            'STATUS': 'CANCELLED' if cancelled else statuses.get(status, 'PBO'),
            'PRODUCT CODE': '\n'.join(code for code in row['codes'] if code),
            'DESTINATION': row['destination'], 'SOURCE': row['source'],
            'SALES AGENT 1': row['agent1'], 'SALES AGENT 2': row['agent2'], 'TAG': row['team'],
            'CANCELLATION DATE': cancel_date if cancelled else None,
            'CANCELLATION FEE RETAINED': '0' if cancel_date and (not confirmed_on or cancelled_before_confirmation) else None,
            'ADJUSTMENT DATE': adjustment[0] if adjustment else None,
            'REVISED NET TOTAL': str(adjustment[1]) if adjustment else None,
        })
        if confirmed_on and (confirmed_on < start or cancelled_before_confirmation):
            opening[booking_id] = {
                'confirmed_at': confirmed_on if confirmed_on < start and not cancelled_before_confirmation else None,
                'cancelled_at': cancel_date if cancelled_before_confirmation or cancelled_before else None,
            }

    for row in snapshot['payments']:
        date = row['paid_on']
        booking_number = booking_numbers.get(str(row['BookingID']))
        if not date or date < '1900-01-01':
            issues.append(issue('PAYMENT_DATE_MISSING', 'warning',
                                'An approved payment without a transaction date was excluded.',
                                booking_number=booking_number, excluded_record=True, affected_payment_ids=[row['PaymentID']]))
            continue
        typ = norm(row['Type'])
        payment_rows.append({
            '_row': row['PaymentID'], 'TRANSACTION DATE': date, 'PAYMENT TYPE': typ,
            'STATUS': 'APPROVED', 'BOOKING NUMBER': booking_number,
            'PAYMENT IN': row['Credit'], 'PAYMENT OUT': row['Debit'],
            'REFERENCE NUMBER': 'PAYMENT-' + str(row['PaymentID']),
        })
    return snapshot['products'], booking_rows, payment_rows, opening, excluded_bookings


def database_outstanding(rows, cutoff, issues):
    total, included = ZERO, 0
    known_total, known_credit, known_count = ZERO, ZERO, 0
    unavailable, estimated = [], []
    for row in rows:
        booking_number = norm(row['BookingNumber'])
        current_cancelled = norm(row['CancelStatus']) == 'Y'
        cancelled = current_cancelled
        cancellations = [change for change in row['changes'] if change['field'] == 'CancelStatus']
        try:
            # Reconstruct month-end status when possible. Missing or conflicting
            # cancellation history falls back to the current booking status.
            for change in reversed(cancellations):
                if (norm(change['new_value']) == 'Y') != cancelled:
                    cancelled = current_cancelled
                    break
                if change['changed_at'] < cutoff:
                    break
                cancelled = norm(change['old_value']) == 'Y'
            if cancelled:
                continue
            if int(row['uncertain_payment']):
                raise ValueError('Uncertain customer payment history')
            value = mval(row['NetTotal'])
            for change in reversed(list(unique_price_changes(row['changes']))):
                if change['field'] != 'NetTotal':
                    continue
                old, new = mval(change['old_value']), mval(change['new_value'])
                if old is None or new is None or new != value:
                    raise ValueError('Inconsistent booking value history')
                value = old
            if value is None or value < ZERO:
                raise ValueError('Invalid booking value')
            balance = value - mval(row['collected'], ZERO) + mval(row['refunded'], ZERO)
        except ValueError:
            # Keep the booking in outstanding using available records when its
            # historical balance cannot be reconstructed reliably.
            try:
                value = mval(row['NetTotal'])
                if value is None:
                    raise ValueError('Missing booking value')
                balance = value - mval(row['collected'], ZERO) + mval(row['refunded'], ZERO)
            except ValueError:
                unavailable.append(booking_number)
                continue
            estimated.append(booking_number)
        else:
            known_total += max(ZERO, balance)
            known_credit += max(ZERO, -balance)
            known_count += 1
        total += max(ZERO, balance)
        included += 1
    if unavailable or estimated:
        message = ('Some month-end balances are estimated because older records are incomplete. '
                   'These bookings are still included, using current booking amounts and available payment records.')
        if unavailable:
            message += ' Bookings with missing or invalid amounts are excluded.'
        issues.append(issue('HISTORICAL_BALANCE_INCOMPLETE', 'warning',
                            message, count=len(unavailable) + len(estimated),
                            affected_booking_numbers=sorted(set(filter(None, unavailable + estimated))),
                            estimated_booking_count=len(estimated), excluded_record=bool(unavailable)))
    return {'outstanding_end': num(total) if included or not unavailable else None,
            'outstanding_known_bookings': num(known_total), 'customer_credit_known_bookings': num(known_credit),
            'outstanding_estimated_booking_count': len(estimated),
            'outstanding_coverage': 'partial' if unavailable or estimated else 'complete', 'known_confirmed_bookings': known_count}


def process(args):
    cfg = json.loads(Path(args.config).read_text(encoding='utf-8'))
    issues = []
    database = getattr(args, 'database', None)
    opening = {}
    excluded_bookings = set()
    if database:
        snapshot = json.loads(Path(database).read_text(encoding='utf-8'))
        sources = {'database': {'sha256': hashlib.sha256(Path(database).read_bytes()).hexdigest()}}
        try:
            product_rows, booking_rows, payment_rows, opening, excluded_bookings = database_rows(snapshot, args.period, cfg, issues)
        except ValueError:
            return blocked(args.period, cfg, sources, [
                issue('INVALID_DATABASE_VALUE', 'error', 'The source records contain an invalid financial value.')
            ]), None
        if any(x['severity'] == 'error' for x in issues):
            return blocked(args.period, cfg, sources, issues), None
        issues.append(issue('DATABASE_HISTORY_LIMITED', 'warning',
                            'The report uses current booking and product records with available audit history. '
                            'Historical changes missing from the audit log cannot be reconstructed.'))
    else:
        files = {'product': args.products, 'booking': args.bookings, 'payment': args.payments}
        sources = {key: {'filename': Path(path).name, 'sha256': hashlib.sha256(Path(path).read_bytes()).hexdigest()}
                   for key, path in files.items()}
        try:
            product_rows = excel_rows(args.products)
            booking_rows = excel_rows(args.bookings)
            payment_rows = excel_rows(args.payments)
        except Exception as exc:
            return blocked(args.period, cfg, sources, [issue('EXCEL_READ_ERROR', 'error', str(exc))]), None
    input_date_ranges={'booking':source_date_range(booking_rows,'BOOKING DATE', args.period),
                       'payment':source_date_range(payment_rows,'TRANSACTION DATE', args.period)}
    if not database:
        cols(product_rows, ['PRODUCT CODE', 'NAME', 'CATEGORY'], 'product', issues)
        cols(booking_rows, ['BOOKING DATE', 'BOOKING NUMBER', 'NET TOTAL', 'STATUS', 'PRODUCT CODE', 'SOURCE', 'DESTINATION', 'SALES AGENT 1', 'SALES AGENT 2', 'TAG'], 'booking', issues)
        cols(payment_rows, ['TRANSACTION DATE', 'PAYMENT IN', 'PAYMENT OUT', 'BOOKING NUMBER', 'PAYMENT TYPE', 'STATUS'], 'payment', issues)
    if any(x['severity'] == 'error' for x in issues):
        return blocked(args.period, cfg, sources, issues), None
    catalog = load_catalog(product_rows, issues, database=bool(database))
    bookings = load_bookings(booking_rows, catalog, issues)
    valid_statuses = set(cfg['status_cancelled'] + cfg['status_completed'] + cfg['status_overdue'] + cfg['status_in_process'])
    unexpected = sorted({b['status'] for b in bookings.values()} - valid_statuses)
    if unexpected:
        issues.append(issue('UNMAPPED_BOOKING_STATUS', 'warning', 'Statuses not in configured status groups; mapped to Booking in process', statuses=unexpected))
    payments, payment_counts = payments_by_period(payment_rows, args.period, cfg, issues, database=bool(database))
    if any(x['severity'] == 'error' for x in issues):
        return blocked(args.period, cfg, sources, issues,
                       {'booking_rows_valid': len(bookings), 'booking_rows_input': len(booking_rows),
                        'product_codes': len(catalog), 'payment_rows_period': len(payments)}), None
    state = {'state_version': '4.0', 'as_of_month': None, 'scope_complete': False, 'bookings': {}}
    if args.prior_state:
        try:
            state = json.loads(Path(args.prior_state).read_text(encoding='utf-8'))
            if state.get('as_of_month') and state['as_of_month'] >= args.period:
                raise ValueError('prior_state month must precede report_month')
            if not isinstance(state.get('bookings'), dict):
                raise ValueError('prior_state.bookings must be object')
        except Exception as exc:
            issues.append(issue('PRIOR_STATE_INVALID', 'error', str(exc)))
            return blocked(args.period, cfg, sources, issues), None
    prior_complete = bool(state.get('scope_complete', False))
    states = deepcopy(state['bookings'])
    new_ids = set()
    confirmation_dates = {norm(row['BookingNumber']): confirmation_date(row) for row in snapshot['bookings']} if database else {}
    for bid, b in bookings.items():
        primary = product_primary(b, catalog, cfg)
        attr = {'booking_date': b['booking_date'], 'source': b['source'],
                'agent': selected_agent(b, cfg),
                'team': b['team_tag'] or cfg['agent_team_fallback'].get(selected_agent(b, cfg), 'No team set'),
                'dest': destination(b, cfg), 'product': product_type(primary, catalog, cfg),
                'primary_product_code': primary,
                'region': region(b, catalog, cfg),
                **({'confirmation_date': confirmation_dates.get(bid)} if database else {}),
                'status': status_group(b['status'], cfg), 'raw_status': b['status'], 'codes': b['codes'],
                }
        if bid not in states:
            states[bid] = {'net_total': str(b['net_total']), 'active_value': str(b['net_total']),
                           'cash_in': '0', 'cash_refunded': '0',
                           'confirmed_at': None, 'cancelled_at': None, **attr, **opening.get(bid, {})}
            new_ids.add(bid)
        else:
            old_value = mval(states[bid].get('net_total'), ZERO)
            if old_value != b['net_total'] and not b['adjust_date']:
                issues.append(issue('BOOKING_VALUE_CHANGED_NO_EVENT_DATE', 'error', 'Existing booking NET TOTAL differs from prior state without ADJUSTMENT DATE', booking_id=bid, old=num(old_value), current=num(b['net_total'])))
            if b['net_total'] == old_value or b['adjust_date']:
                states[bid].update(attr)
            if b['adjust_date']:
                # handled in dated adjustment phase below
                pass
    # Customer/supplier payments are separate ledgers. Keep all booking-linked
    # approved transactions for the cash-based destination margin calculation.
    cash = defaultdict(lambda: ZERO)
    payments_for_booking = defaultdict(list)
    all_payments_for_booking = defaultdict(list)
    unmatched_ids = set()
    unmatched_payment_ids = []
    for pay in payments:
        cash[pay['kind']] += pay['amount']
        bid = pay['booking_id']
        if bid and bid in excluded_bookings:
            continue
        if not bid or bid not in states:
            unmatched_ids.add(bid or '(blank)')
            if database:
                unmatched_payment_ids.append(pay['payment_id'])
            continue
        all_payments_for_booking[bid].append(pay)
        s = states[bid]
        prior_fields = {'customer_in':'cash_in', 'customer_refund':'cash_refunded',
                        'supplier_out':'supplier_paid', 'supplier_refund':'supplier_refunded',
                        'fees':'allocated_fees', 'other_in':'other_in', 'other_out':'other_out'}
        field = prior_fields[pay['kind']]
        s[field] = str(mval(s.get(field), ZERO) + pay['amount'])
        if pay['kind'] in {'customer_in','customer_refund'}:
            payments_for_booking[bid].append(pay)
    unmatched_details = {'affected_payment_ids': unmatched_payment_ids,
                         'affected_booking_numbers': sorted(unmatched_ids - {'(blank)'}) if not database else []}
    if unmatched_ids:
        issues.append(issue('PAYMENTS_NO_BOOKING_SNAPSHOT', 'warning', 'Cash captured, but booking-level balances require prior state or a booking snapshot',
                            count=len(unmatched_ids), **unmatched_details))
    # Database sales follow the first BOOKING CONFIRMATION title entry.
    events = []
    new_confirmed_vals = []
    cancellation_count = 0
    # Include prior-state bookings: an old booking may receive its FIRST deposit
    # this month even though it is not in this month's booking export.
    for bid, s in states.items():
        issue_start = len(issues)
        event_start = len(events)
        confirmation_start = len(new_confirmed_vals)
        previous_cancellations = cancellation_count
        b = bookings.get(bid)
        if b is not None and b['cancel_date'] and b['adjust_date'] and month(b['cancel_date']) == args.period and month(b['adjust_date']) == args.period:
            issues.append(issue('MULTIPLE_VALUE_EVENTS_SAME_MONTH', 'error', 'Cancellation and adjustment on same booking/month require an ordered event log', booking_id=bid))
        if not database and b is not None and b['status'] in cfg['status_cancelled'] and not b['cancel_date']:
            issues.append(issue('CANCELLATION_DATE_MISSING', 'error', 'A cancelled booking needs CANCELLATION DATE', booking_id=bid))
        if b is not None and b['cancel_date'] and b['cancel_fee'] is None and (not database or month(b['cancel_date']) == args.period):
            issues.append(issue('CANCELLATION_FEE_MISSING', 'error', 'A cancellation needs explicit fee retained (enter 0 if none)', booking_id=bid))
        if b is not None and b['cancel_date'] and b['cancel_fee'] is not None and b['cancel_fee'] < 0:
            issues.append(issue('CANCELLATION_FEE_NEGATIVE', 'error', 'Retained cancellation fee cannot be negative', booking_id=bid))
        booked_value = mval(s.get('net_total'), ZERO)
        if s.get('confirmed_at') is None and not s.get('cancelled_at') and booked_value > ZERO:
            first = ([s['confirmation_date']] if s.get('confirmation_date') and month(s['confirmation_date']) == args.period else []) if database else sorted(p['date'] for p in payments_for_booking.get(bid, []) if p['kind']=='customer_in')
            if first:
                if not database and month(s['booking_date']) < args.period and bid in new_ids:
                    issues.append(issue('UNPROVEN_FIRST_DEPOSIT', 'error', 'Old booking received payment this month but prior state absent; cannot prove first deposit', booking_id=bid))
                else:
                    s['confirmed_at'] = first[0]
                    new_confirmed_vals.append(booked_value)
                    events.append(make_event(bid, s, booked_value, 1))
        if b is not None and b['cancel_date'] and month(b['cancel_date']) == args.period:
            if s.get('cancelled_at') and s['cancelled_at'] != b['cancel_date']:
                issues.append(issue('CANCELLATION_DATE_CHANGED', 'error', 'Cancellation date differs from stored state', booking_id=bid))
            if s.get('confirmed_at') and not s.get('cancelled_at'):
                old_active = mval(s.get('active_value'), ZERO)
                fee = b['cancel_fee'] if b['cancel_fee'] is not None else ZERO
                if fee > old_active:
                    issues.append(issue('FEE_EXCEEDS_BOOKING', 'error', 'Retained fee exceeds booking contract value', booking_id=bid))
                else:
                    reversal = old_active - fee
                    events.append(make_event(bid, s, -reversal, 0, reason='cancellation'))
                    s['active_value'] = str(fee)
                    s['cancelled_at'] = b['cancel_date']
                    cancellation_count += 1
            elif not s.get('confirmed_at'):
                s['cancelled_at'] = b['cancel_date']
        if b is not None and b['adjust_date'] and month(b['adjust_date']) == args.period and s.get('confirmed_at') and not s.get('cancelled_at'):
            new_total = b['revised_total']
            if new_total is None or new_total < 0:
                issues.append(issue('REVISED_TOTAL_MISSING', 'error', 'Confirmed booking adjustment requires nonnegative REVISED NET TOTAL', booking_id=bid))
            else:
                current = mval(s.get('active_value'), ZERO)
                if new_total != current:
                    events.append(make_event(bid, s, new_total-current, 0, reason='adjustment'))
                    s['active_value'] = str(new_total)
                    s['net_total'] = str(new_total)
        if database and flag_excluded_booking(issues, issue_start, bid):
            excluded_bookings.add(bid)
            del events[event_start:]
            del new_confirmed_vals[confirmation_start:]
            cancellation_count = previous_cancellations
    for bid in excluded_bookings:
        bookings.pop(bid, None)
        states.pop(bid, None)
        all_payments_for_booking.pop(bid, None)
    # Cancellation/adjustment for older bookings is only detectable if the export includes
    # the changed historical booking row and/or backend feeds it from a historical event log.
    if any(x['severity']=='error' for x in issues):
        return blocked(args.period, cfg, sources, issues,
                       {'booking_rows_valid': len(bookings), 'payment_rows_period': len(payments)}), None
    for bid, b in bookings.items():
        if bid in states and not b['adjust_date']:
            states[bid]['net_total'] = str(b['net_total'])
    confirmed = sum(ev['booking_increment'] for ev in events)
    gross = sum((ev['signed_sale'] for ev in events if ev['booking_increment']==1), ZERO)
    neg_reversals = sum((-ev['signed_sale'] for ev in events if ev['signed_sale']<0), ZERO)
    other_increase = sum((ev['signed_sale'] for ev in events if ev['signed_sale']>0 and ev['booking_increment']==0), ZERO)
    total_sales = sum((ev['signed_sale'] for ev in events), ZERO)
    totals = {'bookings': confirmed, 'sales': num(total_sales),
              'avg': num(gross / confirmed) if confirmed else None,
              'median': median(new_confirmed_vals),
              'top1_value': num(max(new_confirmed_vals)) if new_confirmed_vals else None,
              'top1_share': float(max(new_confirmed_vals)/gross) if gross else 0.0,
              'top3_share': float(sum(sorted(new_confirmed_vals, reverse=True)[:3], ZERO)/gross) if gross else 0.0,
              'in_process_value': num(sum((mval(states[ev['booking_id']].get('active_value'),ZERO) for ev in events if ev['booking_increment']==1 and states[ev['booking_id']]['status'] not in {'Completed','Cancelled'}), ZERO)),
              'created_bookings': sum(1 for b in bookings.values() if month(b['booking_date']) == args.period),
              'confirmed_bookings': confirmed,
              'source': grouped_events(events, 'source'),
              'agent': grouped_events(events, 'agent'),
              'team': grouped_events(events, 'team'),
              'dest': grouped_events(events, 'dest'),
              'product': grouped_events(events, 'product'),
              'region': grouped_events(events, 'region'),
              'status': grouped_events(events, 'status')}
    raw_matrix = defaultdict(lambda: {'bookings':0, 'sales':ZERO})
    for ev in events:
        k=(ev['product'],ev['region']); raw_matrix[k]['bookings']+=ev['booking_increment'];raw_matrix[k]['sales']+=ev['signed_sale']
    totals['product_region'] = [{'product':p,'region':r,'bookings':v['bookings'],'sales':num(v['sales'])}
        for (p,r),v in sorted(raw_matrix.items(),key=lambda x:-x[1]['sales'])]
    confirmed_ids={ev['booking_id'] for ev in events if ev['booking_increment']==1}
    occurrences=defaultdict(set)
    for bid in confirmed_ids:
        for code in states[bid]['codes']:
            occurrences[code].add(bid)
    products={'multi_product_bookings':sum(len(states[bid]['codes'])>1 for bid in confirmed_ids),
              'occurrences':[{'code':code,'name':catalog.get(code,{}).get('name'), 'category':catalog.get(code,{}).get('category'),
                              'booking_count':len(ids), 'matched':code in catalog}
                              for code,ids in sorted(occurrences.items(),key=lambda x:(-len(x[1]),x[0]))],
              'revenue_allocation':'primary_product_only',
              'item_level_revenue_available':False}
    # Product occurrence count includes all codes. Booked sales are assigned only
    # to the primary product, not divided across products in the same booking.
    rank=defaultdict(lambda:{'booking_ids':set(),'primary_bookings':0,'attributed_sales':ZERO})
    for bid in confirmed_ids:
        for code in states[bid]['codes']:
            rank[code]['booking_ids'].add(bid)
    for ev in events:
        code=ev['primary_product_code']
        r=rank[code]
        r['primary_bookings']+=int(ev['booking_increment'])
        r['attributed_sales']+=ev['signed_sale']
    products['rankings']=[{
        'code':code, 'name':catalog.get(code,{}).get('name') or code,
        'category':catalog.get(code,{}).get('category'),
        'bookings':len(v['booking_ids']),
        'primary_bookings':v['primary_bookings'],
        'attributed_sales':num(v['attributed_sales'])}
        for code,v in sorted(rank.items(),key=lambda kv:(-kv[1]['attributed_sales'],kv[0]))]
    products['ranking_sales_basis']='full booking net sales attributed to ONE primary product; not item-level revenue'
    products['ranking_bookings_basis']='distinct newly confirmed bookings containing each product (overlaps possible)'
    # Cash-flow profitability for the selected PAYMENT MONTH only.
    # Gross margin here is NOT accrued profit or final booking margin: customer and
    # supplier payments may fall in different months, and accounting revenue may differ.
    # Eligibility: BC Title confirmed for database reports; legacy Excel uses receipts;
    # cancelled bookings are excluded. Only booking-linked, approved transactions
    # are included. Every booking is counted once per destination/month.
    profitability, unconfirmed_bookings = compute_cash_margin(states, all_payments_for_booking, unmatched_ids, cfg)
    if profitability['excluded']['unmatched_payment_booking_ids']:
        issues.append(issue('MARGIN_UNMATCHED_PAYMENTS','warning',
            'Some approved payments were not matched to a booking, and are omitted from destination cash margin',
            count=profitability['excluded']['unmatched_payment_booking_ids'], **unmatched_details))
    if profitability['excluded']['unconfirmed_booking_count']:
        issues.append(issue('MARGIN_UNCONFIRMED_EXCLUDED','warning',
            'Destination margin excludes bookings not yet confirmed/completed',
            count=profitability['excluded']['unconfirmed_booking_count'], affected_booking_numbers=unconfirmed_bookings))
    outstanding_known=ZERO;credit_known=ZERO;known_count=0
    for s in states.values():
        if not s.get('confirmed_at'):
            continue
        active=mval(s.get('active_value'), ZERO)
        retained=mval(s.get('cash_in'), ZERO)-mval(s.get('cash_refunded'),ZERO)
        outstanding_known+=max(ZERO,active-retained)
        credit_known+=max(ZERO,retained-active)
        known_count+=1
    finance={'gross_confirmed_sales':num(gross),
             'cancellation_reversals':num(sum((-ev['signed_sale'] for ev in events if ev['reason']=='cancellation'),ZERO)),
             'price_adjustments_net':num(sum((ev['signed_sale'] for ev in events if ev['reason']=='adjustment'),ZERO)),
             'net_booked_sales':num(total_sales),
             'customer_cash_in':num(cash['customer_in']),
             'customer_cash_refunded':num(cash['customer_refund']),
             'net_customer_collections':num(cash['customer_in']-cash['customer_refund']),
             'supplier_payments_out':num(cash['supplier_out']),
             'supplier_refunds_in':num(cash['supplier_refund']),
             'bank_and_card_fees':num(cash['fees']),
             'other_cash_in':num(cash['other_in']),
             'other_cash_out':num(cash['other_out']),
             'total_payment_in':num(cash['customer_in']+cash['supplier_refund']+cash['other_in']),
             'total_payment_out':num(cash['customer_refund']+cash['supplier_out']+cash['fees']+cash['other_out']),
             'net_cash_flow':num(cash['customer_in']+cash['supplier_refund']+cash['other_in']-cash['customer_refund']-cash['supplier_out']-cash['fees']-cash['other_out']),
             'outstanding_end':num(outstanding_known) if prior_complete else None,
             'outstanding_known_bookings':None if database else num(outstanding_known),
             'customer_credit_known_bookings':None if database else num(credit_known),
             'outstanding_coverage':'complete' if prior_complete else 'partial',
             'known_confirmed_bookings':known_count,
             'unmatched_payment_booking_ids':len(unmatched_ids),
             'cancelled_booking_count':cancellation_count}
    if database and 'outstanding_bookings' in snapshot:
        cutoff = (datetime.strptime(args.period + '-01', '%Y-%m-%d').replace(day=28) + timedelta(days=4)).replace(day=1)
        finance.update(database_outstanding(snapshot['outstanding_bookings'], cutoff.strftime('%Y-%m-%d'), issues))
    elif not prior_complete:
        issues.append(issue('HISTORICAL_BALANCE_INCOMPLETE', 'warning',
                            'Outstanding balances are unavailable until prior bookings and payments are verified.'))
    for dimension, missing_value, code, message in (
        ('team', 'No team set', 'TEAM_UNMAPPED', 'Some sales events are missing a trusted team assignment'),
        ('region', 'Unknown', 'REGION_UNMAPPED', 'No Category State is set for any product in these bookings.'),
        ('agent', 'Not recorded', 'AGENT_UNMAPPED', 'Some sales events are missing a trusted sales agent'),
    ):
        affected = sorted({ev['booking_id'] for ev in events if ev[dimension] == missing_value})
        if affected:
            issues.append(issue(code, 'warning', message, count=len(affected), affected_booking_numbers=affected))
    # Every booking-level breakdown must tie exactly to net sales, including reversals.
    for key in ('source','agent','team','dest','product','region','status'):
        check=sum((mval(x['sales'],ZERO) for x in totals[key]),ZERO)
        if check != total_sales:
            issues.append(issue('RECONCILIATION_FAILED','error',f'{key} total differs from net booked sales'))
    check=sum((mval(x['sales'],ZERO) for x in totals['product_region']),ZERO)
    if check!=total_sales:
        issues.append(issue('RECONCILIATION_FAILED','error','product_region totals differ'))
    if any(x['severity']=='error' for x in issues):
        return blocked(args.period,cfg,sources,issues),None
    out={'schema_version':'4.0','report_month':args.period,'report_status':'ready_with_warnings' if issues else 'ready',
         'metadata':{'currency':cfg['currency'], 'rules_version':cfg['rules_version'], 'calculation_version':'non_ai_1.0',
                     'generated_at':datetime.now(timezone.utc).isoformat(timespec='seconds'),
                     'input_source':'database' if database else 'excel',
                     'input_files':sources, 'input_date_ranges':input_date_ranges,
                     'sales_recognition':'BC Title first changes to BOOKING CONFIRMATION' if database else 'first approved customer receipt (not accounting revenue)',
                     'cash_basis':'approved payment transaction date',
                     'booking_count_basis':'newly confirmed bookings during report month'},
         'period':totals, 'finance':finance, 'products':products, 'profitability':profitability, 
         'quality':{'status':'warning' if issues else 'passed','issues':issues,
                    'has_exclusions':any(entry.get('excluded_record') for entry in issues),
                    'row_counts':{'product_master':len(catalog), 'booking_rows_valid':len(bookings),
                                  'payment_rows_period_approved':len(payments)},
                    'reconciliation':{'all_breakdowns_equal_net_booked_sales':True},
                    'excluded_payment_rows':dict(payment_counts)}}
    if database:
        out['documents'] = document_stage_totals(snapshot, args.period, issues)
        period_start = args.period + '-01'
        period_end = ((datetime.strptime(period_start, '%Y-%m-%d').replace(day=28)
                       + timedelta(days=4)).replace(day=1) - timedelta(days=1)).strftime('%Y-%m-%d')
        input_date_ranges['booking']['source_records'] = dict(input_date_ranges['booking']['all'])
        input_date_ranges['booking']['all'].update(min=period_start, max=period_end)
        out['quality']['status'] = 'warning' if issues else 'passed'
        out['quality']['has_exclusions'] = any(entry.get('excluded_record') for entry in issues)
        out['report_status'] = 'ready_with_warnings' if issues else 'ready'
    # Rule-based financial facts only. No generated narrative fields.
    state_out={'state_version':'4.0','as_of_month':args.period,'scope_complete':prior_complete,
               'bookings':states}
    return out, state_out


def median(vals):
    if not vals:
        return None
    vals=sorted(vals);n=len(vals)
    return num(vals[n//2]) if n%2 else num((vals[n//2-1]+vals[n//2])/2)


def make_event(bid, state, signed, booking_increment, reason=None):
    return {'booking_id':bid, 'booking_increment':booking_increment, 'signed_sale':signed,
            'primary_product_code':state.get('primary_product_code') or '(No product code)',
            'reason':reason or ('confirmation' if booking_increment else 'adjustment'),
            'source':state['source'], 'agent':state['agent'], 'team':state['team'],
            'dest':state['dest'], 'product':state['product'], 'region':state['region'],
            'status':state['status']}


def blocked(period, cfg, sources, issues, counts=None):
    return {'schema_version':'4.0','report_month':period,'report_status':'blocked',
            'metadata':{'currency':cfg.get('currency','MYR'), 'rules_version':cfg.get('rules_version'),
                        'input_files':sources},
            'period':None,'finance':None,'products':None,'profitability':None,
            'quality':{'status':'blocked','issues':issues, 'row_counts':counts or {}}}


def main():
    ap=argparse.ArgumentParser(description='Generate monthly HGGG JSON and carry-forward state')
    ap.add_argument('--period',required=True,help='YYYY-MM')
    ap.add_argument('--products')
    ap.add_argument('--bookings')
    ap.add_argument('--payments')
    ap.add_argument('--database', help='Private JSON snapshot from the application database')
    ap.add_argument('--config',default=str(Path(__file__).resolve().parent/'config.json'))
    ap.add_argument('--prior-state',help='Backend-provided prior month booking state JSON (optional only for initial import)')
    ap.add_argument('--output',required=True,help='Public report JSON path')
    ap.add_argument('--state-out',help='Private next-month booking-state JSON path')
    args=ap.parse_args()
    if not re.fullmatch(r'\d{4}-(0[1-9]|1[0-2])',args.period):
        ap.error('--period must be YYYY-MM')
    files = (args.products, args.bookings, args.payments)
    if (args.database and (any(files) or args.prior_state)) or (not args.database and not all(files)):
        ap.error('Supply a database snapshot or all three Excel sources')
    report,state=process(args)
    Path(args.output).write_text(json.dumps(report,indent=2,ensure_ascii=False)+'\n',encoding='utf-8')
    if state is not None and args.state_out:
        Path(args.state_out).write_text(json.dumps(state,indent=2,ensure_ascii=False)+'\n',encoding='utf-8')
    print(f"{report['report_status']}: {args.output}")
    return 2 if report['report_status']=='blocked' else 0


if __name__=='__main__':
    sys.exit(main())
