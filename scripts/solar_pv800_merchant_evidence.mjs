import assert from 'node:assert/strict';
import {mkdirSync,writeFileSync} from 'node:fs';
import {qualifySchema} from '../tools/solar-24v-seller-evidence.mjs';
const date=new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Prague',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
const rows=[
 ['041039621',17535,'lifepo4-baterie-24v-100ah-epever-lfp2-56kwh25-6v-p65l2ev50/'],
 ['090031301',3444,'solarni-regulator-victron-energy-smartsolar-30a/'],
 ['090031304',5899,'solarni-regulator-victron-energy-mppt-smartsolar-150v-45a/']
];
const report={date,status:'unverified',rows:[],wordpress_writes:0,affiliate_clicks:0};
mkdirSync('artifacts',{recursive:true});
try{
 assert.equal(date,'2026-12-06','Dated release requires same-day merchant evidence; do not extend stale snapshot');
 for(const [sku,price,path] of rows){
  const url='https://www.vselektro.eu/'+path;
  try {
  const response=await fetch(url,{method:'GET',redirect:'manual',signal:AbortSignal.timeout(25000),headers:{Accept:'text/html','Cache-Control':'no-cache','User-Agent':'SolarExpert-ReadOnly-PriceEvidence/1.0'}});
  if(response.status!==200||response.url!==url){
   const location=response.headers.get('location');
   let redirectKind=null;
   if(location){try{const u=new URL(location,url);redirectKind=u.origin===new URL(url).origin?'same_origin_redirect':'other_origin_redirect';}catch{redirectKind='invalid_redirect';}}
   report.rows.push({sku,url,expected_price:price,observed:{status:'source_http_not_exact_200',http_status:response.status,redirect_kind:redirectKind}});
   console.log('PV800_MERCHANT '+JSON.stringify(report.rows.at(-1)));
   await response.body?.cancel();continue;
  }
  assert.ok(response.headers.get('content-type')?.includes('text/html'));
  const age=response.headers.get('age');assert.ok(age===null||(Number.isFinite(Number(age))&&Number(age)<=3600),'HTTP cache age exceeds one hour');
  const chunks=[];let bytes=0;for await(const chunk of response.body){bytes+=chunk.length;assert.ok(bytes<=2000000);chunks.push(Buffer.from(chunk));}
  const parsed=qualifySchema(Buffer.concat(chunks).toString('utf8'),sku);
  report.rows.push({sku,url,expected_price:price,observed:parsed,cache_age:age});
  console.log('PV800_MERCHANT '+JSON.stringify(report.rows.at(-1)));
  }catch(e){report.rows.push({sku,url,expected_price:price,observed:{status:'fetch_or_schema_unverified',reason:String(e.message||'unknown').slice(0,100)}});console.log('PV800_MERCHANT '+JSON.stringify(report.rows.at(-1)));}
 }
 assert.equal(report.rows.filter(x=>x.observed.status==='verified_source_quote'&&x.observed.price_czk===x.expected_price&&x.observed.availability==='in_stock').length,3,'All three exact current prices and stock must be proven');
 report.status='verified_exact_three';
 console.log('PV800_MERCHANT_EVIDENCE '+JSON.stringify(report));
}finally{writeFileSync('artifacts/pv800-merchant-evidence.json',JSON.stringify(report,null,2));}
