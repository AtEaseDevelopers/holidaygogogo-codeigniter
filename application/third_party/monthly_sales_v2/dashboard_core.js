'use strict';
const API=window.HGGG_V2.api;
const CAN_GENERATE=window.HGGG_V2.canGenerate, CAN_EXPORT=window.HGGG_V2.canExport;
const REFRESH={job:null,timer:null,starting:false,refreshingViews:false};
const STATE={calendar:[],main:null,profit:null,rankModes:{},profitMode:'amount',bookingTrendMode:'new_value',profitTrendMode:'profit',exportSelection:{}};
// PDF choices are independent of the active dashboard chart tab.
const PDF_CHARTS={
 booking_monthly_trend:{state:'bookingTrendMode',modes:[['new_value','Booking Value'],['new_count','Booking Count']]},
 bookings_by_destination:{rank:true,modes:[['value','Booking Value'],['bookings','Bookings']]},
 booking_products:{rank:true,modes:[['attributed_value','Attributed Value'],['occurrences','Booking Occurrences']]},
 profit_monthly_trend:{state:'profitTrendMode',modes:[['profit','Profit (RM)'],['finalized_count','Finalized Bookings']]},
 finalized_destination_profit:{state:'profitMode',modes:[['amount','Profit (RM)'],['pct','Margin (%)']]}
};
const $=id=>document.getElementById(id);
const E=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const A=v=>Array.isArray(v)?v:[];
const N=v=>typeof v==='number'&&Number.isFinite(v)?v:null;
const fmt=v=>N(v)===null?'N/A':Number(v).toLocaleString('en-MY',{maximumFractionDigits:0});
const money=v=>N(v)===null?'N/A':(v<0?'−RM ':'RM ')+Math.abs(v).toLocaleString('en-MY',{minimumFractionDigits:2,maximumFractionDigits:2});
const percent=v=>N(v)===null?'N/A':v.toFixed(1)+'%';
const isMonth=v=>/^\d{4}-(0[1-9]|1[0-2])$/.test(v);
const monthName=m=>{if(!isMonth(m))return m||'N/A';const [y,k]=m.split('-').map(Number);return new Date(Date.UTC(y,k-1,1)).toLocaleString('en-GB',{month:'short',year:'numeric',timeZone:'UTC'})};
const nowText=iso=>iso?new Date(iso).toLocaleString('en-MY',{dateStyle:'medium',timeStyle:'short',timeZone:'Asia/Kuala_Lumpur'}):'Not generated';
const dateRange=r=>r?.min&&r?.max?`${r.min} to ${r.max}`:'Not available';
const monthsShift=(m,n)=>{const [y,k]=m.split('-').map(Number);return new Date(Date.UTC(y,k-1+n,1)).toISOString().slice(0,7)};
function notice(s,bad=false){$('status').hidden=!s;$('status').textContent=s||'';$('status').className='notice'+(bad?' error':'')}
async function api(url,options={}){
 const csrf=document.querySelector('meta[name="csrf-token"]')?.content;
 const res=await fetch(url,{credentials:'same-origin',...options,headers:{Accept:'application/json',...(csrf&&options.method==='POST'?{'X-CSRF-Token':csrf}:{}),...options.headers}});
 let x;try{x=await res.json()}catch{throw Error('Invalid API JSON (HTTP '+res.status+')')}
 if(!res.ok){const error=Error(x.error||x.message||'API failed');error.status=res.status;throw error}return x;
}
async function getCalendar(){return (await api(API+'/calendar')).months;}
async function getComparison(params){const query=new URLSearchParams(Object.entries(params).filter(([k,v])=>v));return api(API+'/compare?'+query);}
async function getHistory(month){return api(API+'/history?month='+encodeURIComponent(month));}
async function downloadEndpoint(url,options,filename){const res=await fetch(url,{credentials:'same-origin',...options,headers:{...(options?.method==='POST'?{'X-CSRF-Token':window.HGGG_V2.token}:{}),...options?.headers}});if(!res.ok){let msg='Export failed';try{const v=await res.json();msg=v.error||msg}catch{}throw Error(msg)}const blob=await res.blob(),link=URL.createObjectURL(blob),a=document.createElement('a');a.href=link;a.download=filename;a.click();setTimeout(()=>URL.revokeObjectURL(link),12000)}
function uiTable(rows,cols,limit=0){const items=limit?A(rows).slice(0,limit):A(rows);if(!items.length)return '<p class="tiny">No records available for the selected period.</p>';
 return '<div class="tablebox"><table class="sortable-table"><thead><tr>'+cols.map(c=>`<th>${E(c[0])}</th>`).join('')+'</tr></thead><tbody>'+items.map(row=>'<tr>'+cols.map(c=>`<td>${E(c[1](row))}</td>`).join('')+'</tr>').join('')+'</tbody></table></div>';}
function sectionTitle(num,title,desc,badge=''){return `<div class="section-head"><div><h2><span class="section-number">${num}</span>${E(title)}</h2>${desc?`<p>${E(desc)}</p>`:''}</div>${badge?`<span class="chip">${E(badge)}</span>`:''}</div>`}
function tile(label,value,old,format=money,footer=''){
 const now=format(value),prior=N(old);const delta=prior!==null&&N(value)!==null?value-prior:null;
 let details=footer?E(footer):N(value)===null?'Value unavailable':old===null?'Comparison unavailable':'No comparison selected';if(delta!==null){const pp=format===percent;let p=old!==0?`${(100*delta/old).toFixed(1)}%`:'New baseline';details=pp?`Compared ${E(format(old))}<br><span class="${delta>=0?'up':'down'}">${delta>=0?'+':''}${E(delta.toFixed(1))} pp</span>`:`Compared ${E(format(old))}<br><span class="${delta>=0?'up':'down'}">${delta>0?'+':''}${E(format(delta))} (${E(p)})</span>`}
 return `<div class="tile"><div class="lbl">${E(label)}</div><div class="val">${E(now)}</div><div class="detail">${details}</div></div>`;
}
function kpis(rows){return '<div class="tiles">'+rows.map(r=>tile(...r)).join('')+'</div>'}
function block(title,desc,contents,id){return `<article class="card ${id?'exportable':''}" ${id?`data-export="${E(id)}"`:''}><div class="cardhead"><div><h3>${E(title)}</h3>${desc?`<p class="desc">${E(desc)}</p>`:''}</div></div>${contents}</article>`}
function wrapChartLabel(value,maxWidth=208){
 const measure=document.createElement('canvas').getContext('2d');
 measure.font='10px '+getComputedStyle(document.body).fontFamily;
 const lines=[];let line='';
 for(const word of String(value).trim().split(/\s+/)){
   if(line&&measure.measureText(line+' '+word).width<=maxWidth){line+=' '+word;continue;}
   if(line){lines.push(line);line='';}
   for(const char of Array.from(word)){
     if(line&&measure.measureText(line+char).width>maxWidth){lines.push(line);line='';}
     line+=char;
   }
 }
 if(line)lines.push(line);return lines.length?lines:['Unknown'];
}
function simpleHorizontal(rows,key,kind='money',limit=10){const r=A(rows).slice(0,limit);if(!r.length)return '<p class="tiny">No data for this chart.</p>';
 const W=740,L=230,R=145,plot=W-L-R;
 const layout=r.map(row=>({row,lines:wrapChartLabel(row.name||row.code||'Unknown')}));
 let H=8;for(const item of layout){item.y=H;item.height=Math.max(32,item.lines.length*13+12);H+=item.height;}H+=8;
 const vals=r.map(x=>N(x[key])||0),low=Math.min(0,...vals),high=Math.max(0,...vals),range=high-low||1;
 const zero=L+plot*(-low)/range;
 let svg=`<div class="horizontal-chart-scroll"><svg class="svgchart horizontal-chart" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" role="img" aria-label="Ranking of ${E(key)}">`;
 for(const item of layout){const {row,lines,y,height}=item,v=N(row[key])||0,xx=L+plot*(v-low)/range,w=Math.abs(xx-zero),x=Math.min(xx,zero),name=String(row.name||row.code||'Unknown'),center=y+height/2;
 const label=kind==='count'?fmt(v):kind==='pct'?percent(v):money(v),textY=center-(lines.length-1)*6.5;
 svg+=`<g><title>${E(name)}: ${E(label)}</title><text class="horizontal-chart-label" x="8" y="${textY}" fill="#314155" font-size="10" dominant-baseline="middle">${lines.map((line,i)=>`<tspan x="8" dy="${i?13:0}">${E(line)}${i<lines.length-1?' ':''}</tspan>`).join('')}</text><rect x="${x}" y="${center-7}" width="${Math.max(w,1)}" height="14" rx="3" fill="${v<0?'#c13939':'#2877cb'}"/><text class="horizontal-chart-value" x="${W-R+10}" y="${center}" dominant-baseline="middle" fill="#4b5c70" font-size="10">${E(label)}</text></g>`;
 }return svg+'</svg></div>';
}
function ranked(id,title,desc,rows,modes,cols){const mode=STATE.rankModes[id]||modes[0].key;const selected=modes.find(x=>x.key===mode)||modes[0];const sorted=[...A(rows)].sort((a,b)=>(N(b[mode])||0)-(N(a[mode])||0)||String(a.name).localeCompare(String(b.name)));
 let top=`<div class="cardhead"><div><h3>${E(title)}</h3>${desc?`<p class="desc">${E(desc)}</p>`:''}</div><div class="mode">${modes.map(x=>`<button class="sm ${mode===x.key?'active':''}" data-rank-id="${E(id)}" data-rank-mode="${E(x.key)}">${E(x.label)}</button>`).join('')}</div></div>`;
 return `<article id="${E(id)}" class="card wide exportable" data-export="${E(id)}">${top}<div class="chart-and-table"><div><div class="chart-sub">Top 10</div>${simpleHorizontal(sorted,mode,selected.kind)}</div><div><div class="chart-sub">Full destination/product list</div>${uiTable(sorted.map((v,i)=>({...v,rank:i+1})),cols)}</div></div></article>`;
}
function fieldTable(rows,value='amount',count='bookings',base=null){const older=new Map(A(base).map(x=>[x.name,x]));return uiTable(rows,[['Name',r=>r.name],[value==='value'?'Booked value':'Net receipts',r=>money(r[value])],...(count==='none'?[]:[['New bookings',r=>fmt(r[count])]]),...(base?[['Compared',r=>money(older.get(r.name)?.[value]||0)],['Change',r=>money(r[value]-(older.get(r.name)?.[value]||0))]]:[])]);}
function rankCard(title,desc,current,prior,key='amount',id='rank'){
 const sorted=A(current).slice().sort((a,b)=>(id==='bookings_by_region'?(a.name==='Others')-(b.name==='Others'):0)||b[key]-a[key]);
 return block(title,desc,simpleHorizontal(sorted,key,'money')+fieldTable(sorted,key,key==='amount'?'none':'bookings',prior),id)
}
function groupedCash(rows){
 const all=A(rows);
 const selected=[...all].sort((a,b)=>Math.max(N(b.payment_in)||0,N(b.payment_out)||0)-Math.max(N(a.payment_in)||0,N(a.payment_out)||0)).slice(0,10);
 if(!selected.length)return '<p class="tiny">No payment movements.</p>';
 // Keep pairs close: a narrow gap inside each destination, and a separate
 // smaller group gap. Percentages use ALL destinations in the selected period.
 const totalIn=all.reduce((s,r)=>s+Math.max(0,N(r.payment_in)||0),0);
 const totalOut=all.reduce((s,r)=>s+Math.max(0,N(r.payment_out)||0),0);
 const amountWidth=Math.max(...selected.flatMap(r=>[money(r.payment_in).length,money(r.payment_out).length]))*6;
 const barWidth=Math.max(38,amountWidth),innerGap=8,groupStep=2*barWidth+innerGap+28,L=Math.max(100,amountWidth+16);
 const pairWidth=2*barWidth+innerGap;
 const W=Math.max(360,L+26+(selected.length-1)*groupStep+pairWidth+24);
 const H=400,TOP=74,BASE=282,plot=BASE-TOP;
 const high=Math.max(1,...selected.flatMap(r=>[N(r.payment_in)||0,N(r.payment_out)||0]));
 let out=`<div class="chart-scroll"><svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" role="img" aria-label="Payment In And Payment Out By Destination">`;
 for(let i=0;i<=4;i++){
   const val=high*i/4,y=BASE-plot*i/4;
   out+=`<line x1="${L}" x2="${W-9}" y1="${y}" y2="${y}" stroke="#e9edf2"/><text x="${L-8}" y="${y+4}" text-anchor="end" font-size="10" fill="#718095">${E(money(val))}</text>`;
 }
 selected.forEach((r,i)=>{
   const firstX=L+14+i*groupStep;
   for(const [key,dx,color,total] of [['payment_in',0,'#2877cb',totalIn],['payment_out',barWidth+innerGap,'#e9753f',totalOut]]){
     const val=Math.max(0,N(r[key])||0),bh=val/high*plot,pct=total>0?100*val/total:0;
     const x=firstX+dx,center=x+barWidth/2,barTop=BASE-bh;
     // Full amount and percentage use separate lines, with room for each amount.
     const amountY=barTop-28,shareY=barTop-14;
     out+=`<g class="cash-bar-group" data-direction="${key}" data-destination="${E(r.name)}"><title>${E(r.name)} · ${key==='payment_in'?'Payment In':'Payment Out'}: ${E(money(val))} (${E(percent(pct))} of total)</title>`+
       `<text class="cash-bar-amount" x="${center}" y="${amountY}" font-size="9.5" text-anchor="middle" font-weight="700" fill="#26364a">${E(money(val))}</text>`+
       `<text class="cash-bar-percent" x="${center}" y="${shareY}" font-size="9.5" text-anchor="middle" fill="#657284">${E(percent(pct))}</text>`+
       `<rect x="${x}" y="${barTop}" width="${barWidth}" height="${Math.max(1,bh)}" rx="3" fill="${color}"/></g>`;
   }
   const name=String(r.name),cx=firstX+pairWidth/2;
   out+=`<text x="${cx}" y="${BASE+20}" font-size="10.5" text-anchor="end" transform="rotate(-48 ${cx} ${BASE+20})" fill="#506073">${E(name.length>20?name.slice(0,19)+'…':name)}</text>`;
 });
 return out+'</svg></div>';
}
function pieSlice(cx,cy,r,start,end,color){const rad=a=>a*Math.PI/180,x1=cx+r*Math.cos(rad(start)),y1=cy+r*Math.sin(rad(start)),x2=cx+r*Math.cos(rad(end)),y2=cy+r*Math.sin(rad(end)),large=end-start>180?1:0;return `<path d="M ${cx} ${cy} L ${x1.toFixed(2)} ${y1.toFixed(2)} A ${r} ${r} 0 ${large} 1 ${x2.toFixed(2)} ${y2.toFixed(2)} Z" fill="${color}"></path>`}
function pieChart(parts){const total=Math.max(0,parts.reduce((s,p)=>s+(N(p.value)||0),0));if(!total)return '<div class="tiny">No amounts available.</div>';let angle=-90,svg=`<svg width="150" height="150" viewBox="0 0 150 150" role="img" aria-label="Cash movement pie chart">`;parts.forEach(p=>{const portion=(N(p.value)||0)/total*360;svg+=pieSlice(75,75,54,angle,angle+portion,p.color);angle+=portion});svg+='<circle cx="75" cy="75" r="22" fill="#fff"></circle></svg>';return svg}
function cashMovementBlock(s){const pin=[{name:'Gross Sales',value:s.gross_receipts,color:'#2877cb'},{name:'Supplier Refunds',value:s.supplier_refunds,color:'#8db7e8'},{name:'Other Payment In',value:s.other_in,color:'#7d8d9e'}].filter(x=>N(x.value)!==null&&x.value!==0);const pout=[{name:'Supplier Payments',value:s.supplier_payments,color:'#e9753f'},{name:'Customer Refunds',value:s.customer_refunds,color:'#f4b08c'},{name:'Bank & Linked Fees',value:s.fees,color:'#cf5a1d'},{name:'Other Payment Out',value:s.other_out,color:'#7d8d9e'}];
 const panel=(title,parts)=>{const total=parts.reduce((sum,p)=>sum+(N(p.value)||0),0);return `<div class="card" style="padding:14px"><h3>${title}</h3><div class="cash-movement-detail">${pieChart(parts)}<div><div class="val" style="font-size:25px;font-weight:780;letter-spacing:-.03em;line-height:1.2">${E(money(total))}</div><div class="tiny" style="margin:2px 0 10px">Total ${title}</div>${parts.length?'<div class="tablebox" style="max-height:none;margin-top:0"><table><thead><tr><th>Component</th><th>Amount</th><th>%</th></tr></thead><tbody>'+parts.map(p=>`<tr><td>${E(p.name)}</td><td>${E(money(p.value))}</td><td>${E(percent(total?100*(N(p.value)||0)/total:0))}</td></tr>`).join('')+'</tbody></table></div>':'<p class="tiny">No components available.</p>'}</div></div></div>`};
 return `<article class="card wide exportable" data-export="cash_movement"><h3>Cash Movement</h3><div class="grid2"><div>${panel('Payment In',pin)}</div><div>${panel('Payment Out',pout)}</div></div></article>`}
function profitSvg(rows,mode){const selected=[...A(rows)].sort((a,b)=>(N(b[mode])??-Infinity)-(N(a[mode])??-Infinity)).slice(0,10);
 if(!selected.length)return '<p class="tiny">No financially finalized bookings for the period.</p>';
 const v=selected.map(r=>N(r[mode])).filter(x=>x!==null);if(!v.length)return '<p class="tiny">No valid profit/margin values.</p>';
 const lo=Math.min(0,...v),hi=Math.max(0,...v,1),W=Math.max(740,selected.length*120+85),H=360,L=135,TOP=40,BASE=270,sc=(BASE-TOP)/(hi-lo||1),yy=x=>BASE-(x-lo)*sc,zero=yy(0);
 let s=`<div class="chart-scroll"><svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" role="img" aria-label="Finalized destination profitability">`;
 for(let j=0;j<=4;j++){const x=lo+(hi-lo)*j/4,y=yy(x);s+=`<line x1="${L}" x2="${W-12}" y1="${y}" y2="${y}" stroke="#e8edf3"/><text x="${L-8}" y="${y+4}" text-anchor="end" font-size="10" fill="#728096">${E(mode==='margin_pct'?percent(x):money(x))}</text>`}
 selected.forEach((r,i)=>{const x=L+20+i*120,val=N(r[mode]);if(val!==null){const ry=yy(val),top=Math.min(ry,zero),height=Math.abs(ry-zero),label=mode==='profit'?money(r.profit):percent(r.margin_pct);
 s+=`<g><title>${E(r.name)} — ${E(money(r.profit))}; ${E(percent(r.margin_pct))} margin</title><rect x="${x}" y="${top}" width="47" height="${Math.max(height,1)}" rx="3" fill="${val<0?'#c13939':'#2877cb'}"/><text x="${x+23}" y="${val<0?Math.min(BASE,top+height+15):Math.max(18,top-8)}" font-size="11" text-anchor="middle" fill="#48566a" font-weight="700">${E(label)}</text></g>`}
 const label=String(r.name),cx=x+23;s+=`<text x="${cx}" y="${BASE+19}" text-anchor="end" font-size="11" transform="rotate(-35 ${cx} ${BASE+19})" fill="#506073">${E(label.length>19?label.slice(0,18)+'…':label)}</text>`});return s+'</svg></div>';
}
function profitChart(rows,hasComparison=false){const mode=STATE.profitMode==='pct'?'margin_pct':'profit',sorted=[...A(rows)].sort((a,b)=>(N(b[mode])??-Infinity)-(N(a[mode])??-Infinity));
 const buttons=`<div class="mode"><button class="sm ${mode==='profit'?'active':''}" data-profit-mode="amount">Profit (RM)</button><button class="sm ${mode==='margin_pct'?'active':''}" data-profit-mode="pct">Margin (%)</button></div>`;
 return `<article class="card wide exportable" data-export="finalized_destination_profit"><div class="cardhead"><div><h3>Finalized Destination Profit & Margin</h3></div>${buttons}</div>${profitSvg(sorted,mode)}<div class="chart-sub">Complete Destination Profitability Ranking</div>${uiTable(sorted.map((r,i)=>({...r,rank:i+1})),[['#',r=>r.rank],['Destination',r=>r.name],['Finalized Bookings',r=>fmt(r.bookings)],['Completed Value',r=>money(r.finalized_value)],['Final Costs',r=>money(r.total_cost)],['Profit',r=>money(r.profit)],['Margin',r=>percent(r.margin_pct)],['Avg Profit',r=>money(r.avg_profit_per_booking)],...(hasComparison?[['Compared Profit',r=>money(r.comp_profit)],['Δ Profit',r=>money(r.profit-r.comp_profit)],['Compared Margin',r=>percent(r.comp_margin)]]:[])] )}</article>`;
}
function trendSvg(current,baseline,key,kind){const data=new Map();for(const x of A(current?.monthly))data.set(x.month,{...x,inA:true,inB:false});for(const x of A(baseline?.monthly)){if(data.has(x.month))data.get(x.month).inB=true;else data.set(x.month,{...x,inA:false,inB:true})}
 const vals=[...data.values()].sort((a,b)=>a.month.localeCompare(b.month));if(!vals.length)return '<p class="tiny">No monthly data.</p>';
 const max=Math.max(1,...vals.map(r=>Math.max(0,N(r[key])||0))),min=Math.min(0,...vals.map(r=>N(r[key])||0)),count=vals.length;
 const display=kind==='count'?fmt:money,periodLabel=r=>r.inA&&r.inB?'Selected & compared':r.inA?'Selected period':'Compared period';
 // Reserve room for full labels above the tallest bar and between months.
 const slot=Math.max(120,...vals.map(r=>Math.max(display(r[key]).length,periodLabel(r).length)*6+18));
 const W=Math.max(530,154+count*slot),H=284,L=135,R=19,TOP=48,BASE=239,s=(BASE-TOP)/(max-min||1),yy=n=>BASE-(n-min)*s,zero=yy(0),bw=Math.min(49,(W-L-R)/count*.55);
 let svg=`<div class="chart-scroll"><svg viewBox="0 0 ${W} ${H}" width="${W}" height="${H}" role="img" aria-label="Chronological monthly trend, one bar per month">`;
 for(let j=0;j<=4;j++){const n=min+(max-min)*j/4,y=yy(n);svg+=`<line x1="${L}" y1="${y}" x2="${W-R}" y2="${y}" stroke="#e9edf2"/><text x="${L-7}" y="${y+4}" text-anchor="end" font-size="10" fill="#718095">${E(kind==='count'?fmt(n):money(n))}</text>`}
 vals.forEach((r,i)=>{const x=L+(W-L-R)*(i+.5)/count,y=yy(N(r[key])||0),h=Math.abs(y-zero),color=r.inA&&r.inB?'#6a5db2':r.inA?'#2877cb':'#e9753f',tag=r.month.slice(5)+'/'+r.month.slice(2,4);
 svg+=`<g><title>${E(monthName(r.month))}: ${E(display(r[key]))} (${E(periodLabel(r))})</title><rect x="${x-bw/2}" y="${Math.min(y,zero)}" width="${bw}" height="${Math.max(h,1)}" rx="3" fill="${color}"/><text class="trend-bar-label" x="${x}" y="${Math.min(y,zero)-24}" text-anchor="middle" font-size="10" fill="#657284"><tspan x="${x}">${E(periodLabel(r))}</tspan><tspan x="${x}" dy="14" font-weight="700" fill="#26364a">${E(display(r[key]))}</tspan></text><text x="${x}" y="${H-20}" text-anchor="middle" font-size="10.5" fill="#5d6c7e">${E(tag)}</text></g>`});return svg+'</svg></div>';
}
function trendCard(id,title,description,payload,key,kind='money',modeButtons=''){const selected=payload.report,prev=payload.comparison;const total=kind==='count'?A(selected.monthly).reduce((sum,r)=>sum+(N(r[key])||0),0):A(selected.monthly).reduce((sum,r)=>sum+(N(r[key])||0),0);
 const compared=prev?A(prev.monthly).reduce((sum,r)=>sum+(N(r[key])||0),0):null;
 const display=kind==='count'?fmt:money;
 return `<article class="card wide exportable" data-export="${E(id)}"><div class="cardhead"><div><h3>${E(title)}</h3>${description?`<p class="desc">${E(description)}</p>`:''}</div>${modeButtons}</div><div class="trend"><div>${trendSvg(selected,prev,key,kind)}</div><div class="trend-summary"><div class="trend-stat"><small>Selected period</small><strong>${E(display(total))}</strong></div>${prev?`<div class="trend-stat"><small>Compared period</small><strong>${E(display(compared))}</strong></div><div class="trend-stat"><small>Difference</small><strong>${E(display(total-compared))}</strong></div>`:`<div class="trend-stat"><small>Comparison</small><strong>None</strong></div>`}</div></div></article>`;
}
function progress(name,actual,target){const known=N(target)!==null&&target>0,attain=known?100*actual/target:null;
 return `<div class="goal"><div class="name"><span>${E(name)}</span><span class="tiny">${known?E(money(actual-target))+' vs target':'No target configured'}</span></div><div class="goal-track" role="progressbar" aria-label="${E(name)} target progress" aria-valuemin="0" aria-valuemax="100" ${known?`aria-valuenow="${Math.round(Math.max(0,Math.min(attain,100)))}"`:''}><span class="goal-fill ${attain>=100?'hit':''}" style="width:${known?Math.max(0,Math.min(100,attain)).toFixed(2):0}%"></span><div class="goal-contents"><span>${known?E(percent(attain)):'N/A'}</span><span>${E(money(actual))} / ${E(money(target))}</span></div></div></div>`;
}
function targetCards(targets){return `<div class="card wide exportable" data-export="booking_value_targets_company"><h3>Company Booking Value Target</h3>${progress('Company',targets?.company?.actual??0,targets?.company?.target)}</div><div class="grid2"><div class="card exportable" data-export="booking_value_targets_team"><h3>Team Booking Value Targets</h3>${A(targets?.teams).map(x=>progress(x.name,x.actual,x.target)).join('')||'<p class="tiny">No team targets</p>'}</div><div class="card exportable" data-export="booking_value_targets_agent"><h3>Agent Booking Value Targets</h3>${A(targets?.agents).map(x=>progress(x.name,x.actual,x.target)).join('')||'<p class="tiny">No agent targets</p>'}</div></div>`}
function currentReportingMonth(){const parts=new Intl.DateTimeFormat('en-US',{year:'numeric',month:'2-digit',timeZone:'Asia/Kuala_Lumpur'}).formatToParts(new Date());const p=Object.fromEntries(parts.map(x=>[x.type,x.value]));return p.year+'-'+p.month}
function labelRange(r){return r?.selection?`${monthName(r.selection.start)} to ${monthName(r.selection.end)}${r.selection.end===currentReportingMonth()?' · Month-to-date':''}`:'N/A'}
function renderSales(payload){const r=payload.report,p=payload.comparison,s=r.sales,o=p?.sales||{};
 let html=`<section id="sales-section">${sectionTitle('1','Sales & Cash Flow','Payment amounts are based on approved transactions dated within the selected period, regardless of booking date. Closing outstanding is the balance at period end.',labelRange(r))}`;
 html+=block('Sales Overview','Records received payments only, as confirmed sales for the period selected.',kpis([['Net Sales',s.net_receipts,o.net_receipts],['Gross Sales',s.gross_receipts,o.gross_receipts],['Customer Refunds',s.customer_refunds,o.customer_refunds],['Pending from Confirmed Bookings',s.outstanding_end,o.outstanding_end]]),'cashflow_metrics');
 html+=trendCard('sales_monthly_trend','Month-By-Month Cash Sales','',payload,'net_receipts');
 html+=cashMovementBlock(s);
 const dest=s.destination_cash_flow;
 html+=`<article class="card wide exportable" data-export="destination_cash_flow"><h3>Destination Cash Flow — Payment In Vs Payment Out</h3><div class="legend"><span class="dot"></span>Payment In &nbsp; <span class="dot orange"></span>Payment Out</div>${groupedCash(dest)}<div class="chart-sub">All Destinations · Complete List</div>${uiTable(dest,[['Destination',x=>x.name],['Payment In',x=>money(x.payment_in)],['Payment Out',x=>money(x.payment_out)],['Net',x=>money(x.net_flow)]])}</article></section>`;
 $('salesBody').innerHTML=html;
}
function cancellationReasonsCard(data,prior){
 const title='Top 5 Cancellation Reasons';
 if(!data)return block(title,'','<p class="tiny">Cancellation reason data is unavailable.</p>','booking_cancellation_reasons');
 const rows=A(data.reasons),max=Math.max(1,...rows.map(x=>x.bookings));
 const summary=kpis([['Total Cancellation Rate',data.rate_pct,prior?.rate_pct,percent],['Revenue Lost',data.revenue_lost,prior?.revenue_lost,money]]);
 const bars=rows.map(x=>`<div class="goal"><div class="name"><strong>${E(x.name)}</strong><strong>${N(x.rate_pct)===null?'N/A':E(Math.round(x.rate_pct))+'%'}</strong></div><div class="flex"><div class="goal-track" style="flex:1;height:12px"><span class="goal-fill" style="width:${Math.max(0,Math.min(100,100*x.bookings/max)).toFixed(2)}%"></span></div><span class="tiny">${E(fmt(x.bookings))} bookings</span></div></div>`).join('')||'<p class="tiny">No cancellation reasons recorded for bookings created in this period.</p>';
 const note=`${fmt(data.cancelled_bookings)} of ${fmt(data.total_bookings)} booking confirmations created in the selected period are currently cancelled. Each reason’s percentage uses all ${fmt(data.total_bookings)} booking confirmations as the denominator. Revenue lost is their current booking value (NetTotal). Drafts, quotations, pro forma invoices and deleted bookings are excluded. Based on current cancellation status, rather than the cancellation event date.`;
 return block(title,'By booking creation date · Current cancellation status',summary+bars+`<div class="method">${E(note)}</div>`,'booking_cancellation_reasons');
}
function renderBookings(payload){const r=payload.report,p=payload.comparison,b=r.bookings,o=p?.bookings||{},t=r.targets;
 let html=`<section id="booking-section">${sectionTitle('2','Booking Performance','Bookings are grouped by creation date using their current document stage and value. Later stage changes update the original creation month. Booking value and count exclude cancelled bookings; cancellations are shown separately. Booking value is not cash received.',labelRange(r))}`;
 html+=block('Booking Overview','',kpis([['New Booking Value',b.new_value,o.new_value],['New Bookings',b.new_count,o.new_count,fmt],['Average Booking Value',b.avg,o.avg],['Currently Cancelled Bookings',b.cancellations_in_period,o.cancellations_in_period,fmt]]),'booking_summary');
 html+=cancellationReasonsCard(b.cancellation_reasons,o.cancellation_reasons);
 html+=block('Quotation & Pro Forma Invoice Amounts','Each booking is counted in its current document stage using its creation date and current value. When its stage changes, the value moves between categories in the original creation month.',kpis([['Quotation Amount',b.quotation_amount,o.quotation_amount,money],['Quotations',b.quotation_count,o.quotation_count,fmt],['Pro Forma Invoice Amount',b.proforma_invoice_amount,o.proforma_invoice_amount,money],['Pro Forma Invoices',b.proforma_invoice_count,o.proforma_invoice_count,fmt]]),'booking_document_amounts');
 const k=STATE.bookingTrendMode;
 const mode=`<div class="mode"><button class="sm ${k==='new_value'?'active':''}" data-book-trend="new_value">Booking Value</button><button class="sm ${k==='new_count'?'active':''}" data-book-trend="new_count">Booking Count</button></div>`;
 html+=trendCard('booking_monthly_trend','Month-By-Month Booking Performance','',payload,k,k==='new_count'?'count':'money',mode);
 html+=targetCards(t);
 const modes=[{key:'value',label:'Booking Value',kind:'money'},{key:'bookings',label:'Bookings',kind:'count'}];
 const otherDest=new Map(A(o.by_destination).map(x=>[x.name,x]));
 html+=ranked('bookings_by_destination','Top Booking Destinations','',b.by_destination.map(x=>({...x,old:otherDest.get(x.name)?.value??0})),modes,[['Destination',x=>x.name],['Booking Value',x=>money(x.value)],['Bookings',x=>fmt(x.bookings)],...(p?[['Compared Value',x=>money(x.old)],['Difference',x=>money(x.value-x.old)]]:[])]);
 const prevProducts=new Map(A(o.product_rankings).map(x=>[x.code,x]));const productRows=A(b.product_rankings).map(x=>({...x,name:x.name||x.code,old:prevProducts.get(x.code)?.attributed_value??0}));
 html+=ranked('booking_products','Top Products','',productRows,[{key:'attributed_value',label:'Attributed Value',kind:'money'},{key:'occurrences',label:'Booking Occurrences',kind:'count'}],[['Product',x=>x.name],['Code',x=>x.code],['Occurrences',x=>fmt(x.occurrences)],['Primary Bookings',x=>fmt(x.primary_bookings)],['Attributed Value',x=>money(x.attributed_value)],...(p?[['Compared Value',x=>money(x.old)],['Difference',x=>money(x.attributed_value-x.old)]]:[])]);
 html+='<div class="grid2"><div class="stack">'+rankCard('Bookings By Source','',b.by_source,o.by_source,'value','bookings_by_source')+rankCard('Bookings By Sales Agent','',b.by_agent,o.by_agent,'value','bookings_by_agent')+rankCard('Bookings By Team','',b.by_team,o.by_team,'value','bookings_by_team')+'</div><div class="stack">'+rankCard('Product Type','',b.by_product_type,o.by_product_type,'value','bookings_by_product_type')+rankCard('Booking Region','',b.by_region,o.by_region,'value','bookings_by_region')+rankCard('Current Booking Status','',b.by_status,o.by_status,'value','bookings_by_status')+'</div></div>';
 html+='</section>';$('bookingsBody').innerHTML=html;
}
function renderProfit(payload){const r=payload.report,p=payload.comparison,b=r.profitability,o=p?.profitability||{};
 const other=new Map(A(o.by_destination).map(x=>[x.name,x]));
 let html=`<section id="profit-section">${sectionTitle('3','Completed Booking Profitability','Completed booking status counts as financially finalized. Profit uses final booking value less approved lifecycle costs, assigned to the trip-completion month.',labelRange(r))}`;
 if(b.available===false)html+='<div class="notice">This saved report predates the completed-booking finalization rule. Regenerate these months to calculate profit and margin from completed bookings.</div>';
 html+=kpis([['Finalized Booking Profit',b.profit,o.profit],['Weighted Profit Margin',b.margin_pct,o.margin_pct,percent],['Finalized Booking Value',b.finalized_value,o.finalized_value],['Finalized Bookings',b.finalized_count,o.finalized_count,fmt]]);
 const k=STATE.profitTrendMode;
 const mode=`<div class="mode"><button class="sm ${k==='profit'?'active':''}" data-profit-trend="profit">Profit Rm</button><button class="sm ${k==='finalized_count'?'active':''}" data-profit-trend="finalized_count">Finalized Bookings</button></div>`;
 html+=b.available===false?block('Month-By-Month Finalized Profitability','', '<p>Regenerate the selected months to apply the completed-booking finalization rule.</p>','profit_monthly_trend'):trendCard('profit_monthly_trend','Month-By-Month Finalized Profitability','',payload,k,k==='finalized_count'?'count':'money',mode);
 html+=b.available===false?block('Finalized Destination Profit & Margin','', '<p>N/A — regenerate the selected months to apply the completed-booking finalization rule.</p>','finalized_destination_profit'):profitChart(b.by_destination.map(x=>({...x,comp_profit:other.get(x.name)?.profit??0,comp_margin:other.get(x.name)?.margin_pct??null})),Boolean(p));
 html+=`<div class="method"><strong>Methodology:</strong> Completed bookings are treated as financially finalized. Profit equals final booking value less net supplier payments and fees across the approved payment lifecycle, recognized once in the trip-completion month. Cancelled bookings, invalid payment histories and unreconciled customer receipts are excluded. This analysis is different from Sales & Cash Flow and Booking Performance. Included bookings: <strong>${E(fmt(b.finalized_count))}</strong>.</div></section>`;
 $('profitBody').innerHTML=html;
}
function selectCheckSection(){document.querySelectorAll('.exportable').forEach(card=>{
 if(!CAN_EXPORT||card.querySelector('.export-tag'))return;
 const area=document.createElement('div');area.className='export-tag';
 const choices=PDF_CHARTS[card.dataset.export]?.modes;
 if(choices){const text=document.createElement('span');text.textContent='Include in PDF:';area.appendChild(text)}
 for(const [mode,title] of choices||[['','Include in PDF']]){
   const label=document.createElement('label'),chk=document.createElement('input');chk.type='checkbox';
   chk.value=card.dataset.export+(mode?':'+mode:'');chk.checked=STATE.exportSelection[chk.value]!==false;
   chk.addEventListener('change',()=>{STATE.exportSelection[chk.value]=chk.checked;updateSelectedCount()});
   label.append(chk,document.createTextNode(title));area.appendChild(label);
 }
 card.prepend(area);
 });updateSelectedCount();}
// Render each selected metric with its own chart, summary and ranking order.
function renderPdfChartVariants(data){
 for(const [bodyId,render,payload] of [['bookingsBody',renderBookings,data.main],['profitBody',renderProfit,data.profit]]){
   const body=$(bodyId),original=body.innerHTML,replacements=[];
   for(const [id,config] of Object.entries(PDF_CHARTS)){
     if(!body.querySelector(`[data-export="${id}"]`))continue;
     const cards=[];
     for(const [mode,label] of config.modes){
       const variant=id+':'+mode;if(!data.section_ids.includes(variant))continue;
       const previous=config.rank?STATE.rankModes[id]:STATE[config.state];
       if(config.rank)STATE.rankModes[id]=mode;else STATE[config.state]=mode;
       render(payload);
       const card=body.querySelector(`[data-export="${id}"]`).cloneNode(true);
       card.dataset.export=variant;if(card.id)card.id+='-'+mode;
       card.querySelector('h3').textContent+=' — '+label;cards.push(card);
       if(config.rank)STATE.rankModes[id]=previous;else STATE[config.state]=previous;
     }
     if(cards.length)replacements.push([id,cards]);
   }
   body.innerHTML=original;
   for(const [id,cards] of replacements)body.querySelector(`[data-export="${id}"]`).replaceWith(...cards);
 }
}
function selectedIds(){return [...document.querySelectorAll('.export-tag input:checked')].map(x=>x.value)}
function updateSelectedCount(){const count=$('exportCount');if(count)count.textContent=`${selectedIds().length} report sections selected for PDF export`;}
function queryFor(prefix){return {start:$(prefix+'Start').value,end:$(prefix+'End').value,compare_mode:$(prefix+'Compare').value,compare_start:$(prefix+'CompStart').value,compare_end:$(prefix+'CompEnd').value}}
async function loadMain(){const q=queryFor('main');notice('Loading sales and booking reports…');const data=await getComparison(q);STATE.main=data;renderSales(data);renderBookings(data);selectCheckSection();$('mainMeta').className=A(data.report.quality?.issues).length?'notice warn':'tiny';$('mainMeta').textContent=[...new Set(A(data.report.quality?.issues).map(x=>x.message))].join(' ');notice('');}
async function loadProfit(){const q=queryFor('profit');try{const data=await getComparison(q);STATE.profit=data;renderProfit(data);selectCheckSection()}catch(e){STATE.profit=null;$('profitBody').innerHTML='<div class="notice">'+E(e.message)+'</div>';selectCheckSection()}}
function applyPreset(prefix){const p=$(prefix+'Preset').value,from=$(prefix+'Start').value;if(!isMonth(from))return;
 if(p==='month')$(prefix+'End').value=from;
 else if(p==='quarter'){const [y,m]=from.split('-').map(Number),q=1+3*Math.floor((m-1)/3);$(prefix+'Start').value=`${y}-${String(q).padStart(2,'0')}`;$(prefix+'End').value=`${y}-${String(q+2).padStart(2,'0')}`}
 else if(p==='year'){$(prefix+'Start').value=from.slice(0,4)+'-01';$(prefix+'End').value=from.slice(0,4)+'-12'}
 else if(p==='rolling12')$(prefix+'Start').value=monthsShift($(prefix+'End').value,-11)
}
function reportStatus(month){const r=STATE.calendar.find(x=>x.month===month);return r?.publication_status==='published'?'Generated':'Not generated'}
function showCompactStatus(){const dateparts=new Intl.DateTimeFormat('en-US',{year:'numeric',month:'2-digit',timeZone:'Asia/Kuala_Lumpur'}).formatToParts(new Date());const d=Object.fromEntries(dateparts.map(x=>[x.type,x.value]));const today=d.year+'-'+d.month;const r=monthsShift(today,-1),item=STATE.calendar.find(x=>x.month===r);
 $('latestMonthSummary').innerHTML=`Latest reporting month: <strong>${E(monthName(r))}</strong> <span class="status ${item?.publication_status==='published'?'':'missing'}">${E(reportStatus(r))}</span> · Last updated: <strong>${E(nowText(item?.updated_at))}</strong>`;}
function renderCalendar(){const rows=[...STATE.calendar].sort((a,b)=>b.month.localeCompare(a.month));$('monthsBody').innerHTML=rows.map(r=>{const month=r.month,ready=r.publication_status==='published';return `<tr><td><strong>${E(monthName(month))}</strong>${month===currentReportingMonth()?'<div class="tiny">Month-to-date</div>':''}</td><td>${r.needs_rebuild?'<span class="status missing">Needs regeneration</span>':ready?'<span class="status">Generated</span>':'<span class="status missing">Not generated</span>'}</td><td>${E(fmt(r.revision_count||0))}</td><td>${E(nowText(r.updated_at))}</td><td>${E(dateRange(r.input_date_ranges?.booking?.all))}</td><td>${E(dateRange(r.input_date_ranges?.payment?.all))}</td><td><button class="sm" data-history="${E(month)}">History</button> ${ready&&CAN_EXPORT?`<button class="sm" data-excel="${E(month)}">Excel</button>`:''}</td></tr>`}).join('');showCompactStatus();}
async function reloadCalendar(){STATE.calendar=await getCalendar();renderCalendar()}
function initControls(){const latest=STATE.calendar.filter(r=>r.publication_status==='published').map(r=>r.month).sort().at(-1)||STATE.calendar.map(r=>r.month).sort().at(-1);
 const hasPrevious=STATE.calendar.some(r=>r.month===monthsShift(latest,-1)&&r.publication_status==='published'&&!r.needs_rebuild);
 $('mainPreset').value='month';$('mainStart').value=latest;$('mainEnd').value=latest;$('mainCompare').value=hasPrevious?'previous':'none';
 $('profitPreset').value='rolling12';$('profitEnd').value=latest;$('profitStart').value=monthsShift(latest,-11);$('profitCompare').value='previous';}
function toggleManager(){const hidden=$('managerDetails').hidden;$('managerDetails').hidden=!hidden;$('toggleManager').textContent=hidden?'Minimize ▴':'Expand ▾';$('toggleManager').setAttribute('aria-expanded',String(hidden))}
let pdfExportRunning=false;
async function exportPdf(){if(pdfExportRunning)return;const selected=selectedIds();if(!selected.length){notice('Choose at least one report graph to export.',true);return}
 const button=$('exportPDF'),label=button.textContent;pdfExportRunning=true;button.disabled=true;button.textContent='Generating PDF…';button.setAttribute('aria-busy','true');
 try{
 const savedQuery=data=>({start:data.report.selection.start,end:data.report.selection.end,compare_mode:data.comparison?'custom':'none',compare_start:data.comparison?.selection.start,compare_end:data.comparison?.selection.end});
 const payload={main:STATE.main?savedQuery(STATE.main):queryFor('main'),profit:STATE.profit?savedQuery(STATE.profit):queryFor('profit'),section_ids:selected,chart_modes:{booking_monthly:STATE.bookingTrendMode,completed_monthly:STATE.profitTrendMode,finalized_destination_profit:STATE.profitMode,rankings:STATE.rankModes},include_tables:true};
 await downloadEndpoint(API+'/pdf',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)},'HGGG_Three_Section_Report.pdf')
 }catch(e){notice(e.message,true)}finally{pdfExportRunning=false;button.disabled=false;button.textContent=label;button.removeAttribute('aria-busy')}
}
function refreshSeen(id){try{return localStorage.getItem('hggg-v2-refresh-seen:'+API)===id}catch{return false}}
function markRefreshSeen(id){try{localStorage.setItem('hggg-v2-refresh-seen:'+API,id)}catch{}}
function openRefreshDialog(){const dialog=$('refreshDialog');if(dialog&&!dialog.open)dialog.showModal()}
function dismissRefreshDialog(){if(REFRESH.job&&!REFRESH.job.active)markRefreshSeen(REFRESH.job.id);$('refreshDialog').close()}
function renderRefreshProgress(job){
 REFRESH.job=job;
 const checking=['pending','checking'].includes(job.status),active=job.active;
 $('refreshTitle').textContent=active?'Updating monthly reports':job.status==='failed'?'Refresh could not finish':(job.failed||job.status==='completed_with_errors')?'Refresh completed with errors':'Reports are up to date';
 const stage=active?(!job.total?'Starting report worker':checking?'Preparing changed reports':'Generating reports')+(job.current_month?' · '+monthName(job.current_month):''):job.message||(job.failed?'Other months finished. Review the failures below and retry.':'Monthly reports are ready.');
 $('refreshStage').textContent=stage;
 const progress=$('refreshProgress');
 if(!job.total&&active)progress.removeAttribute('value');else progress.value=job.total?Math.min(100,100*(checking?job.checked:job.completed)/job.total):job.status==='failed'?0:100;
 $('refreshCounts').textContent=!job.total&&active?'Waiting for the worker to discover reporting months…':checking&&active?`${job.checked} of ${job.total} months checked`:`${job.completed} of ${job.total} months processed · ${job.updated} updated · ${job.skipped} unchanged · ${job.failed} failed`;
 const failures=A(job.months).filter(x=>x.status==='failed');
 $('refreshFailures').innerHTML=failures.length?'<h3>Months needing attention</h3><ul class="refresh-failures">'+failures.map(x=>`<li><strong>${E(monthName(x.month))}</strong>: ${E(x.error_message||'Could not update this month.')}</li>`).join('')+'</ul>':'';
 $('refreshBackground').hidden=!active;$('retryRefresh').textContent=job.status==='failed'?'Retry refresh':'Retry failed months';$('retryRefresh').hidden=active||!CAN_GENERATE||!(job.failed||job.status==='failed'||job.status==='completed_with_errors');
 $('refresh').textContent=active?'View refresh progress':'Refresh';
 $('refresh').disabled=REFRESH.starting;
}
async function refreshRequest(action,method='GET'){
 const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),15000);
 try{return await api(API+'/'+action,{method,signal:controller.signal})}finally{clearTimeout(timeout)}
}
function scheduleRefreshPoll(delay=2000){clearTimeout(REFRESH.timer);REFRESH.timer=setTimeout(()=>pollRefresh(),delay)}
async function reloadReportViews(){
 await reloadCalendar();
 if(!STATE.main)initControls();
 const results=await Promise.allSettled([loadMain(),loadProfit()]);
 const failure=results.find(x=>x.status==='rejected');if(failure)notice(failure.reason.message,true);
}
async function pollRefresh({restore=false}={}){
 clearTimeout(REFRESH.timer);
 try{
   const data=await refreshRequest('refresh_status');
   $('refreshConnection').hidden=true;
   if(!data.job)return;
   const previous=REFRESH.job;renderRefreshProgress(data.job);
   if(restore&&(data.job.active||!refreshSeen(data.job.id)))openRefreshDialog();
   if(data.job.active)scheduleRefreshPoll();
   else if(previous?.active&&!REFRESH.refreshingViews){
     REFRESH.refreshingViews=true;try{await reloadReportViews()}finally{REFRESH.refreshingViews=false}
   }
 }catch(error){
   $('refreshConnection').hidden=false;$('refreshConnection').textContent=error.status===403?'Your access has changed. Reload the page to sign in again.':'Connection interrupted. Reconnecting to the saved refresh progress…';
   if(error.status!==403)scheduleRefreshPoll(5000);
 }
}
async function startRefresh(fullRebuild=false){
 if(REFRESH.starting)return;
 if(REFRESH.job?.active){openRefreshDialog();pollRefresh();return}
 if(!CAN_GENERATE){try{await reloadReportViews()}catch(error){notice(error.message,true)}return}
 REFRESH.starting=true;$('refresh').disabled=true;$('retryRefresh').disabled=true;
 try{
   const data=await refreshRequest(fullRebuild===true?'rebuild':'refresh','POST');
   if(data.up_to_date){
     if(REFRESH.job)markRefreshSeen(REFRESH.job.id);
     REFRESH.job=null;if($('refreshDialog').open)$('refreshDialog').close();
     $('refresh').textContent='Refresh';await reloadReportViews();notice('Reports are up to date.');return;
   }
   $('refreshConnection').hidden=true;renderRefreshProgress(data.job);openRefreshDialog();
   if(data.job.active)scheduleRefreshPoll();
 }catch(error){
   notice(error.message==='This operation was aborted'?'Refresh request interrupted. Checking whether the saved job started…':error.message,true);
   // A lost POST response may still have created the job. Rejoin it before retrying.
   if(!error.status||error.status>=500)scheduleRefreshPoll();
 }finally{REFRESH.starting=false;$('refresh').disabled=false;$('retryRefresh').disabled=false}
}
function bindEvents(){
 $('toggleManager').addEventListener('click',toggleManager);$('openJob').addEventListener('click',()=>$('jobBox').hidden=!$('jobBox').hidden);$('cancelJob').addEventListener('click',()=>$('jobBox').hidden=true);
 $('mainPreset').addEventListener('change',()=>applyPreset('main'));$('mainStart').addEventListener('change',()=>applyPreset('main'));
 $('profitPreset').addEventListener('change',()=>applyPreset('profit'));$('profitEnd').addEventListener('change',()=>{if($('profitPreset').value==='rolling12')applyPreset('profit')});
 for(const x of ['main','profit'])$(x+'Compare').addEventListener('change',()=>document.querySelectorAll('.'+x+'Custom').forEach(el=>el.hidden=$(x+'Compare').value!=='custom'));
 $('applyMain').addEventListener('click',()=>loadMain().catch(e=>notice(e.message,true)));$('applyProfit').addEventListener('click',()=>loadProfit().catch(e=>notice(e.message,true)));
 const refreshBtn=$('refresh');if(refreshBtn)refreshBtn.addEventListener('click',startRefresh);
 $('fullRebuild').hidden=true;$('fullRebuild').addEventListener('click',()=>startRefresh(true));
 $('dismissRefresh').addEventListener('click',dismissRefreshDialog);$('retryRefresh').addEventListener('click',startRefresh);
 $('refreshDialog').addEventListener('cancel',e=>{e.preventDefault();dismissRefreshDialog()});
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)pollRefresh({restore:true})});
 window.addEventListener('pageshow',e=>{if(e.persisted)pollRefresh({restore:true})});
 const printBtn=$('print');if(printBtn)printBtn.addEventListener('click',()=>window.print());$('exportPDF').addEventListener('click',exportPdf);
 $('selectAll').addEventListener('click',()=>{document.querySelectorAll('.export-tag input').forEach(x=>{x.checked=true;STATE.exportSelection[x.value]=true});updateSelectedCount()});$('selectNone').addEventListener('click',()=>{document.querySelectorAll('.export-tag input').forEach(x=>{x.checked=false;STATE.exportSelection[x.value]=false});updateSelectedCount()});
 $('monthsBody').addEventListener('click',async e=>{const b=e.target.closest('button');if(!b)return;let m=b.dataset.history||b.dataset.generate||b.dataset.excel;
 try{if(b.dataset.history){const data=await getHistory(m);const tr=document.createElement('tr');tr.innerHTML=`<td colspan="7"><strong>Generation history: ${E(monthName(m))}</strong>${uiTable(data.revisions,[['Revision',x=>x.revision],['Processing',x=>x.processing_status],['Publication',x=>x.publication_status],['Generated',x=>nowText(x.generated_at)]])}</td>`;const old=b.closest('tr').nextElementSibling;if(old?.dataset?.historyRow)old.remove();else{tr.dataset.historyRow='1';b.closest('tr').after(tr)}}
 else if(b.dataset.generate){$('generateMonth').value=m;$('managerDetails').hidden=false;$('toggleManager').textContent='Minimize ▴';$('jobBox').hidden=false;window.scrollTo({top:0,behavior:'smooth'})}
 else if(b.dataset.excel){await downloadEndpoint(`${API}/months/${encodeURIComponent(m)}/excel`,null,`HGGG_${m}.xlsx`)}}
 catch(err){notice(err.message,true)}});
 $('generateForm').addEventListener('submit',async e=>{e.preventDefault();const fd=new FormData(e.target),month=$('generateMonth').value;
 $('jobFeedback').textContent='Generating…';notice('');fd.set('report_month',month);try{const x=await api(API+'/generate',{method:'POST',body:fd});$('jobFeedback').textContent='Revision '+x.revision+': '+x.status;await reloadCalendar();if(['ready','ready_with_warnings'].includes(x.status)){$('mainStart').value=month;$('mainEnd').value=month;$('mainCompare').value='none';await loadMain()}}catch(err){$('jobFeedback').textContent='Generation failed';notice(err.message,true)}});
 document.body.addEventListener('click',e=>{const b=e.target.closest('button');if(b?.dataset.bookTrend){STATE.bookingTrendMode=b.dataset.bookTrend;renderBookings(STATE.main);selectCheckSection()}
 else if(b?.dataset.profitTrend){STATE.profitTrendMode=b.dataset.profitTrend;renderProfit(STATE.profit);selectCheckSection()}
 else if(b?.dataset.profitMode){STATE.profitMode=b.dataset.profitMode;renderProfit(STATE.profit);selectCheckSection()}
 else if(b?.dataset.rankId){STATE.rankModes[b.dataset.rankId]=b.dataset.rankMode;renderBookings(STATE.main);selectCheckSection()}
 const th=e.target.closest('.sortable-table th');if(th){const tbody=th.closest('table').tBodies[0],idx=[...th.parentElement.children].indexOf(th),asc=th.dataset.asc!=='1';let items=[...tbody.rows];items.sort((a,b)=>{const u=a.cells[idx]?.textContent,v=b.cells[idx]?.textContent;const fn=x=>Number(String(x).replace(/[^\d.\-]/g,''));const x=fn(u),y=fn(v);return ((Number.isFinite(x)&&Number.isFinite(y)&&/\d/.test(u)&&/\d/.test(v))?x-y:String(u).localeCompare(String(v)))*(asc?1:-1)});items.forEach(el=>tbody.appendChild(el));th.dataset.asc=asc?'1':'0';}});
 window.addEventListener('afterprint',()=>document.querySelectorAll('.not-selected-for-pdf').forEach(e=>e.classList.remove('not-selected-for-pdf')));
}
(async()=>{try{
 if(window.HGGG_V2.printPayload){
   const data=window.HGGG_V2.printPayload;
   STATE.main=data.main;STATE.profit=data.profit;
   STATE.bookingTrendMode=data.chart_modes.booking_monthly==='new_count'?'new_count':'new_value';
   STATE.profitTrendMode=data.chart_modes.completed_monthly==='finalized_count'?'finalized_count':'profit';
   STATE.rankModes=Object.fromEntries(Object.entries(data.chart_modes.rankings||{}).filter(([id,mode])=>['value','bookings','attributed_value','occurrences'].includes(mode)));
   STATE.profitMode=data.chart_modes.finalized_destination_profit==='pct'?'pct':'amount';
   renderSales(data.main);renderBookings(data.main);renderProfit(data.profit);
   renderPdfChartVariants(data);
   document.querySelectorAll('.exportable').forEach(el=>el.classList.toggle('not-selected-for-pdf',!data.section_ids.includes(el.dataset.export)));
   for(const id of ['sales-section','booking-section','profit-section']){
     const section=$(id);if(![...section.querySelectorAll('.exportable')].some(el=>!el.classList.contains('not-selected-for-pdf')))section.hidden=true;
   }
   document.body.classList.add('pdf-report');notice('');return;
 }
 bindEvents();$('openJob').hidden=true;$('exportToolbar').hidden=!CAN_EXPORT;
 await pollRefresh({restore:true});
 await reloadCalendar();initControls();
 if(!STATE.calendar.some(r=>r.publication_status==='published')){notice('No reports generated yet. Click Refresh to generate all available months in the background.');return;}
 await loadMain();await loadProfit();
}catch(e){notice(e.message,true)}})();
