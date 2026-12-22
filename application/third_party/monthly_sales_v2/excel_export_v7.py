#!/usr/bin/env python3
"""Export a saved v7 monthly report.json to a simple, safe .xlsx. No AI.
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
from calculate_v7 import dimension, dec, cash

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
    """Export a single persisted schema v7 monthly snapshot, not prior versions."""
    if data.get('schema_version') != '7.0':
        raise ValueError('Expected HGGG v7 monthly result. Regenerate older reports.')
    sales, book, profit = data['sales'],data['bookings'],data['profitability']
    metadata=data.get('metadata') or {}
    overview=[['Metric','Value'],['Report month',data.get('report_month')],
      ['Generated at',metadata.get('generated_at')],
      ['Booking input dates',str(metadata.get('booking_input_range'))],
      ['Payment input dates',str(metadata.get('payment_input_range'))],
      ['Net customer receipts (RM)',sales.get('net_receipts')],
      ['New booked value (RM)',book.get('new_value')],
      ['New bookings',book.get('new_count')],
      ['Quotation amount (RM)',book.get('quotation_amount')],['Quotations',book.get('quotation_count')],
      ['Pro forma invoice amount (RM)',book.get('proforma_invoice_amount')],['Pro forma invoices',book.get('proforma_invoice_count')],
      ['Finalized booking profit (RM)',profit.get('profit')],
      ['Finalized booking value (RM)',profit.get('finalized_value')],
      ['Weighted finalized margin (%)',profit.get('margin_pct')],
      ['Finalized bookings',profit.get('finalized_count')],
      ['Reporting basis','Cash by payment date; bookings by booking date; finalized profit by trip completion date']]
    sheets={'Overview':overview,
      'Sales Cash Flow':[['Metric','RM']]+[[k,v] for k,v in sales.items() if isinstance(v,(int,float))],
      'Booking Summary':[['Metric','Value']]+[[k,v] for k,v in book.items() if isinstance(v,(int,float))],
      'Profitability Summary':[['Metric','Value']]+[[k,v] for k,v in profit.items() if isinstance(v,(int,float))]}
    sheets['Document Amounts']=[['Document stage','Amount (RM)','Count'],['Quotation',book.get('quotation_amount'),book.get('quotation_count')],['Pro Forma Invoice',book.get('proforma_invoice_amount'),book.get('proforma_invoice_count')],['Basis','Current document stage and current value, grouped by booking creation month. Stage changes reclassify the original month.']]
    sheets['Data Quality']=[['Code','Severity','Message']]+[[x.get('code'),x.get('severity'),x.get('message')] for x in data.get('quality',{}).get('issues',[])]
    sheets['Destination Cash Flow']=rows_from_records(sales.get('destination_cash_flow'),[
      ('Destination','name'),('Payment In (RM)','payment_in'),('Payment Out (RM)','payment_out'),('Net cash flow','net_flow')])
    for name,key in [('Sales Sources','by_source'),('Sales Agents','by_agent'),('Sales Teams','by_team')]:
        sheets[name]=rows_from_records(sales.get(key),[('Name','name'),('Net customer receipts','amount'),('Booking observations','bookings')])
    for name,key in [('Booking Sources','by_source'),('Booking Agents','by_agent'),('Booking Teams','by_team'),
                     ('Booking Destinations','by_destination'),('Product Types','by_product_type'),
                     ('Booking Regions','by_region'),('Booking Status','by_status')]:
        records = book.get(key)
        if key == 'by_region':
            # Saved snapshots may still contain the old missing-region label.
            grouped = {}
            for row in records or []:
                label = dimension({'region': row.get('name')}, 'region')
                item = grouped.setdefault(label, {'name': label, 'value': Decimal(0), 'bookings': 0})
                item['value'] += dec(row.get('value'))
                item['bookings'] += row.get('bookings', 0)
            records = sorted(grouped.values(), key=lambda r: (r['name'] == 'Others', -r['value'], r['name']))
            records = [dict(row, value=cash(row['value'])) for row in records]
        sheets[name]=rows_from_records(records,[('Name','name'),('New booked value','value'),('Bookings','bookings')])
    sheets['Product Ranking']=rows_from_records(book.get('product_rankings'),[
      ('Code','code'),('Product','name'),('Occurrences','occurrences'),('Primary bookings','primary_bookings'),('Attributed booked value','attributed_value')])
    sheets['Destination Final Profit']=rows_from_records(profit.get('by_destination'),[
      ('Destination','name'),('Finalized bookings','bookings'),('Finalized value','finalized_value'),
      ('Final costs','total_cost'),('Profit','profit'),('Weighted margin (%)','margin_pct'),('Average profit per booking','avg_profit_per_booking')])
    sheets['Data Quality']=rows_from_records((data.get('quality') or {}).get('issues'),
      [('Severity','severity'),('Code','code'),('Message','message')])
    return sheets

def xml_bytes(el): return b'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'+tostring(el,encoding='utf-8')

def write_sheet(rows):
    root=Element('worksheet',{'xmlns':NS})
    SubElement(root,'sheetViews')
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
        cellstyles=SubElement(styles,'cellStyles',{'count':'1'})
        SubElement(cellstyles,'cellStyle',{'name':'Normal','xfId':'0','builtinId':'0'})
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
