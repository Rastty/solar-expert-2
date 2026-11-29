import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',root='[data-se-household-capacity-calc-v1]';
mkdirSync('artifacts',{recursive:true});const report={status:'not_verified',analytics_posts_delivered:0,external_visits:0};let browser;
try{
 browser=await chromium.launch();const ctx=await browser.newContext({viewport:{width:375,height:812},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js'))?r.continue():r.abort();});
 const p=await ctx.newPage();assert.equal((await p.goto(SITE+'/jak-velkou-baterii-k-fotovoltaice/',{waitUntil:'domcontentloaded'})).status(),200);
 const w=p.locator(root);await w.waitFor();const val=()=>w.locator('[data-hbc-required]').textContent(),covered=n=>w.locator('[data-hbc-size="'+n+'"] [data-hbc-covered]').textContent();
 assert.equal(await val(),'8,33 kWh');assert.equal(await covered(5),'3,6 kWh');assert.equal(await covered(10),'6 kWh');
 await w.locator('[data-hbc-preset="9"]').click();assert.equal(await val(),'12,5 kWh');assert.match(await w.locator('[data-hbc-message]').textContent(),/Přebytky nestačí/);
 await w.locator('#se-hbc-surplus').fill('12');assert.equal(await covered(15),'9 kWh');assert.match(await w.locator('[data-hbc-message]').textContent(),/15 kWh/);
 await w.locator('summary').click();await w.locator('#se-hbc-cycle').fill('95');assert.ok(await w.locator('[data-hbc-error]').isVisible());assert.equal(await w.locator('[data-hbc-results]').isVisible(),false);
 await w.locator('button[type="reset"]').click();await p.waitForFunction(()=>document.querySelector('[data-hbc-required]').textContent==='8,33 kWh');assert.equal(await covered(10),'6 kWh');
 const layout=()=>p.evaluate(root=>{const w=document.querySelector(root);return {rootOverflow:w.scrollWidth>w.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,controls:[...w.querySelectorAll('input,button')].filter(e=>e.getBoundingClientRect().height>0).every(e=>e.getBoundingClientRect().height>=44)};},root);
 const tables=()=>p.evaluate(()=>[...document.querySelectorAll('article.se-content figure.wp-block-table')].map(e=>{const r=e.getBoundingClientRect();return {width:e.clientWidth,scroll:e.scrollWidth,overflow:getComputedStyle(e).overflowX,focusable:e.tabIndex===0,visible:r.width>0&&r.height>0,within:r.right<=innerWidth+2&&r.left>=-2,columns:e.querySelectorAll('thead th').length};}));
 report.mobile=await layout();assert.ok(!report.mobile.rootOverflow&&!report.mobile.pageOverflow&&report.mobile.controls,JSON.stringify(report.mobile));
 report.mobileTables=await tables();assert.equal(report.mobileTables.length,5);assert.ok(report.mobileTables.every(e=>e.visible&&e.within&&e.focusable&&e.overflow==='auto'&&e.columns>=3),JSON.stringify(report.mobileTables));
 const region=p.locator('article.se-content figure.wp-block-table').nth(2);await region.focus();await region.evaluate(e=>{e.scrollLeft=e.scrollWidth;});assert.ok(await region.evaluate(e=>e.scrollLeft>0));report.tableScrollVerified=true;
 await region.evaluate(e=>{e.scrollLeft=0;});await p.screenshot({path:'artifacts/household-capacity-page-mobile.png',fullPage:true});await w.screenshot({path:'artifacts/household-capacity-mobile-fixed.png'});
 await p.setViewportSize({width:1280,height:900});report.desktop=await layout();assert.ok(!report.desktop.rootOverflow&&!report.desktop.pageOverflow&&report.desktop.controls,JSON.stringify(report.desktop));report.desktopTables=await tables();assert.ok(report.desktopTables.every(e=>e.visible&&e.within),JSON.stringify(report.desktopTables));report.status='browser_verified';console.log('SOLAR_HOUSEHOLD_CAPACITY_MOBILE_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/solar-household-capacity-mobile-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
