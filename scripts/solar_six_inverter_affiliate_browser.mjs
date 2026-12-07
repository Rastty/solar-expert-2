import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz';
const products=JSON.parse(readFileSync('ops/evidence/solar-six-victron-catalog-expansion-20261207.json','utf8')).products;
const expected=products.map(p=>({id:p.id,sku:p.sku,dc:p.dc_voltage,power:p.continuous_w,peak:p.peak_w,offer:p.offers[0]}));
const report={status:'not_verified',mode:'live_read_only',products:[],affiliate_clicks:0,analytics_posts:0,wordpress_writes:0,external_requests:0};
mkdirSync('artifacts',{recursive:true});
let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:812}});
 await ctx.route('**/*',async r=>{
  const q=r.request(),u=new URL(q.url());
  if(q.method()!=='GET'||!(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js')))return r.abort();
  return r.continue();
 });
 const page=await ctx.newPage();
 assert.equal((await page.goto(SITE+'/vyber-menice/',{waitUntil:'domcontentloaded'})).status(),200);
 await page.waitForFunction(()=>{const e=document.querySelector('[data-se-selector-ux-v1="inverter"]'),s=e&&window.Alpine?.$data(e);return e&&s&&!s.catalogLoading&&!s.catalogError&&s.catalog?.length>0;},null,{timeout:35000});
 const state=await page.evaluate(expected=>{
  const A=window.SolarExpertAffiliate,M=window.SolarExpertProductMatcher;
  const s=window.Alpine.$data(document.querySelector('[data-se-selector-ux-v1="inverter"]'));
  if(!A||!M)throw Error('Missing production adapter');
  return {count:s.catalog.length,rows:expected.map(e=>{
   const p=s.catalog.find(x=>x.id===e.id);
   if(!p)return {id:e.id,found:false};
   const o=A.offers(p).find(x=>x.merchantId==='battery-cz');
   const url=o?.href?new URL(o.href):null;
   const base=A.baseMap()['battery-cz'];
   let sameApprovedIds=false;
   if(base&&url){const b=new URL(base);sameApprovedIds=url.hostname===b.hostname&&url.pathname===b.pathname&&
     Boolean(b.searchParams.get('a_aid'))&&Boolean(b.searchParams.get('a_bid'))&&
     url.searchParams.get('a_aid')===b.searchParams.get('a_aid')&&url.searchParams.get('a_bid')===b.searchParams.get('a_bid');}
   const fit=M.explain(p,{voltage:e.dc,inverterW:e.power,peak:e.peak}).pass;
   const wrongVoltage=M.explain(p,{voltage:e.dc===12?24:12,inverterW:e.power,peak:e.peak}).pass;
   const oversized=M.explain(p,{voltage:e.dc,inverterW:e.power+1,peak:e.peak}).pass;
   return {id:e.id,found:true,skuMatches:p.sku===e.sku,sourceMatches:o?.raw?.source_url===e.offer.source_url,
    priceMatches:o?.price_czk===e.offer.price_czk,stockMatches:o?.availability===e.offer.availability,
    monetized:o?.monetized===true,exactDestination:url?.searchParams.get('desturl')===e.offer.source_url,
    approvedIdsMatch:sameApprovedIds,fit,wrongVoltageRejected:!wrongVoltage,overpowerRejected:!oversized};
  })};
 },expected);
 report.catalog_count=state.count;
 report.products=state.rows;
 assert.equal(state.count,30,'Expected exact live 30-product catalog');
 assert.equal(state.rows.length,6);
 for(const row of state.rows)for(const [k,v] of Object.entries(row))if(k!=='id')assert.equal(v,true,row.id+' '+k);
 report.status='browser_verified';
 console.log('SOLAR_SIX_INVERTER_AFFILIATE '+JSON.stringify(report));
}finally{writeFileSync('artifacts/solar-six-inverter-affiliate-proof.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
