import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/tepelne-cerpadlo-monoblok/';
const body=readFileSync('content/rewrites/tepelne-cerpadlo-monoblok.html','utf8');
const live=process.argv.includes('--live');
const report={status:'not_verified',mode:live?'public_production':'local_revision_on_exact_public_shell',wordpress_writes:0,affiliate_clicks:0,targets:[],viewports:[]};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:375,height:900},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE&&!/(collect|analytics|telemetry|track-event|conversion|click\.php)/i.test(u.pathname)?r.continue():r.abort();});
 const page=await ctx.newPage();
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=tepelne-cerpadlo-monoblok&per_page=10&_fields=id,slug,link,modified_gmt,featured_media,categories',{maxRedirects:0});
 assert.equal(lookup.status(),200);const rows=await lookup.json();assert.equal(rows.length,1);assert.equal(rows[0].link,SITE+slug);assert.equal(rows[0].id,1593);assert.equal(rows[0].featured_media,0);assert.deepEqual(rows[0].categories,[4,1]);if(!live)assert.equal(rows[0].modified_gmt,'2026-10-07T12:05:46');report.identity=rows[0];
 for(const [path,commercial] of [['/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/',true],['/minimalni-a-maximalni-teploty-tepelneho-cerpadla/',false],['/umisteni-tepelneho-cerpadla-od-hranice-pozemku-souseda/',false],['/zalozni-zdroj-elektriny-pro-domacnost/',true]]){
  const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded',timeout:30000});
  const proof=await page.evaluate(()=>({canonical:document.querySelector('link[rel=canonical]')?.href,offers:document.querySelectorAll('article a[rel~="sponsored"],article a[data-se-lead-id],article a[data-se-monetized="true"]').length}));
  report.targets.push({path,status:res.status(),...proof});assert.equal(res.status(),200);assert.equal(proof.canonical,SITE+path);if(commercial)assert.ok(proof.offers>0);
 }
 assert.equal((await page.goto(SITE+slug,{waitUntil:'domcontentloaded'})).status(),200);
 assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+slug);
 const article=page.locator('article.se-content');assert.equal(await article.count(),1);
 report.old=await article.evaluate(el=>({words:(el.innerText.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length,heading:el.querySelector('h1')?.textContent||'',headings:[...el.querySelectorAll('h2')].map(e=>e.textContent.trim()),images:el.querySelectorAll('img').length,forms:el.querySelectorAll('form').length,leadLinks:el.querySelectorAll('a[data-se-lead-id],a[rel~="sponsored"]').length}));
 const oldLead=await article.locator('a[data-se-lead-id="eon-heat-pump"]').evaluateAll(links=>links.map(a=>({fallback:a.getAttribute('data-se-fallback'),placement:a.getAttribute('data-se-placement'),text:a.textContent.trim()})));
 const candidateLead=await page.evaluate(body=>[...new DOMParser().parseFromString(body,'text/html').querySelectorAll('a[data-se-lead-id="eon-heat-pump"]')].map(a=>({fallback:a.getAttribute('data-se-fallback'),placement:a.getAttribute('data-se-placement'),text:a.textContent.trim()})),body);
 report.leadParity={oldCount:oldLead.length,candidateCount:candidateLead.length,exact:JSON.stringify(oldLead)===JSON.stringify(candidateLead)};
 assert.ok(oldLead.length===1&&report.leadParity.exact,'Native lead mismatch');
 assert.equal(report.old.images,0,'Existing media needs explicit preservation review');
 assert.equal(report.old.forms,0,'Existing form needs explicit preservation review');
 assert.equal(report.old.heading.trim(),'Tepelné čerpadlo monoblok vs. split: co vybrat v roce 2026');
 if(!live)assert.ok(report.old.words<1750,'Existing article already comprehensive; review before rewriting');
 const newHeadings=await page.evaluate(body=>[...new DOMParser().parseFromString(body,'text/html').querySelectorAll('h2')].map(e=>e.textContent.trim()),body);
 assert.ok(report.old.headings.every(h=>newHeadings.includes(h)),'Original heading lost');
 if(!live)await article.evaluate((el,body)=>{const h=el.querySelector('h1')?.outerHTML||'';el.innerHTML=h+body;},body);
 if(live){assert.deepEqual(report.old.headings,newHeadings);assert.ok(await article.evaluate((el,body)=>{const norm=x=>x.replace(/\s+/g,' ').trim();const doc=new DOMParser().parseFromString(body,'text/html');const actual=norm(el.querySelector('.se-monoblock-guide')?.textContent||'');return [...doc.querySelectorAll('p,td')].every(p=>actual.includes(norm(p.textContent)));},body),'Live source paragraphs and table cells not present');}
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('.se-monoblock-guide');
   const words=(root.textContent.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length;
   const tables=[...root.querySelectorAll('table')].map(e=>{const r=e.getBoundingClientRect();return {within:r.left>=-2&&r.right<=innerWidth+2,scroll:e.scrollWidth>e.clientWidth+2};});
   return {width:innerWidth,words,headings:root.querySelectorAll('h2').length,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,rootOverflow:root.scrollWidth>root.clientWidth+2,tables,ctaHeight:root.querySelector('.se-btn-primary').getBoundingClientRect().height,leadVisible:root.querySelector('a[data-se-lead-id="eon-heat-pump"]')?.getClientRects().length>0,disclosure:/proviz/i.test(root.innerText)};
  });
  report.viewports.push(proof);console.log('MONOBLOCK_VIEWPORT '+JSON.stringify(proof));assert.ok(proof.words>=1850&&proof.headings>=12&&!proof.pageOverflow&&!proof.rootOverflow&&proof.ctaHeight>=44&&proof.leadVisible&&proof.disclosure);assert.ok(proof.tables.every(t=>t.within&&!t.scroll));
  await page.screenshot({path:'artifacts/monoblock-buyer-'+width+'.png',fullPage:true});
 }
 report.status='browser_verified';console.log('SOLAR_MONOBLOCK_REVIEW '+JSON.stringify(report));
}finally{writeFileSync('artifacts/monoblock-buyer-review.json',JSON.stringify(report,null,2)+'\n');if(browser)await browser.close();}
