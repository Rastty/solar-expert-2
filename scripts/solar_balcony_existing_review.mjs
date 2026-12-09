import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/solarni-panely-na-balkone-je-to-mozne/';
const body=readFileSync('content/rewrites/solarni-panely-na-balkone-je-to-mozne.html','utf8');
const live=process.argv.includes('--live'),image=SITE+'/wp-content/uploads/2023/07/solar-system-2939560_640.jpg';
const report={status:'not_verified',mode:live?'public_production':'existing_canonical_local_preview_on_own_public_shell',wordpress_writes:0,affiliate_clicks:0,targets:[],viewports:[]};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:375,height:900},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE&&!/(collect|analytics|telemetry|track-event|conversion|click\.php)/i.test(u.pathname)?r.continue():r.abort();});
 const page=await ctx.newPage();
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=solarni-panely-na-balkone-je-to-mozne&per_page=10&_fields=id,slug,link,modified_gmt,featured_media',{maxRedirects:0});
 assert.equal(lookup.status(),200);const rows=await lookup.json();assert.equal(rows.length,1);assert.equal(rows[0].id,1213);assert.equal(rows[0].featured_media,1150);if(!live)assert.equal(rows[0].modified_gmt,'2024-12-23T05:52:10');report.existingId=1213;
 for(const [path,id,monetized] of [['/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/','nakup',false],['/zalozni-zdroj-elektriny-pro-domacnost/',null,true],['/navratnost-fotovoltaicke-elektrarny-v-bytovem-dome/',null,false],['/sady-pro-solarni-napajeni-kompletni-pruvodce/','se-complete-kit-offers-title',true],['/lifepo4-baterie-12v-100ah-srovnani/','se-lfp100-offers-title',true],['/mppt-kalkulacka/',null,false],['/jak-doporucujeme/',null,false],['/solarni-panel-definice-a-fakta/',null,false],['/kolik-stoji-fotovoltaika/',null,true]]){
  const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded',timeout:30000});
  const proof=await page.evaluate(({id,monetized})=>({canonical:document.querySelector('link[rel=canonical]')?.href,anchor:!id||!!document.getElementById(id),offers:monetized?document.querySelectorAll('a[rel~="sponsored"],a[data-se-lead-id],a[data-se-monetized="true"]').length:null}),{id,monetized});
  report.targets.push({path,status:res.status(),...proof});assert.equal(res.status(),200);assert.equal(proof.canonical,SITE+path);assert.ok(proof.anchor);if(monetized)assert.ok(proof.offers>0);
 }
 assert.equal((await page.goto(SITE+slug,{waitUntil:'domcontentloaded'})).status(),200);
 assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+slug);
 const article=page.locator('article.se-content');assert.equal(await article.count(),1);
 const originalTitle=await article.locator('h1').innerText();assert.equal(originalTitle.trim(),'Solární panely na balkóně: je to možné?');assert.equal(await article.locator('img[src="'+image+'"]').count(),1);if(!live)await article.evaluate((el,body)=>{const h=el.querySelector('h1').outerHTML;el.innerHTML=h+body;},body);
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const photo=article.locator('.se-balcony-guide img[src="'+image+'"]');assert.equal(await photo.count(),1);await photo.scrollIntoViewIfNeeded();await photo.evaluate(e=>e.decode());assert.ok(await photo.evaluate(e=>e.complete&&e.naturalWidth>0));
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('.se-balcony-guide'),c=root.cloneNode(true);c.querySelectorAll('nav,style,script,[aria-hidden="true"]').forEach(x=>x.remove());
   const words=(c.textContent.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length,nav=[...root.querySelectorAll('nav a')];
   const figures=[...root.querySelectorAll('figure')].map(e=>{const r=e.getBoundingClientRect();return {within:r.left>=-2&&r.right<=innerWidth+2,scroll:e.scrollWidth>e.clientWidth+2,overflow:getComputedStyle(e).overflowX};});
   return {width:innerWidth,words,headings:root.querySelectorAll('h2').length,navValid:nav.length===9&&nav.every(a=>new URL(a.href).pathname==='/solarni-panely-na-balkone-je-to-mozne/'&&document.getElementById(new URL(a.href).hash.slice(1))),pageOverflow:document.documentElement.scrollWidth>innerWidth+2,rootOverflow:root.scrollWidth>root.clientWidth+2,figures,ctaHeight:root.querySelector('.se-btn-primary').getBoundingClientRect().height};
  });
  report.viewports.push(proof);console.log('BALCONY_VIEWPORT '+JSON.stringify(proof));assert.ok(proof.words>=1800&&proof.headings===9&&proof.navValid&&!proof.pageOverflow&&!proof.rootOverflow&&proof.ctaHeight>=44);assert.ok(proof.figures.every(f=>f.within&&(!f.scroll||['auto','scroll'].includes(f.overflow))));
  await page.screenshot({path:'artifacts/balcony-buyer-'+width+'.png',fullPage:true});
 }
 report.status='browser_verified';console.log('SOLAR_BALCONY_REVIEW '+JSON.stringify(report));
}finally{writeFileSync('artifacts/balcony-buyer-review.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
