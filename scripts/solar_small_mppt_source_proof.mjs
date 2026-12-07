import assert from 'node:assert/strict';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
import {qualifySchema} from '../tools/solar-24v-seller-evidence.mjs';
const m=JSON.parse(readFileSync('ops/evidence/solar-small-mppt-candidate-20261207.json','utf8'));
const c=m.candidates[0];
assert.equal(m.production_release_authorized,false);
assert.equal(c.sku,'090031305');assert.equal(c.ean,'8719076040804');
assert.equal(c.rated_charge_a,15);assert.equal(c.max_pv_isc_a,15);assert.equal(c.max_pv_voc_v,75);
const u=new URL(c.source_url);
assert.equal(u.origin,'https://www.vselektro.eu');assert.equal(u.search+u.hash,'');
const report={schema_version:1,status:'unverified_direct_quote',sku:c.sku,observed_at_utc:null,merchant_product_gets:0,wordpress_writes:0,affiliate_clicks:0,production_release_authorized:false};
try{
 report.merchant_product_gets++;
 const r=await fetch(u.href,{redirect:'manual',signal:AbortSignal.timeout(20000),headers:{Accept:'text/html','Cache-Control':'no-cache','User-Agent':'SolarExpert-Seller-Evidence-ReadOnly/1.0'}});
 report.http_status=r.status;
 if(r.status===200&&r.url===u.href&&!r.redirected&&(r.headers.get('content-type')||'').includes('text/html')){
   let size=0;const chunks=[];for await(const chunk of r.body){size+=chunk.length;if(size>2000000)throw Error('response_over_size_limit');chunks.push(Buffer.from(chunk));}
   const quote=qualifySchema(Buffer.concat(chunks).toString('utf8'),c.sku);
   report.status=quote.status;
   if(quote.status==='verified_source_quote'){report.price_czk=quote.price_czk;report.availability=quote.availability;report.observed_at_utc=new Date().toISOString();}
 }else report.status='source_http_not_exact_200';
}catch(e){report.status='source_unverified';report.reason=e.message==='response_over_size_limit'?'response_over_size_limit':'network_or_parse_failure';}
mkdirSync('artifacts',{recursive:true});writeFileSync('artifacts/solar-small-mppt-source-proof.json',JSON.stringify(report,null,2)+'\n');console.log('SOLAR_SMALL_MPPT_SOURCE '+JSON.stringify(report));
