import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const SITE='https://solar-expert.cz',slug='/lifepo4-baterie-12v-100ah-srovnani/',backup='/zalozni-zdroj-elektriny-pro-domacnost/';
const body=readFileSync('content/rewrites/lifepo4-baterie-12v-100ah-srovnani.html','utf8');
mkdirSync('artifacts',{recursive:true});
const result={status:'not_verified',wordpress_writes:0,affiliate_clicks:0,liveBackup:[],draft:[],targets:[]};
let browser;
async function check(page,selector,mode,width){
 await page.setViewportSize({width,height:900});
 const proof=await page.evaluate(selector=>{
  const root=document.querySelector(selector);
  if(!root)throw Error('article root missing');
  const clone=root.cloneNode(true);clone.querySelectorAll('nav,style,svg,[aria-hidden="true"]').forEach(x=>x.remove());
  const words=(clone.textContent.match(/\p{L}+(?:[-–]\p{L}+)*/gu)||[]).length;
  const nav=[...root.querySelectorAll('nav a')];
  const figures=[...root.querySelectorAll('figure')].map(e=>{const r=e.getBoundingClientRect();return {width:r.width,within:r.left>=-2&&r.right<=innerWidth+2,scroll:e.scrollWidth>e.clientWidth+2,overflow:getComputedStyle(e).overflowX};});
  const visible=root.getBoundingClientRect().height>0&&getComputedStyle(root).visibility==='visible';
  const canonical=document.querySelector('link[rel=canonical]')?.href||null;
  return {width:innerWidth,words,visible,canonical,headings:root.querySelectorAll('h2').length,navValid:nav.length===9&&nav.every(a=>document.getElementById(new URL(a.href).hash.slice(1))),rootOverflow:root.scrollWidth>root.clientWidth+2,pageOverflow:document.documentElement.scrollWidth>innerWidth+2,figures};
 },selector);
 result[mode].push(proof);console.log(mode+' '+JSON.stringify(proof));
 await page.screenshot({path:'artifacts/solar-battery-buyer-'+mode+'-'+width+'.png',fullPage:true});
 assert.ok(proof.visible&&proof.words>=1800&&proof.headings===9&&proof.navValid);
 assert.ok(!proof.rootOverflow&&!proof.pageOverflow);assert.ok(proof.figures.every(f=>f.within&&(!f.scroll||['auto','scroll'].includes(f.overflow))));
 assert.equal(proof.canonical,SITE+(mode==='liveBackup'?backup:slug));
}
try{
 browser=await chromium.launch();
 const ctx=await browser.newContext({viewport:{width:375,height:900},serviceWorkers:'block'});
 await ctx.route('**/*',r=>{const q=r.request(),u=new URL(q.url());return q.method()==='GET'&&u.origin===SITE?r.continue():r.abort();});
 const page=await ctx.newPage();
 const live=await page.goto(SITE+backup,{waitUntil:'domcontentloaded',timeout:30000});assert.equal(live.status(),200);
 const lookup=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=zalozni-zdroj-elektriny-pro-domacnost&per_page=10&_fields=id,slug,link',{maxRedirects:0,timeout:25000});assert.equal(lookup.status(),200);const matches=await lookup.json();assert.ok(Array.isArray(matches)&&matches.length===1&&matches[0].link===SITE+backup);result.livePostId=matches[0].id;
 for(const width of [375,1280])await check(page,'.se-backup-guide','liveBackup',width);
 result.liveBackupVerified=true;
 console.log('LIVE_BACKUP_VERIFIED '+JSON.stringify({postId:result.livePostId,viewports:result.liveBackup}));
 const targets=[['/vyber-baterii/',false],['/jakou-baterii-k-solarnimu-panelu-400w/',true],['/jakou-baterii-k-menici-2000w/',true],['/mppt-kalkulacka/',false],['/jak-vybrat-mppt-regulator-pro-400w-panel/',true],['/solarni-sestava-na-chatu/',false],['/jak-velkou-baterii-k-fotovoltaice/',false],['/jak-doporucujeme/',false],[backup,false]];
 for(const [path,monetized] of targets){
  const res=await page.goto(SITE+path,{waitUntil:'domcontentloaded',timeout:30000});
  const proof=await page.evaluate(m=>({canonical:document.querySelector('link[rel=canonical]')?.href||null,offers:m?document.querySelectorAll('a[data-se-monetized="true"],a[data-se-lead-id],a[rel~="sponsored"]').length:null}),monetized);
  const rec={path,status:res?.status(),...proof};result.targets.push(rec);console.log('TARGET '+JSON.stringify(rec));assert.equal(rec.status,200);assert.equal(rec.canonical,SITE+path);if(monetized)assert.ok(rec.offers>0);
 }
 const duplicate=await ctx.request.get(SITE+'/wp-json/wp/v2/posts?slug=lifepo4-baterie-12v-100ah-srovnani&per_page=10&_fields=id,slug',{maxRedirects:0,timeout:25000});assert.equal(duplicate.status(),200);const found=await duplicate.json();assert.ok(Array.isArray(found));result.publicSlugMatches=found.length;assert.equal(found.length,1);assert.equal(found[0].id,1665);
 const res=await page.goto(SITE+slug,{waitUntil:'domcontentloaded'});assert.equal(res.status(),200);
 const article=page.locator('article.se-content');assert.equal(await article.count(),1);
 assert.equal(await article.locator('.se-lfp100-guide').count(),1);
 await article.locator('.se-lfp100-guide').evaluate((el,body)=>{const t=document.createElement('template');t.innerHTML=body;el.replaceWith(t.content);},body);
 for(const width of [375,1280])await check(page,'.se-lfp100-guide','draft',width);
 result.status='browser_verified';console.log('SOLAR_BATTERY_BUYER_REVIEW '+JSON.stringify(result));
}finally{writeFileSync('artifacts/solar-battery-buyer-review.json',JSON.stringify(result,null,2));if(browser)await browser.close();}
