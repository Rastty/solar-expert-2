import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/solarni-panel-na-karavan-200w/',dest='https://www.vselektro.eu/solarni-regulator-victron-energy-mppt-smartsolar-75v-15a/';
const report={status:'not_verified',mode:'public_production_no_injection',widths:[],wordpress_writes:0,affiliate_clicks:0,analytics_posts:0};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:900}});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js'))?r.continue():r.abort();});
 const page=await ctx.newPage();
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=solarni-panel-na-karavan-200w&_fields=id,link',{maxRedirects:0});assert.equal(lookup.status(),200);
 const posts=await lookup.json();assert.equal(posts.length,1);assert.equal(posts[0].id,1618);
 assert.equal((await page.goto(SITE+slug,{waitUntil:'domcontentloaded'})).status(),200);
 assert.equal(await page.locator('[data-se-caravan-panel-choice-v1]').count(),1);
 assert.equal(await page.locator('[data-se-caravan-mppt75-offer-v1]').count(),1);
 await page.waitForFunction(()=>window.SolarExpertAffiliate&&typeof window.SolarExpertAffiliate.baseMap==='function',null,{timeout:20000});
 const approved=await page.evaluate(()=>{const a=window.SolarExpertAffiliate.baseMap()['vselektro-eu'];if(!a)return false;const u=new URL(a);return u.protocol==='https:'&&u.hostname==='ehub.cz'&&u.pathname==='/system/scripts/click.php'&&!!u.searchParams.get('a_aid')&&!!u.searchParams.get('a_bid');});
 report.approvedMappingPresent=approved;assert.equal(approved,true);

 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('article.se-content')||document.querySelector('article'),s=document.querySelector('[data-se-caravan-mppt75-offer-v1]'),a=s.querySelector('a[data-se-product-id]'),u=new URL(a.href);
   const clone=root.cloneNode(true);clone.querySelectorAll('style,script,nav,svg,[aria-hidden="true"]').forEach(x=>x.remove());root.append(clone);const words=(clone.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length;clone.remove();
   const b=new URL(window.SolarExpertAffiliate.baseMap()['vselektro-eu']);const idsMatch=u.origin===b.origin&&u.pathname===b.pathname&&!!b.searchParams.get('a_aid')&&!!b.searchParams.get('a_bid')&&u.searchParams.get('a_aid')===b.searchParams.get('a_aid')&&u.searchParams.get('a_bid')===b.searchParams.get('a_bid');
   return {idsMatch,width:innerWidth,words,canonical:document.querySelector('link[rel=canonical]')?.href,sectionCount:document.querySelectorAll('[data-se-caravan-panel-choice-v1]').length,rootOverflow:root.scrollWidth>root.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,sectionOverflow:s.scrollWidth>s.clientWidth+2,ctaHeight:a.getBoundingClientRect().height,ctaWithin:a.getBoundingClientRect().right<=innerWidth+2,target:u.searchParams.get('desturl'),sponsored:a.rel.includes('sponsored'),disclosure:s.innerText.includes('Aktuální cenu a sklad tohoto modelu nemáme potvrzené'),crossLink:!!root.querySelector('a[href="/lifepo4-baterie-12v-100ah-srovnani/"]'),technical:s.innerText.includes('75 V')&&s.innerText.includes('18,34 A')&&s.innerText.includes('15 A')};
  });
  report.widths.push(proof);assert.equal(proof.canonical,SITE+slug);assert.equal(proof.sectionCount,1);assert.ok(proof.words>=1800&&!proof.rootOverflow&&!proof.pageOverflow&&!proof.sectionOverflow&&proof.ctaHeight>=44&&proof.ctaWithin&&proof.idsMatch&&proof.sponsored&&proof.disclosure&&proof.crossLink&&proof.technical);assert.equal(proof.target,dest);
 }
 const linked=await ctx.request.get(SITE+'/lifepo4-baterie-12v-100ah-srovnani/',{maxRedirects:0});assert.equal(linked.status(),200);
 report.status='browser_verified';console.log('SOLAR_CARAVAN_MPPT75_PREVIEW '+JSON.stringify(report));
}finally{writeFileSync('artifacts/caravan-mppt75-preview.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
