import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',live=process.argv.includes('--live');
const old=readFileSync('/tmp/solar-builder-recovery-old.js','utf8').trim(),next=readFileSync('assets/js/builder-recovery-buying-v2.js','utf8').trim();
const report={status:'not_verified',mode:live?'public_production':'local_response_exact_source_replacement',journeys:[],affiliate_clicks:0,wordpress_writes:0,analytics_posts_delivered:0};let browser;
mkdirSync('artifacts',{recursive:true});
try{
 browser=await chromium.launch();
 for(const path of ['/','/solarni-sestava-na-chatu/'])for(const width of [375,1280]){
  const ctx=await browser.newContext({viewport:{width,height:812},serviceWorkers:'block',reducedMotion:'reduce'});
  await ctx.route('**/*',async r=>{
   const q=r.request(),u=new URL(q.url());
   if(q.method()!=='GET'||!(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js')))return r.abort();
   if(!live&&q.isNavigationRequest()&&u.origin===SITE&&u.pathname===path){
    const res=await r.fetch(),html=await res.text();
    assert.equal(html.split(old).length,2,'Exact old live inline source must exist once');
    return r.fulfill({response:res,body:html.replace(old,next)});
   }
   return r.continue();
  });
  const page=await ctx.newPage();const errors=[];page.on('pageerror',e=>errors.push(String(e.message)));
  const response=await page.goto(SITE+path+'?solar_builder_recovery_buying_proof=20261206',{waitUntil:'domcontentloaded',timeout:45000});assert.equal(response.status(),200);
  await page.waitForFunction(()=>{const e=document.querySelector('#builder'),s=e&&window.Alpine?.$data(e);return s&&s.catalogReady&&!s.catalogLoading&&typeof s.preset==='function';},null,{timeout:35000});
  const note=page.locator('#builder [data-se-builder-recovery-buying-v2="1"]');
  await note.waitFor({state:'attached'});assert.equal(await note.count(),1);assert.equal(await note.isVisible(),false);
  const preset=page.getByRole('button',{name:/Chata \/ zahradní domek/});await preset.click();
  const top=page.locator('[data-se-builder-next-calculate-v2="1"]');await top.waitFor({state:'visible'});
  await top.click();
  await page.waitForFunction(()=>window.Alpine.$data(document.querySelector('#builder')).step===4);
  const result=await page.evaluate(()=>{const s=window.Alpine.$data(document.querySelector('#builder'));return {wh:s.result?.energyWh,complete:s.completeBundles.length,preview:s.previewMode,voltage:s.result?.voltage};});
  assert.equal(result.wh,1448);assert.equal(result.preview,false);
  // Check real no-bundle condition without manufacturing a catalog failure.
  if(result.complete===0){
   await note.waitFor({state:'visible'});
   const proof=await note.evaluate(e=>({within:e.getBoundingClientRect().right<=innerWidth+2&&e.getBoundingClientRect().left>=-2,overflow:e.scrollWidth>e.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,summary:e.querySelector('[data-se-recovery-summary]').textContent,links:[...e.querySelectorAll('a')].map(a=>({href:a.getAttribute('href'),height:a.getBoundingClientRect().height})),copy:e.innerText}));
   assert.ok(proof.within&&!proof.overflow&&!proof.pageOverflow);assert.ok(proof.summary.includes('1,448')&&proof.summary.includes('vašeho nastavení'));
   assert.ok(proof.copy.includes('Nepřenáší váš individuální výpočet')&&proof.copy.includes('ne náhradní hotovou sestavu'));
   assert.ok(!proof.copy.includes('nemáme aktuálně skladem'));assert.deepEqual(proof.links.map(x=>x.href),['/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-kit-choice-title','/vyber-baterii/?scenario=builder-chata']);assert.ok(proof.links.every(x=>x.height>=44));
   await note.screenshot({path:'artifacts/builder-recovery-buying-'+(path==='/'?'home':'tool')+'-'+width+'.png'});
   report.journeys.push({path,width,result,proof});
  }else{
   assert.equal(await note.isVisible(),false);
   report.journeys.push({path,width,result,hiddenForComplete:true});
  }
  await page.evaluate(()=>window.Alpine.$data(document.querySelector('#builder')).reset());await note.waitFor({state:'hidden'});
  assert.equal(errors.length,0);await ctx.close();
 }
 // Verify destinations without any outgoing affiliate navigation.
 const ctx=await browser.newContext({serviceWorkers:'block'});await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&(u.origin===SITE||(u.hostname==='cdn.jsdelivr.net'&&u.pathname==='/npm/alpinejs@3.14.9/dist/cdn.min.js'))?r.continue():r.abort();});const page=await ctx.newPage();
 const kit=await page.goto(SITE+'/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-kit-choice-title',{waitUntil:'domcontentloaded'});assert.equal(kit.status(),200);assert.equal(await page.locator('#se-kit-choice-title').count(),1);assert.ok(await page.locator('[data-se-small-kit-buyer-v1] a[data-se-monetized="true"]').count()>0);
 const bat=await page.goto(SITE+'/vyber-baterii/?scenario=builder-chata',{waitUntil:'domcontentloaded'});assert.equal(bat.status(),200);await page.locator('[data-se-builder-cottage-model="v2"]').waitFor({state:'visible',timeout:35000});
 assert.ok((await page.locator('[data-se-builder-cottage-model="v2"]').innerText()).includes('1,448'));
 report.destinationsVerified=true;await ctx.close();
 assert.equal(report.journeys.filter(j=>j.result.complete===0).length,4,'Real no-bundle scenario changed; review before release');
 report.status='browser_verified';console.log('SOLAR_BUILDER_RECOVERY_BUYING_BROWSER '+JSON.stringify(report));
}finally{writeFileSync('artifacts/builder-recovery-buying-browser.json',JSON.stringify(report,null,2));if(browser)await browser.close();}
