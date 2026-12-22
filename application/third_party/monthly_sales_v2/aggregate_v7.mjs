/** HGGG v7 comparison engine, no AI; Node 20+, no external modules.
 * Input: published monthly snapshots, one per month, and targets by month.
 * This module never averages margins or carries PDF-specific narrative fields.
 */
const isMonth=m=>/^\d{4}-(0[1-9]|1[0-2])$/.test(m);
const cents=n=>Math.round(Number(n||0)*100);
const rm=s=>Math.round(s)/100;
const moneySum=(items,key)=>rm(items.reduce((s,x)=>s+cents(x?.[key]),0));
const pct=(a,b)=>b>0?Math.round(a/b*10000)/100:null;
export function monthSequence(start,end){
 if(!isMonth(start)||!isMonth(end)||start>end)throw Error('Invalid month range');
 const out=[];let [y,m]=start.split('-').map(Number);
 while(true){let v=`${y}-${String(m).padStart(2,'0')}`;if(v>end)break;out.push(v);if(out.length>240)throw Error('Range exceeds 240 months');m++;if(m>12){m=1;y++}}
 return out;
}
function shiftMonth(month,delta){const [y,m]=month.split('-').map(Number);return new Date(Date.UTC(y,m-1+delta,1)).toISOString().slice(0,7)}
function groupMerge(reports,path,key,region=false){
 const map=new Map();for(const r of reports){for(const item of path(r)||[]){let name=item.name||item.code||'Unknown';
   if(region&&['','unknown','unknown / unmatched','others'].includes(String(name).trim().toLowerCase()))name='Others';
   if(!map.has(name))map.set(name,{name});const out=map.get(name);
   for(const k of key)out[k]=rm(cents(out[k])+cents(item[k]));
 }}
 return [...map.values()].sort((a,b)=>(region?(a.name==='Others')-(b.name==='Others'):0)||(b[key[0]]||0)-(a[key[0]]||0)||a.name.localeCompare(b.name));
}
function mergeProducts(reports){const bycode=new Map();for(const r of reports){for(const p of r.bookings.product_rankings||[]){
 let cur=bycode.get(p.code);if(!cur){cur={code:p.code,name:p.name||p.code,occurrences:0,primary_bookings:0,attributed_value:0};bycode.set(p.code,cur)}
 cur.occurrences+=p.occurrences||0;cur.primary_bookings+=p.primary_bookings||0;cur.attributed_value=rm(cents(cur.attributed_value)+cents(p.attributed_value));
 }}return [...bycode.values()].sort((a,b)=>b.attributed_value-a.attributed_value||a.name.localeCompare(b.name))}
function profitMerge(reports){const fields=['finalized_value','total_cost','profit'];let by=groupMerge(reports,r=>r.profitability.by_destination,fields);
 // Recompute count separately to avoid double counting value columns; each finalized booking is assigned to ONE trip end month.
 by=by.map(x=>{let n=0;for(const r of reports){n+=(r.profitability.by_destination||[]).find(y=>y.name===x.name)?.bookings||0}
 return {...x,bookings:n,margin_pct:pct(x.profit,x.finalized_value),avg_profit_per_booking:n?rm(cents(x.profit)/n):null}});
 return by.sort((a,b)=>b.profit-a.profit||a.name.localeCompare(b.name));
}
function mergeCashFlow(reports){const rows=groupMerge(reports,r=>r.sales.destination_cash_flow,['payment_in','payment_out']);
 return rows.map(x=>({...x,net_flow:rm(cents(x.payment_in)-cents(x.payment_out))}));}
function mergeTargets(months,reports,targetsByMonth){
 const agg={company:{name:'Company',actual:reports.reduce((sum,r)=>sum+cents(r.bookings.new_value),0)/100,target:null},teams:[],agents:[],source:'existing_db'};
 function targetFor(m,group,name){const v=group==='company'?targetsByMonth[m]?.company:targetsByMonth[m]?.[group]?.[name];return typeof v==='number'&&Number.isFinite(v)?v:null}
 const sumTarget=(group,name)=>{let n=0;for(const m of months){const val=targetFor(m,group,name);if(val===null)return null;n+=cents(val)}return rm(n)};
 agg.company.target=sumTarget('company',null);
 for(const [targetGroup,breakdown] of [['teams','by_team'],['agents','by_agent']]){
  const names=new Set();for(const r of reports)for(const row of r.bookings[breakdown]||[])names.add(row.name);
  for(const m of months)Object.keys(targetsByMonth[m]?.[targetGroup]||{}).forEach(n=>names.add(n));
  const data=groupMerge(reports,r=>r.bookings[breakdown],['value']);const map=new Map(data.map(x=>[x.name,x.value]));
  agg[targetGroup]=[...names].map(name=>({name,actual:map.get(name)||0,target:sumTarget(targetGroup,name)})).sort((a,b)=>b.actual-a.actual);
 }
 return agg;
}
export function compilePeriod(rows,start,end,targetsByMonth={}){
 const months=monthSequence(start,end);const lookup=new Map();for(const row of rows){
  const m=row.report_month||row.month;if(!months.includes(m))continue;
  if(lookup.has(m))throw Error('Duplicate published month '+m);
  if(row.needs_rebuild)throw Error('Stale monthly report '+m+'; regenerate before comparing');
  const r=row.report_json||row;if(r.schema_version!=='7.0')throw Error('Month '+m+' needs regeneration with schema 7.0');
  if(!['ready','ready_with_warnings'].includes(r.report_status))throw Error('Monthly report '+m+' is not publishable');
  lookup.set(m,r);
 }
 const missing=months.filter(m=>!lookup.has(m));if(missing.length){const e=Error('Missing published months: '+missing.join(', '));e.missing_months=missing;throw e}
 const rr=months.map(m=>lookup.get(m)),last=rr.at(-1);
 const sales={gross_receipts:moneySum(rr.map(r=>r.sales),'gross_receipts'),customer_refunds:moneySum(rr.map(r=>r.sales),'customer_refunds'),net_receipts:moneySum(rr.map(r=>r.sales),'net_receipts'),
 other_in:moneySum(rr.map(r=>r.sales),'other_in'),other_out:moneySum(rr.map(r=>r.sales),'other_out'),supplier_payments:moneySum(rr.map(r=>r.sales),'supplier_payments'),supplier_refunds:moneySum(rr.map(r=>r.sales),'supplier_refunds'),fees:moneySum(rr.map(r=>r.sales),'fees'),
 outstanding_end:last.sales.outstanding_end,customer_credits_end:last.sales.customer_credits_end,
 by_source:groupMerge(rr,r=>r.sales.by_source,['amount','bookings']),by_agent:groupMerge(rr,r=>r.sales.by_agent,['amount','bookings']),by_team:groupMerge(rr,r=>r.sales.by_team,['amount','bookings']),destination_cash_flow:mergeCashFlow(rr)};
 const bookings={quotation_amount:moneySum(rr.map(r=>r.bookings),'quotation_amount'),quotation_count:rr.reduce((s,r)=>s+(r.bookings.quotation_count||0),0),proforma_invoice_amount:moneySum(rr.map(r=>r.bookings),'proforma_invoice_amount'),proforma_invoice_count:rr.reduce((s,r)=>s+(r.bookings.proforma_invoice_count||0),0),new_count:rr.reduce((s,r)=>s+r.bookings.new_count,0),new_value:moneySum(rr.map(r=>r.bookings),'new_value'),
 cancellations_in_period:rr.reduce((s,r)=>s+(r.bookings.cancellations_in_period||0),0),cancelled_value:moneySum(rr.map(r=>r.bookings),'cancelled_value'),adjustments:moneySum(rr.map(r=>r.bookings),'adjustments'),
 by_source:groupMerge(rr,r=>r.bookings.by_source,['value','bookings']),by_agent:groupMerge(rr,r=>r.bookings.by_agent,['value','bookings']),
 by_team:groupMerge(rr,r=>r.bookings.by_team,['value','bookings']),by_destination:groupMerge(rr,r=>r.bookings.by_destination,['value','bookings']),
 by_region:groupMerge(rr,r=>r.bookings.by_region,['value','bookings'],true),by_product_type:groupMerge(rr,r=>r.bookings.by_product_type,['value','bookings']),
 by_status:groupMerge(rr,r=>r.bookings.by_status,['value','bookings']),product_rankings:mergeProducts(rr),multi_product_bookings:rr.reduce((s,r)=>s+(r.bookings.multi_product_bookings||0),0)};
 bookings.avg=bookings.new_count?rm(cents(bookings.new_value)/bookings.new_count):null;
 bookings.median=rr.length===1?rr[0].bookings.median:null;
 const profitrows=profitMerge(rr);
 const profitability={available:rr.every(r=>r.profitability.available!==false),finalized_count:rr.reduce((s,r)=>s+r.profitability.finalized_count,0),finalized_value:moneySum(rr.map(r=>r.profitability),'finalized_value'),total_cost:moneySum(rr.map(r=>r.profitability),'total_cost'),profit:moneySum(rr.map(r=>r.profitability),'profit'),
 pending_completion_count:last.profitability.pending_completion_count,pending_cost_finalization_count:last.profitability.pending_cost_finalization_count,
 excluded_cancelled_count:last.profitability.excluded_cancelled_count,by_destination:profitrows};
 profitability.margin_pct=pct(profitability.profit,profitability.finalized_value);
 profitability.avg_profit_per_booking=profitability.finalized_count?rm(cents(profitability.profit)/profitability.finalized_count):null;
 if(!profitability.available){for(const key of ['profit','margin_pct','avg_profit_per_booking'])profitability[key]=null;}
 return {schema_version:'7.0',selection:{start,end,months},sales,bookings,profitability,targets:mergeTargets(months,rr,targetsByMonth),
  metadata:{generated_at:rr.map(r=>r.metadata?.generated_at).filter(Boolean).sort().at(-1)||null,report_months:months,
   booking_input_range:{min:rr.map(r=>r.metadata?.booking_input_range?.min).filter(Boolean).sort()[0]||null,max:rr.map(r=>r.metadata?.booking_input_range?.max).filter(Boolean).sort().at(-1)||null},
   payment_input_range:{min:rr.map(r=>r.metadata?.payment_input_range?.min).filter(Boolean).sort()[0]||null,max:rr.map(r=>r.metadata?.payment_input_range?.max).filter(Boolean).sort().at(-1)||null}},
  monthly:months.map(m=>{const r=lookup.get(m);return {month:m,net_receipts:r.sales.net_receipts,new_value:r.bookings.new_value,new_count:r.bookings.new_count,profit:r.profitability.profit,finalized_value:r.profitability.finalized_value,finalized_count:r.profitability.finalized_count}}),
  quality:{issues:rr.flatMap(r=>r.quality?.issues||[])}};
}
export function compileComparison(rows,{start,end,compare_mode='none',compare_start,compare_end},targets={}){
 const report=compilePeriod(rows,start,end,targets);let comparison=null;
 if(compare_mode==='previous'){
   const n=monthSequence(start,end).length;compare_start=shiftMonth(start,-n);compare_end=shiftMonth(start,-1);
 }else if(compare_mode!=='custom'&&compare_mode!=='none')throw Error('Invalid compare_mode');
 if(compare_mode!=='none')comparison=compilePeriod(rows,compare_start,compare_end,targets);
 return {report,comparison,display:{comparison_enabled:!!comparison}};
}
