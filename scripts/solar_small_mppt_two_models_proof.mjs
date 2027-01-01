import assert from 'node:assert/strict';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
import {spawnSync} from 'node:child_process';
import {qualifySchema,parseProductJsonLd} from '../tools/solar-24v-seller-evidence.mjs';
const m=JSON.parse(readFileSync('ops/evidence/solar-small-mppt-two-models-20261207.json','utf8'));
assert.equal(m.production_release_authorized,false);
assert.deepEqual(m.products.map(p=>[p.sku,p.ean,p.rated_charge_a,p.max_pv_isc_a,p.max_pv_voc_v]),[['E7354','8719076040798',10,10,75],['E7356','8719076040811',15,15,100]]);
const hosts={'battery-cz':'www.battery.cz','solar-import-cz':'www.solar-import.cz'};
// Report only bounded presence/counts, never raw HTML or unknown identifiers.
// These clues are NOT a quote qualification; related products can contain
// identical visible tokens. Keep the existing exact structured SKU gate.
function identityDiagnostics(html,p){
 const products=parseProductJsonLd(html);
 const exact=(value,target)=>typeof value==='string'&&value.trim()===target;
 const count=(pred)=>products.filter(pred).length;
 const ean=n=>['gtin','gtin13'].some(k=>exact(n[k],p.ean));
 const mpn=n=>exact(n.mpn,p.manufacturer_part_number);
 const sku=n=>exact(n.sku,p.sku)||exact(n.productID,p.sku);
 const visible=html.replace(/<(script|style|template|noscript)\b[^>]*>[\s\S]*?<\/\1\s*>/gi,' ')
   .replace(/<!--[\s\S]*?-->/g,' ').replace(/<[^>]*>/g,' ').replace(/&nbsp;|&#160;/gi,' ');
 const literal=(s,t)=>s.split(/[^A-Za-z0-9]+/).includes(t);
 return {
  product_jsonld_count:products.length,
  structured_sku_matches:count(sku),
  structured_ean_matches:count(ean),
  structured_mpn_matches:count(mpn),
  structured_ean_and_mpn_matches:count(n=>ean(n)&&mpn(n)),
  structured_pair_conflicting_sku:count(n=>ean(n)&&mpn(n)&&
    [n.sku,n.productID].some(v=>typeof v==='string'&&v.trim()!==''&&!exact(v,p.sku))),
  visible_sku_token:literal(visible,p.sku),
  visible_ean_token:literal(visible,p.ean),
  visible_mpn_token:literal(visible,p.manufacturer_part_number)
 };
}
// Fixture: alternate exact identifiers may explain failure; they never make
// the original exact SKU quote check pass or cause a timestamp update.
const fixture=m.products[0];
const sample='<script type="application/ld+json">'+JSON.stringify({
 '@type':'Product',sku:'unrelated',gtin13:fixture.ean,mpn:fixture.manufacturer_part_number,
 offers:{price:'100',priceCurrency:'CZK',availability:'https://schema.org/InStock'}
})+'</script><p>'+fixture.sku+'0 '+fixture.ean+' '+fixture.manufacturer_part_number+'</p>';
const probe=identityDiagnostics(sample,fixture);
assert.equal(probe.structured_ean_and_mpn_matches,1);
assert.equal(probe.structured_pair_conflicting_sku,1);
assert.equal(probe.visible_sku_token,false);
assert.equal(probe.visible_ean_token,true);
assert.equal(probe.visible_mpn_token,true);
assert.equal(qualifySchema(sample,fixture.sku).status,'identity_not_proven');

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
    const html=Buffer.concat(chunks).toString('utf8');
    row.identity_diagnostics=identityDiagnostics(html,p);
    const model=p.sku==='E7354'?'75/10':'100/15';
    const detail=spawnSync('python3',['scripts/solar_shoptet_detail_evidence.py',u.href,p.sku,p.ean,p.manufacturer_part_number,model],{input:html,encoding:'utf8',timeout:10000,maxBuffer:16000});
    if(detail.status===0)row.scoped_detail=JSON.parse(detail.stdout);
    else row.scoped_detail={status:'scoped_parser_failed'};
    const q=qualifySchema(html,p.sku);
    row.status=q.status;
    if(q.status==='verified_source_quote'){row.price_czk=q.price_czk;row.availability=q.availability;row.observed_at_utc=new Date().toISOString();}
   }else row.status='source_http_not_exact_200';
  }catch(e){row.status='source_unverified';row.reason=e.message==='response_over_size_limit'?'response_over_size_limit':'network_or_parse_failure';}
  result.rows.push(row);
 }
}
assert.equal(result.rows.length,4);assert.ok(result.rows.every(x=>x.scoped_detail?.status!=='scoped_parser_failed'),'scoped_parser_failed');result.scoped_candidates=result.rows.filter(x=>x.scoped_detail?.status==='scoped_detail_candidate').length;result.verified=result.rows.filter(x=>x.status==='verified_source_quote').length;
mkdirSync('artifacts',{recursive:true});writeFileSync('artifacts/solar-small-mppt-two-models-proof.json',JSON.stringify(result,null,2)+'\n');console.log('SOLAR_SMALL_MPPT_TWO_MODELS '+JSON.stringify(result));
