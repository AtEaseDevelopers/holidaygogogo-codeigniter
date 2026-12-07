/** Deterministic monthly JSON aggregation. No AI. */
const DIMENSIONS=['source','agent','team','dest','product','region','status'];
const moneyCents=x=>Math.round(Number(x||0)*100);
const unCents=x=>Math.round(x)/100;
const monthOK=m=>/^\d{4}-(0[1-9]|1[0-2])$/.test(m);
export function monthSequence(start,end){
 if(!monthOK(start)||!monthOK(end)||start>end)throw Error('Invalid report month range');
 const a=[];let y=+start.slice(0,4),m=+start.slice(5);
 while(`${y}-${String(m).padStart(2,'0')}`<=end){a.push(`${y}-${String(m).padStart(2,'0')}`);if(++m===13){m=1;y++}if(a.length>120)throw Error('Maximum range is 120 months')}
 return a;
}
export function shiftMonth(m,delta){const [y,x]=m.split('-').map(Number);const d=new Date(Date.UTC(y,x-1+delta,1));return d.toISOString().slice(0,7)}
const addMoney=(a,key)=>unCents(a.reduce((s,x)=>s+moneyCents(x?.[key]),0));
function mergeGrouped(periods,key){
 const mp=new Map();for(const p of periods)for(const r of p[key]||[]){
 const label=String(r.name??'Unknown');if(!mp.has(label))mp.set(label,{name:label,bookings:0,sales:0,gross_sales:0,reversals:0});
 const row=mp.get(label);row.bookings+=r.bookings||0;row.sales+=moneyCents(r.sales);
 row.gross_sales+=moneyCents(r.gross_sales??r.sales);row.reversals+=moneyCents(r.reversals);
 }
 return [...mp.values()].map(r=>({...r,sales:unCents(r.sales),gross_sales:unCents(r.gross_sales),reversals:unCents(r.reversals)}))
 .sort((a,b)=>b.sales-a.sales||a.name.localeCompare(b.name));
}
function mergeMatrix(periods){const map=new Map();for(const p of periods)for(const r of p.product_region||[]){const key=JSON.stringify([r.product,r.region]);
 if(!map.has(key))map.set(key,{product:r.product,region:r.region,bookings:0,sales:0});const t=map.get(key);t.bookings+=r.bookings||0;t.sales+=moneyCents(r.sales)}
 return [...map.values()].map(r=>({...r,sales:unCents(r.sales)})).sort((a,b)=>b.sales-a.sales);
}
function mergeProducts(reports){const map=new Map();for(const report of reports)for(const r of report.products?.rankings||[]){
 const code=String(r.code);if(!map.has(code))map.set(code,{code,name:r.name||code,category:r.category,bookings:0,primary_bookings:0,attributed_sales:0});
 const t=map.get(code);t.bookings+=r.bookings||0;t.primary_bookings+=r.primary_bookings||0;t.attributed_sales+=moneyCents(r.attributed_sales);
 }return [...map.values()].map(r=>({...r,attributed_sales:unCents(r.attributed_sales)}))
 .sort((a,b)=>b.attributed_sales-a.attributed_sales||a.code.localeCompare(b.code))}
function mergeMargin(reports){
 // Cash movements are additive across payment months. Booking counts across
 // periods are booking-month observations, NOT globally deduplicated bookings.
 const map=new Map();
 const mkeys=['net_customer_receipts','net_supplier_payments','allocated_fees','other_net_cash','profit'];
 let count=0;const excluded={unconfirmed_booking_count:0,cancelled_booking_count:0,unmatched_payment_booking_ids:0};
 for(const report of reports){
   const p=report.profitability||{};
   count+=p.included_booking_count||0;
   for(const k of Object.keys(excluded))excluded[k]+=p.excluded?.[k]||0;
   for(const r of p.destination_margin||[]){
     const name=String(r.name||'Unknown');
     if(!map.has(name))map.set(name,{name,bookings:0,net_customer_receipts:0,net_supplier_payments:0,allocated_fees:0,other_net_cash:0,profit:0});
     const t=map.get(name);t.bookings+=r.included_bookings??r.bookings??0;
     for(const k of mkeys)t[k]+=moneyCents(r[k]??(k==='net_customer_receipts'?r.sales:0));
   }
 }
 const rows=[...map.values()].map(t=>{
   const d=Object.fromEntries(mkeys.map(k=>[k,unCents(t[k])]));
   const margin=d.net_customer_receipts>0?Math.round(d.profit/d.net_customer_receipts*10000)/100:null;
   return {name:t.name,bookings:t.bookings,included_bookings:t.bookings,sales:d.net_customer_receipts,...d,
     margin_pct:margin,margin_status:margin===null?'undefined_no_positive_receipts':'cash_flow',
     profit_coverage:{included_bookings:t.bookings,total_bookings:t.bookings}};
 }).sort((a,b)=>b.net_customer_receipts-a.net_customer_receipts||a.name.localeCompare(b.name));
 const totals=Object.fromEntries(mkeys.map(k=>[k,unCents([...map.values()].reduce((sum,t)=>sum+t[k],0))]));
 totals.cash_profit=totals.profit;
 totals.margin_pct=totals.net_customer_receipts>0?Math.round(totals.profit/totals.net_customer_receipts*10000)/100:null;
 return {destination_margin:rows,included_booking_count:count,excluded,totals,
   booking_count_scope:reports.length===1?'distinct_bookings_in_report_month':'booking_month_observations_not_deduplicated',
   basis:'All approved booking-linked payment types, signed by payment in/out, during selected payment months',
   eligibility:'Only confirmed or completed bookings; cancelled and unconfirmed excluded',
   limitations:'Cash-flow margin, not final gross profit. Supplier and customer payments can be in different months; counts across months can repeat the same booking.'};
}
function mergeDate(reports,src,part,key){const arr=reports.map(r=>r.metadata?.input_date_ranges?.[src]?.[part]?.[key]).filter(Boolean);return arr.length?(key==='min'?arr.sort()[0]:arr.sort().at(-1)):null}
function mergeTargets(months,targetsByMonth){const result={source:'existing_db',is_mock:false,company:{target:null,actual:null},teams:[],agents:[]};
 const take=(key)=>{let invalid=false,total=0;for(const m of months){let val=targetsByMonth[m]?.[key];if(typeof val!=='number'){invalid=true;continue}total+=moneyCents(val)}return invalid?null:unCents(total)};
 result.company.target=take('company');
 for(const [outKey,inKey] of [['agents','agents'],['teams','teams']]){
  const names=new Set();for(const m of months)Object.keys(targetsByMonth[m]?.[inKey]||{}).forEach(x=>names.add(x));
  result[outKey]=[...names].sort().map(name=>{
   let valid=true,total=0;for(const m of months){const v=targetsByMonth[m]?.[inKey]?.[name];if(typeof v!=='number'){valid=false;continue}total+=moneyCents(v)}
   return {name,target:valid?unCents(total):null};
  });
 }
 result.is_mock=months.some(m=>targetsByMonth[m]?.is_mock);
 result.source=result.is_mock?'mock_for_preview':'existing_db';return result;
}
function enrichTargets(period,targets){
 targets.company.actual=period.sales;
 for(const [key,dimension] of [['agents','agent'],['teams','team']]){
  const byName=new Map(period[dimension].map(r=>[r.name,r]));
  const allNames=new Set([...targets[key].map(r=>r.name),...byName.keys()]);
  targets[key]=[...allNames].map(name=>{
   const actual=byName.get(name)?.sales??0;
   const target=targets[key].find(x=>x.name===name)?.target??null;
   return {name,actual,target,variance:target===null?null:unCents(moneyCents(actual)-moneyCents(target)),
           attainment_pct:target>0?Math.round(actual/target*10000)/100:null};
  }).sort((a,b)=>b.actual-a.actual);
 }
 if(targets.company.target!==null){targets.company.variance=unCents(moneyCents(period.sales)-moneyCents(targets.company.target));
  targets.company.attainment_pct=targets.company.target>0?Math.round(period.sales/targets.company.target*10000)/100:null;}
 else {targets.company.variance=null;targets.company.attainment_pct=null;}
 return targets;
}
export function compilePeriod(rows,start,end,targetsByMonth={}){
 const months=monthSequence(start,end);
 const byMonth=new Map();for(const row of rows){const m=row.report_month; if(!months.includes(m))continue;
  if(byMonth.has(m))throw Error(`Duplicate published report month ${m}`);
  if(row.needs_rebuild)throw Error(`Published ${m} is stale after an earlier regeneration`);
  if(!['ready','ready_with_warnings'].includes(row.report_json?.report_status))throw Error(`Unusable report ${m}`);
  byMonth.set(m,row.report_json);
 }
 const missing=months.filter(m=>!byMonth.has(m));if(missing.length){const e=new Error('Missing published months: '+missing.join(', '));e.missing_months=missing;throw e}
 const reports=months.map(m=>byMonth.get(m)),periods=reports.map(r=>r.period),first=reports[0],last=reports.at(-1);
 const bookings=periods.reduce((s,p)=>s+(p.bookings||0),0);
 const financeKeys=['gross_confirmed_sales','cancellation_reversals','price_adjustments_net','net_booked_sales','customer_cash_in','customer_cash_refunded','net_customer_collections','supplier_payments_out','supplier_refunds_in','bank_and_card_fees','other_cash_in','other_cash_out','total_payment_in','total_payment_out','net_cash_flow'];
 const finance=Object.fromEntries(financeKeys.map(k=>[k,addMoney(reports.map(r=>r.finance),k)]));
 finance.outstanding_end=last.finance?.outstanding_end??null;
 finance.outstanding_coverage=last.finance?.outstanding_coverage||'partial';
 finance.outstanding_estimated_booking_count=last.finance?.outstanding_estimated_booking_count||0;
 const period={bookings,sales:addMoney(periods,'sales'),avg:bookings?Math.round(finance.gross_confirmed_sales/bookings*100)/100:null,
   median:months.length===1?first.period.median:null,
   top1_value:months.length===1?first.period.top1_value:null,
   top1_share:months.length===1?first.period.top1_share:null,
   top3_share:months.length===1?first.period.top3_share:null,
   in_process_value:months.length===1?first.period.in_process_value:null,
   ...Object.fromEntries(DIMENSIONS.map(k=>[k,mergeGrouped(periods,k)])),product_region:mergeMatrix(periods)};
 const rankings=mergeProducts(reports);
 const profitability=mergeMargin(reports);
 const products={rankings,multi_product_bookings:reports.reduce((s,r)=>s+(r.products?.multi_product_bookings||0),0),
 revenue_allocation:'primary_product_only',ranking_sales_basis:'Entire booking attributed to one primary product',
 ranking_bookings_basis:'All product occurrences per confirmed booking; product totals may exceed bookings'};
 const metadata={range_start:start,range_end:end,report_count:months.length,
 generated_at:reports.map(r=>r.metadata?.generated_at).filter(Boolean).sort().at(-1)||null,
 input_date_ranges:{booking:{all:{min:mergeDate(reports,'booking','all','min'),max:mergeDate(reports,'booking','all','max')}},
 payment:{all:{min:mergeDate(reports,'payment','all','min'),max:mergeDate(reports,'payment','all','max')}}},
 report_note:'Operational confirmed booked sales, not accounting revenue. Historical medians and concentration omitted for multi-month periods.'};
 const quality={
   issues:reports.flatMap((report,index)=>(report.quality?.issues||[]).filter(issue=>issue.code!=='RECEIPT_DAY_BOOKING_VALUE').map(issue=>({
     code:issue.code,severity:issue.severity,message:issue.message,report_month:months[index],
     booking_number:issue.booking_number,event_date:issue.event_date,count:issue.count,
     affected_booking_numbers:issue.affected_booking_numbers,affected_payment_ids:issue.affected_payment_ids
   }))),
 };
 quality.status=quality.issues.length?'warning':'passed';
 const documents=Object.fromEntries(['quotation','proforma_invoice'].map(key=>{
   const items=reports.map(r=>r.documents?.[key]);
   return [key,{amount:items.every(Boolean)?addMoney(items,'amount'):null,
     bookings:items.reduce((sum,item)=>sum+(item?.bookings||0),0),
     records:items.flatMap(item=>item?.records||[])}];
 }));
 const targets=enrichTargets(period,mergeTargets(months,targetsByMonth));
 return {selection:{start,end,months},period,finance,products,profitability,metadata,quality,targets,documents,
   monthly:months.map(m=>({month:m,bookings:byMonth.get(m).period.bookings,sales:byMonth.get(m).period.sales})),
   report_status:quality.status==='warning'?'ready_with_warnings':'ready'};
}
export function compileComparison(rows,{start,end,compare_mode='none',compare_start=null,compare_end=null},targetsByMonth={}){
 const report=compilePeriod(rows,start,end,targetsByMonth);let comparison=null;
 if(compare_mode!=='none'){
  const count=monthSequence(start,end).length;
  if(compare_mode==='previous'){compare_end=shiftMonth(start,-1);compare_start=shiftMonth(start,-count)}
  else if(compare_mode!=='custom')throw Error('Unknown comparison mode');
  if(monthSequence(compare_start,compare_end).length!==count)throw Error('Comparison must contain the same number of months');
  comparison=compilePeriod(rows,compare_start,compare_end,targetsByMonth);
 }
 return {report,comparison,display:{comparison_enabled:!!comparison,comparison_label:comparison?`${comparison.selection.start} to ${comparison.selection.end}`:null}};
}
