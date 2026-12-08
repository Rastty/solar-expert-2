import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/fotovoltaika-vykon-na-m2/';
const body=readFileSync('content/rewrites/fotovoltaika-vykon-na-m2.html','utf8');
const publicMode=process.argv.includes('--public');
const report={status:'not_verified',mode:publicMode?'public_production_no_injection':'local_revision_on_exact_public_shell',wordpress_writes:0,affiliate_clicks:0,targets:[],viewports:[]};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:375,height:900},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE&&!/(collect|analytics|telemetry|track-event|conversion|click\.php)/i.test(u.pathname)?r.continue():r.abort();});
 const page=await ctx.newPage();
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=fotovoltaika-vykon-na-m2&per_page=10&_fields=id,slug,link,modified_gmt',{maxRedirects:0});
 assert.equal(lookup.status(),200);const rows=await lookup.json();assert.equal(rows.length,1);assert.equal(rows[0].link,SITE+slug);report.identity=rows[0];
 for(const [path,id,monetized] of [['/velikost-rozmery-a-hmotnost-solarnich-panelu/',null,true],['/fve-panely-na-strechu/',null,false],['/kolik-vyrobi-fotovoltaika-za-hodinu/',null,false],['/mppt-kalkulacka/',null,false],['/kolik-se-usetri-s-fotovoltaikou/',null,false],['/kolik-stoji-fotovoltaika/','kontrola-domovni-fve',true],['/solarni-sestava-na-chatu/',null,false]]){
  const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded',timeout:30000});
  const proof=await page.evaluate(({id,monetized})=>({canonical:document.querySelector('link[rel=canonical]')?.href,anchor:!id||!!document.getElementById(id),offers:monetized?document.querySelectorAll('article a[rel~="sponsored"],article a[data-se-lead-id],article a[data-se-monetized="true"]').length:null}),{id,monetized});
  report.targets.push({path,status:res.status(),...proof});assert.equal(res.status(),200);assert.equal(proof.canonical,SITE+path);assert.ok(proof.anchor);if(monetized)assert.ok(proof.offers>0);
 }
 assert.equal((await page.goto(SITE+slug,{waitUntil:'domcontentloaded'})).status(),200);
 assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+slug);
 const article=page.locator('article.se-content');assert.equal(await article.count(),1);
 report.old=await article.evaluate(el=>({words:(el.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length,heading:el.querySelector('h1')?.textContent||'',leadLinks:el.querySelectorAll('a[data-se-lead-id],a[rel~="sponsored"]').length}));
 if(publicMode){
  assert.equal(rows[0].id,702);assert.ok(Date.parse(rows[0].modified_gmt+'Z')>Date.parse('2026-10-07T11:20:06Z'),'Public REST still reports old revision');
  assert.equal(await article.locator('.se-density-guide').count(),1);
  report.publicProof=await article.evaluate((el,body)=>{
   const actual=el.querySelector('.se-density-guide'),expected=new DOMParser().parseFromString(body,'text/html').querySelector('.se-density-guide');
   const norm=s=>s.replace(/\s+/gu,' ').trim();
   const headingSignature=root=>[...root.querySelectorAll('h2')].map(h=>[h.id,norm(h.textContent)]);
   const paragraphs=root=>[...root.querySelectorAll('p')].map(p=>norm(p.textContent));
   const a=paragraphs(actual).filter(Boolean),b=paragraphs(expected).filter(Boolean);
   let cursor=0;for(const p of a){if(p===b[cursor])cursor++;}
   const exactSourceParagraphs=cursor===b.length;
   const fallback='https://www.eon.cz/domacnosti/usporne-technologie/solar/';
   const lead=[...document.querySelectorAll('main a[data-se-lead-id="eon-solar"],article a[data-se-lead-id="eon-solar"]')].filter(a=>a.getClientRects().length>0&&getComputedStyle(a).visibility==='visible');
   const exactLead=lead.filter(a=>a.getAttribute('data-se-fallback')===fallback&&a.getAttribute('data-se-placement')==='solar_legacy_article'&&a.hasAttribute('href')&&/Získat druhou nabídku FVE/i.test(a.innerText)&&/proviz/i.test(a.closest('aside')?.innerText||''));
   return {headingsMatch:JSON.stringify(headingSignature(actual))===JSON.stringify(headingSignature(expected)),paragraphCount:a.length,expectedParagraphCount:b.length,exactSourceParagraphs,openingMatch:a[0]===b[0],closingMatch:a.at(-1)===b.at(-1),visibleEonLeadCount:lead.length,exactLeadCount:exactLead.length,robots:document.querySelector('meta[name=robots]')?.content||'',leadDisclosure:/proviz/i.test(el.innerText)};
  },body);
  const p=report.publicProof;assert.ok(p.headingsMatch&&p.exactSourceParagraphs&&p.paragraphCount<=p.expectedParagraphCount+1&&p.openingMatch&&p.closingMatch&&p.visibleEonLeadCount===1&&p.exactLeadCount===1&&!/noindex/i.test(p.robots)&&p.leadDisclosure,JSON.stringify(p));
 }else{
  assert.ok(report.old.words<1800,'Existing article already comprehensive; review before rewriting');
  await article.evaluate((el,body)=>{const h=el.querySelector('h1')?.outerHTML||'';el.innerHTML=h+body;},body);
 }
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('.se-density-guide'),c=root.cloneNode(true);c.querySelectorAll('nav,style,script,[aria-hidden="true"]').forEach(x=>x.remove());
   const words=(c.textContent.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length,nav=[...root.querySelectorAll('nav a')];
   const figures=[...root.querySelectorAll('figure')].map(e=>{const r=e.getBoundingClientRect();return {within:r.left>=-2&&r.right<=innerWidth+2,scroll:e.scrollWidth>e.clientWidth+2,overflow:getComputedStyle(e).overflowX};});
   return {width:innerWidth,words,headings:root.querySelectorAll('h2').length,navValid:nav.length===8&&nav.every(a=>document.getElementById(new URL(a.href).hash.slice(1))),pageOverflow:document.documentElement.scrollWidth>innerWidth+2,rootOverflow:root.scrollWidth>root.clientWidth+2,figures,ctaHeight:root.querySelector('.se-btn-primary').getBoundingClientRect().height};
  });
  report.viewports.push(proof);console.log('DENSITY_VIEWPORT '+JSON.stringify(proof));assert.ok(proof.words>=1800&&proof.headings===8&&proof.navValid&&!proof.pageOverflow&&!proof.rootOverflow&&proof.ctaHeight>=44);assert.ok(proof.figures.every(f=>f.within&&(!f.scroll||['auto','scroll'].includes(f.overflow))));
  await page.screenshot({path:'artifacts/density-buyer-'+width+'.png',fullPage:true});
 }
 report.status='browser_verified';console.log('SOLAR_DENSITY_REVIEW '+JSON.stringify(report));
}finally{writeFileSync('artifacts/density-buyer-review.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
