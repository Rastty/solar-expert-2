import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
import {createHash} from 'node:crypto';
const SITE='https://solar-expert.cz',slug='/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/';
const sourceFile='content/rewrites/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2.html';
const body=readFileSync(sourceFile,'utf8');
const control=JSON.parse(readFileSync('ops/editorial-release.json','utf8'));
const manifestPath=control.manifest;
let manifest=null;
if(typeof manifestPath==='string' && /^ops\/editorial-manifests\/[a-z0-9-]+\.json$/.test(manifestPath)) manifest=JSON.parse(readFileSync(manifestPath,'utf8'));
const exactExistingUpdate=Boolean(manifest && control.enabled===true && manifest.kind==='post_update' && manifest.post_id===1669 &&
  manifest.slug===slug.slice(1,-1) && manifest.source_file===sourceFile &&
  manifest.source_sha256===createHash('sha256').update(body,'utf8').digest('hex') &&
  /^[0-9a-f]{64}$/.test(manifest.expected_current_sha256) && /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/.test(manifest.expected_modified_gmt));

mkdirSync('artifacts',{recursive:true});
const result={status:'not_verified',mode:'local_browser_draft_on_live_public_shell',wordpress_writes:0,affiliate_clicks:0,targets:[],viewports:[]};
let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:375,height:812},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE&&!/(collect|analytics|telemetry|track-event|conversion|click\.php)/i.test(u.pathname)?r.continue():r.abort();});
 const page=await ctx.newPage();
 // All server requests are GET, and candidate is inserted into the local DOM only.
 // Never click affiliate destinations or perform WordPress mutations.
 const destinations=[
  ['/solarni-sestava-na-chatu-pro-lednici/',null,false],
  ['/mppt-kalkulacka/',null,false],
  ['/solarni-sestava-na-chatu/',null,false],
  ['/sady-pro-solarni-napajeni-kompletni-pruvodce/','se-complete-kit-offers-title',true],
  ['/zalozni-zdroj-elektriny-pro-domacnost/',null,false],
  ['/jak-doporucujeme/',null,false] ];
 for(const [path,id,monetized] of destinations){
  const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded',timeout:30000});
  const proof=await page.evaluate(({id,monetized})=>({anchor:!id||!!document.getElementById(id),canonical:document.querySelector('link[rel=canonical]')?.href||null,offers:monetized?document.querySelectorAll('a[data-se-monetized="true"],a[data-se-lead-id],a[rel~="sponsored"]').length:null}),{id,monetized});
  const rec={path,status:res?.status(),...proof};
  result.targets.push(rec);
  console.log('TARGET '+JSON.stringify(rec));
  assert.equal(rec.status,200);assert.equal(rec.canonical,SITE+path);assert.ok(rec.anchor);if(monetized)assert.ok(rec.offers>0);
 }
 // Public slug lookup is useful evidence, not a substitute for the authenticated publisher preflight.
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2&per_page=10&_fields=id,slug,link,modified_gmt',{maxRedirects:0,timeout:25000});
 assert.equal(lookup.status(),200);
 const existing=await lookup.json();assert.ok(Array.isArray(existing));result.publicSlugMatches=existing.length;
 // Preserve CREATE absence check. Only an exact source-bound WP1669 UPDATE
 // can use the existing canonical; this is solely a read-only preview.
 if(exactExistingUpdate){
  assert.equal(existing.length,1);assert.equal(existing[0].id,1669);assert.equal(existing[0].slug,manifest.slug);
  assert.equal(existing[0].modified_gmt,manifest.expected_modified_gmt);assert.equal(existing[0].link,SITE+slug);
  result.mode='local_browser_exact_existing_wp1669_on_live_public_shell';
 }else{assert.equal(existing.length,0);}
 const res=await page.goto(SITE+(exactExistingUpdate?slug:'/kolik-stoji-fotovoltaika/'),{waitUntil:'domcontentloaded'});
 assert.equal(res.status(),200);
 const article=page.locator('article.se-content');
 assert.equal(await article.count(),1);
 if(exactExistingUpdate){
  assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+slug);
  assert.equal((await article.locator('h1').innerText()).trim(),manifest.title);
  await article.evaluate((el,body)=>{const h=el.querySelector('h1').outerHTML;el.innerHTML=h+body;},body);
 }else{await article.evaluate((el,body)=>{el.innerHTML='<h1>EcoFlow DELTA 3 Plus vs. Anker SOLIX C1000 Gen 2</h1>'+body;},body);}
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('.se-station-comparison');
   const clone=root.cloneNode(true);clone.querySelectorAll('nav,style,svg,[aria-hidden="true"]').forEach(x=>x.remove());
   const visible=clone.textContent.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[];
   const nav=[...root.querySelectorAll('nav a')];
   const figures=[...root.querySelectorAll('figure')].map(e=>{const r=e.getBoundingClientRect();return {width:r.width,within:r.left>=-2&&r.right<=innerWidth+2,scroll:e.scrollWidth>e.clientWidth+2,overflow:getComputedStyle(e).overflowX};});
   const ctas=[...root.querySelectorAll('a[href*="awinmid=59181"]')].map(a=>{const b=a.getBoundingClientRect();return {href:a.href,rel:a.rel,height:b.height,within:b.left>=-2&&b.right<=innerWidth+2};});
   return {width:innerWidth,visibleWords:visible.length,headingCount:root.querySelectorAll('h2').length,navValid:nav.every(a=>document.getElementById(new URL(a.href).hash.slice(1))),rootOverflow:root.scrollWidth>root.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,figures,ctas,oldVariant:root.querySelectorAll('a[href*="49573797495127"]').length,neutralPlus:root.querySelectorAll('a[href*="variant=49573797593431"]').length,video:root.querySelectorAll('a[href*="BCAUgrl6BEA"]').length};
  });
  result.viewports.push(proof);console.log('PREVIEW '+JSON.stringify(proof));
  await page.screenshot({path:'artifacts/solar-station-comparison-preview-'+width+'.png',fullPage:true});
  assert.ok(proof.visibleWords>=1800);assert.equal(proof.headingCount,8);assert.ok(proof.navValid);assert.ok(!proof.rootOverflow&&!proof.pageOverflow);assert.ok(proof.figures.every(f=>f.within&&(!f.scroll||['auto','scroll'].includes(f.overflow))));
  if(exactExistingUpdate&&manifest.operation_id==='solar-ecoflow-plus-wp1669-20261229-v1'){
   assert.equal(proof.oldVariant,0);assert.equal(proof.neutralPlus,2);assert.equal(proof.video,1);assert.equal(proof.ctas.length,1);
   const offer=proof.ctas[0],u=new URL(offer.href);
   assert.equal(u.hostname,'www.awin1.com');assert.equal(u.searchParams.get('awinmid'),'59181');assert.equal(u.searchParams.get('awinaffid'),'3044971');assert.equal(u.searchParams.get('clickref'),'solar_web_delta3plus');assert.equal(u.searchParams.get('ued'),'https://eu.ecoflow.com/products/delta-3-series-portable-power-station?variant=49573797593431');assert.ok(offer.rel.split(' ').includes('sponsored')&&offer.within&&offer.height>=44);
  }
 }
 result.status='preview_browser_verified';
 console.log('SOLAR_STATION_COMPARISON_PREVIEW '+JSON.stringify(result));
}finally{writeFileSync('artifacts/solar-station-comparison-preview.json',JSON.stringify(result,null,2));if(browser)await browser.close();}
