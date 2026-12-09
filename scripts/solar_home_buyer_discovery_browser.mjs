import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',live=process.argv.includes('--live');
const php=readFileSync('content/snippets/offgrid-entry-points-v3.php','utf8');
const previous=readFileSync('content/snippets/offgrid-entry-points-v2.php','utf8');
const block=php.match(/<section class="se-tool" data-se-home-buyer-discovery-v1="1"[^>]*>.*?<\/section>/s)[0];
const old=previous.match(/<section class="se-tool" data-se-home-buyer-discovery-v1="1"[^>]*>.*?<\/section>/s)[0];
const targets=['/zalozni-zdroj-elektriny-pro-domacnost/','/lifepo4-baterie-12v-100ah-srovnani/','/solarni-panel-pro-wifi-kameru-a-router-na-chate/','/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/'];
const report={status:'not_verified',mode:live?'public_production':'local_exact_home_insertion',viewports:[],targets:[],affiliate_clicks:0,wordpress_writes:0};let browser;
mkdirSync('artifacts',{recursive:true});
try{
 browser=await chromium.launch();
 for(const width of [375,1280]){
  const ctx=await browser.newContext({viewport:{width,height:900},serviceWorkers:'block'});
  await ctx.route('**/*',async r=>{
   const q=r.request(),u=new URL(q.url());
   if(q.method()!=='GET'||u.origin!==SITE||/(collect|analytics|telemetry|track-event|conversion|click\.php)/i.test(u.pathname))return r.abort();
   if(!live&&q.isNavigationRequest()&&u.pathname==='/'){
    const res=await r.fetch(),html=await res.text();
    assert.equal(html.split(old).length,2,'Exact existing native card must appear once');
    assert.ok(!html.includes(targets[3]),'New comparison already linked');
    return r.fulfill({response:res,body:html.replace(old,()=>block)});
   }
   return r.continue();
  });
  const page=await ctx.newPage();const res=await page.goto(SITE+'/?solar_home_buyer_discovery=20261209',{waitUntil:'domcontentloaded'});assert.equal(res.status(),200);
  const el=page.locator('[data-se-home-buyer-discovery-v1="1"]');assert.equal(await el.count(),1);
  assert.equal(await page.locator('[data-se-offgrid-entry-points-v1="home"]').count(),1);
  assert.equal(await page.locator('#builder').count(),1);
  const proof=await el.evaluate(e=>{const r=e.getBoundingClientRect();return {width:innerWidth,grid:e.parentElement.classList.contains('se-tools'),within:r.left>=-2&&r.right<=innerWidth+2,overflow:e.scrollWidth>e.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,links:[...e.querySelectorAll('a')].map(a=>({href:a.getAttribute('href'),height:a.getBoundingClientRect().height}))};});
  report.viewports.push(proof);assert.ok(proof.grid&&proof.within&&!proof.overflow&&!proof.pageOverflow);assert.deepEqual(proof.links.map(x=>x.href),targets);assert.ok(proof.links.every(x=>x.height>=44));
  await el.screenshot({path:'artifacts/home-buyer-discovery-'+width+'.png'});
  if(width===375)for(const path of targets){const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded'});assert.equal(res.status(),200);assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+path);assert.equal(await page.locator('[data-se-home-buyer-discovery-v1="1"]').count(),0);if(path===targets[3]){assert.equal(await page.locator('article .se-station-comparison #srovnani').count(),1);assert.equal(await page.locator('article .se-station-comparison #nakup').count(),1);assert.ok(await page.locator('article .se-station-comparison a[href*="/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-complete-kit-offers-title"]').count()>0);}report.targets.push({path,status:200});}
  await ctx.close();
 }
 report.status='browser_verified';console.log('HOME_BUYER_DISCOVERY_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/home-buyer-discovery-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
