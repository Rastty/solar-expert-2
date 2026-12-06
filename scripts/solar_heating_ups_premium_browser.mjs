import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/zalozni-zdroj-pro-obehove-cerpadlo/',live=process.argv.includes('--live');
mkdirSync('artifacts',{recursive:true});let browser;
const report={status:'not_verified',mode:live?'public_production':'local_exact_php_fixture_on_public_shell',widths:[],affiliate_clicks:0,wordpress_writes:0};
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:900}});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE?r.continue():r.abort();});
 const page=await ctx.newPage();const res=await page.goto(SITE+slug,{waitUntil:'domcontentloaded',timeout:30000});assert.equal(res.status(),200);
 if(!live){
  const body=readFileSync('/tmp/solar-heating-ups-premium-preview.html','utf8');
  // Replace only the article body in local DOM, never the server. Rebind the existing trusted calculator script.
  const source=await page.locator('#se-urc-script-v1').textContent();
  await page.locator('article.se-content').evaluate((el,html)=>{const h=el.querySelector('h1');el.innerHTML=(h?h.outerHTML:'')+html;},body);
  await page.evaluate(source=>{const s=document.createElement('script');s.textContent=source;document.body.appendChild(s);},source);
 }
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('article.se-content'),s=root?.querySelector('[data-se-heating-ups-premium-v2]'),c=root?.querySelector('[data-se-ups-runtime-calc-v1]');
   if(!s||!c)throw Error('exact offer section or calculator absent');
   const copy=root.cloneNode(true);copy.querySelectorAll('style,script,nav,svg,[aria-hidden="true"],button,input,select,textarea').forEach(x=>x.remove());
   const links=[...s.querySelectorAll('a[data-se-deal-id]')];
   return {width:innerWidth,words:(copy.textContent.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length,sectionOverflow:s.scrollWidth>s.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,rootOverflow:root.scrollWidth>root.clientWidth+2,buttons:links.map(a=>({id:a.dataset.seDealId,height:a.getBoundingClientRect().height,within:a.getBoundingClientRect().right<=innerWidth+2,monetized:a.dataset.seMonetized,host:new URL(a.href).host})),navValid:[...s.querySelectorAll('nav a')].every(a=>document.getElementById(new URL(a.href).hash.slice(1))),inputs:c.querySelectorAll('input').length,canonical:document.querySelector('link[rel=canonical]')?.href};
  });
  report.widths.push(proof);console.log('HEATING_UPS_LAYOUT '+JSON.stringify(proof));
  await page.locator('[data-se-heating-ups-premium-v2]').screenshot({path:'artifacts/heating-ups-premium-'+width+'.png'});
  assert.ok(proof.words>=1800&&proof.navValid&&!proof.sectionOverflow&&!proof.pageOverflow&&!proof.rootOverflow);assert.equal(proof.buttons.length,2);assert.equal(proof.inputs,8);assert.equal(proof.canonical,SITE+slug);
  assert.ok(proof.buttons.every(a=>a.height>=44&&a.within&&a.monetized===(live?'true':'false')&&a.host===(live?'ehub.cz':'www.vselektro.eu')));
 }
 const calc=page.locator('[data-se-ups-runtime-calc-v1]');
 assert.equal(await calc.locator('[data-urc-required]').textContent(),'119 Ah');
 await calc.locator('#se-urc-hours').fill('8');await calc.locator('[data-urc-calculate]').click();
 assert.equal(await calc.locator('[data-urc-required]').textContent(),'80 Ah');
 await calc.locator('#se-urc-hours').fill('24');await calc.locator('[data-urc-calculate]').click();
 assert.equal(await calc.locator('[data-urc-required]').textContent(),'238 Ah');
 await calc.locator('[data-urc-reset]').click();assert.equal(await calc.locator('[data-urc-required]').textContent(),'119 Ah');
 report.calculatorVerified=true;report.status='browser_verified';console.log('SOLAR_HEATING_UPS_PREMIUM_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/heating-ups-premium-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
