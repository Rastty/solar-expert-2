import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {readFileSync,mkdirSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',live=process.argv.includes('--live');
const php=readFileSync('content/snippets/quote-local-report-v1.php','utf8');
const script=php.match(/<script id="se-quote-local-report-v1">[\s\S]*?<\/script>/)[0];
const report={status:'not_verified',mode:live?'public_production':'local_exact_script_preview',viewports:[],wordpress_writes:0,affiliate_clicks:0,analytics_network_writes:0};
mkdirSync('artifacts',{recursive:true});let browser;
try{
 browser=await chromium.launch();
 for(const width of [375,1280]){
  const ctx=await browser.newContext({viewport:{width,height:900},serviceWorkers:'block',acceptDownloads:true});
  await ctx.route('**/*',async r=>{
   const q=r.request(),u=new URL(q.url());
   if(q.method()!=='GET'||(u.origin!==SITE&&!(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js')))return r.abort();
   if(!live&&q.isNavigationRequest()&&u.pathname==='/quote-checker/'){
     const res=await r.fetch(),html=await res.text();
     assert.ok(!html.includes('id="se-quote-local-report-v1"'));
     assert.equal(html.split('</body>').length,2);
     return r.fulfill({response:res,body:html.replace('</body>',()=>script+'</body>')});
   }
   return r.continue();
  });
  const page=await ctx.newPage();const errors=[];page.on('pageerror',e=>errors.push(String(e.message).slice(0,120)));
  const response=await page.goto(SITE+'/quote-checker/?solar_quote_local_report=20261208',{waitUntil:'domcontentloaded'});assert.equal(response.status(),200);
  await page.waitForFunction(()=>window.Alpine&&typeof Alpine.$data==='function'&&document.querySelector('[data-se-quote-local-report-v1]'));
  const root=page.locator('[x-data="solarExpertQuoteChecker()"]'),panel=root.locator('[data-se-quote-local-report-v1]'),dl=panel.locator('[data-se-quote-download]');
  const check=root.getByRole('button',{name:'Prověřit nabídku',exact:false});
  assert.equal(await panel.isVisible(),false);
  await check.click();await dl.waitFor({state:'visible'});await page.waitForFunction(()=>!document.querySelector('[data-se-quote-download]').disabled);
  const proof=await panel.evaluate(e=>{const r=e.getBoundingClientRect();return {width:innerWidth,within:r.left>=-2&&r.right<=innerWidth+2,overflow:e.scrollWidth>e.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,buttonHeight:e.querySelector('button').getBoundingClientRect().height,links:[...e.querySelectorAll('a')].map(a=>a.getAttribute('href'))};});
  assert.ok(proof.within&&!proof.overflow&&!proof.pageOverflow&&proof.buttonHeight>=44);assert.deepEqual(proof.links,['/vyber-baterii/','/mppt-kalkulacka/','/kolik-stoji-fotovoltaika/#kontrola-domovni-fve']);
  const [download]=await Promise.all([page.waitForEvent('download'),dl.click()]);const content=readFileSync(await download.path(),'utf8');
  assert.ok(content.includes('Zadané parametry:')&&content.includes('Jednotlivé kontroly:')&&content.includes('Vyžádejte si od dodavatele')&&content.includes('Vyžaduje doplnění / ověření'));
  await root.locator('#se-quote-daily-kwh').fill('4.2');assert.equal(await dl.isDisabled(),true);
  assert.ok(await root.getByText('Zobrazený výsledek patří předchozímu výpočtu',{exact:false}).isVisible());
  await check.click();await page.waitForFunction(()=>!document.querySelector('[data-se-quote-download]').disabled);
  const [updated]=await Promise.all([page.waitForEvent('download'),dl.click()]);const newer=readFileSync(await updated.path(),'utf8');assert.ok(newer.includes('Denní spotřeba (kWh): 4.2')&&!newer.includes('Denní spotřeba (kWh): 2.5'));
  await panel.screenshot({path:'artifacts/quote-local-report-'+width+'.png'});
  await root.getByRole('button',{name:'Vymazat výsledek'}).click();await panel.waitFor({state:'hidden',timeout:5000});assert.equal(await dl.isDisabled(),true);assert.equal(await panel.isVisible(),false);
  assert.deepEqual(errors,[]);report.viewports.push({...proof,download:true,changedInputBlocked:true,recomputed:true,reset:true});
  await ctx.close();
 }
 report.status='browser_verified';console.log('SOLAR_QUOTE_LOCAL_REPORT_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/quote-local-report-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
