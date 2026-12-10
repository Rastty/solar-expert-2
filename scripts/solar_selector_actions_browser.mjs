import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',live=process.argv.includes('--live');
const src=p=>readFileSync(p,'utf8');
const parts=s=>[s.split("<<<'SE_SUX_CSS'\n")[1].split("\nSE_SUX_CSS;")[0].trim(),s.split("<<<'SE_SUX_JS'\n")[1].split("\nSE_SUX_JS;")[0].trim()];
const old=parts(src('content/snippets/selector-ux-v2-actions.php')),next=parts(src('content/snippets/selector-ux-v3-mppt-price-summary.php'));
const report={status:'not_verified',mode:live?'public_production':'local_response_exact_source_replacement',pages:[],affiliate_clicks:0,wordpress_writes:0,analytics_posts:0};let browser;
mkdirSync('artifacts',{recursive:true});
try{
 browser=await chromium.launch();
 for(const [kind,path,field,gap] of [['battery','/vyber-baterii/','#se-battery-daily-kwh','/jakou-baterii-k-menici-2000w/'],['inverter','/vyber-menice/','#se-inverter-continuous','/jakou-baterii-k-menici-3000w/'],['mppt','/mppt-kalkulacka/','#se-mppt-panel-voc','/jak-vybrat-mppt-regulator-pro-400w-panel/#se-mppt-offer-title']]){
  const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:812}});
  await ctx.route('**/*',async r=>{const q=r.request(),u=new URL(q.url());if(q.method()!=='GET'||!(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js')))return r.abort();
   if(!live&&q.isNavigationRequest()&&u.origin===SITE&&u.pathname===path){const res=await r.fetch();let html=await res.text();for(let i=0;i<2;i++){assert.equal(html.split(old[i]).length,2,'Exact old source mismatch');html=html.replace(old[i],next[i]);}return r.fulfill({response:res,body:html});}return r.continue();});
  const p=await ctx.newPage();const errors=[];p.on('pageerror',e=>errors.push(String(e.message)));assert.equal((await p.goto(SITE+path,{waitUntil:'domcontentloaded'})).status(),200);
  const root='[data-se-selector-ux-v1="'+kind+'"]';
  await p.waitForFunction(root=>{const e=document.querySelector(root),s=e&&window.Alpine?.$data(e);return e&&s&&!s.catalogLoading&&!s.catalogError&&s.catalog?.length>0;},root,{timeout:35000});
  const summary=p.locator(root+' .se-sux-summary'),action=summary.locator('.se-sux-next'),guide=summary.locator('.se-sux-guide a');
  const state=await summary.getAttribute('data-state');assert.ok(['ready','empty'].includes(state));
  if(state==='ready'){assert.equal(await action.getAttribute('href'),'#se-sux-'+kind+'-results');await action.click();assert.equal(await p.evaluate(()=>document.activeElement?.id),'se-sux-'+kind+'-results');}
  else {assert.ok((await action.getAttribute('href')).split('#')[0]===gap.split('#')[0]||['/jakou-baterii-k-menici-3000w/','/jakou-baterii-k-menici-2000w/','/jakou-baterii-a-mppt-k-solarnim-panelum-800w/'].includes((await action.getAttribute('href')).split('#')[0]));assert.equal(await guide.getAttribute('href'),'#se-sux-'+kind+'-results');}
  let mpptPriceProof=null;
  if(kind==='mppt'){
   assert.equal(state,'ready','Expected actual default MPPT technical matches');
   mpptPriceProof=await summary.evaluate(e=>{
    const root=e.closest('[data-se-selector-ux-v1]'),s=window.Alpine.$data(root);
    const matches=s.matches;
    const displayed=matches.filter(r=>window.SolarExpertAffiliate.offers(r.product).slice(0,3).some(o=>typeof o.price_czk==='number'&&Number.isFinite(o.price_czk)&&o.price_czk>0)).length;
    return {matches:matches.length,displayed,summaryCount:Number(e.dataset.mpptPricedModels),status:e.querySelector('.se-sux-status').textContent,guide:e.querySelector('.se-sux-guide').hidden,href:e.querySelector('.se-sux-guide a').getAttribute('href'),nativeOfferLinks:root.querySelectorAll('.se-bundles a.se-offer[href]').length};
   });
   assert.ok(mpptPriceProof.matches>0&&mpptPriceProof.nativeOfferLinks>0);
   assert.equal(mpptPriceProof.summaryCount,mpptPriceProof.displayed);
   assert.match(mpptPriceProof.status,/Technicky vyhovující modely/);
   if(mpptPriceProof.displayed===0){assert.equal(mpptPriceProof.guide,false);assert.ok(mpptPriceProof.href.startsWith('/jak-'));assert.match(await summary.locator('.se-sux-help').innerText(),/ověřte přesný model, cenu a dostupnost/);}
  }else assert.equal(await summary.getAttribute('data-mppt-priced-models'),null);
  const original=await p.locator(field).inputValue();
  await p.locator(field).fill('0');await p.waitForFunction(root=>document.querySelector(root+' .se-sux-summary')?.dataset.state==='invalid',root);
  assert.equal(await action.innerText(),'Upravit zadání ↑');assert.equal(await action.getAttribute('href'),'#se-sux-'+kind+'-inputs');await action.click();assert.equal(await p.evaluate(()=>document.activeElement?.id),'se-sux-'+kind+'-inputs');assert.equal(await p.locator(root+' .se-bundles').isVisible(),false);assert.equal(await summary.getAttribute('data-mppt-priced-models'),null);
  await p.locator(field).fill(original);await p.waitForFunction(root=>['ready','empty'].includes(document.querySelector(root+' .se-sux-summary')?.dataset.state),root);
  const widths=[];
  for(const width of [375,1280]){await p.setViewportSize({width,height:900});const proof=await summary.evaluate(e=>{const a=e.querySelector('.se-sux-next'),r=e.closest('[data-se-selector-ux-v1]');return {width:innerWidth,state:e.dataset.state,height:a.getBoundingClientRect().height,within:a.getBoundingClientRect().right<=innerWidth+2,overflow:r.scrollWidth>r.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2};});assert.ok(proof.height>=44&&proof.within&&!proof.overflow&&!proof.pageOverflow);widths.push(proof);await summary.screenshot({path:'artifacts/selector-actions-'+kind+'-'+width+'.png'});}
  // Local browser-only simulated catalog lifecycle, with real original values restored.
  const flags=await p.evaluate(root=>{const s=window.Alpine.$data(document.querySelector(root));return {loading:s.catalogLoading,error:s.catalogError,hasLoading:'catalogLoading' in s,hasError:'catalogError' in s};},root);
  if(flags.hasLoading&&flags.hasError){
   await p.evaluate(root=>{window.Alpine.$data(document.querySelector(root)).catalogLoading=true;},root);await p.waitForFunction(root=>document.querySelector(root+' .se-sux-summary').dataset.state==='loading',root);assert.equal(await action.isVisible(),false);
   await p.evaluate(root=>{const s=window.Alpine.$data(document.querySelector(root));s.catalogLoading=false;s.catalogError='local QA simulation';},root);await p.waitForFunction(root=>document.querySelector(root+' .se-sux-summary').dataset.state==='error',root);assert.equal(await action.innerText(),'Znovu načíst katalog');assert.equal(await action.getAttribute('href'),path);
   await p.evaluate(({root,flags})=>{const s=window.Alpine.$data(document.querySelector(root));s.catalogLoading=flags.loading;s.catalogError=flags.error;},{root,flags});
  }
  assert.equal(errors.length,0);report.pages.push({kind,state,widths,invalidFocus:true,simulatedLifecycle:flags.hasLoading&&flags.hasError,mpptPriceProof});console.log('SELECTOR_ACTIONS_PAGE '+JSON.stringify(report.pages.at(-1)));await ctx.close();
 }
 report.status='browser_verified';console.log('SOLAR_SELECTOR_ACTIONS_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/selector-actions-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
