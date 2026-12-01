import {chromium} from 'playwright';
import assert from 'node:assert/strict';
import {mkdirSync,writeFileSync} from 'node:fs';
const origin='https://solar-expert.cz',source='/solarni-sestava-na-chatu/';
const targets=[
 {id:'panel400',path:'/jakou-baterii-k-solarnimu-panelu-400w/',anchor:'#se-b400-recharge-title',root:'[data-se-battery400-recharge-v1]',fields:['se-br-load','se-br-idle','se-br-sun','se-br-days'],values:[1448,0,2.8,1]},
 {id:'panel800',path:'/jakou-baterii-a-mppt-k-solarnim-panelum-800w/',anchor:'#se-800-bank-title',root:'[data-se-800wp-bank-sizing-v1]',fields:['se-bank-energy','se-bank-days','se-bank-power','se-bank-idle'],values:[1448,1,187,0]},
 {id:'kit',path:'/sady-pro-solarni-napajeni-kompletni-pruvodce/',anchor:'#se-kit-choice-title',root:'[data-se-complete-kit-choice-v1]',fields:['se-kc-energy','se-kc-power','se-kc-sun','se-kc-days'],values:[1.448,187,2.8,1]}
];
const report={status:'not_verified',mode:'live_no_injection',journeys:[],external_merchant_requests_delivered:0,wordpress_writes:0,affiliate_clicks:0,analytics_writes_delivered:0};
let browser,stage='startup';
try{
 browser=await chromium.launch({headless:true});
 for(const width of [390,1280]){
  const context=await browser.newContext({viewport:{width,height:900},serviceWorkers:'block'});
  await context.route('**/*',async route=>{
   const req=route.request();let u;try{u=new URL(req.url());}catch(_){return route.abort();}
   const alpine=u.origin==='https://cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js';
   if(req.method()==='GET'&&(u.origin===origin||alpine)&&!/(collect|analytics|telemetry|track-event|conversion|click\.php)/i.test(u.pathname))return route.continue();
   return route.abort();
  });
  const page=await context.newPage();
  for(const t of targets){
   stage=width+':'+t.id+':builder';
   const res=await page.goto(origin+source,{waitUntil:'domcontentloaded',timeout:45000});assert.equal(res.status(),200);
   await page.waitForFunction(()=>Boolean(window.Alpine?.$data)&&typeof window.Alpine.$data(document.querySelector('#builder'))?.preset==='function',null,{timeout:35000});
   const button=page.locator('[data-se-kit-transfer-button="'+t.id+'"]');
   await button.waitFor({state:'attached',timeout:10000});
   assert.equal(await button.isVisible(),false,'No personalized handoff before personal result');
   await page.getByRole('button',{name:/Chata \/ zahradní domek/}).click();
   await page.locator('#builder button[data-se-builder-custom-fast="v1"]').click();
   await page.waitForFunction(()=>{const s=window.Alpine.$data(document.querySelector('#builder'));return s.step===4&&s.previewMode===false&&s.result?.energyWh===1448;},null,{timeout:15000});
   const result=await page.evaluate(()=>{const s=window.Alpine.$data(document.querySelector('#builder'));return {wh:s.result.energyWh,power:s.result.runningWatts,sun:s.result.psh,days:s.autonomy};});
   assert.deepEqual(result,{wh:1448,power:187,sun:2.8,days:1});
   await button.waitFor({state:'visible',timeout:10000});
   assert.ok(await button.isEnabled());
   const box=await button.boundingBox();assert.ok(box&&box.height>=44&&box.x>=-1&&box.x+box.width<=width+1,'Button fits viewport');
   stage=width+':'+t.id+':transfer';
   await Promise.all([page.waitForURL(origin+t.path+t.anchor,{timeout:30000}),button.click()]);
   const note=page.locator(t.root+' [data-se-kit-transfer-note="'+t.id+'"]');
   await note.waitFor({state:'visible',timeout:10000});
   for(let i=0;i<t.fields.length;i++)assert.equal(Number(await page.locator('#'+t.fields[i]).inputValue()),t.values[i]);
   assert.equal(await page.evaluate(()=>sessionStorage.getItem('se-builder-kit-handoff-v1')),null);
   const fit=await page.locator(t.root).evaluate(el=>({width:el.clientWidth,scroll:el.scrollWidth,right:el.getBoundingClientRect().right,left:el.getBoundingClientRect().left}));
   assert.ok(fit.scroll<=fit.width+2&&fit.right<=width+2&&fit.left>=-2,'Calculator fits viewport');
   await page.reload({waitUntil:'domcontentloaded'});
   assert.equal(await note.count(),0,'Single use only');
   report.journeys.push({width,target:t.id,values:t.values,passed:true});
  }
  await context.close();
 }
 report.status='browser_verified';
}catch(e){report.failure_stage=stage;report.failure_message=String(e?.message||e).split('\n')[0].slice(0,200);}
finally{if(browser)await browser.close();mkdirSync('artifacts',{recursive:true});writeFileSync('artifacts/solar-builder-battery-handoff-browser.json',JSON.stringify(report,null,2)+'\n');console.log('SOLAR_BUILDER_BATTERY_HANDOFF_BROWSER status='+report.status+' verified_journeys='+report.journeys.length+' failure_stage='+(report.failure_stage||'none'));}
if(report.status!=='browser_verified')process.exitCode=1;
