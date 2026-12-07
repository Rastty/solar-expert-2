import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {createHash} from 'node:crypto';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz';
const OLD='28068a55c52e71a0bb5f6064fbd23ec6b0d6491e';
const NEW='ca8ac01b70e6a018c0f4b6efe05f38a152e526db';
const source=readFileSync('assets/js/bundle-composer-charge-reviewed.js');
const blob=b=>createHash('sha1').update('blob '+b.length+'\0').update(b).digest('hex');
assert.equal(blob(source),NEW);
const live=true; // independent production proof, never inject or replace source
const oldGuard=readFileSync('assets/js/growatt-isc-purchase-guard-v1.js','utf8').trim();
const additions=JSON.parse(readFileSync('ops/evidence/solar-five-goowei-reviewed-20261207.json','utf8')).products;
const report={status:'not_verified',mode:live?'public_production_no_injection':'local_exact_inline_addition',pages:[],wordpress_writes:0,affiliate_clicks:0,analytics_posts:0};
mkdirSync('artifacts',{recursive:true});
let browser;
try{
 browser=await chromium.launch();
 for(const path of ['/','/solarni-sestava-na-chatu/']){
  let baseline;
  for(const mode of live?['production']:['live_baseline','reviewed_replacement']){
  const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:812}});
  let observed=null,replaced=0,inlineReplaced=0;
  await ctx.route('**/*',async r=>{
   const q=r.request(),u=new URL(q.url());
   if(q.method()!=='GET'||!(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js')))return r.abort();
   if(mode==='reviewed_replacement'&&q.isNavigationRequest()&&u.origin===SITE&&u.pathname===path){
     const res=await r.fetch({maxRedirects:0}),html=await res.text();
     assert.equal(html.split(oldGuard).length,2,'Exact existing inline guard missing or duplicate');
     inlineReplaced++;
     return r.fulfill({response:res,body:html.replace(oldGuard,source.toString('utf8')+'\n'+oldGuard)});
   }
   if(u.origin===SITE&&u.pathname.endsWith('/assets/js/bundle-composer.js')){
     const res=await r.fetch({maxRedirects:0}),body=await res.body();
     observed=blob(body);
     console.log('SOLAR_CHARGE_ASSET '+JSON.stringify({path,status:res.status(),blob:observed}));
     if(res.status()!==200||observed!==OLD){
       // Capture only the bounded, already-public same-origin JavaScript,
       // never HTML, headers, config, cookies or authenticated content.
       if(res.status()===200&&observed==='28068a55c52e71a0bb5f6064fbd23ec6b0d6491e'&&
          body.length<100000&&body.toString('utf8').startsWith('window.SolarExpertBundleComposer = {')){
         writeFileSync('artifacts/solar-live-composer-baseline.js',body);
       }
       return r.fulfill({response:res,body});
     }
     return r.fulfill({response:res,body});
   }
   return r.continue();
  });
  const page=await ctx.newPage(),errors=[];
  page.on('pageerror',e=>errors.push(String(e.message)));
  assert.equal((await page.goto(SITE+path,{waitUntil:'domcontentloaded'})).status(),200);
  await page.waitForFunction(()=>{const e=document.querySelector('#builder[x-data="solarExpertBuilder()"]'),s=e&&window.Alpine?.$data(e);return e&&s&&!s.catalogLoading&&!s.catalogError&&s.catalog?.length>0;},null,{timeout:35000});
  report.pages.push({path,mode,observed_asset_blob:observed,replaced});
  assert.equal(observed,OLD,'Live composer differs from reviewed baseline; do not overwrite');
  assert.equal(replaced,0,'Never replace the external JS in this preview');
  assert.equal(inlineReplaced,0,'Production proof must not inject or replace inline source');
  const current=await page.evaluate(()=>{
    const B=window.SolarExpertBundleComposer,s=window.Alpine.$data(document.querySelector('#builder[x-data="solarExpertBuilder()"]'));
    const products=Array.from(s.catalog);
    const sizing={voltage:48,batteryKwh:2,inverterW:3000,peak:5000,panelWp:1000,mpptA:30};
    const integrated=B.compose(products,sizing,Array.from(s.bundleDeals||[])).filter(b=>b.integratedMppt&&b.inverter?.id?.startsWith('inverter-growatt-'));
    s.preset('chata');s.calc();
    return {guard:B.__seGrowattPVGuardV1===true,chargeGuard:typeof B.batteryChargeCompatible==='function',
      integrated:integrated.map(b=>({id:b.inverter.id,complete:b.complete===true,pvIscVerified:b.pvIscVerified===true})),
      baselineWh:s.result?.energyWh,baselineComplete:s.completeBundles?.length??0,
      buyerPath:Boolean(s.primaryShoppingList&&s.primaryShoppingList.total>0)};
  });
  Object.assign(report.pages.at(-1),current);
  assert.equal(current.guard,true,'Existing live Growatt protection must remain attached');
  assert(current.integrated.every(b=>!b.complete&&!b.pvIscVerified),'Unverified Growatt cannot become purchasable');
  assert.equal(current.baselineWh,1448);
  assert.equal(errors.length,0);
  if(mode==='live_baseline'){
    baseline=current;
    assert.equal(current.integrated.length,2,'Confirm both existing Growatt provisional paths');
    await ctx.close();
    continue;
  }
  assert.equal(current.chargeGuard,true);
  if(baseline?.buyerPath)assert.equal(current.buyerPath,true,'Previously shoppable cottage path must remain');

  const proof=await page.evaluate(additions=>{
    const B=window.SolarExpertBundleComposer;
    const s=window.Alpine.$data(document.querySelector('#builder[x-data="solarExpertBuilder()"]'));
    if(!B||typeof B.batteryChargeCompatible!=='function')throw Error('Missing reviewed charge guard');
    const original=s.catalog;
    const mppt=original.find(p=>p.id==='mppt-victron-100-20');
    const inv={...original.find(p=>p.id==='inverter-victron-12-375'),charger:false,tier:'best'};
    const panel=original.find(p=>p.id==='panel-victron-190');
    const decisions=additions.map(product=>({id:product.id,
      charge:B.batteryChargeCompatible({product,quantity:1},inv,mppt,false),
      unknown:B.batteryChargeCompatible({product,quantity:1},{...inv,charger:undefined},mppt,false),
      parallel:B.batteryChargeCompatible({product,quantity:2},inv,mppt,false),
      hybrid:B.batteryChargeCompatible({product,quantity:1},inv,mppt,true)}));
    const sized={voltage:12,batteryKwh:.2,inverterW:80,peak:100,mpptA:10,panelWp:190};
    const rejected=B.compose([{...additions[0],tier:'best'},inv,{...mppt,tier:'best'},panel],sized);
    const accepted=B.compose([{...additions[2],tier:'best'},inv,{...mppt,tier:'best'},panel],{...sized,batteryKwh:.4});
    const positive=accepted.find(x=>x.complete&&x.battery?.id===additions[2].id&&x.inverter?.id===inv.id&&x.mppt?.id===mppt.id&&x.panel?.product?.id===panel.id);
    const rejectedComplete=rejected.some(x=>x.complete);
    const reason=rejected.some(x=>x.missing?.some(m=>m.includes('nabíjecího proudu')));
    s.preset('chata');s.calc();
    return {catalogCount:original.length,decisions,rejectedComplete,reason,positive:!!positive,positivePriceComplete:positive?.priceComplete===true,
      positivePanelEvidence:{isc:panel?.isc_a??null,maxIsc:mppt?.max_pv_isc_a??null,output:mppt?.rated_charge_a??null},
      positiveMissing:accepted.filter(x=>!x.complete).map(x=>x.missing||[]),baselineWh:s.result?.energyWh,baselineComplete:s.completeBundles?.length??0};
  },additions);
  Object.assign(report.pages.at(-1),proof);
  assert.equal(proof.catalogCount,30);
  assert.deepEqual(proof.decisions.map(x=>x.charge),[false,false,true,true,true]);
  assert(proof.decisions.every(x=>!x.unknown&&!x.parallel&&!x.hybrid));
  assert.equal(proof.rejectedComplete,false);
  assert.equal(proof.reason,true);
  console.log('SOLAR_CHARGE_POSITIVE '+JSON.stringify({path,positive:proof.positive,priceComplete:proof.positivePriceComplete,evidence:proof.positivePanelEvidence,missing:proof.positiveMissing}));
  assert.equal(proof.positive,true,'Production composer must support the reviewed technical positive case');
  assert.equal(proof.positivePriceComplete,true,'Exact positive scenario must have complete observed prices');
  assert.equal(proof.baselineWh,1448);
  assert.equal(errors.length,0);
  await ctx.close();
  }
 }
 report.status='browser_verified';
 console.log('SOLAR_CHARGE_PREVIEW '+JSON.stringify(report));
}finally{writeFileSync('artifacts/solar-charge-guard-preview.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
