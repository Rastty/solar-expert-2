import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,writeFileSync,mkdirSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/lifepo4-baterie-12v-100ah-srovnani/';
const expected=['https://www.vselektro.eu/lifepo4-baterie-12v-100ah-epever-lfp1-28kwh12-8v-p65l2ev50/','https://www.vselektro.eu/lifepo4-baterie-12v-100ah-sunstone-power-slpo12-100n/'];
const report={status:'not_verified',mode:'live_article_and_local_offer_preview',widths:[],wordpress_writes:0,affiliate_clicks:0,analytics_posts:0};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:900}});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js'))?r.continue():r.abort();});
 const page=await ctx.newPage();
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=lifepo4-baterie-12v-100ah-srovnani&per_page=10&_fields=id,slug,link',{maxRedirects:0});assert.equal(lookup.status(),200);
 const posts=await lookup.json();assert.equal(posts.length,1);assert.equal(posts[0].id,1665);assert.equal(posts[0].link,SITE+slug);
 assert.equal((await page.goto(SITE+slug,{waitUntil:'domcontentloaded'})).status(),200);
 assert.equal(await page.locator('.se-lfp100-guide').count(),1);
 assert.equal(await page.locator('[data-se-lfp100-offers-v1]').count(),0);
 await page.waitForFunction(()=>window.SolarExpertAffiliate&&typeof window.SolarExpertAffiliate.baseMap==='function',{},{timeout:20000});
 const mapping=await page.evaluate(()=>{
  const a=window.SolarExpertAffiliate.baseMap()['vselektro-eu'];if(!a)return false;
  const u=new URL(a);return u.protocol==='https:'&&u.hostname==='ehub.cz'&&u.pathname==='/system/scripts/click.php'&&!!u.searchParams.get('a_aid')&&!!u.searchParams.get('a_bid');
 });
 report.approvedMappingPresent=mapping;
 const body=readFileSync('/tmp/lfp100-live-offers-'+(mapping?'approved':'fallback')+'.html','utf8');
 for(const mode of ['live','preview']){
  if(mode==='preview')await page.locator('article.se-content').evaluate((el,html)=>{const h=el.querySelector('h1')?.outerHTML||'';el.innerHTML=h+html;},body);
  for(const width of [375,1280]){
   await page.setViewportSize({width,height:900});
   const proof=await page.evaluate(({mode,expected,mapping})=>{
    const root=document.querySelector('.se-lfp100-guide'),s=root?.querySelector('[data-se-lfp100-offers-v1]');
    if(!root)throw Error('Missing article');const c=root.cloneNode(true);c.querySelectorAll('style,script,nav,svg,[aria-hidden="true"]').forEach(x=>x.remove());root.append(c);const words=(c.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length;c.remove();
    const links=s?[...s.querySelectorAll('a[data-se-product-id]')].map(a=>{const u=new URL(a.href);return {target:mapping?u.searchParams.get('desturl'):u.href,monetized:a.dataset.seMonetized,within:a.getBoundingClientRect().right<=innerWidth+2,height:a.getBoundingClientRect().height,rel:a.rel};}):[];
    return {mode,width:innerWidth,words,canonical:document.querySelector('link[rel=canonical]')?.href,headings:root.querySelectorAll('h2').length,nav:[...root.querySelectorAll('nav a')].length===9&&[...root.querySelectorAll('nav a')].every(a=>document.getElementById(new URL(a.href).hash.slice(1))),rootOverflow:root.scrollWidth>root.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,sectionOverflow:s?s.scrollWidth>s.clientWidth+2:false,links,rawMerchantCount:[...root.querySelectorAll('a')].filter(a=>new URL(a.href).hostname==='www.vselektro.eu').length,disclosure:s?s.innerText.includes('Aktuální sklad ani ceny nemáme potvrzené'):null};
   },{mode,expected,mapping});
   report.widths.push(proof);assert.equal(proof.canonical,SITE+slug);assert.ok(proof.words>=1800&&proof.headings===9&&proof.nav&&!proof.rootOverflow&&!proof.pageOverflow&&!proof.sectionOverflow);
   if(mode==='preview'){assert.deepEqual(proof.links.map(x=>x.target),expected);assert.ok(proof.links.every(x=>x.height>=44&&x.within&&x.rel.includes('sponsored')&&x.monetized===String(mapping)));assert.equal(proof.disclosure,true);if(mapping)assert.equal(proof.rawMerchantCount,0);}
   await page.screenshot({path:'artifacts/lfp100-'+mode+'-'+width+'.png',fullPage:true});
  }
 }
 report.status='browser_verified';console.log('SOLAR_LFP100_LIVE_REVIEW '+JSON.stringify(report));
}finally{writeFileSync('artifacts/lfp100-live-review.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
