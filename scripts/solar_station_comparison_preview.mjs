import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/';
const body=readFileSync('content/rewrites/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2.html','utf8');
mkdirSync('artifacts',{recursive:true});
const result={status:'not_verified',mode:'local_browser_draft_on_live_public_shell',wordpress_writes:0,affiliate_clicks:0,targets:[],viewports:[]};
let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:375,height:812},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE?r.continue():r.abort();});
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
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2&per_page=10&_fields=id,slug',{maxRedirects:0,timeout:25000});
 assert.equal(lookup.status(),200);
 const existing=await lookup.json();assert.ok(Array.isArray(existing));result.publicSlugMatches=existing.length;assert.equal(existing.length,0);
 const res=await page.goto(SITE+'/kolik-stoji-fotovoltaika/',{waitUntil:'domcontentloaded'});
 assert.equal(res.status(),200);
 const article=page.locator('article.se-content');
 assert.equal(await article.count(),1);
 await article.evaluate((el,body)=>{el.innerHTML='<h1>EcoFlow DELTA 3 Plus vs. Anker SOLIX C1000 Gen 2</h1>'+body;},body);
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('.se-station-comparison');
   const clone=root.cloneNode(true);clone.querySelectorAll('nav,style,svg,[aria-hidden="true"]').forEach(x=>x.remove());
   const visible=clone.textContent.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[];
   const nav=[...root.querySelectorAll('nav a')];
   const figures=[...root.querySelectorAll('figure')].map(e=>{const r=e.getBoundingClientRect();return {width:r.width,within:r.left>=-2&&r.right<=innerWidth+2,scroll:e.scrollWidth>e.clientWidth+2,overflow:getComputedStyle(e).overflowX};});
   return {width:innerWidth,visibleWords:visible.length,headingCount:root.querySelectorAll('h2').length,navValid:nav.every(a=>document.getElementById(new URL(a.href).hash.slice(1))),rootOverflow:root.scrollWidth>root.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,figures};
  });
  result.viewports.push(proof);console.log('PREVIEW '+JSON.stringify(proof));
  await page.screenshot({path:'artifacts/solar-station-comparison-preview-'+width+'.png',fullPage:true});
  assert.ok(proof.visibleWords>=1800);assert.equal(proof.headingCount,8);assert.ok(proof.navValid);assert.ok(!proof.rootOverflow&&!proof.pageOverflow);assert.ok(proof.figures.every(f=>f.within&&(!f.scroll||['auto','scroll'].includes(f.overflow))));
 }
 result.status='preview_browser_verified';
 console.log('SOLAR_STATION_COMPARISON_PREVIEW '+JSON.stringify(result));
}finally{writeFileSync('artifacts/solar-station-comparison-preview.json',JSON.stringify(result,null,2));if(browser)await browser.close();}
