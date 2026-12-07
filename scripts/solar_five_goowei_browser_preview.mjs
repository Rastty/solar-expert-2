import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,writeFileSync,mkdirSync} from 'node:fs';
const SITE='https://solar-expert.cz';
const catalog=JSON.parse(readFileSync('artifacts/solar-five-goowei-catalog-preview.json','utf8'));
const ids=catalog.products.filter(p=>p.charge_limit_required===true).map(p=>p.id);
assert.equal(catalog.products.length,35);assert.equal(ids.length,5);
const report={status:'not_verified',mode:'local_catalog_response_only',pages:[],wordpress_writes:0,affiliate_clicks:0,analytics_posts:0};
mkdirSync('artifacts',{recursive:true});
let browser;
try{
 browser=await chromium.launch();
 for(const path of ['/solarni-sestava-na-chatu/','/vyber-baterii/']){
  const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:812}});
  let replacements=0;
  await ctx.route('**/*',async r=>{
    const q=r.request(),u=new URL(q.url());
    if(q.method()!=='GET'||!(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js')))return r.abort();
    if(u.origin===SITE&&u.pathname==='/wp-json/solar-quote-overlay/v2/catalog'){
      const res=await r.fetch({maxRedirects:0}),body=await res.json();
      assert.equal(res.status(),200);assert.equal(body.products.length,30);
      replacements++;
      return r.fulfill({response:res,body:JSON.stringify(catalog)});
    }
    return r.continue();
  });
  const page=await ctx.newPage(),errors=[];
  page.on('pageerror',e=>errors.push(String(e.message)));
  assert.equal((await page.goto(SITE+path,{waitUntil:'domcontentloaded'})).status(),200);
  const selector=path.includes('chatu')?'#builder[x-data="solarExpertBuilder()"]':'[data-se-selector-ux-v1="battery"]';
  await page.waitForFunction(selector=>{const e=document.querySelector(selector),s=e&&window.Alpine?.$data(e);return e&&s&&!s.catalogLoading&&!s.catalogError&&s.catalog?.length===35;},selector,{timeout:35000});
  const proof=await page.evaluate(({selector,ids})=>{
    const s=window.Alpine.$data(document.querySelector(selector)),A=window.SolarExpertAffiliate,B=window.SolarExpertBundleComposer;
    const products=s.catalog;
    const offers=ids.flatMap(id=>{
      const p=products.find(x=>x.id===id);
      return A.offers(p).map(o=>{
        const url=new URL(o.href),base=A.baseMap()[o.merchantId],b=base?new URL(base):null;
        const matching=!!b&&url.hostname===b.hostname&&url.pathname===b.pathname&&
          !!b.searchParams.get('a_aid')&&!!b.searchParams.get('a_bid')&&
          url.searchParams.get('a_aid')===b.searchParams.get('a_aid')&&url.searchParams.get('a_bid')===b.searchParams.get('a_bid');
        return {id,merchant:o.merchantId,monetized:o.monetized===true,
          exactDestination:url.searchParams.get('desturl')===o.raw.source_url,approvedIdsMatch:matching,
          priceMatches:o.price_czk===o.raw.price_czk,stockMatches:o.availability===o.raw.availability};
      });
    });
    let positive=null,negative=null,guard=null;
    if(selector.includes('builder')){
      guard=B.__seGrowattPVGuardV1===true&&typeof B.batteryChargeCompatible==='function';
      const inv=products.find(p=>p.id==='inverter-victron-12-375');
      const mppt=products.find(p=>p.id==='mppt-victron-100-20');
      const panel=products.find(p=>p.id==='panel-victron-190');
      const sizing={voltage:12,batteryKwh:.4,inverterW:80,peak:100,mpptA:10,panelWp:190};
      const found=B.compose(products.filter(p=>[ids[2],inv.id,mppt.id,panel.id].includes(p.id)),sizing);
      positive=found.some(b=>b.complete&&b.priceComplete&&b.battery?.id===ids[2]&&b.mppt?.id===mppt.id);
      negative=!B.compose(products.filter(p=>[ids[0],inv.id,mppt.id,panel.id].includes(p.id)),{...sizing,batteryKwh:.2}).some(b=>b.complete);
    }
    return {count:products.length,offers,positive,negative,guard};
  },{selector,ids});
  report.pages.push({path,replacements,...proof});
  assert.equal(replacements,1);assert.equal(proof.count,35);assert.equal(proof.offers.length,10);
  for(const row of proof.offers)for(const [k,v] of Object.entries(row))if(!['id','merchant'].includes(k))assert.equal(v,true,row.id+' '+k);
  if(path.includes('chatu')){assert.equal(proof.guard,true);assert.equal(proof.positive,true);assert.equal(proof.negative,true);}
  assert.equal(errors.length,0);
  await ctx.close();
 }
 report.status='browser_verified';
 console.log('SOLAR_FIVE_GOOWEI_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/solar-five-goowei-browser.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
