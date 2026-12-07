import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/lifepo4-baterie-12v-100ah-srovnani/';
const expected=['https://www.vselektro.eu/lifepo4-baterie-12v-100ah-epever-lfp1-28kwh12-8v-p65l2ev50/','https://www.vselektro.eu/lifepo4-baterie-12v-100ah-sunstone-power-slpo12-100n/'];
const report={status:'not_verified',mode:'public_production_no_injection',widths:[],wordpress_writes:0,affiliate_clicks:0,analytics_posts:0};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:900}});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js'))?r.continue():r.abort();});
 const page=await ctx.newPage(),errors=[];page.on('pageerror',e=>errors.push(String(e.message)));
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=lifepo4-baterie-12v-100ah-srovnani&per_page=10&_fields=id,slug,link',{maxRedirects:0});assert.equal(lookup.status(),200);
 const posts=await lookup.json();assert.equal(posts.length,1);assert.equal(posts[0].id,1665);assert.equal(posts[0].link,SITE+slug);
 assert.equal((await page.goto(SITE+slug,{waitUntil:'domcontentloaded'})).status(),200);
 await page.waitForFunction(()=>window.SolarExpertAffiliate&&typeof window.SolarExpertAffiliate.baseMap==='function',null,{timeout:20000});
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(expected=>{
   const root=document.querySelector('.se-lfp100-guide'),sections=root?.querySelectorAll('[data-se-lfp100-offers-v1]');
   if(!root||sections.length!==1)throw Error('Missing or duplicated live article offer section');
   const s=sections[0],base=new URL(window.SolarExpertAffiliate.baseMap()['vselektro-eu']);
   const clone=root.cloneNode(true);clone.querySelectorAll('style,script,nav,svg,[aria-hidden="true"]').forEach(x=>x.remove());root.append(clone);const words=(clone.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length;clone.remove();
   const links=[...root.querySelectorAll('a')],cards=[...s.querySelectorAll('a[data-se-product-id]')];
   function describe(a){const u=new URL(a.href);return {target:u.searchParams.get('desturl'),approvedIdsMatch:base.protocol==='https:'&&base.hostname==='ehub.cz'&&base.pathname==='/system/scripts/click.php'&&u.protocol===base.protocol&&u.hostname===base.hostname&&u.pathname===base.pathname&&!!base.searchParams.get('a_aid')&&!!base.searchParams.get('a_bid')&&u.searchParams.get('a_aid')===base.searchParams.get('a_aid')&&u.searchParams.get('a_bid')===base.searchParams.get('a_bid'),sponsored:a.rel.includes('sponsored'),height:a.getBoundingClientRect().height,within:a.getBoundingClientRect().right<=innerWidth+2&&a.getBoundingClientRect().left>=-2,monetized:a.dataset.seMonetized};}
   const tracked=links.filter(a=>expected.includes(new URL(a.href).searchParams.get('desturl'))).map(describe);
   return {width:innerWidth,words,canonical:document.querySelector('link[rel=canonical]')?.href,headings:root.querySelectorAll('h2').length,nav:[...root.querySelectorAll('nav a')].length===9&&[...root.querySelectorAll('nav a')].every(a=>document.getElementById(new URL(a.href).hash.slice(1))),rootOverflow:root.scrollWidth>root.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,sectionOverflow:s.scrollWidth>s.clientWidth+2,cards:cards.map(describe),tracked,rawMerchantCount:links.filter(a=>['www.vselektro.eu','vselektro.eu'].includes(new URL(a.href).hostname)).length,disclosure:s.innerText.includes('Aktuální sklad ani ceny nemáme potvrzené')};
  },expected);
  report.widths.push(proof);assert.equal(proof.canonical,SITE+slug);
  assert.ok(proof.words>=1800&&proof.headings===9&&proof.nav&&!proof.rootOverflow&&!proof.pageOverflow&&!proof.sectionOverflow);
  assert.deepEqual(proof.cards.map(x=>x.target),expected);assert.ok(proof.cards.every(x=>x.approvedIdsMatch&&x.sponsored&&x.height>=44&&x.within&&x.monetized==='true'));
  assert.equal(proof.tracked.length,3);assert.ok(proof.tracked.every(x=>x.approvedIdsMatch&&x.sponsored));assert.equal(proof.rawMerchantCount,0);assert.equal(proof.disclosure,true);
  await page.screenshot({path:'artifacts/lfp100-production-'+width+'.png',fullPage:true});
 }
 assert.equal(errors.length,0);
 report.status='browser_verified';console.log('SOLAR_LFP100_AFFILIATE_LIVE '+JSON.stringify(report));
}finally{writeFileSync('artifacts/lfp100-production-proof.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
