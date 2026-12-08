import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/vysvetleni-solarnich-panelu-pv-t/';
const body=readFileSync('content/rewrites/vysvetleni-solarnich-panelu-pv-t.html','utf8');
const report={status:'not_verified',mode:'local_revision_on_exact_public_shell',wordpress_writes:0,affiliate_clicks:0,targets:[],viewports:[]};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:375,height:900},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE?r.continue():r.abort();});
 const page=await ctx.newPage();
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=vysvetleni-solarnich-panelu-pv-t&per_page=10&_fields=id,slug,link,modified_gmt',{maxRedirects:0});
 assert.equal(lookup.status(),200);const rows=await lookup.json();assert.equal(rows.length,1);assert.equal(rows[0].link,SITE+slug);report.identity=rows[0];
 for(const [path,id,monetized] of [['/jaky-je-rozdil-mezi-termickym-a-fotovoltaickym-ohrevem-vody/','se-dhw-kit-title',true],['/jaky-je-rozdil-mezi-termickym-a-fotovoltaickym-ohrevem-vody/','se-water-heating-title',true],['/tepelne-cerpadlo-nebo-elektrokotel/','se-hpb-title',false],['/kolik-stoji-fotovoltaika/','kontrola-domovni-fve',true],['/kolik-stoji-fotovoltaika-s-tepelnym-cerpadlem/',null,true],['/jak-velkou-baterii-k-fotovoltaice/',null,false],['/zalozni-zdroj-elektriny-pro-domacnost/',null,false],['/kolik-se-usetri-s-fotovoltaikou/',null,false]]){
  const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded',timeout:30000});
  const proof=await page.evaluate(({id,monetized})=>({canonical:document.querySelector('link[rel=canonical]')?.href,anchor:!id||!!document.getElementById(id),offers:monetized?document.querySelectorAll('a[rel~="sponsored"],a[data-se-lead-id],a[data-se-monetized="true"]').length:null}),{id,monetized});
  report.targets.push({path,status:res.status(),...proof});assert.equal(res.status(),200);assert.equal(proof.canonical,SITE+path);assert.ok(proof.anchor);if(monetized)assert.ok(proof.offers>0);
 }
 assert.equal((await page.goto(SITE+slug,{waitUntil:'domcontentloaded'})).status(),200);
 assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+slug);
 const article=page.locator('article.se-content');assert.equal(await article.count(),1);
 assert.equal(await article.locator('[data-se-pvt-economics-v1]').count(),1);
 assert.equal(await article.locator('[data-se-dhw-decision-path-v1]').count(),1);
 report.livePriorOverlaysPresent=true;
 report.oldWords=await article.evaluate(el=>(el.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length);
 await article.evaluate((el,body)=>{const h=el.querySelector('h1')?.outerHTML||'';el.innerHTML=h+body;},body);
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('.se-pvt-guide'),c=root.cloneNode(true);c.querySelectorAll('nav,style,script,[aria-hidden="true"]').forEach(x=>x.remove());
   const words=(c.textContent.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length,nav=[...root.querySelectorAll('nav a')];
   const figures=[...root.querySelectorAll('figure')].map(e=>{const r=e.getBoundingClientRect();return {within:r.left>=-2&&r.right<=innerWidth+2,scroll:e.scrollWidth>e.clientWidth+2,overflow:getComputedStyle(e).overflowX};});
   return {preservedEconomicsAnchor:root.querySelectorAll('#se-pvt-economics-title').length===1,hotWaterKitLink:root.querySelectorAll('a[href="/jaky-je-rozdil-mezi-termickym-a-fotovoltaickym-ohrevem-vody/#se-dhw-kit-title"]').length===1,width:innerWidth,words,headings:root.querySelectorAll('h2').length,navValid:nav.length===9&&nav.every(a=>document.getElementById(new URL(a.href).hash.slice(1))),pageOverflow:document.documentElement.scrollWidth>innerWidth+2,rootOverflow:root.scrollWidth>root.clientWidth+2,figures,ctaHeight:root.querySelector('.se-btn-primary').getBoundingClientRect().height};
  });
  report.viewports.push(proof);assert.ok(proof.preservedEconomicsAnchor&&proof.hotWaterKitLink&&proof.words>=1800&&proof.headings===9&&proof.navValid&&!proof.pageOverflow&&!proof.rootOverflow&&proof.ctaHeight>=44);assert.ok(proof.figures.every(f=>f.within&&(!f.scroll||['auto','scroll'].includes(f.overflow))));
  await page.screenshot({path:'artifacts/pvt-buyer-'+width+'.png',fullPage:true});
 }
 report.status='browser_verified';console.log('SOLAR_PVT_REVIEW '+JSON.stringify(report));
}finally{writeFileSync('artifacts/pvt-buyer-review.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
