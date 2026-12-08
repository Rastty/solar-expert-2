import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/tepelne-cerpadlo-vzduch-vzduch/';
const body=readFileSync('content/rewrites/tepelne-cerpadlo-vzduch-vzduch.html','utf8');
const report={status:'not_verified',mode:'local_revision_on_exact_public_shell',wordpress_writes:0,affiliate_clicks:0,targets:[],viewports:[]};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:375,height:900},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE&&!/(collect|analytics|telemetry|track-event|conversion|click\.php)/i.test(u.pathname)?r.continue():r.abort();});
 const page=await ctx.newPage();
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=tepelne-cerpadlo-vzduch-vzduch&per_page=10&_fields=id,slug,link,modified_gmt',{maxRedirects:0});
 assert.equal(lookup.status(),200);const rows=await lookup.json();assert.equal(rows.length,1);assert.equal(rows[0].link,SITE+slug);report.identity=rows[0];
 for(const [path,id,monetized] of [['/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/',null,true],['/minimalni-a-maximalni-teploty-tepelneho-cerpadla/',null,false],['/umisteni-tepelneho-cerpadla-od-hranice-pozemku-souseda/',null,false],['/cop-tepelneho-cerpadla-se-zdrojem-vzduchu-vysvetleni-zdroj-tepelneho-cerpadla/',null,false],['/kolik-stoji-fotovoltaika/',null,true]]){
  const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded',timeout:30000});
  const proof=await page.evaluate(({id,monetized})=>({canonical:document.querySelector('link[rel=canonical]')?.href,anchor:!id||!!document.getElementById(id),offers:monetized?document.querySelectorAll('article a[rel~="sponsored"],article a[data-se-lead-id],article a[data-se-monetized="true"]').length:null}),{id,monetized});
  report.targets.push({path,status:res.status(),...proof});assert.equal(res.status(),200);assert.equal(proof.canonical,SITE+path);assert.ok(proof.anchor);if(monetized)assert.ok(proof.offers>0);
 }
 assert.equal((await page.goto(SITE+slug,{waitUntil:'domcontentloaded'})).status(),200);
 assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+slug);
 const article=page.locator('article.se-content');assert.equal(await article.count(),1);
 report.old=await article.evaluate(el=>({words:(el.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length,heading:el.querySelector('h1')?.textContent||'',leadLinks:el.querySelectorAll('a[data-se-lead-id],a[rel~="sponsored"]').length}));
 assert.ok(report.old.words<1800,'Existing article already comprehensive; review before rewriting');
 const oldLead=await article.locator('a[data-se-lead-id="eon-heat-pump"]').evaluateAll(links=>links.map(a=>({fallback:a.getAttribute('data-se-fallback'),placement:a.getAttribute('data-se-placement'),text:a.textContent.trim()})));
 const candidateLead=await page.evaluate(body=>[...new DOMParser().parseFromString(body,'text/html').querySelectorAll('a[data-se-lead-id="eon-heat-pump"]')].map(a=>({fallback:a.getAttribute('data-se-fallback'),placement:a.getAttribute('data-se-placement'),text:a.textContent.trim()})),body);
 report.leadParity={oldCount:oldLead.length,candidateCount:candidateLead.length,exact:JSON.stringify(oldLead)===JSON.stringify(candidateLead)};
 assert.ok(oldLead.length===1&&report.leadParity.exact,'Conditional native lead mismatch');
 await article.evaluate((el,body)=>{const h=el.querySelector('h1')?.outerHTML||'';el.innerHTML=h+body;},body);
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('.se-air-air-guide'),c=root.cloneNode(true);c.querySelectorAll('nav,style,script,[aria-hidden="true"]').forEach(x=>x.remove());
   const words=(c.textContent.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length,nav=[...root.querySelectorAll('nav a')];
   const figures=[...root.querySelectorAll('figure')].map(e=>{const r=e.getBoundingClientRect();return {within:r.left>=-2&&r.right<=innerWidth+2,scroll:e.scrollWidth>e.clientWidth+2,overflow:getComputedStyle(e).overflowX};});
   return {width:innerWidth,words,headings:root.querySelectorAll('h2').length,navValid:nav.length===13&&nav.every(a=>document.getElementById(new URL(a.href).hash.slice(1))),pageOverflow:document.documentElement.scrollWidth>innerWidth+2,rootOverflow:root.scrollWidth>root.clientWidth+2,figures,ctaHeight:root.querySelector('.se-btn-primary').getBoundingClientRect().height,leadVisible:root.querySelector('a[data-se-lead-id="eon-heat-pump"]')?.getClientRects().length>0,disclosure:/proviz/i.test(root.innerText)};
  });
  report.viewports.push(proof);console.log('AIR_AIR_VIEWPORT '+JSON.stringify(proof));assert.ok(proof.words>=1800&&proof.headings===13&&proof.navValid&&!proof.pageOverflow&&!proof.rootOverflow&&proof.ctaHeight>=44&&proof.leadVisible&&proof.disclosure);assert.ok(proof.figures.every(f=>f.within&&(!f.scroll||['auto','scroll'].includes(f.overflow))));
  await page.screenshot({path:'artifacts/air-air-buyer-'+width+'.png',fullPage:true});
 }
 report.status='browser_verified';console.log('SOLAR_AIR_AIR_REVIEW '+JSON.stringify(report));
}finally{writeFileSync('artifacts/air-air-buyer-review.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
