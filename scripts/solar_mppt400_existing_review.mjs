import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {createHash} from 'node:crypto';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz';
const SLUG='jak-vybrat-mppt-regulator-pro-400w-panel';
const URL=SITE+'/'+SLUG+'/';
const SOURCE_SHA='2d6b0ebb73c1e5ff770c5a7626cb9b76653ca3eb926296c51e8952fd68cb38f3';
const VIDEO='https://youtu.be/rJ32JLnP6Ow';
const T='Jaký MPPT regulátor pro 400W panel: 12 V, 24 V a Victron 100/20 vs 100/30';
const body=readFileSync('content/rewrites/'+SLUG+'.html','utf8');
assert.equal(createHash('sha256').update(body).digest('hex'),SOURCE_SHA);
// Existing deployed exact MPPT offer filter (content/snippets/mppt-editorial-offers-v1.php)
// must retain its old raw sentinel AND heading to mount commercial cards. Model
// its exact text replacement in preview, and require the actual live result.
const OLD='<strong>Pozor: současná veřejná kalkulačka zatím automaticky neověřuje Isc panelů ani počet paralelních stringů.</strong> Isc z datasheetu panelu a maximální vstupní Isc regulátoru ověřte samostatně před nákupem.';
const NEW='Aktuální veřejná kalkulačka kontroluje také součet Isc paralelních větví u podporovaných modelů. Zadejte skutečné návrhové hodnoty a ověřte přesné limity, jištění a dokumentaci výrobce; výsledek není schválením instalace.';
assert.equal(body.split(OLD).length,2);
assert.equal(body.split('<h2>Tři typické situace při výběru</h2>').length,2);
const renderedBody=body.replace(OLD,NEW);
const expectedDest=[
 'https://www.vselektro.eu/solarni-regulator-victron-energy-mppt-smartsolar-100v-20a/',
 'https://www.vselektro.eu/solarni-regulator-victron-energy-smartsolar-30a/',
 'https://www.vselektro.eu/solarni-regulator-victron-energy-mppt-smartsolar-100v-50a/'
];
const live=process.argv.includes('--live');
const report={status:'not_verified',mode:live?'public_production_get_only':'existing_article_preview_on_actual_public_shell',sourceSha256:SOURCE_SHA,wordpress_writes:0,affiliate_clicks:0,viewports:[]};
mkdirSync('artifacts',{recursive:true}); let browser;
try {
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:375,height:900},javaScriptEnabled:false,serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new globalThis.URL(q.url());return q.method()==='GET'&&u.origin===SITE?r.continue():r.abort();});
 const page=await ctx.newPage();
 const response=await page.goto(URL,{waitUntil:'load',timeout:30000});assert.equal(response.status(),200);
 assert.equal(await page.locator('link[rel="canonical"]').getAttribute('href'),URL);
 const article=page.locator('article.se-content');assert.equal(await article.count(),1);
 assert.equal(await article.locator('h1').innerText(),T);
 assert.ok((await article.innerText()).includes(NEW));
 assert.ok(!(await article.innerText()).includes('kalkulačka zatím automaticky neověřuje'));
 const affiliateSelector='[data-se-mppt-editorial-offers-v1="1"] a[data-se-monetized="true"]';
 const originals=await article.locator(affiliateSelector).evaluateAll(els=>els.map(a=>({href:a.getAttribute('href'),rel:a.getAttribute('rel'),product:a.dataset.seProductId,placement:a.dataset.sePlacement})));
 assert.equal(originals.length,3);
 for(let i=0;i<originals.length;i++){
  const u=new globalThis.URL(originals[i].href);
  assert.equal(u.origin,'https://ehub.cz');assert.equal(u.searchParams.get('a_aid'),'f34c86c8');assert.equal(u.searchParams.get('a_bid'),'f897865f');assert.equal(u.searchParams.get('desturl'),expectedDest[i]);assert.ok(originals[i].rel.split(/\s+/).includes('sponsored'));assert.equal(originals[i].placement,'mppt400_editorial_cards');
 }
 report.originalOffers=originals;
 if(!live){
  assert.equal(await article.locator('a[href="'+VIDEO+'"]').count(),0);
  await article.evaluate((el,{body})=>{
   const title=el.querySelector('h1').cloneNode(true), kicker=el.querySelector('.se-kicker')?.cloneNode(true),meta=el.querySelector('.se-content-meta')?.cloneNode(true);
   const offer=el.querySelector('[data-se-mppt-editorial-offers-v1="1"]').cloneNode(true);
   el.replaceChildren(...[kicker,title,meta].filter(Boolean));el.insertAdjacentHTML('beforeend',body);
   const target=[...el.querySelectorAll('h2')].filter(n=>n.textContent==='Tři typické situace při výběru');if(target.length!==1)throw Error('target cardinality');
   target[0].before(offer);
  },{body:renderedBody});
 }
 for(const width of [375,768,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(({VIDEO,affiliateSelector,NEW})=>{
   const a=document.querySelector('article.se-content'),video=a.querySelector('a[href="'+VIDEO+'"]'),copy=a.cloneNode(true);
   copy.querySelectorAll('.se-kicker,.se-content-meta,[data-se-mppt-editorial-offers-v1="1"]').forEach(n=>n.remove());
   const words=(copy.textContent.match(/\p{L}+(?:[-’]\p{L}+)*/gu)||[]).length;
   const offers=[...a.querySelectorAll(affiliateSelector)].map(x=>({href:x.getAttribute('href'),rel:x.getAttribute('rel'),product:x.dataset.seProductId,placement:x.dataset.sePlacement}));
   return {correctionVisible:a.innerText.includes(NEW)&&!a.innerText.includes('kalkulačka zatím automaticky neověřuje'),width:innerWidth,document:document.documentElement.scrollWidth,article:a.clientWidth,articleScroll:a.scrollWidth,words,videoCount:a.querySelectorAll('a[href="'+VIDEO+'"]').length,videoHeight:video?.getBoundingClientRect().height||0,videoWidth:video?.getBoundingClientRect().width||0,visibleVideo:!!video&&getComputedStyle(video).visibility==='visible',offers,offerHeights:[...a.querySelectorAll(affiliateSelector)].map(x=>x.getBoundingClientRect().height),anchors:['mppt-400-stitky','mppt-400-zima-leto','mppt-400-priplatek','se-mppt-offer-title'].map(id=>document.querySelectorAll('#'+id).length),tables:[...a.querySelectorAll('table')].map(t=>({width:t.getBoundingClientRect().width,parent:t.parentElement.clientWidth}))};
  },{VIDEO,affiliateSelector,NEW});
  report.viewports.push(proof);
  await page.screenshot({path:'artifacts/mppt400-buyer-'+width+'.png'});
  assert.ok(proof.correctionVisible);assert.ok(proof.words>=1800);assert.equal(proof.videoCount,1);assert.ok(proof.videoHeight>=44&&proof.videoWidth>0&&proof.visibleVideo);
  assert.deepEqual(proof.offers,originals);assert.ok(proof.offerHeights.every(h=>h>=44));assert.deepEqual(proof.anchors,[1,1,1,1]);
  assert.ok(proof.document<=width+1);assert.ok(proof.articleScroll<=proof.article+1);
 }
 report.status='browser_verified'; console.log(JSON.stringify(report));
} finally {writeFileSync('artifacts/mppt400-buyer-report.json',JSON.stringify(report,null,2));await browser?.close();}
