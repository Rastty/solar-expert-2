import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/jakou-baterii-a-mppt-k-solarnim-panelum-800w/',live=process.argv.includes('--live');
const report={status:'not_verified',mode:live?'public_production':'local_exact_php_section',widths:[],affiliate_clicks:0,wordpress_writes:0};let browser;
mkdirSync('artifacts',{recursive:true});
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:900}});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE?r.continue():r.abort();});
 const page=await ctx.newPage();const res=await page.goto(SITE+slug,{waitUntil:'domcontentloaded',timeout:30000});assert.equal(res.status(),200);
 const existing=page.locator('[data-se-800wp-component-offers-v1]');assert.equal(await existing.count(),1);
 if(!live){
  const expired=readFileSync('/tmp/pv800-expired.html','utf8');assert.ok(!expired.includes('17 535 Kč')&&!expired.includes('40 969 Kč')&&expired.includes('Cenu a dostupnost ověřte u prodejce'));
  const body=readFileSync('/tmp/pv800-preview.html','utf8');await existing.evaluate((el,html)=>{el.outerHTML=html;},body);
 }
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('article.se-content'),s=root?.querySelector('[data-se-pv800-price-v2]');if(!s)throw Error('new price section missing');
   const c=root.cloneNode(true);c.querySelectorAll('style,script,nav,svg,[aria-hidden="true"],button,input,select,textarea').forEach(x=>x.remove());root.append(c);const words=(c.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length;c.remove();
   return {width:innerWidth,words,sectionOverflow:s.scrollWidth>s.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,rootOverflow:root.scrollWidth>root.clientWidth+2,prices:['17 535 Kč','3 444 Kč','5 899 Kč','40 969 Kč'].every(x=>s.innerText.includes(x)),buttons:[...s.querySelectorAll('a[data-se-product-id]')].map(a=>({id:a.dataset.seProductId,height:a.getBoundingClientRect().height,within:a.getBoundingClientRect().right<=innerWidth+2,monetized:a.dataset.seMonetized,host:new URL(a.href).host})),canonical:document.querySelector('link[rel=canonical]')?.href};
  });
  report.widths.push(proof);console.log('PV800_PRICE_LAYOUT '+JSON.stringify(proof));
  assert.ok(proof.words>=1800&&proof.prices&&!proof.sectionOverflow&&!proof.pageOverflow&&!proof.rootOverflow);assert.equal(proof.canonical,SITE+slug);assert.equal(proof.buttons.length,3);assert.ok(proof.buttons.every(a=>a.height>=44&&a.within&&a.monetized===(live?'true':'false')&&a.host===(live?'ehub.cz':'www.vselektro.eu')));
  await page.locator('[data-se-pv800-price-v2]').screenshot({path:'artifacts/pv800-price-'+width+'.png'});
 }
 report.status='browser_verified';console.log('SOLAR_PV800_PRICE_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/pv800-price-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
