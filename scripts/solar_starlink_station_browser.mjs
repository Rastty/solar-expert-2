import { chromium } from 'playwright';
import fs from 'node:fs';
import assert from 'node:assert/strict';
const live=process.argv.includes('--live');
const site='https://solar-expert.cz';
const slug='/starlink-mini-na-chate-solarni-panel-baterie-mppt/';
const target='/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/';
const php=fs.readFileSync('content/snippets/starlink-power-budget-v2.php','utf8');
const candidate=php.match(/<p data-se-starlink-station-comparison="1"[^>]*>.*?<\/p>/s)?.[0];
assert(candidate);
const browser=await chromium.launch({headless:true});
const results=[];
try {
 for(const width of [375,1280]){
  const context=await browser.newContext({viewport:{width,height:900}});
  await context.route('**/*',route=>{
   const req=route.request();
   if(req.method()!=='GET'||new URL(req.url()).origin!==site)return route.abort();
   return route.continue();
  });
  const page=await context.newPage();
  const response=await page.goto(site+slug+'?solar_starlink_browser=20261209',{waitUntil:'domcontentloaded'});
  assert.equal(response.status(),200);
  const scope=page.locator('[data-se-starlink-power-budget-v1="1"]');
  assert.equal(await scope.count(),1);
  const links=scope.locator('[data-se-starlink-station-comparison="1"]');
  const measure=()=>page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth,offenders:[...document.querySelectorAll('body *')].filter(el=>{const b=el.getBoundingClientRect();return b.width>0&&b.right>innerWidth+1&&getComputedStyle(el).position!=='fixed'}).slice(0,20).map(el=>({tag:el.tagName,cls:typeof el.className==='string'?el.className.slice(0,80):'',id:el.id,scroll:el.scrollWidth,client:el.clientWidth,right:Math.round(el.getBoundingClientRect().right)}))}));
  const baseline=await measure();
  console.log('STARLINK_LAYOUT_BASELINE '+JSON.stringify(baseline));
  if(!live){
   assert.equal(await links.count(),0);
   const heading=scope.getByRole('heading',{name:'Kolik hodin vydrží Starlink Mini na powerbance nebo stanici?',exact:true});
   assert.equal(await heading.count(),1);
   await heading.evaluate((el,html)=>el.insertAdjacentHTML('beforebegin',html),candidate);
  }
  assert.equal(await links.count(),1);
  const link=links.getByRole('link');
  assert.equal(await link.count(),1);
  assert.equal(new URL(await link.getAttribute('href'),site).href,site+target);
  await link.scrollIntoViewIfNeeded();
  const b=await link.boundingBox();
  assert(b && b.height>=44 && b.x>=0 && b.x+b.width<=width+1);
  const after=await measure();
  console.log('STARLINK_LAYOUT_AFTER '+JSON.stringify(after));
  const overflow=after.scroll>width+1;
  // Existing article baseline at 375px was 378px before insertion (run 48258428089).
  // No new document overflow is allowed; live must remain inside that measured bound.
  const maxScroll=width===375?378:width+1;
  assert(after.scroll<=maxScroll,'Document exceeds measured baseline');
  if(!live)assert(after.scroll<=baseline.scroll,'Candidate introduced overflow');
  const blockBox=await links.boundingBox();
  assert(blockBox && blockBox.x>=0 && blockBox.x+blockBox.width<=width+1,'New card overflows viewport');
  const dest=await page.goto(site+target+'?solar_starlink_browser=20261209',{waitUntil:'domcontentloaded'});
  assert.equal(dest.status(),200);
  assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),site+target);
  assert.equal(await page.locator('#nakup').count(),1);
  results.push({width,cta_height:b.height,document_scroll_width:after.scroll,baseline_scroll_width:baseline.scroll,preexisting_overflow:overflow,new_card_fits:true,target_http:200});
  await context.close();
 }
 console.log('STARLINK_BROWSER '+JSON.stringify({status:'browser_verified',mode:live?'public_production':'local_exact_insertion',results,affiliate_clicks:0}));
} finally { await browser.close(); }
