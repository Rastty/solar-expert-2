import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/zalozni-zdroj-elektriny-pro-domacnost/',live=process.argv.includes('--live');
mkdirSync('artifacts',{recursive:true});let browser;
const report={status:'not_verified',mode:live?'public_production':'local_exact_php_fixture_on_public_shell',widths:[],affiliate_clicks:0,wordpress_writes:0};
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({serviceWorkers:'block',viewport:{width:375,height:900}});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE?r.continue():r.abort();});
 const page=await ctx.newPage();const res=await page.goto(SITE+slug,{waitUntil:'domcontentloaded',timeout:30000});assert.equal(res.status(),200);
 if(!live){const body=readFileSync('/tmp/solar-home-backup-capacity-preview.html','utf8');await page.locator('.se-backup-guide').evaluate((el,html)=>{el.outerHTML=html;},body);}
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});
  const proof=await page.evaluate(()=>{
   const root=document.querySelector('.se-backup-guide'),s=root?.querySelector('[data-se-home-backup-capacity-v2]');
   if(!s)throw Error('exact offer section absent');
   const choice=root.querySelectorAll('[data-se-backup-station-choice="1"]');
   if(choice.length!==1||choice[0].closest('.se-note')?.querySelector('h3')?.textContent!=='Přenosná bateriová stanice')throw Error('Station choice scope mismatch');
   const a=choice[0],box=a.getBoundingClientRect();
   if(new URL(a.href).pathname!=='/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/'||new URL(a.href).origin!==location.origin||box.height<44||box.right>innerWidth+1||box.left<0)throw Error('Station choice link layout or target mismatch');
   const copy=root.cloneNode(true);copy.querySelectorAll('style,script,nav,svg,[aria-hidden="true"]').forEach(x=>x.remove());
   const links=[...s.querySelectorAll('a[data-se-deal-id]')];
   if(!s.textContent.includes('4,0–5,6 h / 1,9–2,6 h')||!s.textContent.includes('40 Ah')||!s.textContent.includes('Ověřit kapacitu u prodejce'))throw Error('capacity disclosure absent');
   return {stationChoiceHeight:box.height,width:innerWidth,words:(copy.textContent.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length,sectionOverflow:s.scrollWidth>s.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,rootOverflow:root.scrollWidth>root.clientWidth+2,buttons:links.map(a=>({id:a.dataset.seDealId,height:a.getBoundingClientRect().height,within:a.getBoundingClientRect().right<=innerWidth+2,monetized:a.dataset.seMonetized,host:new URL(a.href).host})),navValid:[...root.querySelectorAll('nav a')].every(a=>document.getElementById(new URL(a.href).hash.slice(1)))};
  });
  report.widths.push(proof);console.log('BACKUP_CAPACITY_LAYOUT '+JSON.stringify(proof));
  await page.locator('[data-se-home-backup-capacity-v2]').screenshot({path:'artifacts/home-backup-capacity-'+width+'.png'});
  assert.ok(proof.words>=1800&&proof.navValid&&!proof.sectionOverflow&&!proof.pageOverflow&&!proof.rootOverflow);assert.equal(proof.buttons.length,2);
  assert.ok(proof.buttons.every(a=>a.height>=44&&a.within&&a.monetized===(live?'true':'false')&&a.host===(live?'ehub.cz':'www.vselektro.eu')));
 }
 const target=await page.goto(SITE+'/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/',{waitUntil:'domcontentloaded',timeout:30000});assert.equal(target.status(),200);assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),SITE+'/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/');assert.equal(await page.locator('#nakup').count(),1);report.target_http=200;
 report.status='browser_verified';console.log('SOLAR_HOME_BACKUP_CAPACITY_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/home-backup-capacity-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
