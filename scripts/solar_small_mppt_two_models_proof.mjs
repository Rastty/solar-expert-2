import assert from 'node:assert/strict';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
import {qualifySchema} from '../tools/solar-24v-seller-evidence.mjs';
const m=JSON.parse(readFileSync('ops/evidence/solar-small-mppt-two-models-20261207.json','utf8'));
assert.equal(m.production_release_authorized,false);
assert.deepEqual(m.products.map(p=>[p.sku,p.ean,p.rated_charge_a,p.max_pv_isc_a,p.max_pv_voc_v]),[['E7354','8719076040798',10,10,75],['E7356','8719076040811',15,15,100]]);
const hosts={'battery-cz':'www.battery.cz','solar-import-cz':'www.solar-import.cz'};
const result={schema_version:1,status:'captured',rows:[],merchant_product_gets:0,wordpress_writes:0,affiliate_clicks:0,production_release_authorized:false};
for(const p of m.products){
 assert.equal(p.offers.length,2);
 for(const o of p.offers){
  const u=new URL(o.source_url);
  assert.equal(u.protocol,'https:');assert.equal(u.hostname,hosts[o.merchant]);assert.equal(u.search+u.hash+u.username+u.password+u.port,'');
  const row={id:p.id,sku:p.sku,merchant:o.merchant,status:'unverified_direct_quote',observed_at_utc:null};
  try{
   result.merchant_product_gets++;
   const r=await fetch(u.href,{redirect:'manual',signal:AbortSignal.timeout(20000),headers:{Accept:'text/html','Cache-Control':'no-cache','User-Agent':'SolarExpert-Seller-Evidence-ReadOnly/1.0'}});
   row.http_status=r.status;
   if(r.status===200&&r.url===u.href&&!r.redirected&&(r.headers.get('content-type')||'').includes('text/html')){
    const chunks=[];let size=0;for await(const chunk of r.body){size+=chunk.length;if(size>2000000)throw Error('response_over_size_limit');chunks.push(Buffer.from(chunk));}
    const q=qualifySchema(Buffer.concat(chunks).toString('utf8'),p.sku);
    row.status=q.status;
    if(q.status==='verified_source_quote'){row.price_czk=q.price_czk;row.availability=q.availability;row.observed_at_utc=new Date().toISOString();}
   }else row.status='source_http_not_exact_200';
  }catch(e){row.status='source_unverified';row.reason=e.message==='response_over_size_limit'?'response_over_size_limit':'network_or_parse_failure';}
  result.rows.push(row);
 }
}
assert.equal(result.rows.length,4);result.verified=result.rows.filter(x=>x.status==='verified_source_quote').length;
mkdirSync('artifacts',{recursive:true});writeFileSync('artifacts/solar-small-mppt-two-models-proof.json',JSON.stringify(result,null,2)+'\n');console.log('SOLAR_SMALL_MPPT_TWO_MODELS '+JSON.stringify(result));
