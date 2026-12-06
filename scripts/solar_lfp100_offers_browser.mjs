import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/lifepo4-baterie-12v-100ah-srovnani/';
const report={status:'not_verified',mode:'local_php_fixture_on_public_shell',widths:[],wordpress_writes:0,affiliate_clicks:0,analytics_posts:0};let browser;
mkdirSync('artifacts',{recursive:true});
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:900}});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE?r.continue():r.abort();});
 const page=await ctx.newPage();const res=await page.goto(SITE+'/kolik-stoji-fotovoltaika/',{waitUntil:'domcontentloaded',timeout:30000});assert.equal(res.status(),200);
 const existing=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=lifepo4-baterie-12v-100ah-srovnani&per_page=10&_fields=id,slug',{maxRedirects:0});assert.equal(existing.status(),200);assert.deepEqual(await existing.json(),[]);
 const body=readFileSync('/tmp/lfp100-offers-preview.html','utf8');
 const fixture=readFileSync('/tmp/lfp100-offers-approved-fixture.html','utf8');
 const expected=['https://www.vselektro.eu/lifepo4-baterie-12v-100ah-epever-lfp1-28kwh12-8v-p65l2ev50/','https://www.vselektro.eu/lifepo4-baterie-12v-100ah-sunstone-power-slpo12-100n/'];
 await page.locator('article.se-content').evaluate((el,html)=>{el.innerHTML='<h1>LiFePO₄ baterie 12 V 100 Ah: srovnání EPEVER, Sunstone a Victron</h1>'+html;},fixture);
 const mock=await page.locator('[data-se-lfp100-offers-v1] a[data-se-product-id]').evaluateAll(els=>els.map(e=>{const u=new URL(e.href);return {host:u.host,dest:u.searchParams.get('desturl'),aid:u.searchParams.get('a_aid'),bid:u.searchParams.get('a_bid'),monetized:e.dataset.seMonetized,placement:e.dataset.sePlacement,rel:e.rel};}));
 assert.deepEqual(mock.map(x=>x.dest),expected);assert.ok(mock.every(x=>x.host==='ehub.cz'&&x.aid==='fixture_only'&&x.bid==='fixture_only'&&x.monetized==='true'&&x.placement==='lfp100_editorial_offers'&&x.rel.includes('sponsored')));report.localMockMappingVerified=true;
 await page.locator('article.se-content').evaluate((el,html)=>{el.innerHTML='<h1>LiFePO₄ baterie 12 V 100 Ah: srovnání EPEVER, Sunstone a Victron</h1>'+html;},body);
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('.se-lfp100-guide'),s=root?.querySelector('[data-se-lfp100-offers-v1]');if(!s)throw Error('mount missing');
   const c=root.cloneNode(true);c.querySelectorAll('style,script,nav,svg,[aria-hidden="true"],button,input,select,textarea').forEach(x=>x.remove());root.append(c);const words=(c.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length;c.remove();
   return {width:innerWidth,words,sectionOverflow:s.scrollWidth>s.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,rootOverflow:root.scrollWidth>root.clientWidth+2,nav:[...root.querySelectorAll('nav a')].every(a=>document.getElementById(new URL(a.href).hash.slice(1))),disclosure:s.innerText.includes('Aktuální sklad ani ceny nemáme potvrzené')&&s.innerText.includes('samostatným partnerským umístěním'),buttons:[...s.querySelectorAll('a[data-se-product-id]')].map(a=>({href:a.href,height:a.getBoundingClientRect().height,within:a.getBoundingClientRect().right<=innerWidth+2,monetized:a.dataset.seMonetized,rel:a.rel}))};
  });
  report.widths.push(proof);console.log('LFP100_OFFERS_LAYOUT '+JSON.stringify(proof));
  assert.ok(proof.words>=1800&&proof.nav&&proof.disclosure&&!proof.sectionOverflow&&!proof.pageOverflow&&!proof.rootOverflow);assert.deepEqual(proof.buttons.map(a=>a.href),expected);assert.ok(proof.buttons.every(a=>a.height>=44&&a.within&&a.monetized==='false'&&a.rel.includes('sponsored')));
  await page.locator('[data-se-lfp100-offers-v1]').screenshot({path:'artifacts/lfp100-offers-'+width+'.png'});
 }
 report.status='browser_verified';console.log('SOLAR_LFP100_OFFERS_REVIEW '+JSON.stringify(report));
}finally{writeFileSync('artifacts/lfp100-offers-review.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
