import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {spawnSync} from 'node:child_process';
import {createRequire} from 'node:module';

const require=createRequire(import.meta.url);
globalThis.window={SolarExpertConfig:{affiliateMap:{products:{},leads:{}},affiliateBases:{}}};
require('../assets/js/affiliate-adapter.js');
require('../assets/js/product-matcher.js');
require('../assets/js/bundle-composer.js');
const M=window.SolarExpertProductMatcher;
const A=window.SolarExpertAffiliate;
const B=window.SolarExpertBundleComposer;
const raw=readFileSync('data/product-seed.json','utf8');
const runtime=readFileSync('assets/data/product-seed.json','utf8');
const catalog=JSON.parse(raw);
const AUDIT_DAY='2026-11-07';
const PYLONTECH_RECHECK='2026-11-20';
const checked=[
 ['battery-goowei-12-100','battery-cz',8650,'in_stock'],
 ['battery-goowei-12-100','solar-import-cz',8650,'in_stock'],
 ['battery-goowei-24-100','battery-cz',14690,'in_stock'],
 ['battery-goowei-24-100','solar-import-cz',14690,'in_stock'],
 ['battery-seplos-pusung-48','battery-cz',20990,'in_stock'],
 ['battery-seplos-pusung-48','solar-import-cz',21834,'in_stock'],
 ['mppt-victron-100-30','battery-cz',2984,'in_stock'],
 ['mppt-victron-100-30','solar-import-cz',2995,'in_stock'],
 ['inverter-growatt-48-3500','battery-cz',11990,'in_stock'],
 ['inverter-growatt-48-3500','solar-import-cz',11990,'in_stock'],
 ['battery-goowei-12-200','battery-cz',14690,'on_request'],
 ['battery-goowei-12-200','solar-import-cz',14690,'on_request'],
 ['battery-goowei-24-50','battery-cz',8650,'in_stock'],
 ['battery-goowei-24-50','solar-import-cz',8650,'in_stock'],
 ['mppt-victron-100-20','battery-cz',2091,'in_stock'],
 ['mppt-victron-100-20','solar-import-cz',2098,'in_stock'],
 ['panel-victron-190','battery-cz',3486,'in_stock'],
 ['panel-victron-190','solar-import-cz',2251,'in_stock'],
 ['inverter-victron-24-1200','battery-cz',7431,'in_stock'],
 ['inverter-victron-24-1200','solar-import-cz',7431,'in_stock'],
 ['battery-pylontech-us5000','battery-cz',22900,'on_request'],
 ['inverter-rogerele-rep2000-24','battery-cz',4990,'in_stock'],
 ['inverter-rogerele-rep2000-24','solar-import-cz',4990,'in_stock'],
 ['inverter-growatt-48-6000','battery-cz',13490,'in_stock'],
 ['inverter-growatt-48-6000','solar-import-cz',13490,'in_stock'],
];

test('runtime and source catalogs remain byte-identical; preserve source/runtime mirror and whole-catalog date',()=>{
 assert.equal(runtime,raw);
 assert.equal(catalog.products.length,35);
 assert.equal(catalog.products.filter(p=>p.verified_at==='2026-12-07').length,11,'Eleven independently dated additions');
 assert.equal(catalog.verifiedAt,'2026-10-07','Partial recheck must not move whole-catalog verification date');
 assert.equal(catalog.bundle_deals.length,2,'Original bundle deals must stay distinct, not silently refreshed');
 assert.ok(catalog.bundle_deals.every(d=>d.offers.every(o=>o.verified_at===(d.id==='deal-battery-polo-w-growatt6000'?PYLONTECH_RECHECK:AUDIT_DAY))),'All bundle offers have dated exact seller-page evidence');
});

test('first 25 audited offers preserve evidence, with the newer Pylontech stock correction',()=>{
 assert.equal(CHECKED_SIZE(),25);
 const observed=new Set();
 for(const [id,merchant,price,stock] of checked){
   const product=catalog.products.find(x=>x.id===id);
   assert.ok(product,'Missing audited product '+id);
   const offer=product.offers.find(x=>x.merchant===merchant);
   assert.ok(offer,'Missing merchant '+id+'@'+merchant);
   const key=id+'@'+merchant;
   assert.ok(!observed.has(key),'Duplicate audited offer '+key);
   observed.add(key);
   assert.equal(offer.price_czk,price,key+' price');
   assert.equal(offer.availability,stock,key+' availability');
   assert.equal(offer.verified_at,id==='battery-pylontech-us5000'||(id==='panel-victron-190'&&merchant==='battery-cz')?PYLONTECH_RECHECK:AUDIT_DAY,key+' exact dated evidence');
   const url=new URL(offer.source_url);
   assert.equal(url.protocol,'https:');
   assert.equal(url.hostname,merchant==='battery-cz'?'www.battery.cz':'www.solar-import.cz');
   assert.ok(!url.searchParams.has('desturl')&&!url.hostname.includes('ehub'),'No affiliate tracking request in evidence');
 }
 assert.equal(catalog.products.flatMap(p=>(p.offers||[]).filter(o=>o.verified_at===AUDIT_DAY)).length,45,'45 unchanged November 7 retailer receipts');
 assert.equal(catalog.products.flatMap(p=>(p.offers||[]).filter(o=>o.verified_at===PYLONTECH_RECHECK)).length,3,'Two Pylontech and one panel retailer rechecks');
 assert.equal(new Set(checked.map(x=>x[0])).size,13);
 for(const id of new Set(checked.map(x=>x[0]))){
   const product=catalog.products.find(x=>x.id===id);
   const primary=product.offers.find(x=>x.merchant===product.merchant);
   assert.equal(product.verified_at,id==='battery-pylontech-us5000'?PYLONTECH_RECHECK:AUDIT_DAY,id+' primary product verification');
   assert.equal(product.price_czk,primary.price_czk,id+' product-price mirror');
   assert.equal(product.price_czk_snapshot,primary.price_czk,id+' product snapshot mirror');
   assert.equal(product.availability,primary.availability,id+' availability mirror');
 }
});
function CHECKED_SIZE(){return checked.length;}

test('seller on-request signal prevents unsupported 12V ready-to-buy bank',()=>{
 const product=catalog.products.find(p=>p.id==='battery-goowei-12-200');
 assert.equal(product.availability,'on_request');
 assert.equal(product.tier,'reference','On-request offer cannot remain an active Best Value recommendation');
 assert.ok(product.offers.every(o=>o.availability==='on_request'));
 assert.equal(M.availabilityRank(product),0);
 const candidates=B.batteryBankCandidatesAll(catalog.products,{voltage:12,batteryKwh:2,inverterW:800});
 assert.ok(!candidates.some(x=>x.product.id===product.id),'Do not recommend unstocked 12V 200Ah battery');
});

test('actual 30-day gate: historic and newer receipts are fresh on November 20 and expire automatically',()=>{
 const offers=catalog.products.flatMap(p=>p.offers||[]);
 assert.equal(offers.length,64);
 const now='2026-11-20T12:00:00Z';
 assert.equal(offers.filter(o=>M.verificationState(o.verified_at,now)==='fresh').length,48);
 assert.equal(offers.filter(o=>M.verificationState(o.verified_at,now)==='stale').length,0);
 assert.equal(offers.filter(o=>o.verified_at==='2026-12-07').length,16);
 assert.ok(offers.filter(o=>o.verified_at==='2026-12-07').every(o=>M.verificationState(o.verified_at,now)!=='fresh'),'New observations cannot be used before their observation date');
 const vselektro=offers.filter(o=>o.merchant==='vselektro-eu');
 assert.equal(vselektro.length,3);
 assert.ok(vselektro.every(o=>o.verified_at===AUDIT_DAY),'Three VSelektro prices were independently rechecked on exact 2026-11-07 seller pages');
 assert.equal(M.verificationState(AUDIT_DAY,'2026-12-09T00:00:00Z'),'stale','New checks must expire');
 assert.equal(M.verificationState('2026-10-13','2026-11-14T00:00:00Z'),'stale','Historic October evidence must expire according to 30-day policy');
 const synthetic={id:'old-price',type:'battery',offers:[{merchant:'battery-cz',price_czk:1,availability:'in_stock',source_url:'https://www.battery.cz/sku/',verified_at:'2000-01-01'}]};
 assert.equal(M.verificationState(synthetic.offers[0].verified_at,now),'stale');
 assert.equal(A.resolveOffer(synthetic,synthetic.offers[0]).price_czk,null,'Stale prices must stay hidden');
});

test('production VSelektro readback compares exact release offers, not an obsolete hardcoded date',()=>{
 const workflow=readFileSync('.github/workflows/auto-deploy-dev.yml','utf8');
 const section=workflow.split('      - name: Verify monetized independent VSelektro SKU links on live site')[1]
   ?.split('      - name: Verify battery selector')[0];
 assert.ok(section,'Production release must retain its independent merchant proof');
 assert.ok(section.includes('actual_vselektro')&&section.includes('expected_vselektro')&&
   section.includes('[ "$actual_vselektro" = "$expected_vselektro" ]'),
 'Public readback must match release prices, availability, source URLs and evidence dates');
 assert.ok(!section.includes('verified_at=="2026-10-13"'),
 'A fixed historical verified_at gate blocks a correctly refreshed catalog');
 const matcher=section.match(/vselektro_rows\(\) \{\s+jq -cS '([\s\S]*?)' "\$1"/);
 assert.ok(matcher,'Readback must have a query scoped to exact independent SKU offers');
 const sellerRows=(source)=>{
  const run=spawnSync('jq',['-cS',matcher[1]],{input:JSON.stringify(source),encoding:'utf8'});
  assert.equal(run.status,0,run.stderr);
  return run.stdout.trim();
 };
 const expected=JSON.parse(sellerRows(catalog));
 assert.equal(expected.length,3);
 assert.ok(expected.every(x=>x.merchant==='vselektro-eu'&&x.verified_at===AUDIT_DAY&&x.price_czk>0));
 const guard=section.match(/if ! jq -e '([\s\S]*?)' <<<"\$expected_vselektro"/);
 assert.ok(guard,'Release must reject missing, unpriced or unstocked seller evidence');
 const guardAccepts=(rows)=>spawnSync('jq',['-e',guard[1]],{input:JSON.stringify(rows),encoding:'utf8'}).status===0;
 assert.ok(guardAccepts(expected),'Current release-approved offers satisfy the source guard');
 assert.ok(!guardAccepts(expected.slice(0,2)),'Missing one seller SKU must fail closed');
 const unstocked=structuredClone(expected);unstocked[0].availability='on_request';
 assert.ok(!guardAccepts(unstocked),'On-request stock must not pass the live-merchant coverage gate');
 const changed=structuredClone(catalog);
 changed.products.find(x=>x.id==='mppt-victron-100-20').offers.find(x=>x.merchant==='vselektro-eu').price_czk+=1;
 assert.notEqual(sellerRows(changed),JSON.stringify(expected),
  'A changed live seller price must not pass release provenance readback');
});
