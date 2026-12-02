#!/usr/bin/env python3
"""Render a selected-section HGGG dashboard PDF from saved comparison JSON.
No AI, no source Excel parsing. Use reportlab. No Summary/Focus narratives.
"""
from __future__ import annotations
import argparse, json, math
from pathlib import Path
from xml.sax.saxutils import escape
try:
    from reportlab.lib import colors
    from reportlab.lib.pagesizes import A4, landscape
    from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
    from reportlab.lib.enums import TA_LEFT
    from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, PageBreak, KeepTogether
    from reportlab.graphics.shapes import Drawing, Rect, String, Line
except ModuleNotFoundError:
    if __name__ == '__main__':
        raise SystemExit(3)
    raise

NAVY=colors.HexColor('#17283C'); BLUE=colors.HexColor('#2877CB'); ORANGE=colors.HexColor('#E9753F'); GREY=colors.HexColor('#526070'); LIGHT=colors.HexColor('#EDF2F8')
SECTIONS={
 'kpi_overview':'KPI overview', 'monthly_trend':'Month by month',
 'sales_by_source':'Sales by source','sales_by_agent':'Sales by agent',
 'sales_by_team':'Sales by team','top_destinations':'Top destinations',
 'product_type':'Product type and region','booking_status':'Booking status',
 'cash_collections':'Cash collections','product_rankings':'Top product rankings',
 'destination_cash_margin':'Destination cash margin',
 'company_target':'Company target','team_target':'Team targets','agent_target':'Sales agent targets',
 'data_quality':'Data quality'
}

def n(x):
    try:
        v=float(x)
        return v if math.isfinite(v) else None
    except (ValueError,TypeError):return None

def rm(x):
    v=n(x)
    return 'N/A' if v is None else f"{'-' if v<0 else ''}RM {abs(v):,.2f}"

def count(x):
    v=n(x)
    return 'N/A' if v is None else f'{v:,.0f}'

def pct(x):
    v=n(x)
    return 'N/A' if v is None else f'{v:.1f}%'

def P(t,style):return Paragraph(escape(str(t or '')),style)

def report_title_section(flow, title,style):
    flow.append(Spacer(1,14));flow.append(P(title,style['section']))

def t(rows,widths=None):
    processed=[[str(c if c is not None else 'N/A') for c in row] for row in rows]
    table=Table(processed,colWidths=widths,repeatRows=1,hAlign='LEFT')
    table.setStyle(TableStyle([
        ('BACKGROUND',(0,0),(-1,0),NAVY),('TEXTCOLOR',(0,0),(-1,0),colors.white),
        ('FONTNAME',(0,0),(-1,0),'Helvetica-Bold'),('FONTNAME',(0,1),(-1,-1),'Helvetica'),
        ('FONTSIZE',(0,0),(-1,-1),8),('VALIGN',(0,0),(-1,-1),'MIDDLE'),
        ('GRID',(0,0),(-1,-1),.28,colors.HexColor('#E0E6ED')),
        ('ROWBACKGROUNDS',(0,1),(-1,-1),[colors.white,colors.HexColor('#F8FAFC')]),
        ('BOTTOMPADDING',(0,0),(-1,-1),6),('TOPPADDING',(0,0),(-1,-1),6),
        ('LEFTPADDING',(0,0),(-1,-1),7),('RIGHTPADDING',(0,0),(-1,-1),7),
    ]))
    return table

def bars(rows,label_field,value_field,format_func=rm,max_rows=10):
    data=rows[:max_rows];height=max(45,28*len(data)+7);width=735
    drawing=Drawing(width,height)
    if not data:
        drawing.add(String(10,20,'No available data',fontSize=10,fillColor=GREY))
        return drawing
    maxv=max(1,max(abs(n(r.get(value_field)) or 0) for r in data))
    for i,r in enumerate(data):
        yy=height-25-i*28
        label=str(r.get(label_field) or 'Unknown')
        if len(label)>28:label=label[:27]+'...'
        drawing.add(String(5,yy,label,fontSize=9,fillColor=NAVY))
        val=n(r.get(value_field)) or 0
        bw=370*abs(val)/maxv
        drawing.add(Rect(250,yy-3,bw,13,rx=2,ry=2,fillColor=BLUE if val>=0 else ORANGE,strokeColor=None))
        drawing.add(String(min(625,260+bw),yy,format_func(val),fontSize=9,fillColor=GREY))
    return drawing

def grouped(flow,title,rows,baseline,style,fmtval=rm,amount='sales',sort_field=None):
    report_title_section(flow,title,style)
    rows=sorted(rows or [],key=lambda r:-(n(r.get(sort_field or amount)) or 0))
    flow.append(bars(rows,'name',amount,fmtval))
    bm={r.get('name'):r for r in (baseline or [])}
    hdr=['Name','Bookings','Selected']+(['Compared','Difference','Change'] if baseline is not None else [])
    table=[hdr]
    for row in rows:
        old=bm.get(row.get('name'),{}).get(amount,0)
        val=row.get(amount)
        cells=[str(row.get('name','Unknown')),count(row.get('bookings')),fmtval(val)]
        if baseline is not None:
            change=(n(val) or 0)-(n(old) or 0)
            denom=n(old) or 0
            cells += [fmtval(old),fmtval(change),pct(100*change/denom) if denom else 'N/A']
        table.append(cells)
    if len(table)>1:flow.append(t(table))

def target_table(flow,title,rows,style):
    report_title_section(flow,title,style)
    if not rows:
        flow.append(P('No target data connected.',style['note']));return
    flow.append(t([['Name','Actual','Target','Achieved %','Variance']]+[
        [r.get('name','Selected'),rm(r.get('actual')),rm(r.get('target')),
         pct(100*n(r['actual'])/n(r['target'])) if n(r.get('actual')) is not None and (n(r.get('target')) or 0)>0 else 'N/A',
         rm((n(r['actual'])-n(r['target']))) if n(r.get('actual')) is not None and n(r.get('target')) is not None else 'N/A']
        for r in rows]))
    flow.append(Spacer(1,5))
    for r in rows[:14]:
        val=n(r.get('actual')) or 0;tar=n(r.get('target'))
        dd=Drawing(730,25)
        dd.add(String(5,12,str(r.get('name',''))[:30],fontSize=9,fillColor=NAVY))
        dd.add(Rect(165,5,390,17,rx=3,ry=3,fillColor=LIGHT,strokeColor=None))
        if tar and tar>0:dd.add(Rect(165,5,min(390,390*max(0,val/tar)),17,rx=3,ry=3,fillColor=colors.HexColor('#80BF9F') if val>=tar else colors.HexColor('#8BBBE8'),strokeColor=None))
        dd.add(String(170,10,(pct(100*val/tar) if tar and tar>0 else 'N/A')+'  '+rm(val)+' / '+rm(tar),fontSize=9,fillColor=NAVY))
        flow.append(dd)

def render_pdf(data,out,sections=None):
    current=data.get('report') or data;prior=data.get('comparison')
    p=current.get('period') or {};f=current.get('finance') or {};profit=current.get('profitability') or {};products=current.get('products') or {};meta=current.get('metadata') or {};targets=current.get('targets') or {}
    pp=(prior or {}).get('period') or {};pf=(prior or {}).get('finance') or {}
    selected=sections or list(SECTIONS)
    for sid in selected:
        if sid not in SECTIONS:raise ValueError('Unsupported PDF section: '+str(sid))
    styles=getSampleStyleSheet()
    styles.add(ParagraphStyle(name='main',parent=styles['Title'],fontName='Helvetica-Bold',fontSize=17,textColor=NAVY,spaceAfter=7))
    styles.add(ParagraphStyle(name='section',parent=styles['Heading2'],fontSize=12,textColor=NAVY,spaceAfter=7))
    styles.add(ParagraphStyle(name='note',parent=styles['Normal'],fontSize=8.5,textColor=GREY,leading=12))
    flow=[P('HolidayGoGoGo Sales Dashboard',styles['main'])]
    sel=current.get('selection') or {};cmp=(prior or {}).get('selection') or {}
    flow.append(P('Selected: '+str(sel.get('start') or current.get('report_month'))+' to '+str(sel.get('end') or current.get('report_month')) + ('  |  Compared: '+str(cmp.get('start'))+' to '+str(cmp.get('end')) if prior else ''),styles['note']))
    flow.append(P('Report generated: '+str(meta.get('generated_at') or 'N/A'),styles['note']))
    ranges=meta.get('input_date_ranges') or {}
    for key in ('booking','payment'):
        d=(ranges.get(key) or {}).get('all') or {}
        flow.append(P(key.title()+' input date range: '+str(d.get('min') or 'N/A')+' to '+str(d.get('max') or 'N/A'),styles['note']))
    flow.append(P('Operational confirmed booked sales and payment-month cash margins; not statutory accounting revenue or final booking profit.',styles['note']))
    for sid in selected:
        if sid=='kpi_overview':
            report_title_section(flow,'Overview',styles)
            fields=[('Confirmed bookings','bookings',count,p,pp),('Net booked sales','sales',rm,p,pp),('Avg booking value','avg',rm,p,pp),('Net cash collected','net_customer_collections',rm,f,pf),('Customer refunds','customer_cash_refunded',rm,f,pf)]
            rows=[['Metric','Selected']+(['Compared','Difference'] if prior else [])]
            for label,key,fmtfunc,cur,prev in fields:
                row=[label,fmtfunc(cur.get(key))]
                if prior:row.extend([fmtfunc(prev.get(key)),fmtfunc((n(cur.get(key)) or 0)-(n(prev.get(key)) or 0))])
                rows.append(row)
            flow.append(t(rows))
        elif sid=='monthly_trend':
            report_title_section(flow,'Month by month',styles)
            mm={r['month']:r for r in current.get('monthly') or []}
            for r in (prior or {}).get('monthly') or []:mm.setdefault(r['month'],r)
            flow.append(bars([{'name':m,'sales':v.get('sales')} for m,v in sorted(mm.items())],'name','sales',rm,20))
            flow.append(t([['Month','Booked sales','Bookings']]+[[k,rm(v.get('sales')),count(v.get('bookings'))] for k,v in sorted(mm.items())]))
        elif sid.startswith('sales_by_') or sid in ('top_destinations','product_type','booking_status'):
            keys={'sales_by_source':'source','sales_by_agent':'agent','sales_by_team':'team','top_destinations':'dest','product_type':'product','booking_status':'status'}
            key=keys[sid];grouped(flow,SECTIONS[sid],p.get(key),pp.get(key) if prior else None,styles)
            if sid=='product_type':grouped(flow,'Sales by region',p.get('region'),pp.get('region') if prior else None,styles)
        elif sid=='cash_collections':
            report_title_section(flow,'Cash collections',styles)
            names=['gross_confirmed_sales','cancellation_reversals','net_booked_sales','customer_cash_in','customer_cash_refunded','net_customer_collections','supplier_payments_out','outstanding_end']
            flow.append(t([['Metric','Selected']+(['Compared'] if prior else [])]+[[key.replace('_',' ').title(),rm(f.get(key))]+([rm(pf.get(key))] if prior else []) for key in names]))
        elif sid=='product_rankings':
            report_title_section(flow,'Product rankings',styles)
            flow.append(P('Product amounts represent sales attributed to one primary product per booking, not item-level revenue. Occurrences can overlap.',styles['note']))
            ranked=products.get('rankings') or []
            flow.append(bars([{'name':r.get('name') or r.get('code'),'attributed_sales':r.get('attributed_sales')} for r in ranked],'name','attributed_sales',rm))
            previous_by_code={r.get('code'):r for r in ((prior or {}).get('products') or {}).get('rankings') or []}
            header=['Product','Code','Occurrences','Primary bookings','Attributed sales']+(['Compared sales','Difference'] if prior else [])
            details=[]
            for r in ranked:
                row=[r.get('name') or r.get('code'),r.get('code'),count(r.get('bookings')),count(r.get('primary_bookings')),rm(r.get('attributed_sales'))]
                if prior:
                    pv=n(previous_by_code.get(r.get('code'),{}).get('attributed_sales')) or 0
                    row.extend([rm(pv),rm((n(r.get('attributed_sales')) or 0)-pv)])
                details.append(row)
            flow.append(t([header]+details))
        elif sid=='destination_cash_margin':
            report_title_section(flow,'Destination cash profit and margin',styles)
            flow.append(P('Only confirmed/completed, non-cancelled bookings with approved booking-linked payments are included. Included bookings: '+count(profit.get('included_booking_count'))+'.',styles['note']))
            rows=profit.get('destination_margin') or []
            flow.append(bars(rows,'name','margin_pct',pct))
            previous_margins={r.get('name'):r for r in ((prior or {}).get('profitability') or {}).get('destination_margin') or []}
            header=['Destination','Eligible bookings','Net receipts','Supplier net paid','Cash profit','Cash margin']+(['Compared margin','Delta pp'] if prior else [])
            details=[]
            for r in rows:
                row=[r.get('name'),count(r.get('included_bookings')),rm(r.get('net_customer_receipts')),rm(r.get('net_supplier_payments')),rm(r.get('profit')),pct(r.get('margin_pct'))]
                if prior:
                    pv=n(previous_margins.get(r.get('name'),{}).get('margin_pct'));cur=n(r.get('margin_pct'))
                    row.extend([pct(pv),f'{cur-pv:+.1f} pp' if cur is not None and pv is not None else 'N/A'])
                details.append(row)
            flow.append(t([header]+details))
        elif sid=='company_target':
            c=targets.get('company') or {}
            rows=[{'name':'Selected period','actual':c.get('actual',p.get('sales')),'target':c.get('target')}]
            if prior:
                cp=((prior.get('targets') or {}).get('company') or {})
                rows.append({'name':'Compared period','actual':cp.get('actual',pp.get('sales')),'target':cp.get('target')})
            target_table(flow,SECTIONS[sid],rows,styles)
        elif sid=='team_target':
            rows=list(targets.get('teams') or [])
            if prior:rows.extend([{**r,'name':'Compared · '+r.get('name','')} for r in ((prior.get('targets') or {}).get('teams') or [])])
            target_table(flow,SECTIONS[sid],rows,styles)
        elif sid=='agent_target':
            rows=list(targets.get('agents') or [])
            if prior:rows.extend([{**r,'name':'Compared · '+r.get('name','')} for r in ((prior.get('targets') or {}).get('agents') or [])])
            target_table(flow,SECTIONS[sid],rows,styles)
        elif sid=='data_quality':
            report_title_section(flow,'Data quality',styles)
            issues=[r for r in ((current.get('quality') or {}).get('issues') or [])
                    if r.get('code') != 'DATABASE_HISTORY_LIMITED']
            if issues:flow.append(t([['Severity','Code','Issue']]+[[r.get('severity'),r.get('code'),str(r.get('message',''))[:130]] for r in issues]))
            else:flow.append(P('No reported validation issues.',styles['note']))
        flow.append(Spacer(1,8))
    def footer(canvas,document):
        canvas.setFont('Helvetica',8);canvas.setFillColor(GREY)
        canvas.drawString(40,25,'HGGG Internal · Calculated reporting · No AI')
        canvas.drawRightString(800,25,'Page '+str(document.page))
    doc=SimpleDocTemplate(str(out),pagesize=landscape(A4),leftMargin=35,rightMargin=35,topMargin=32,bottomMargin=40)
    doc.build(flow,onFirstPage=footer,onLaterPages=footer)
    return out

if __name__=='__main__':
    ap=argparse.ArgumentParser();ap.add_argument('--input',required=True);ap.add_argument('--output',required=True);ap.add_argument('--sections',default='')
    args=ap.parse_args();raw=json.loads(Path(args.input).read_text())
    render_pdf(raw,args.output,args.sections.split(',') if args.sections else None)
