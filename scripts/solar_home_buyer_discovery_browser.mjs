import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {execFileSync} from 'node:child_process';
import {mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',CATEGORY='/category/solarni-panely/',live=process.argv.includes('--live');
const targets=['/zalozni-zdroj-elektriny-pro-domacnost/','/lifepo4-baterie-12v-100ah-srovnani/','/solarni-panel-pro-wifi-kameru-a-router-na-chate/','/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/'];
const balcony='/solarni-panely-na-balkone-je-to-mozne/',voltage='/ostrovni-fotovoltaika-12v-24v-nebo-48v/',categoryTargets=[...targets,balcony,voltage],legacy='/instalace-malych-fotovoltaickych-systemu-na-balkony-je-popularni-v-nekolika-zemich/';
const marker='[data-se-offgrid-entry-points-v1="category"]';
const report={status:'not_verified',mode:live?'public_production':'local_exact_category_php_transform',viewports:[],targets:[],affiliate_clicks:0,wordpress_writes:0};let browser;
mkdirSync('artifacts',{recursive:true});
try{
 browser=await chromium.launch();
 for(const width of [375,1280]){
  const ctx=await browser.newContext({viewport:{width,height:900},serviceWorkers:'block'});
  await ctx.route('**/*',async r=>{
   const q=r.request(),u=new URL(q.url());
   if(q.method()!=='GET'||u.origin!==SITE||/(collect|analytics|telemetry|track-event|conversion|click\.php)/i.test(u.pathname))return r.abort();
   if(!live&&q.isNavigationRequest()&&u.pathname===CATEGORY){
    const res=await r.fetch(),html=await res.text();
    const old=html.match(/<section data-se-offgrid-entry-points-v1="category"[^>]*>[\s\S]*?<\/section>/g);assert.equal(old?.length,1);const native=html.replace("\n"+old[0]+"\n","");assert.notEqual(native,html);
    const out=execFileSync('php',['-r','function is_category($slug){return $slug==="solarni-panely";} function is_paged(){return false;} function is_front_page(){return false;} function is_page($x){return false;} function add_action(...$a){} eval(file_get_contents("content/snippets/offgrid-entry-points-v6.php")); echo solar_expert_offgrid_entry_points_v1_render(stream_get_contents(STDIN));'],{input:native,encoding:'utf8',maxBuffer:3000000});
    assert.notEqual(out,html,'Actual category HTML must match exact PHP source');
    const withNative=native.replace('</body>','<a href="'+voltage+'">Native archive link</a></body>');
    const duplicateProof=execFileSync('php',['-r','function is_category($slug){return $slug==="solarni-panely";} function is_paged(){return false;} function is_front_page(){return false;} function is_page($x){return false;} function add_action(...$a){} eval(file_get_contents("content/snippets/offgrid-entry-points-v6.php")); echo solar_expert_offgrid_entry_points_v1_render(stream_get_contents(STDIN));'],{input:withNative,encoding:'utf8',maxBuffer:3000000});
    const dedup=duplicateProof.match(/<section data-se-offgrid-entry-points-v1="category"[^>]*>[\s\S]*?<\/section>/g);
    assert.equal(dedup?.length,1);assert.deepEqual([...dedup[0].matchAll(/href="([^"]+)"/g)].map(x=>x[1]),categoryTargets.slice(0,-1));
    assert.equal(duplicateProof.replace('\n'+dedup[0]+'\n',''),withNative);report.futureNativeDedupVerified=true;
    const block=out.match(/<section data-se-offgrid-entry-points-v1="category"[^>]*>[\s\S]*?<\/section>/g);
    assert.equal(block?.length,1);
    assert.equal(out.replace('\n'+block[0]+'\n',''),native,'Only insert scoped section; preserve original HTML');
    return r.fulfill({response:res,body:out});
   }
   return r.continue();
  });
  const page=await ctx.newPage();const res=await page.goto(SITE+CATEGORY+'?solar_home_buyer_discovery=20261209',{waitUntil:'domcontentloaded'});assert.equal(res.status(),200);
  assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+CATEGORY);
  const el=page.locator(marker);assert.equal(await el.count(),1);
  const proof=await el.evaluate(e=>{const r=e.getBoundingClientRect();return {width:innerWidth,within:r.left>=-2&&r.right<=innerWidth+2,overflow:e.scrollWidth>e.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,links:[...e.querySelectorAll('a')].map(a=>({href:a.getAttribute('href'),height:a.getBoundingClientRect().height}))};});
  report.viewports.push(proof);assert.ok(proof.within&&!proof.overflow&&!proof.pageOverflow);assert.deepEqual(proof.links.map(x=>x.href),categoryTargets);assert.ok(proof.links.every(x=>x.height>=44));
  await el.screenshot({path:'artifacts/home-buyer-discovery-category-'+width+'.png'});
  for(const [path,kind] of [['/','home'],['/solarni-sestava-na-chatu/','builder'],['/category/tepelna-cerpadla/','other']]){
   const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded'});assert.equal(res.status(),200);assert.equal(await page.locator(marker).count(),0);
   if(kind==='home'){assert.equal(await page.locator('[data-se-offgrid-entry-points-v1="home"]').count(),1);assert.deepEqual(await page.locator('[data-se-home-buyer-discovery-v1="1"] a').evaluateAll(a=>a.map(x=>x.getAttribute('href'))),targets);}
   if(kind==='builder')assert.equal(await page.locator('[data-se-offgrid-entry-points-v1="builder"]').count(),1);
  }
  if(width===375)for(const path of categoryTargets){const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded'});assert.equal(res.status(),200);assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+path);assert.equal(await page.locator(marker).count(),0);report.targets.push({path,status:200});}
  const newRes=await page.goto(SITE+voltage,{waitUntil:'domcontentloaded'});assert.equal(newRes.status(),200);
  assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+voltage);
  const article=page.locator('article.se-content .se-voltage-guide');assert.equal(await article.count(),1);
  const v=await article.evaluate(e=>{const words=(e.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length;
   return {width:innerWidth,words,headings:e.querySelectorAll('h2').length,tables:[...e.querySelectorAll('table')].map(t=>{const r=t.getBoundingClientRect();return r.left>=-2&&r.right<=innerWidth+2&&t.scrollWidth<=t.clientWidth+2;}),overflow:e.scrollWidth>e.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,nav:[...e.querySelectorAll('nav a')].every(a=>new URL(a.href).pathname==='/ostrovni-fotovoltaika-12v-24v-nebo-48v/'&&document.getElementById(new URL(a.href).hash.slice(1))),navCount:e.querySelectorAll('nav a').length};});
  assert.ok(v.words>=1850&&v.headings===9&&v.tables.length===4&&v.tables.every(Boolean)&&!v.overflow&&!v.pageOverflow&&v.nav&&v.navCount===9);(report.voltageViewports??=[]).push(v);
  await page.screenshot({path:'artifacts/home-buyer-discovery-voltage-'+width+'.png',fullPage:true});
  const oldRes=await page.goto(SITE+legacy,{waitUntil:'domcontentloaded'});assert.equal(oldRes.status(),200);const bridge=page.locator('article.se-content a[href="'+balcony+'"]');assert.equal(await bridge.count(),1);assert.ok(await bridge.isVisible());assert.ok(await page.locator('article.se-content form').count()>0);assert.ok(await page.locator('article.se-content img[src*="andreas-gucklhorn"]').count()>0);report.legacyBridgeVerified=true;
  await ctx.close();
 }
 report.status='browser_verified';console.log('HOME_BUYER_DISCOVERY_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/home-buyer-discovery-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
