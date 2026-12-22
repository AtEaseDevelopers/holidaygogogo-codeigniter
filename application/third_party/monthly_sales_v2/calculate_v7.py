#!/usr/bin/env python3
"""HGGG v7 deterministic monthly calculator. Consumes NORMALIZED canonical facts.
This is not an Excel importer: the application imports three Excel files into a
validated, historized booking/product/payment ledger before invoking this module.
No AI, no external APIs, no third-party Python dependencies.
"""
import argparse
import json
from collections import defaultdict
from datetime import date,datetime
from decimal import Decimal, ROUND_HALF_UP
from pathlib import Path
from statistics import median

CENT=Decimal('0.01')
def dec(v):
    return Decimal(str(v if v is not None else 0)).quantize(CENT,rounding=ROUND_HALF_UP)
def cash(v):return float(dec(v))
def mo(s):return str(s or '')[:7]
def sumd(values):return sum((dec(x) for x in values),Decimal('0'))
def pct(a,b):return round(float(dec(a)/dec(b)*100),2) if dec(b)>0 else None
def asof(s,end):return bool(s and str(s)[:10]<=end)
def checkdate(s,key):
    if s:
        try:date.fromisoformat(str(s)[:10])
        except Exception as ex:raise ValueError(f'{key} is not ISO date: {s}') from ex

def normalized_payment_kind(k):
    allowed={'customer_in','customer_refund','supplier_out','supplier_refund','fees','other_in','other_out'}
    if k not in allowed: raise ValueError(f'Unknown approved payment kind: {k}')
    return k

def dimension(booking,key):
    val=(booking or {}).get(key)
    if key == 'region' and str(val or '').strip().lower() in ('', 'unknown', 'unknown / unmatched', 'others'):
        return 'Others'
    return str(val).strip() if val and str(val).strip() else 'Unknown / Unmatched'

def amounts_by_group(facts,booking_index,key,metric):
    # facts: list [{booking_id, amount}] -- one row per booked event or customer transaction.
    grouped=defaultdict(lambda:{'value':Decimal(0),'ids':set()})
    for fact in facts:
        b=booking_index.get(fact['booking_id'])
        label=dimension(b,key)
        grouped[label]['value']+=dec(fact['amount'])
        grouped[label]['ids'].add(fact['booking_id'])
    return sorted([{'name':name,metric:cash(v['value']),'bookings':len(v['ids'])} for name,v in grouped.items()],key=lambda r:(key == 'region' and r['name'] == 'Others',-r[metric],r['name']))

def effective_value(b,day):
    value=dec(b['booked_value'])
    events=sorted(b.get('events',[]),key=lambda e:(e['date'],e.get('id','')))
    for ev in events:
        if ev['date']>day:break
        if ev['type']=='value_adjustment':value=dec(ev['new_value'])
        elif ev['type']=='cancellation':value=dec(ev.get('retained_fee',0))
    return value

def period_report(data,period,generated_at='2026-12-04T12:00:00+08:00'):
    if len(period)!=7 or period[4]!='-':raise ValueError('period must be YYYY-MM')
    year,mon=int(period[:4]),int(period[5:]);assert 1<=mon<=12
    final=date(year+1,1,1) if mon==12 else date(year,mon+1,1)
    end= (final.fromordinal(final.toordinal()-1)).isoformat()
    cutoff=str(generated_at)[:10]
    issues=[];seen=set();bk={}
    history_complete=data.get('metadata',{}).get('historical_payment_coverage_complete') is True
    completed_status_basis=data.get('metadata',{}).get('profitability_basis')=='completed_booking_status'
    profit_history_complete=data.get('metadata',{}).get('profitability_payment_coverage_complete') is True if completed_status_basis else history_complete
    if not history_complete:issues.append({'code':'HISTORICAL_PAYMENT_COVERAGE_INCOMPLETE','severity':'warning','message':'Closing outstanding is unavailable without verified historical booking balances' if profit_history_complete else 'Cumulative outstanding and finalized profit are unavailable without complete approved payment history'})
    for b in data.get('bookings',[]):
        bid=str(b.get('id','')).strip()
        if not bid or bid in seen:raise ValueError(f'Missing/duplicate booking ID: {bid}')
        seen.add(bid)
        checkdate(b.get('booking_date'),'booking_date')
        for k in ('trip_end_date','financial_finalized_at'):
            checkdate(b.get(k),k)
        for ev in b.get('events',[]):checkdate(ev.get('date'),'booking event date')
        bk[bid]=b
    catalog={p['code']:p for p in data.get('products',[])}
    payments=[];txseen=set()
    for p in data.get('payments',[]):
        txid=p.get('id')
        if not txid or txid in txseen:raise ValueError('Missing or duplicate transaction ID')
        txseen.add(txid)
        if p.get('approved') is False:continue
        checkdate(p.get('date'),'payment date')
        normalized_payment_kind(p.get('kind'))
        if dec(p.get('amount'))<0:raise ValueError('Payment amount must be nonnegative; use kind for direction')
        payments.append(p)
    currentpayments=[p for p in payments if mo(p['date'])==period]
    bybook=defaultdict(list)
    for p in payments:bybook[p.get('booking_id','')].append(p)
    current_stage_basis=data.get('metadata',{}).get('booking_performance_basis')=='creation_month_current_stage'
    def performance_value(b):
        return dec(b['final_booking_value'] if current_stage_basis else b['booked_value'])
    cohort=[b for b in bk.values() if mo(b['booking_date'])==period and
            b.get('include_in_current_stage_performance',False)] if current_stage_basis else []
    confirmations=[b for b in cohort if b['current_document_title']=='BOOKING CONFIRMATION']
    newbook=([b for b in confirmations if not b['current_cancelled']] if current_stage_basis else
             [b for b in bk.values() if mo(b['booking_date'])==period and b.get('include_in_booking_performance',True)])
    # Live database reports reclassify current values within the original creation month.
    booked_events=[{'booking_id':b['id'],'amount':performance_value(b)} for b in newbook]
    new_value=sumd(e['amount'] for e in booked_events)
    adjustments=[];cancel_count=0;cancelled_value=Decimal(0)
    for b in bk.values():
        if not b.get('value_history_verified',True):continue
        prev=dec(b['booked_value'])
        for ev in sorted(b.get('events',[]),key=lambda e:e['date']):
            if ev['type']=='value_adjustment':
                nxt=dec(ev['new_value'])
                if mo(ev['date'])==period:adjustments.append({'booking_id':b['id'],'amount':nxt-prev})
                prev=nxt
            elif ev['type']=='cancellation':
                remaining=dec(ev.get('retained_fee',0))
                if mo(ev['date'])==period:
                    cancel_count+=1;cancelled_value+=prev-remaining
                    adjustments.append({'booking_id':b['id'],'amount':remaining-prev})
                prev=remaining
    if current_stage_basis:
        cancel_count=sum(b['current_cancelled'] for b in confirmations)
        cancelled_value=sumd(performance_value(b) for b in confirmations if b['current_cancelled'])
    cancelled_ids=set()
    for b in bk.values():
        cancelled=b.get('undated_cancelled',False)
        for ev in sorted(b.get('events',[]),key=lambda e:e['date']):
            if ev['date']<=end and ev['type'] in ('cancellation','reinstatement'):
                cancelled=ev['type']=='cancellation'
        if cancelled:cancelled_ids.add(b['id'])
    # Cash receipts, refunds: only payment DATE, independent of booking date.
    customer_events=[];flow=defaultdict(lambda:{'in':Decimal(0),'out':Decimal(0),'in_ids':set(),'out_ids':set()})
    for p in currentpayments:
        kind=p['kind'];bid=p.get('booking_id','')
        val=dec(p['amount'])
        if kind in ('customer_in','customer_refund'):
            customer_events.append({'booking_id':bid,'amount':val if kind=='customer_in' else -val})
        bucket=flow[dimension(bk.get(bid),'destination')]
        flowdir='in' if kind in ('customer_in','supplier_refund','other_in') else 'out'
        bucket[flowdir]+=val;bucket[flowdir+'_ids'].add(bid)
        if bid not in bk:
            issues.append({'code':'UNMATCHED_PAYMENT_BOOKING','severity':'warning','message':f'Payment {p["id"]} has no matching booking'})
    def txsum(kind):return sumd(p['amount'] for p in currentpayments if p['kind']==kind)
    gross=txsum('customer_in');refunds=txsum('customer_refund')
    # Use actual closing balance of ALL bookings created by report end (not just bookings of this month).
    outstanding=Decimal(0);credits=Decimal(0)
    for b in bk.values():
        if b['booking_date']>end or not b.get('include_in_outstanding',True):continue
        if not b.get('value_history_verified',True) or not b.get('payment_history_valid',True):
            if history_complete:issues.append({'code':'OUTSTANDING_BOOKING_EXCLUDED','severity':'warning','booking_id':b['id'],
                'message':f'Booking {b["id"]} was excluded from closing balances because its value history or approved payments are invalid'})
            continue
        # Restore the contract after reinstatement; cancellation is a dated balance state.
        due=dec(b['booked_value'])
        for ev in sorted(b.get('events',[]),key=lambda e:(e['date'],e.get('id',''))):
            if ev['date']<=end and ev['type']=='value_adjustment':due=dec(ev['new_value'])
        if b['id'] in cancelled_ids:
            cancellation=next((ev for ev in reversed(sorted(b.get('events',[]),key=lambda e:(e['date'],e.get('id',''))))
                               if ev['date']<=end and ev['type']=='cancellation'), {})
            due=dec(cancellation.get('retained_fee',0))
        closing_payments=[p for p in bybook[b['id']] if p['date']<=end]
        has_customer_receipt=any(p['kind']=='customer_in' and dec(p['amount'])>0 for p in closing_payments)
        paid=sumd((dec(p['amount']) if p['kind']=='customer_in' else -dec(p['amount'])) for p in closing_payments if p['kind'] in ('customer_in','customer_refund'))
        # Commission-only bookings settle through supplier commission; extra commission
        # on a normal customer booking must not reduce the customer's outstanding.
        if not has_customer_receipt:
            paid+=sumd(p['amount'] for p in closing_payments if p.get('commission_receipt'))
        outstanding+=max(Decimal(0),due-paid)
        credits+=max(Decimal(0),paid-due)
    # Full-lifecycle profitability: finalization required, recognize once in trip-completion month.
    finalized=[];pending=0;pending_costs=0
    for b in bk.values():
        if b['id'] in cancelled_ids:continue
        completed=asof(b.get('trip_end_date'),end) and b['trip_end_date']<=cutoff
        if not completed:
            if b['booking_date']<=end:pending+=1
            continue
        if completed_status_basis:
            # Owner policy: operational Completed status is the cost-finalization approval.
            finalize=b.get('completed_status') is True and profit_history_complete
        else:
            finalize=asof(b.get('financial_finalized_at'),cutoff) and history_complete and b.get('costs_finalized') is True and b.get('value_history_verified',True)
        if not finalize or not b.get('payment_history_valid',True):
            pending_costs+=1
            continue
        # Booking is included in the report month of service completion, even when finalized later.
        if mo(b['trip_end_date'])!=period:continue
        cutoff_fin=cutoff if completed_status_basis else b['financial_finalized_at'][:10]
        relevant=[p for p in bybook[b['id']] if p['date']<=cutoff_fin]
        receipt=sumd((dec(p['amount']) if p['kind']=='customer_in' else -dec(p['amount'])) for p in relevant if p['kind'] in ('customer_in','customer_refund'))
        costs=sumd((dec(p['amount']) if p['kind'] in ('supplier_out','fees') else -dec(p['amount'])) for p in relevant if p['kind'] in ('supplier_out','supplier_refund','fees'))
        agreed=dec(b.get('final_booking_value',effective_value(b,cutoff_fin)))
        if receipt <= 0 or receipt != agreed or any(p['kind'] in ('other_in','other_out') for p in relevant):
            issues.append({'code':'FINALIZATION_COLLECTION_MISMATCH','severity':'warning','message':f'Booking {b["id"]} final receipts differ from final value; excluded from profit','booking_id':b['id']})
            pending_costs+=1;continue
        # Explicit cost-finalized status is required; all linked payments are used across entire lifecycle.
        finalized.append({'id':b['id'],'destination':dimension(b,'destination'),'value':agreed,'cost':costs})
    pby=defaultdict(lambda:{'ids':set(),'value':Decimal(0),'cost':Decimal(0)})
    for b in finalized:
        t=pby[b['destination']];t['ids'].add(b['id']);t['value']+=b['value'];t['cost']+=b['cost']
    pgroup=[]
    for name,v in pby.items():
        profit=v['value']-v['cost'];n=len(v['ids'])
        pgroup.append({'name':name,'bookings':n,'finalized_value':cash(v['value']),'total_cost':cash(v['cost']),
          'profit':cash(profit),'margin_pct':pct(profit,v['value']),'avg_profit_per_booking':cash(profit/Decimal(n))})
    pgroup.sort(key=lambda r:(-r['profit'],r['name']))
    total_final=sumd(b['value'] for b in finalized);total_cost=sumd(b['cost'] for b in finalized)
    flowrows=[]
    for name,v in flow.items():
        flowrows.append({'name':name,'payment_in':cash(v['in']),'payment_out':cash(v['out']),
          'net_flow':cash(v['in']-v['out']),'payment_in_booking_count':len(v['in_ids']),'payment_out_booking_count':len(v['out_ids'])})
    flowrows.sort(key=lambda r:(-r['payment_in'],r['name']))
    # Booking grouped dimensions; sum of every booking-based dimension equals new booked value.
    bbook={k:amounts_by_group(booked_events,bk,k,'value') for k in ('source','agent','team','destination','region','product_type')}
    statusfacts=[]
    for b in newbook:
        if (b['current_cancelled'] if current_stage_basis else b['id'] in cancelled_ids):status='Cancelled'
        elif current_stage_basis:status='Completed' if b.get('completed_status') else 'Confirmed'
        elif b.get('trip_end_date') and b['trip_end_date']<=end:status='Completed'
        elif any(p['kind']=='customer_in' and p['date']<=end for p in bybook[b['id']]):status='Confirmed'
        else:status='Unconfirmed'
        statusfacts.append({'booking_id':b['id'],'amount':performance_value(b),'status':status})
    sg=defaultdict(lambda:{'ids':set(),'value':Decimal(0)})
    for f in statusfacts:sg[f['status']]['ids'].add(f['booking_id']);sg[f['status']]['value']+=f['amount']
    bbook['status']=[{'name':k,'value':cash(v['value']),'bookings':len(v['ids'])} for k,v in sg.items()]
    productsrank=defaultdict(lambda:{'occurrence_ids':set(),'primary_ids':set(),'attributed_value':Decimal(0)})
    multi=0
    for b in newbook:
        codes=list(dict.fromkeys(b.get('product_codes',[])))
        for code in codes:
            if code not in catalog:issues.append({'code':'UNKNOWN_PRODUCT_CODE','severity':'warning','message':f'Booking {b["id"]} references unmapped product {code}'})
        if len(codes)>1:multi+=1
        for code in codes:productsrank[code]['occurrence_ids'].add(b['id'])
        primary=b.get('primary_product_code') or (codes[0] if codes else 'UNASSIGNED')
        r=productsrank[primary];r['primary_ids'].add(b['id']);r['attributed_value']+=performance_value(b)
    rank=[]
    for code,v in productsrank.items():
        rank.append({'code':code,'name':catalog.get(code,{}).get('name',code),
         'occurrences':len(v['occurrence_ids']),'primary_bookings':len(v['primary_ids']),
         'attributed_value':cash(v['attributed_value'])})
    rank.sort(key=lambda x:(-x['attributed_value'],x['code']))
    # Current-stage database reports use one category per creation-month booking.
    # Historical fact fixtures retain their explicit dated-stage contract.
    documents={key:{'amount':Decimal(0),'count':0} for key in ('quotation','proforma_invoice')}
    for b in (cohort if current_stage_basis else bk.values()):
        if current_stage_basis:
            key={'QUOTATION':'quotation','PROFORMA INVOICE':'proforma_invoice'}.get(b['current_document_title'])
            if key:
                documents[key]['amount']+=performance_value(b)
                documents[key]['count']+=1
            continue
        if not b.get('include_in_booking_performance',True):continue
        selected={}
        for ev in b.get('document_events',[]):
            key={'QUOTATION':'quotation','PROFORMA INVOICE':'proforma_invoice'}.get(ev['title'])
            if key and mo(ev['date'])==period:selected[key]=ev['date']
        for key,day in selected.items():
            value=dec(b['booked_value'])
            for event in sorted(b.get('events',[]),key=lambda e:e['date']):
                if event['type']=='value_adjustment' and event['date']<=day:value=dec(event['new_value'])
            documents[key]['amount']+=value
            documents[key]['count']+=1
    salesgroup={k:amounts_by_group(customer_events,bk,k,'amount') for k in ('source','agent','team')}
    return {'schema_version':'7.0','report_month':period,'report_status':'ready_with_warnings' if issues else 'ready',
      'metadata':{'generated_at':generated_at,'booking_input_range':data.get('metadata',{}).get('booking_input_range'),
         'payment_input_range':data.get('metadata',{}).get('payment_input_range'),
         'profitability_basis':data.get('metadata',{}).get('profitability_basis','explicit_financial_finalization'),
         'booking_performance_basis':data.get('metadata',{}).get('booking_performance_basis','historical_events'),
         'basis':'Deterministic normalized booking + full historical approved payment ledger'},
      'sales':{'gross_receipts':cash(gross),'customer_refunds':cash(refunds),'net_receipts':cash(gross-refunds),
         'supplier_payments':cash(txsum('supplier_out')),'supplier_refunds':cash(txsum('supplier_refund')),
         'other_in':cash(txsum('other_in')),'other_out':cash(txsum('other_out')),'fees':cash(txsum('fees')),'outstanding_end':cash(outstanding) if history_complete else None,'customer_credits_end':cash(credits) if history_complete else None,
         'by_source':salesgroup['source'],'by_agent':salesgroup['agent'],'by_team':salesgroup['team'],
         'destination_cash_flow':flowrows},
      'bookings':{'quotation_amount':cash(documents['quotation']['amount']),'quotation_count':documents['quotation']['count'],
          'proforma_invoice_amount':cash(documents['proforma_invoice']['amount']),'proforma_invoice_count':documents['proforma_invoice']['count'],
          'new_count':len(newbook),'new_value':cash(new_value),
          'avg':cash(new_value/Decimal(len(newbook))) if newbook else None,
          'median':cash(Decimal(str(median([performance_value(b) for b in newbook])))) if newbook else None,
          'cancellations_in_period':cancel_count,'cancelled_value':cash(cancelled_value),
          'adjustments':cash(sumd(e['amount'] for e in adjustments)),
          'by_source':bbook['source'],'by_agent':bbook['agent'],'by_team':bbook['team'],
          'by_destination':bbook['destination'],'by_region':bbook['region'],
          'by_product_type':bbook['product_type'],'by_status':bbook['status'],
          'product_rankings':rank,'multi_product_bookings':multi},
      'profitability':{'available':profit_history_complete,'finalized_count':len(finalized),'finalized_value':cash(total_final),'total_cost':cash(total_cost),
          'profit':cash(total_final-total_cost) if profit_history_complete else None,'margin_pct':pct(total_final-total_cost,total_final) if profit_history_complete else None,
          'avg_profit_per_booking':cash((total_final-total_cost)/Decimal(len(finalized))) if finalized else None,
          'pending_completion_count':pending,'pending_cost_finalization_count':pending_costs,
          'excluded_cancelled_count':len(cancelled_ids),'by_destination':pgroup,
          'basis':('Completed booking status is financial finalization; full-lifecycle approved payments through generation date; attributed to trip end month' if completed_status_basis else 'Trip completion date after completed + financially finalized + costs finalized; full-lifecycle approved payments, not payment-month cash margin')},
      'quality':{'issues':issues,'status':'warning' if issues else 'passed'}}

if __name__=='__main__':
    ap=argparse.ArgumentParser();ap.add_argument('--facts',required=True);ap.add_argument('--month',required=True);ap.add_argument('--out',required=True);ap.add_argument('--generated-at',default='2026-12-04T12:00:00+08:00')
    args=ap.parse_args();report=period_report(json.loads(Path(args.facts).read_text()),args.month,args.generated_at)
    Path(args.out).write_text(json.dumps(report,indent=2),encoding='utf-8')
    print('Generated',args.month,'with',report['report_status'])
