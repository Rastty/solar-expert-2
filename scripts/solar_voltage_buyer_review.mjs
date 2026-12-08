import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/ostrovni-fotovoltaika-12v-24v-nebo-48v/';
const body=readFileSync('content/rewrites/ostrovni-fotovoltaika-12v-24v-nebo-48v.html','utf8');
const report={status:'not_verified',mode:'new_article_local_preview_on_public_shell',wordpress_writes:0,affiliate_clicks:0,targets:[],viewports:[]};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:375,height:900},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE?r.continue():r.abort();});
 const page=await ctx.newPage();
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=ostrovni-fotovoltaika-12v-24v-nebo-48v&per_page=10&_fields=id,slug,link,modified_gmt',{maxRedirects:0});
 assert.equal(lookup.status(),200);const rows=await lookup.json();assert.equal(rows.length,0);report.slugAbsent=true;
 for(const [path,id,monetized] of [['/lifepo4-baterie-12v-100ah-srovnani/','se-lfp100-offers-title',true],['/jakou-baterii-a-mppt-k-solarnim-panelum-800w/',null,true],['/zalozni-zdroj-elektriny-pro-domacnost/',null,false],['/solarni-sestava-na-chatu/',null,false],['/vyber-baterii/',null,false],['/vyber-menice/',null,false],['/mppt-kalkulacka/',null,false],['/sady-pro-solarni-napajeni-kompletni-pruvodce/',null,true],['/jakou-baterii-k-menici-2000w/',null,true]]){
  const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded',timeout:30000});
  const proof=await page.evaluate(({id,monetized})=>({canonical:document.querySelector('link[rel=canonical]')?.href,anchor:!id||!!document.getElementById(id),offers:monetized?document.querySelectorAll('a[rel~="sponsored"],a[data-se-lead-id],a[data-se-monetized="true"]').length:null}),{id,monetized});
  report.targets.push({path,status:res.status(),...proof});assert.equal(res.status(),200);assert.equal(proof.canonical,SITE+path);assert.ok(proof.anchor);if(monetized)assert.ok(proof.offers>0);
 }
 assert.equal((await page.goto(SITE+'/lifepo4-baterie-12v-100ah-srovnani/',{waitUntil:'domcontentloaded'})).status(),200);
 assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+'/lifepo4-baterie-12v-100ah-srovnani/');
 const article=page.locator('article.se-content');assert.equal(await article.count(),1);
 await article.evaluate((el,body)=>{el.innerHTML='<h1>Ostrovní fotovoltaika 12 V, 24 V, nebo 48 V? Jak vybrat systémové napětí</h1>'+body;},body);
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('.se-voltage-guide'),c=root.cloneNode(true);c.querySelectorAll('nav,style,script,[aria-hidden="true"]').forEach(x=>x.remove());
   const words=(c.textContent.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length,nav=[...root.querySelectorAll('nav a')];
   const figures=[...root.querySelectorAll('figure')].map(e=>{const r=e.getBoundingClientRect();return {within:r.left>=-2&&r.right<=innerWidth+2,scroll:e.scrollWidth>e.clientWidth+2,overflow:getComputedStyle(e).overflowX};});
   return {width:innerWidth,words,headings:root.querySelectorAll('h2').length,navValid:nav.length===9&&nav.every(a=>document.getElementById(new URL(a.href).hash.slice(1))),pageOverflow:document.documentElement.scrollWidth>innerWidth+2,rootOverflow:root.scrollWidth>root.clientWidth+2,figures,ctaHeight:root.querySelector('.se-btn-primary').getBoundingClientRect().height};
  });
  report.viewports.push(proof);console.log('VOLTAGE_VIEWPORT '+JSON.stringify(proof));assert.ok(proof.words>=1800&&proof.headings===9&&proof.navValid&&!proof.pageOverflow&&!proof.rootOverflow&&proof.ctaHeight>=44);assert.ok(proof.figures.every(f=>f.within&&(!f.scroll||['auto','scroll'].includes(f.overflow))));
  await page.screenshot({path:'artifacts/voltage-buyer-'+width+'.png',fullPage:true});
 }
 report.status='browser_verified';console.log('SOLAR_VOLTAGE_REVIEW '+JSON.stringify(report));
}finally{writeFileSync('artifacts/voltage-buyer-review.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
