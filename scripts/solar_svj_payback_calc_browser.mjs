import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',root='[data-se-svj-payback-calc-v1]';
mkdirSync('artifacts',{recursive:true});const report={status:'not_verified',analytics_posts_delivered:0,external_visits:0};let browser;
try{
 browser=await chromium.launch();const ctx=await browser.newContext({viewport:{width:375,height:812},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js'))?r.continue():r.abort();});
 const p=await ctx.newPage();assert.equal((await p.goto(SITE+'/navratnost-fotovoltaicke-elektrarny-v-bytovem-dome/',{waitUntil:'domcontentloaded'})).status(),200);
 const w=p.locator(root);await w.waitFor();const val=async s=>(await w.locator(s).textContent()).replace(/\s+/g,' '),net=()=>val('[data-svj-net]'),years=()=>val('[data-svj-years]');
 assert.equal(await net(),'82 000 Kč');assert.match(await years(),/^12,2 /);
 await w.locator('[data-svj-preset="40"]').click();assert.equal(await net(),'50 000 Kč');assert.match(await years(),/^20 /);
 await w.locator('[data-svj-preset="90"]').click();assert.equal(await net(),'100 000 Kč');assert.match(await years(),/^10 /);
 await w.locator('#se-svj-share').fill('101');assert.ok(await w.locator('[data-svj-error]').isVisible());assert.equal(await w.locator('[data-svj-results]').isVisible(),false);
 await w.locator('#se-svj-share').fill('72');await w.locator('#se-svj-cost').fill('150000');assert.equal(await years(),'Nevychází');assert.ok(await w.locator('[data-svj-negative]').isVisible());
 await w.locator('button[type="reset"]').click();await p.waitForFunction(()=>document.querySelector('[data-svj-net]').textContent.replace(/\s+/g,' ')==='82 000 Kč');assert.match(await years(),/^12,2 /);
 const layout=()=>p.evaluate(root=>{const w=document.querySelector(root);return {rootOverflow:w.scrollWidth>w.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,controls:[...w.querySelectorAll('input,button')].filter(e=>e.getBoundingClientRect().height>0).every(e=>e.getBoundingClientRect().height>=44),tableContained:[...w.querySelectorAll('[role=region]')].every(e=>e.getBoundingClientRect().right<=w.getBoundingClientRect().right+2&&getComputedStyle(e).overflowX==='auto')};},root);
 report.mobile=await layout();assert.ok(!report.mobile.rootOverflow&&report.mobile.controls&&report.mobile.tableContained,JSON.stringify(report.mobile));await w.screenshot({path:'artifacts/svj-payback-mobile.png'});
 await p.setViewportSize({width:1280,height:900});report.desktop=await layout();assert.ok(!report.desktop.rootOverflow&&report.desktop.controls&&report.desktop.tableContained,JSON.stringify(report.desktop));report.status='browser_verified';console.log('SOLAR_SVJ_PAYBACK_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/solar-svj-payback-calc-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
