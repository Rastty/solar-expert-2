import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,writeFileSync,mkdirSync} from 'node:fs';
const SITE='https://solar-expert.cz',OLD='/wp-json/solar-quote-overlay/v2/catalog',FULL=OLD+'-charge-safe';
const catalog=JSON.parse(readFileSync('artifacts/solar-five-goowei-catalog-preview.json','utf8'));
const charge=readFileSync('assets/js/bundle-composer-charge-reviewed.js','utf8').trim();
const growatt=readFileSync('assets/js/growatt-isc-purchase-guard-v1.js','utf8').trim();
const builderOpt='if (window.SolarExpertConfig && window.SolarExpertBundleComposer && window.SolarExpertBundleComposer.__seGrowattPVGuardV1 === true && typeof window.SolarExpertBundleComposer.batteryChargeCompatible === "function") { window.SolarExpertConfig["catalogUrl"] = '+JSON.stringify(SITE+FULL)+'; }';
const selectorOpt='if (window.SolarExpertConfig) { window.SolarExpertConfig["catalogUrl"] = '+JSON.stringify(SITE+FULL)+'; }';
const report={status:'not_verified',mode:'local_route_and_inline_preview',pages:[],wordpress_writes:0,affiliate_clicks:0,analytics_posts:0};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 for(const [path,kind] of [['/','guarded'],['/solarni-sestava-na-chatu/','guarded'],['/solarni-sestava-na-chatu/','missing_guard'],['/solarni-sestava-na-chatu/','cached_legacy'],['/vyber-baterii/','selector']]){
  const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:812}});
  const requests=[];let htmlReplacements=0;
  await ctx.route('**/*',async r=>{
    const q=r.request(),u=new URL(q.url());
    if(q.method()!=='GET'||!(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js')))return r.abort();
    if(q.isNavigationRequest()&&u.origin===SITE&&u.pathname===path&&kind!=='cached_legacy'){
      const res=await r.fetch({maxRedirects:0});let html=await res.text();assert.equal(res.status(),200);
      if(kind==='selector'){
        const pattern=/window\.SolarExpertConfig\.catalogUrl = ["'][^"']+["'];/g;
        assert.equal([...html.matchAll(pattern)].length,1);
        html=html.replace(pattern,m=>m+'\n'+selectorOpt);
      }else{
        assert.equal(html.split(growatt).length,2);assert.equal(html.split(charge).length,2);
        if(kind==='missing_guard')html=html.replace(charge,'');
        html=html.replace(growatt,growatt+'\n'+builderOpt);
      }
      htmlReplacements++;
      return r.fulfill({response:res,body:html});
    }
    if(u.origin===SITE&&[OLD,FULL].includes(u.pathname)){
      requests.push(u.pathname);
      if(u.pathname===FULL)return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(catalog)});
    }
    return r.continue();
  });
  const page=await ctx.newPage(),errors=[];page.on('pageerror',e=>errors.push(String(e.message)));
  assert.equal((await page.goto(SITE+path,{waitUntil:'domcontentloaded'})).status(),200);
  const selector=kind==='selector'?'[data-se-selector-ux-v1="battery"]':'#builder[x-data="solarExpertBuilder()"]';
  const full=kind==='guarded'||kind==='selector',count=full?35:30;
  await page.waitForFunction(({selector,count})=>{const e=document.querySelector(selector),s=e&&window.Alpine?.$data(e);return e&&s&&!s.catalogLoading&&!s.catalogError&&s.catalog?.length===count;},{selector,count},{timeout:35000});
  const proof=await page.evaluate(selector=>{
    const s=window.Alpine.$data(document.querySelector(selector)),B=window.SolarExpertBundleComposer;
    return {count:s.catalog.length,newBatteryCount:s.catalog.filter(p=>p.charge_limit_required===true).length,
     guard:typeof B?.batteryChargeCompatible==='function',growatt:B?.__seGrowattPVGuardV1===true,route:new URL(window.SolarExpertConfig.catalogUrl).pathname};
  },selector);
  report.pages.push({path,kind,htmlReplacements,requests,...proof});
  assert.equal(proof.count,count);assert.equal(proof.newBatteryCount,full?5:0);
  assert.equal(proof.route,full?FULL:OLD);
  assert.ok(requests.length>0&&requests.every(x=>x===(full?FULL:OLD)));
  if(kind==='guarded')assert.equal(proof.guard,true);
  if(kind==='missing_guard')assert.equal(proof.guard,false);
  assert.equal(errors.length,0);
  await ctx.close();
 }
 report.status='browser_verified';console.log('SOLAR_FIVE_GOOWEI_FAILCLOSED_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/solar-five-goowei-failclosed-browser.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
