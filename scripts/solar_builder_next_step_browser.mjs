import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',live=process.argv.includes('--live');
const old=readFileSync('assets/js/builder-fast-result.js','utf8').trim(),next=readFileSync('assets/js/builder-fast-result-v2.js','utf8').trim();
const report={status:'not_verified',mode:live?'public_production':'local_response_exact_source_replacement',journeys:[],affiliate_clicks:0,wordpress_writes:0,analytics_posts_delivered:0};let browser;
mkdirSync('artifacts',{recursive:true});
try{
 browser=await chromium.launch();
 for(const path of ['/','/solarni-sestava-na-chatu/'])for(const width of [375,1280]){
  const ctx=await browser.newContext({viewport:{width,height:812},serviceWorkers:'block',reducedMotion:'reduce'});
  await ctx.route('**/*',async r=>{
   const q=r.request(),u=new URL(q.url());
   if(q.method()!=='GET'||!(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js')))return r.abort();
   if(!live&&q.isNavigationRequest()&&u.origin===SITE&&u.pathname===path){
    const res=await r.fetch(),html=await res.text();
    assert.equal(html.split(old).length,2,'Exact old live inline source must exist once');
    return r.fulfill({response:res,body:html.replace(old,next)});
   }
   return r.continue();
  });
  const page=await ctx.newPage();const errors=[];page.on('pageerror',e=>errors.push(String(e.message)));
  const response=await page.goto(SITE+path+'?solar_builder_next_step_proof=20261206',{waitUntil:'domcontentloaded',timeout:45000});assert.equal(response.status(),200);
  await page.waitForFunction(()=>{const e=document.querySelector('#builder'),s=e&&window.Alpine?.$data(e);return s&&s.catalogReady&&!s.catalogLoading&&typeof s.preset==='function';},null,{timeout:35000});
  const bar=page.locator('[data-se-builder-next-step-v2="1"]'),top=bar.locator('[data-se-builder-next-calculate-v2="1"]'),advanced=bar.locator('[data-se-builder-next-settings-v2="1"]');
  await bar.waitFor({state:'attached'});assert.equal(await bar.count(),1);
  const preset=page.getByRole('button',{name:/Chata \/ zahradní domek/});await preset.click();
  await bar.waitFor({state:'visible'});assert.equal(await top.isEnabled(),true);
  const before=await page.evaluate(()=>{const s=window.Alpine.$data(document.querySelector('#builder'));return {step:s.step,wh:s.dailyWh};});
  assert.equal(before.step,2);assert.equal(before.wh,1448);assert.ok((await bar.innerText()).includes('1,448'));
  // Existing real input model edited as in prior approved smoke; no network writes.
  await page.evaluate(()=>window.Alpine.$data(document.querySelector('#builder')).appliances.find(a=>a.id==='fridge').hours=8);
  await page.waitForFunction(()=>document.querySelector('[data-se-builder-next-step-v2]').textContent.includes('1,308'));
  const dimensions=await bar.evaluate(e=>({within:e.getBoundingClientRect().right<=innerWidth+2&&e.getBoundingClientRect().left>=-2,overflow:e.scrollWidth>e.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,buttons:[...e.querySelectorAll('button')].map(b=>b.getBoundingClientRect().height),beforeBottom:e.getBoundingClientRect().top<document.querySelector('[data-se-builder-custom-fast]').getBoundingClientRect().top}));
  assert.ok(dimensions.within&&!dimensions.overflow&&!dimensions.pageOverflow&&dimensions.beforeBottom&&dimensions.buttons.every(x=>x>=44));
  await bar.screenshot({path:'artifacts/builder-next-step-'+(path==='/'?'home':'tool')+'-'+width+'.png'});
  await top.evaluate(e=>e.dispatchEvent(new MouseEvent('click',{bubbles:true})));
  assert.equal(await page.evaluate(()=>window.Alpine.$data(document.querySelector('#builder')).step),2);
  await top.click();
  await page.waitForFunction(()=>window.Alpine.$data(document.querySelector('#builder')).step===4);
  const result=await page.evaluate(()=>{const s=window.Alpine.$data(document.querySelector('#builder'));return {wh:s.result?.energyWh,season:s.season,autonomy:s.autonomy,preview:s.previewMode,fridgeHours:s.appliances.find(a=>a.id==='fridge').hours};});
  assert.deepEqual(result,{wh:1308,season:'three',autonomy:1,preview:false,fridgeHours:8});
  await page.evaluate(()=>window.Alpine.$data(document.querySelector('#builder')).reset());await preset.click();await advanced.click();
  await page.waitForFunction(()=>window.Alpine.$data(document.querySelector('#builder')).step===3);
  await page.evaluate(()=>{const s=window.Alpine.$data(document.querySelector('#builder'));s.season='year';s.autonomy=2;});
  const native=page.locator('#builder [x-show="step===3"] button').filter({hasText:'Spočítat sestavu'});assert.equal(await native.count(),1);await native.click();
  await page.waitForFunction(()=>window.Alpine.$data(document.querySelector('#builder')).step===4);
  const manual=await page.evaluate(()=>{const s=window.Alpine.$data(document.querySelector('#builder'));return {season:s.season,autonomy:s.autonomy,preview:s.previewMode};});assert.deepEqual(manual,{season:'year',autonomy:2,preview:false});
  assert.equal(errors.length,0);
  report.journeys.push({path,width,dimensions,result,manual});console.log('BUILDER_NEXT_STEP_JOURNEY '+JSON.stringify(report.journeys.at(-1)));await ctx.close();
 }
 report.status='browser_verified';console.log('SOLAR_BUILDER_NEXT_STEP_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/builder-next-step-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
