import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',live=process.argv.includes('--live');
const path='/solarni-panel-pro-wifi-kameru-a-router-na-chate/';
const old='<p><a class="se-btn se-btn-primary" href="/vyber-baterii/">Porovnat baterie pro vícedenní autonomii →</a></p>';
const source=readFileSync('content/snippets/camera-autonomy-v2.php','utf8');
const block=source.split('\n').find(x=>x.startsWith('<div data-se-camera-battery-handoff-v1='));
assert.ok(block);
const report={status:'not_verified',mode:live?'public_production':'local_exact_block_preview',viewports:[],affiliate_clicks:0,wordpress_writes:0,analytics_network_writes:0};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 for(const width of [375,1280]){
  const ctx=await browser.newContext({viewport:{width,height:900},serviceWorkers:'block'});
  await ctx.route('**/*',async r=>{
   const q=r.request(),u=new URL(q.url());
   if(q.method()!=='GET'||(u.origin!==SITE&&!(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js')))return r.abort();
   if(!live&&q.isNavigationRequest()&&u.pathname===path){
    const res=await r.fetch(),html=await res.text();
    assert.equal(html.split(old).length,2);
    return r.fulfill({response:res,body:html.replace(old,()=>block)});
   }return r.continue();
  });
  const page=await ctx.newPage();const response=await page.goto(SITE+path+'?solar_camera_battery_handoff=20261208',{waitUntil:'domcontentloaded'});assert.equal(response.status(),200);
  const el=page.locator('article [data-se-camera-battery-handoff-v1="1"]');assert.equal(await el.count(),1);
  const proof=await el.evaluate(e=>{const r=e.getBoundingClientRect();return {width:innerWidth,within:r.left>=-2&&r.right<=innerWidth+2,overflow:e.scrollWidth>e.clientWidth+2,links:[...e.querySelectorAll('a')].map(a=>({href:a.getAttribute('href'),height:a.getBoundingClientRect().height}))};});
  const words=await page.locator('article').first().innerText().then(t=>t.trim().split(/\s+/).length);
  assert.ok(words>=1800);assert.ok(proof.within&&!proof.overflow&&proof.links.every(x=>x.height>=44));
  assert.deepEqual(proof.links.map(x=>x.href),['/vyber-baterii/?scenario=camera24h','/lifepo4-baterie-12v-100ah-srovnani/#se-lfp100-offers-title']);
  await el.screenshot({path:'artifacts/camera-battery-handoff-'+width+'.png'});
  if(width===375){
   await page.goto(SITE+proof.links[0].href,{waitUntil:'domcontentloaded'});
   const root='[x-data="solarExpertBatterySelector()"]';
   await page.waitForFunction(root=>{const el=document.querySelector(root);return el&&window.Alpine&&Alpine.$data(el).catalogLoading===false},root);
   const model=await page.evaluate(root=>{const d=Alpine.$data(document.querySelector(root));return {voltage:Number(d.voltage),dailyKwh:Number(d.dailyKwh),autonomy:Number(d.autonomy),requiredBatteryKwh:Number(d.requiredBatteryKwh),requiredDischargeA:Number(d.requiredDischargeA),catalogError:!!d.catalogError,engagementTracked:!!d.engagementTracked,matches:d.matches?.length||0}},root);
   console.log('CAMERA_PRESET '+JSON.stringify(model));
   assert.equal(model.voltage,12);assert.equal(model.dailyKwh,.461);assert.equal(model.autonomy,2);assert.equal(model.requiredBatteryKwh,1.2);assert.equal(model.requiredDischargeA,2);assert.equal(model.catalogError,false);assert.equal(model.engagementTracked,false);assert.ok(model.matches>0);
   report.model=model;
   await page.goto(SITE+proof.links[1].href,{waitUntil:'domcontentloaded'});
   assert.equal(await page.locator('#se-lfp100-offers-title').count(),1);
   report.monetizedLinks=await page.locator('article a[data-se-monetized="true"]').count();assert.ok(report.monetizedLinks>=2);
  }
  report.viewports.push({...proof,words});await ctx.close();
 }
 report.status='browser_verified';console.log('CAMERA_BATTERY_HANDOFF_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/camera-battery-handoff-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
