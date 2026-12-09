import { chromium } from 'playwright';
import fs from 'node:fs';
import assert from 'node:assert/strict';
const live=process.argv.includes('--live');
const site='https://solar-expert.cz';
const slug='/starlink-mini-na-chate-solarni-panel-baterie-mppt/';
const target='/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/';
const php=fs.readFileSync('content/snippets/starlink-power-budget-v3.php','utf8');
const wrapper=php.match(/<div data-se-starlink-native-table="1"[^>]+>/)?.[0];
assert(wrapper);
const labels={'Modelový průměr':'Modelová denní spotřeba','Příkon při provozu 24/7':'Modelová kapacita baterie','FV pole':'Modelová denní výroba'};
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
  const tables=page.locator('article.se-content table');
  const native=await tables.evaluateAll((els,labels)=>els.filter(el=>Object.hasOwn(labels,el.querySelector('thead tr th')?.textContent.trim())).map(el=>({header:el.querySelector('thead tr th').textContent.trim(),html:el.outerHTML,text:el.innerText})),labels);
  assert.equal(native.length,3);
  assert.equal(new Set(native.map(x=>x.header)).size,3);
  if(!live){
   assert.equal(await page.locator('[data-se-starlink-native-table="1"]').count(),0);
   await tables.evaluateAll((els,{labels,wrapper})=>{
    for(const table of els){
     const key=table.querySelector('thead tr th')?.textContent.trim();
     if(!Object.hasOwn(labels,key))continue;
     const template=document.createElement('template');
     // PHP builds this exact wrapper from the label map; no table cell changes.
     template.innerHTML=wrapper.replace('aria-label="\'.\u0024labels[\u0024key].\'"','aria-label="'+labels[key]+'"')+'</div>';
     const box=template.content.firstElementChild;
     box.setAttribute('aria-label',labels[key]);
     table.before(box);box.append(table);
    }
   },{labels,wrapper});
  }
  const wrapped=page.locator('[data-se-starlink-native-table="1"]');
  assert.equal(await wrapped.count(),3);
  for(const item of native){
   const region=page.locator('[data-se-starlink-native-table="1"][aria-label="'+labels[item.header]+'"]');
   assert.equal(await region.count(),1);
   assert.equal(await region.getAttribute('aria-label'),labels[item.header]);
   assert.equal(await region.getAttribute('tabindex'),'0');
   const table=region.locator('table');
   assert.equal(await table.locator('thead tr th').first().textContent().then(s=>s.trim()),item.header);
   assert.equal(await table.evaluate(el=>el.outerHTML),item.html);
   const bounds=await region.boundingBox();
   assert(bounds && bounds.x>=0 && bounds.x+bounds.width<=width+1);
   assert.equal(await region.evaluate(el=>getComputedStyle(el).overflowX),'auto');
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
  assert.equal(overflow,false,'Document still overflows after scoped native table wrapping');
  const blockBox=await links.boundingBox();
  assert(blockBox && blockBox.x>=0 && blockBox.x+blockBox.width<=width+1,'New card overflows viewport');
  const dest=await page.goto(site+target+'?solar_starlink_browser=20261209',{waitUntil:'domcontentloaded'});
  assert.equal(dest.status(),200);
  assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),site+target);
  assert.equal(await page.locator('#nakup').count(),1);
  results.push({width,cta_height:b.height,document_scroll_width:after.scroll,baseline_scroll_width:baseline.scroll,document_overflow:overflow,new_card_fits:true,target_http:200});
  await context.close();
 }
 console.log('STARLINK_BROWSER '+JSON.stringify({status:'browser_verified',mode:live?'public_production':'local_exact_table_wrapping',results,affiliate_clicks:0}));
} finally { await browser.close(); }
