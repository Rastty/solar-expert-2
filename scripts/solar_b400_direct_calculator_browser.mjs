import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',live=process.argv.includes('--live'),path='/jakou-baterii-k-solarnimu-panelu-400w/';
const pairs=[
 ['<a class="se-btn se-btn-primary" href="/vyber-baterii/?scenario=panel400">Otevřít model 400 W v Battery Selectoru →</a>','<a class="se-btn se-btn-primary" data-se-b400-direct-calculator-v1="1" style="min-height:44px;white-space:normal" href="#se-b400-recharge-title">Spočítat kapacitu a dobíjení pro vlastní spotřebu →</a>'],
 ['<a class="se-btn" href="/vyber-baterii/?scenario=panel400">Přepočítat vlastní spotřebu →</a>','<a class="se-btn" href="#se-b400-recharge-title" style="min-height:44px;white-space:normal">Přepočítat vlastní spotřebu v tomto článku →</a><a class="se-btn" data-se-b400-100ah-handoff-v1="1" href="/lifepo4-baterie-12v-100ah-srovnani/#se-lfp100-offers-title" style="min-height:44px;white-space:normal">Porovnat další 12V/100Ah baterie →</a>'],
 ['<a href="/vyber-baterii/?scenario=panel400">Prověřit napětí a proud</a>','<a href="/vyber-baterii/">Prověřit napětí a proud – vlastní zadání</a>']
];
const report={status:'not_verified',mode:live?'public_production':'local_exact_anchor_preview',viewports:[],wordpress_writes:0,affiliate_clicks:0,analytics_network_writes:0};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 for(const width of [375,1280]){
  const ctx=await browser.newContext({viewport:{width,height:900},serviceWorkers:'block'});
  await ctx.route('**/*',async r=>{
   const q=r.request(),u=new URL(q.url());
   if(q.method()!=='GET'||(u.origin!==SITE&&!(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js'))||/(collect|analytics|telemetry|track-event|conversion|click\.php)/i.test(u.pathname))return r.abort();
   if(!live&&q.isNavigationRequest()&&u.pathname===path){const res=await r.fetch();let html=await res.text();for(const [a,b] of pairs){assert.equal(html.split(a).length,2);html=html.replace(a,()=>b);}return r.fulfill({response:res,body:html});}return r.continue();
  });
  const page=await ctx.newPage();const res=await page.goto(SITE+path+'?solar_b400_direct_calculator=20261208',{waitUntil:'domcontentloaded'});assert.equal(res.status(),200);
  const a=page.locator('[data-se-b400-direct-calculator-v1="1"]'),b=page.locator('[data-se-b400-100ah-handoff-v1="1"]');
  assert.equal(await a.count(),1);assert.equal(await b.count(),1);assert.equal(await page.locator('article a[href="/vyber-baterii/?scenario=panel400"]').count(),0);
  assert.equal(await page.locator('article [data-se-placement="battery400_editorial_offers"][data-se-monetized="true"]').count(),2);
  const words=(await page.locator('article').first().innerText()).trim().split(/\s+/).length;assert.ok(words>=1800);
  const proof=await Promise.all([a,b].map(x=>x.evaluate(e=>{const r=e.getBoundingClientRect();return {height:r.height,within:r.left>=-2&&r.right<=innerWidth+2}})));assert.ok(proof.every(p=>p.height>=44&&p.within));
  await a.click();await page.waitForURL(/#se-b400-recharge-title$/);
  const calc=page.locator('[data-se-battery400-recharge-v1]');await calc.locator('[data-br-controls]').waitFor({state:'visible'});
  assert.equal(await calc.locator('[data-br-out="capacity"]').innerText(),'1,94 kWh');
  await calc.locator('#se-br-idle').fill('360');assert.equal(await calc.locator('[data-br-out="capacity"]').innerText(),'2,84 kWh');assert.equal(await calc.locator('[data-br-out="recovery"]').innerText(),'Neobnoví se');
  await calc.locator('[data-br-reset]').click();assert.equal(await calc.locator('[data-br-out="capacity"]').innerText(),'1,94 kWh');
  await calc.screenshot({path:'artifacts/b400-direct-calculator-'+width+'.png'});
  if(width===375){const dest=await b.getAttribute('href');const rr=await page.goto(SITE+dest,{waitUntil:'domcontentloaded'});assert.equal(rr.status(),200);assert.equal(await page.locator('#se-lfp100-offers-title').count(),1);report.comparisonMonetizedLinks=await page.locator('article a[data-se-monetized="true"]').count();assert.ok(report.comparisonMonetizedLinks>=2);}
  report.viewports.push({width,words,links:proof,calculatorRecomputed:true,reset:true,originalMonetizedCards:2});await ctx.close();
 }
 report.status='browser_verified';console.log('B400_DIRECT_CALCULATOR_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/b400-direct-calculator-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
