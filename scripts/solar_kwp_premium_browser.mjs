import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/co-je-1-kwp/';
const body=readFileSync('/tmp/solar-kwp-premium-preview.html','utf8');
mkdirSync('artifacts',{recursive:true});
const result={status:'not_verified',mode:'local_browser_draft_on_actual_public_shell_with_existing_PHP_filters',wordpress_writes:0,affiliate_clicks:0,targets:[],viewports:[]};let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:375,height:812},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE?r.continue():r.abort();});
 const page=await ctx.newPage();
 const destinations=[['/kolik-vyrobi-fotovoltaika-za-hodinu/',null,false],['/kolik-vyrobi-fotovoltaika-za-rok/',null,false],['/fotovoltaika-vykon-na-m2/',null,false],['/velikost-rozmery-a-hmotnost-solarnich-panelu/',null,false],['/solarni-sestava-na-chatu/',null,false],['/vyber-baterii/',null,false],['/jakou-baterii-a-mppt-k-solarnim-panelum-800w/',null,false],['/mppt-kalkulacka/',null,false],['/kolik-stoji-fotovoltaika/','kontrola-domovni-fve',true],['/sady-pro-solarni-napajeni-kompletni-pruvodce/','se-complete-kit-offers-title',true],['/jak-doporucujeme/',null,false]];
 for(const [path,id,monetized] of destinations){
  const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded',timeout:30000});
  const proof=await page.evaluate(({id,monetized})=>({anchor:!id||!!document.getElementById(id),canonical:document.querySelector('link[rel=canonical]')?.href||null,offers:monetized?document.querySelectorAll('a[data-se-monetized="true"],a[data-se-lead-id],a[rel~="sponsored"]').length:null}),{id,monetized});
  const rec={path,status:res?.status(),...proof};result.targets.push(rec);console.log('TARGET '+JSON.stringify(rec));assert.equal(rec.status,200);assert.equal(rec.canonical,SITE+path);assert.ok(rec.anchor);if(monetized)assert.ok(rec.offers>0);
 }
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=co-je-1-kwp&per_page=10&_fields=id,slug,link,modified_gmt,title',{maxRedirects:0,timeout:25000});assert.equal(lookup.status(),200);
 const existing=await lookup.json();assert.ok(Array.isArray(existing)&&existing.length===1&&existing[0].link===SITE+slug);result.publicPost=existing[0];console.log('PUBLIC_POST '+JSON.stringify(existing[0]));
 const res=await page.goto(SITE+slug,{waitUntil:'domcontentloaded'});assert.equal(res.status(),200);
 const article=page.locator('article.se-content');assert.equal(await article.count(),1);
 const baseline=await article.evaluate(el=>({title:el.querySelector('h1')?.textContent,words:(el.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length,canonical:document.querySelector('link[rel=canonical]')?.href,markers:[el.querySelectorAll('[data-se-kwp-cabin-balance]').length,el.querySelectorAll('[data-se-qualified-kit-entry-v1]').length]}));result.baseline=baseline;console.log('BASELINE '+JSON.stringify(baseline));assert.deepEqual(baseline.markers,[1,1]);assert.equal(baseline.canonical,SITE+slug);
 await article.evaluate((el,body)=>{const h=el.querySelector('h1');el.innerHTML=(h?h.outerHTML:'')+body;},body);
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('.se-kwp-premium-guide');
   const clone=root.cloneNode(true);clone.querySelectorAll('nav,style,svg,[aria-hidden="true"]').forEach(x=>x.remove());root.append(clone);const words=(clone.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length;clone.remove();
   const nav=[...root.querySelectorAll('nav a')];const figures=[...root.querySelectorAll('figure')].map(e=>{const r=e.getBoundingClientRect();return {width:r.width,within:r.left>=-2&&r.right<=innerWidth+2,scroll:e.scrollWidth>e.clientWidth+2,overflow:getComputedStyle(e).overflowX};});
   return {width:innerWidth,words,headings:root.querySelectorAll('h2').length,navValid:nav.length===9&&nav.every(a=>document.getElementById(new URL(a.href).hash.slice(1))),rootOverflow:root.scrollWidth>root.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,figures,markers:[root.querySelectorAll('[data-se-kwp-cabin-balance]').length,root.querySelectorAll('[data-se-qualified-kit-entry-v1]').length],canonical:document.querySelector('link[rel=canonical]')?.href,title:document.querySelector('article.se-content h1')?.textContent};
  });
  result.viewports.push(proof);console.log('KWP_PREMIUM_PREVIEW '+JSON.stringify(proof));
  await page.screenshot({path:'artifacts/solar-kwp-premium-preview-'+width+'.png',fullPage:true});
  assert.ok(proof.words>=1800);assert.equal(proof.headings,10);assert.ok(proof.navValid);assert.ok(!proof.rootOverflow&&!proof.pageOverflow);assert.ok(proof.figures.every(f=>f.within&&(!f.scroll||['auto','scroll'].includes(f.overflow))));assert.deepEqual(proof.markers,[1,1]);assert.equal(proof.canonical,SITE+slug);assert.equal(proof.title,baseline.title);
 }
 result.status='preview_browser_verified';console.log('SOLAR_KWP_PREMIUM_REVIEW '+JSON.stringify(result));
}finally{writeFileSync('artifacts/solar-kwp-premium-preview.json',JSON.stringify(result,null,2));if(browser)await browser.close();}
