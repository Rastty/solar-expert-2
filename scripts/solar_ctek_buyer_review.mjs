import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {createHash} from 'node:crypto';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';

const SITE='https://solar-expert.cz';
const SLUG='ctek-mxs-5-0-recenze';
const SOURCE='content/rewrites/'+SLUG+'.html';
const SOURCE_SHA='c80e08db9af419d251fec2c63ca04137a0f295790b13cbbfa59f879a50562c9c';
const VIDEO='https://www.youtube.com/watch?v=L1-H9rjhMbU';
const TITLE='CTEK MXS 5.0 recenze: zimní nabíjení 12V baterií';
const body=readFileSync(SOURCE,'utf8');
const sha=createHash('sha256').update(body,'utf8').digest('hex');
assert.equal(sha,SOURCE_SHA);
const report={status:'not_verified',mode:'new_article_local_preview_on_public_shell',sourceSha256:sha,wordpress_writes:0,affiliate_clicks:0,targets:[],viewports:[]};
mkdirSync('artifacts',{recursive:true});let browser;
try {
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:390,height:900},serviceWorkers:'block'});
 // GET-only public Solar Expert origin. Never load a third-party/tracking URL.
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE?r.continue():r.abort();});
 const page=await ctx.newPage();
 for(const kind of ['posts','pages']){
  const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/'+kind+'?slug='+SLUG+'&per_page=10&_fields=id,slug,link',{maxRedirects:0});
  assert.equal(lookup.status(),200);
  const rows=await lookup.json();assert.ok(Array.isArray(rows));assert.equal(rows.length,0);
  report[kind+'SlugAbsent']=true;
 }
 for(const [path,id,monetized] of [
  ['/solarni-panel-na-karavan-200w/',null,true],
  ['/jak-vybrat-mppt-regulator-pro-400w-panel/',null,false],
  ['/ostrovni-fotovoltaika-12v-24v-nebo-48v/',null,false],
  ['/lifepo4-baterie-12v-100ah-srovnani/','se-lfp100-offers-title',true],
  ['/vyber-baterii/',null,false],['/affiliate-transparentnost/',null,false]
 ]){
  const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded',timeout:30000});
  const proof=await page.evaluate(({id,monetized})=>({
   canonical:document.querySelector('link[rel=canonical]')?.href,
   anchor:!id||!!document.getElementById(id),
   offers:monetized?document.querySelectorAll('a[rel~="sponsored"],a[data-se-lead-id],a[data-se-monetized="true"]').length:null
  }),{id,monetized});
  report.targets.push({path,status:res.status(),...proof});
  assert.equal(res.status(),200);assert.equal(proof.canonical,SITE+path);assert.ok(proof.anchor);
  if(monetized)assert.ok(proof.offers>0);
 }
 const shell='/lifepo4-baterie-12v-100ah-srovnani/';
 assert.equal((await page.goto(SITE+shell,{waitUntil:'domcontentloaded'})).status(),200);
 assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+shell);
 const article=page.locator('article.se-content');assert.equal(await article.count(),1);
 await article.evaluate((el,{body,title})=>{
  const h=document.createElement('h1');h.textContent=title;
  el.replaceChildren(h);el.insertAdjacentHTML('beforeend',body);
 },{body,title:TITLE});
 for(const width of [320,390,768,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(({video})=>{
   const root=document.querySelector('.se-ctek-guide'),nav=root.querySelector('nav');
   const oldDisplay=nav.style.display;nav.style.display='none';
   const rendered=root.innerText;
   nav.style.display=oldDisplay;
   const letters=(rendered.match(/[\p{L}\p{N}]+(?:[.,-][\p{L}\p{N}]+)*/gu)||[]).filter(x=>/\p{L}/u.test(x)).length;
   const words=(rendered.match(/[\p{L}\p{N}]+(?:[.,-][\p{L}\p{N}]+)*/gu)||[]).length;
   const toc=[...nav.querySelectorAll('a')],videos=[...root.querySelectorAll('a')].filter(a=>a.href===video);
   const figures=[...root.querySelectorAll('.se-ctek-table')].map(e=>{const r=e.getBoundingClientRect(),table=e.querySelector('table'),t=table?.getBoundingClientRect();return {within:r.left>=-2&&r.right<=innerWidth+2,tableWithin:!!t&&t.left>=r.left-2&&t.right<=r.right+2,scroll:e.scrollWidth>e.clientWidth+2,overflow:getComputedStyle(e).overflowX};});
   return {width:innerWidth,wordsWithLetters:letters,wordsIncludingNumerals:words,headings:root.querySelectorAll('h2').length,
    navValid:toc.length===8&&toc.every(a=>document.getElementById(new URL(a.href).hash.slice(1))),
    navMinHeightPx:Math.min(...toc.map(a=>a.getBoundingClientRect().height)),
    pageOverflow:document.documentElement.scrollWidth>innerWidth+2,rootOverflow:root.scrollWidth>root.clientWidth+2,
    figures,videoLinks:videos.length,videoAttrs:videos.map(a=>({rel:a.rel,target:a.target,href:a.href,referrerPolicy:a.referrerPolicy})),
    anchorCount:root.querySelectorAll('[id]').length,hrefCount:root.querySelectorAll('a[href]').length};
  },{video:VIDEO});
  report.viewports.push(proof);console.log('CTEK_VIEWPORT '+JSON.stringify(proof));
  assert.ok(proof.wordsWithLetters>=1800&&proof.headings===9&&proof.navValid&&proof.navMinHeightPx>=44&&!proof.pageOverflow&&!proof.rootOverflow);
  assert.equal(proof.figures.length,4);assert.ok(proof.figures.every(f=>f.within&&f.tableWithin&&!f.scroll));
  assert.equal(proof.videoLinks,1);assert.equal(proof.videoAttrs[0].rel,'noopener noreferrer');
  assert.equal(proof.videoAttrs[0].target,'_blank');assert.equal(proof.videoAttrs[0].referrerPolicy,'no-referrer');
  assert.equal(proof.anchorCount,8);assert.equal(proof.hrefCount,24);
  await page.screenshot({path:'artifacts/ctek-buyer-'+width+'.png',fullPage:true});
 }
 report.status='browser_verified_preview_only';console.log('SOLAR_CTEK_REVIEW '+JSON.stringify(report));
} finally {
 writeFileSync('artifacts/ctek-buyer-review.json',JSON.stringify(report,null,2)+'\n');
 if(browser)await browser.close();
}
