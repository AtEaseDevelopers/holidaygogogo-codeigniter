#!/usr/bin/env python3
"""Export a saved monthly report.json to a simple, safe .xlsx. No AI.
No third-party dependencies. Input values come exclusively from the saved report.
No spreadsheet formulas are generated (untrusted strings are inline text cells).
"""
from __future__ import annotations
import argparse
import json
from decimal import Decimal
from pathlib import Path
from xml.etree.ElementTree import Element, SubElement, tostring
from zipfile import ZipFile, ZIP_DEFLATED

NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
RID = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships'
CT = 'http://schemas.openxmlformats.org/package/2006/content-types'
PKG = 'http://schemas.openxmlformats.org/package/2006/relationships'

def xcol(n):
    result = ''
    while n:
        n, r = divmod(n-1, 26)
        result = chr(65+r) + result
    return result

def rows_from_records(records, columns):
    return [[label for label, _ in columns]] + [[item.get(field) for _, field in columns] for item in records or []]

def report_sheets(data):
    p, f, q, pr, profit = (data.get(k) or {} for k in ('period','finance','quality','products','profitability'))
    meta = data.get('metadata') or {}
    dr = meta.get('input_date_ranges') or {}
    month = data.get('report_month') or 'Unknown'
    def date_range(src):
        d = (dr.get(src) or {}).get('all') or {}
        return f"{d.get('min') or '-'} to {d.get('max') or '-'}"
    overview = [
        ['Metric', 'Value'], ['Report month',month], ['Generated at (UTC)',meta.get('generated_at')],
        ['Calculation version',meta.get('calculation_version') or meta.get('rules_version')],
        ['Booking data dates',date_range('booking')], ['Payment data dates',date_range('payment')],
        ['Confirmed bookings',p.get('bookings')], ['Net booked sales (MYR)',p.get('sales')],
        ['Average booking value (MYR)',p.get('avg')], ['Median booking value (MYR)',p.get('median')],
        ['Eligible margin bookings',profit.get('included_booking_count')],
        ['Sales attribution','One primary product per booking; product occurrences may overlap'],
        ['Cash margin','Approved payment-month receipts - supplier payments - linked fees for eligible bookings'],
        ['Accounting note','Operational booked sales and cash margin are not statutory revenue/profit']
    ]
    money_keys = list(f)
    finance_rows = [['Metric','Amount / Value']]+[[key,f[key]] for key in money_keys]
    dimcols=[('Name','name'),('Bookings','bookings'),('Sales (MYR)','sales'),('Gross sales (MYR)','gross_sales'),('Reversals (MYR)','reversals')]
    sheets={'Overview':overview,'Finance':finance_rows}
    for dim,title in [('source','Sources'),('agent','Sales Agents'),('team','Teams'),('dest','Destinations'),('product','Product Types'),('region','Regions'),('status','Booking Status')]:
        sheets[title]=rows_from_records(p.get(dim),dimcols)
    for key,title in [('quotation','Quotations'),('proforma_invoice','Proforma Invoices')]:
        stage=(data.get('documents') or {}).get(key) or {}
        sheets[title]=[['Total amount (MYR)',stage.get('amount')]]+rows_from_records(stage.get('records'),[('Booking','booking_number'),('Stage date','date'),('Amount (MYR)','amount')])
    sheets['Products']=rows_from_records(pr.get('rankings'), [('Product code','code'),('Name','name'),('Category','category'),('Occurrences','bookings'),('Primary bookings','primary_bookings'),('Attributed sales MYR','attributed_sales')])
    sheets['Cash Margins']=rows_from_records(profit.get('destination_margin'), [('Destination','name'),('Eligible bookings','included_bookings'),('Net customer receipts','net_customer_receipts'),('Supplier net paid','net_supplier_payments'),('Allocated fees','allocated_fees'),('Cash profit','profit'),('Cash margin %','margin_pct')])
    issues=q.get('issues') or []
    sheets['Data Quality']=rows_from_records(issues,[('Severity','severity'),('Code','code'),('Message','message')])
    return sheets

def xml_bytes(el): return b'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'+tostring(el,encoding='utf-8')

def write_sheet(rows):
    root=Element('worksheet',{'xmlns':NS})
    cols=SubElement(root,'cols')
    width_by_col={}
    for row in rows[:201]:
        for i,val in enumerate(row,1):
            ln=len(str(val)) if val is not None else 0
            width_by_col[i]=min(42,max(12,max(width_by_col.get(i,0),ln+2)))
    for i,w in width_by_col.items():SubElement(cols,'col',{'min':str(i),'max':str(i),'width':str(w),'customWidth':'1'})
    data=SubElement(root,'sheetData')
    for i,row in enumerate(rows,1):
        r=SubElement(data,'row',{'r':str(i)})
        for j,val in enumerate(row,1):
            if val is None:continue
            coord=f'{xcol(j)}{i}'
            attr={'r':coord}
            if i==1:attr['s']='1'
            if isinstance(val,(int,float,Decimal)) and not isinstance(val,bool):
                c=SubElement(r,'c',attr);SubElement(c,'v').text=str(val)
            else:
                attr['t']='inlineStr'
                c=SubElement(r,'c',attr)
                inline=SubElement(c,'is');SubElement(inline,'t').text=str(val)
    return xml_bytes(root)

def export_xlsx(report,output):
    sheets=report_sheets(report)
    types=Element('Types',{'xmlns':CT})
    SubElement(types,'Default',{'Extension':'rels','ContentType':'application/vnd.openxmlformats-package.relationships+xml'})
    SubElement(types,'Default',{'Extension':'xml','ContentType':'application/xml'})
    SubElement(types,'Override',{'PartName':'/xl/workbook.xml','ContentType':'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml'})
    SubElement(types,'Override',{'PartName':'/xl/styles.xml','ContentType':'application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml'})
    rrels=Element('Relationships',{'xmlns':PKG})
    SubElement(rrels,'Relationship',{'Id':'rId1','Type':RID+'/officeDocument','Target':'xl/workbook.xml'})
    wb=Element('workbook',{'xmlns':NS,'xmlns:r':RID});sheetsroot=SubElement(wb,'sheets')
    wbrel=Element('Relationships',{'xmlns':PKG})
    with ZipFile(output,'w',ZIP_DEFLATED) as z:
        for i,(name,rows) in enumerate(sheets.items(),1):
            SubElement(types,'Override',{'PartName':f'/xl/worksheets/sheet{i}.xml','ContentType':'application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml'})
            SubElement(sheetsroot,'sheet',{'name':name[:31],'sheetId':str(i),f'{{{RID}}}id':f'rId{i}'})
            SubElement(wbrel,'Relationship',{'Id':f'rId{i}','Type':RID+'/worksheet','Target':f'worksheets/sheet{i}.xml'})
            z.writestr(f'xl/worksheets/sheet{i}.xml',write_sheet(rows))
        SubElement(wbrel,'Relationship',{'Id':f'rId{len(sheets)+1}','Type':RID+'/styles','Target':'styles.xml'})
        styles=Element('styleSheet',{'xmlns':NS})
        fonts=SubElement(styles,'fonts',{'count':'2'})
        font=SubElement(fonts,'font');SubElement(font,'sz',{'val':'11'});SubElement(font,'name',{'val':'Aptos'})
        hfont=SubElement(fonts,'font');SubElement(hfont,'b');SubElement(hfont,'color',{'rgb':'FFFFFFFF'});SubElement(hfont,'sz',{'val':'11'})
        fills=SubElement(styles,'fills',{'count':'3'})
        a=SubElement(fills,'fill');SubElement(a,'patternFill',{'patternType':'none'})
        a=SubElement(fills,'fill');SubElement(a,'patternFill',{'patternType':'gray125'})
        a=SubElement(fills,'fill');b=SubElement(a,'patternFill',{'patternType':'solid'});SubElement(b,'fgColor',{'rgb':'FF193650'});SubElement(b,'bgColor',{'indexed':'64'})
        borders=SubElement(styles,'borders',{'count':'1'});SubElement(borders,'border')
        cxf=SubElement(styles,'cellStyleXfs',{'count':'1'});SubElement(cxf,'xf',{'numFmtId':'0','fontId':'0','fillId':'0','borderId':'0'})
        xfs=SubElement(styles,'cellXfs',{'count':'2'})
        SubElement(xfs,'xf',{'numFmtId':'0','fontId':'0','fillId':'0','borderId':'0','xfId':'0'})
        SubElement(xfs,'xf',{'numFmtId':'0','fontId':'1','fillId':'2','borderId':'0','xfId':'0','applyFill':'1','applyFont':'1'})
        z.writestr('[Content_Types].xml',xml_bytes(types))
        z.writestr('_rels/.rels',xml_bytes(rrels))
        z.writestr('xl/workbook.xml',xml_bytes(wb))
        z.writestr('xl/_rels/workbook.xml.rels',xml_bytes(wbrel))
        z.writestr('xl/styles.xml',xml_bytes(styles))
    return output

if __name__=='__main__':
    parser=argparse.ArgumentParser(description='Export a saved HGGG month report JSON to XLSX')
    parser.add_argument('--input',required=True);parser.add_argument('--output',required=True)
    args=parser.parse_args()
    export_xlsx(json.loads(Path(args.input).read_text()), args.output)
