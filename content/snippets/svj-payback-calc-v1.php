/** Existing SVJ guide, scoped interactive project economics. No personal data collection, no lead changes. */
function solar_expert_svj_payback_calc_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content) || strlen($content)>600000) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || (int)$post->ID!==377 || $post->post_name!=='navratnost-fotovoltaicke-elektrarny-v-bytovem-dome' || strpos($content,'data-se-svj-payback-calc-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Modelový příklad bez falešného slibu návratnosti\s*</h2>~u';
    $lead='<p class="se-note"><strong>Chystáte společnou FVE pro SVJ?</strong>';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1 || substr_count($content,$lead)!==1 || strpos($content,'data-se-lead-id="eon-svj"')===false || !preg_match('/<\/p\s*>/i',$content,$intro,PREG_OFFSET_CAPTURE)) return $content;
    $block=<<<'SE_SVJ_PAYBACK'
<section data-se-svj-payback-calc-v1="1" aria-labelledby="se-svj-payback-title" style="box-sizing:border-box;min-width:0;margin:22px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-svj-payback-calc-v1] *{box-sizing:border-box}[data-se-svj-payback-calc-v1] [hidden]{display:none!important}[data-se-svj-payback-calc-v1] .se-svj-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-svj-payback-calc-v1] .se-svj-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-svj-payback-calc-v1] label{display:block;font-weight:700}[data-se-svj-payback-calc-v1] input{display:block;min-width:0;width:100%;max-width:100%;min-height:44px;background:white;color:#142e2b;border:1px solid #748f87;border-radius:8px;padding:8px 10px;font:inherit;margin:4px 0}[data-se-svj-payback-calc-v1] button{min-height:44px;max-width:100%;border:1px solid #567d71;background:white;color:#142e2b;border-radius:8px;font:inherit;font-weight:600;padding:8px 12px;white-space:normal;cursor:pointer}[data-se-svj-payback-calc-v1] button[aria-pressed="true"]{background:#205d53;color:#fff;border-color:#205d53}[data-se-svj-payback-calc-v1] :is(button,input,a,[tabindex]):focus-visible{outline:3px solid #205d53;outline-offset:3px}[data-se-svj-payback-calc-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-svj-payback-calc-v1] .se-svj-value{font-size:clamp(1.3rem,4vw,1.8rem);font-weight:750;color:#205d53;margin:4px 0;overflow-wrap:anywhere}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Kalkulačka pro SVJ a bytová družstva</p>
<h2 id="se-svj-payback-title" style="margin:8px 0;color:#142e2b">Za kolik let se vrátí fotovoltaika v bytovém domě?</h2>
<p>Porovnejte tři scénáře využití výroby, nebo zadejte vlastní nabídku. Výchozí příklad používá 25 MWh roční výroby, 72 % skutečného využití v domě a hypotetickou investici 1 mil. Kč. <strong>Nejde o ceník ani výnos konkrétní střechy.</strong></p>
<form data-svj-form novalidate>
<p style="margin:0 0 6px;font-weight:700">1. Vyberte model využití výroby</p>
<div role="group" aria-label="Modelové scénáře využití výroby" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px"><button type="button" data-svj-preset="40" aria-pressed="false">Opatrný · 40 %</button><button type="button" data-svj-preset="72" aria-pressed="true">Střední · 72 %</button><button type="button" data-svj-preset="90" aria-pressed="false">Příznivý · 90 %</button></div>
<p style="margin:0 0 6px;font-weight:700">2. Upravte vstupy podle nabídky</p>
<div class="se-svj-grid">
<div class="se-svj-card"><label for="se-svj-production">Roční výroba (kWh)</label><input id="se-svj-production" name="production" type="number" inputmode="decimal" min="1" max="10000000" step="any" value="25000" aria-describedby="se-svj-production-hint"><small id="se-svj-production-hint">Odhad AC energie po ztrátách, nikoli výkon v kWp.</small></div>
<div class="se-svj-card"><label for="se-svj-share">Využitá výroba (%)</label><input id="se-svj-share" name="share" type="number" inputmode="decimal" min="0" max="100" step="any" value="72" aria-describedby="se-svj-share-hint"><small id="se-svj-share-hint">Přímá spotřeba a skutečně přiřazené sdílení dohromady.</small></div>
<div class="se-svj-card"><label for="se-svj-value">Hodnota využití (Kč/kWh)</label><input id="se-svj-value" name="value" type="number" inputmode="decimal" min="0" max="100" step="any" value="5" aria-describedby="se-svj-value-hint"><small id="se-svj-value-hint">Vážená ušetřená proměnná cena za využitou kWh.</small></div>
<div class="se-svj-card"><label for="se-svj-export">Hodnota zbytku (Kč/kWh)</label><input id="se-svj-export" name="export" type="number" inputmode="decimal" min="-10" max="100" step="any" value="1" aria-describedby="se-svj-export-hint"><small id="se-svj-export-hint">Průměrný čistý výnos z nevyužité výroby; bez výkupu 0 Kč.</small></div>
<div class="se-svj-card"><label for="se-svj-invest">Celková investice (Kč)</label><input id="se-svj-invest" name="invest" type="number" inputmode="decimal" min="1" max="1000000000" step="any" value="1000000" aria-describedby="se-svj-invest-hint"><small id="se-svj-invest-hint">Kompletní realizace po potvrzené nevratné podpoře, ne po odečtu úvěru.</small></div>
<div class="se-svj-card"><label for="se-svj-cost">Provozní náklady (Kč/rok)</label><input id="se-svj-cost" name="cost" type="number" inputmode="decimal" min="0" max="100000000" step="any" value="15000" aria-describedby="se-svj-cost-hint"><small id="se-svj-cost-hint">Servis, pojištění, správa a další pravidelné výdaje.</small></div>
</div>
<p style="margin:12px 0"><button type="reset">Obnovit výchozí příklad</button></p>
</form>
<p data-svj-error role="alert" hidden style="padding:12px;border:1px solid #b45309;background:#fff8ed;color:#78350f;border-radius:8px;font-weight:600">Zkontrolujte všechny hodnoty. Výroba a investice musejí být kladné, využití 0–100 %, cena využití 0–100 Kč/kWh, hodnota zbytku −10 až 100 Kč/kWh a náklady nezáporné, v uvedených mezích.</p>
<div data-svj-results aria-live="polite" aria-atomic="true">
<p style="margin:16px 0 6px;font-weight:700">3. Výsledek pro celý dům před financováním</p>
<div class="se-svj-grid">
<div class="se-svj-card"><small>Čistý přínos za rok</small><p class="se-svj-value" data-svj-net>82 000 Kč</p><small>Po zadaných provozních nákladech</small></div>
<div class="se-svj-card"><small>Prostá návratnost</small><p class="se-svj-value" data-svj-years>12,2 roku</p><small>Při neměnném čistém ročním přínosu</small></div>
<div class="se-svj-card"><small>Využitá výroba / zbytek</small><p class="se-svj-value" data-svj-energy>18 / 7 MWh</p><div aria-hidden="true" style="height:10px;border-radius:6px;background:#dce7e3;overflow:hidden"><div data-svj-bar style="height:100%;width:72%;background:#205d53"></div></div><small data-svj-percent>72 % využito</small></div>
</div>
<p data-svj-breakdown style="margin:12px 0 0">90 000 Kč hodnota využití + 7 000 Kč hodnota zbytku − 15 000 Kč provoz.</p>
<p data-svj-negative hidden style="font-weight:700">Při nulovém nebo záporném přínosu v tomto modelu nevychází kladná prostá návratnost.</p>
</div>
<p><small>Model bez změn cen, degradace, diskontování, daní, splátek nebo mimořádných výměn. Pokud přebytky nejsou placené nebo jsou omezené, použijte tomu odpovídající průměrnou hodnotu. Pokud má projekt baterii, zahrňte její ztráty i obnovu do skutečného modelu; kalkulačka akumulaci samostatně nesimuluje. Pro sdílení jsou nutná data za 15 minut, nikoli jen roční součty.</small></p>
<noscript><p>Pro vlastní přepočet zapněte JavaScript; výše zůstává výchozí model.</p></noscript>
<h3 style="color:#142e2b">Jak moc rozhoduje využití výroby?</h3>
<p>Stejné hypotetické vstupy výchozí kalkulačky, liší se jen procento využité výroby.</p>
<div role="region" aria-label="Tři scénáře návratnosti SVJ" tabindex="0" style="overflow-x:auto;max-width:100%;background:#fff;border:1px solid #c9ddd9;border-radius:10px"><table style="min-width:440px;width:100%;margin:0"><thead><tr><th scope="col">Využití výroby</th><th scope="col">Využito / zbytek</th><th scope="col">Čistý přínos/rok</th><th scope="col">Prostá návratnost</th></tr></thead><tbody><tr><th scope="row">40 %</th><td>10 / 15 MWh</td><td>50 000 Kč</td><td>20 let</td></tr><tr><th scope="row">72 %</th><td>18 / 7 MWh</td><td>82 000 Kč</td><td>12,2 roku</td></tr><tr><th scope="row">90 %</th><td>22,5 / 2,5 MWh</td><td>100 000 Kč</td><td>10 let</td></tr></tbody></table></div>
<h3 style="color:#142e2b">Přínos domu není totéž co peníze na účtu SVJ</h3>
<p>Při hypotetickém rozdělení 18 MWh na 4 MWh společných prostor a 14 MWh sdílených do bytů, vše oceněné 5 Kč/kWh, připadá 20 000 Kč úspory na společné prostory a 70 000 Kč do vyúčtování bytů. Pokud SVJ obdrží 7 000 Kč za výkup, samo nese 15 000 Kč ročních nákladů a sdílí bez vnitřní úplaty, má na svém rozpočtu jen 12 000 Kč čistého přínosu. Členové mají dalších 70 000 Kč mimo účet SVJ. Úhrada za sdílení uvnitř domu přesouvá peníze mezi účastníky; nelze ji podruhé přičíst k souhrnné úspoře. Skutečné podmínky, fixní platby a zúčtování ověřte dle <a href="https://eru.gov.cz/sdileni-elektriny-energeticka-spolecenstvi" rel="noopener">ERÚ</a> a <a href="https://www.cezdistribuce.cz/cs/pro-zakazniky/potrebuji-vyresit/stavajici-pripojeni/sdileni-elektriny" rel="noopener">distributora</a>. Skupina typu 3 za společnou HDS se liší od sdílení využívajícího distribuční síť.</p>
<p>Pokud je z investice 1 mil. Kč financováno hypotetickým bezúročným úvěrem 800 000 Kč na 15 let s rovnoměrnou měsíční splátkou jistiny bez poplatků, vychází splátka přibližně 4 444 Kč měsíčně (53 333 Kč ročně). Rozpočet SVJ ve výše uvedeném příkladu by bez dalších příspěvků nebo vnitřní úhrady sdílení splátku nepokryl. Nejde o schválené financování ani podmínky konkrétní banky; ověřte program <a href="https://novazelenausporam.cz/bezurocny-uver-svj-bytova-druzstva/" rel="noopener">NZÚ pro SVJ a bytová družstva</a>. Bezúročný úvěr není dotace a nesnižuje pořizovací cenu.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-svj-quote-v1">Vyžádat srovnatelnou nabídku pro SVJ →</a><a href="/kolik-vyrobi-fotovoltaika-za-den/">Odhad výroby FVE</a><a href="/jak-velkou-baterii-k-fotovoltaice/">Rozhodnutí o baterii</a></p>
<script id="se-svj-payback-script-v1">(function(){
'use strict';
function calculate(v){
 if(Object.values(v).some(x=>!Number.isFinite(x))||v.production<1||v.production>1e7||v.share<0||v.share>100||v.value<0||v.value>100||v.export< -10||v.export>100||v.invest<1||v.invest>1e9||v.cost<0||v.cost>1e8)return null;
 const used=v.production*v.share/100,rest=v.production-used,own=used*v.value,sold=rest*v.export,net=own+sold-v.cost;
 return {used,rest,own,sold,net,years:net>0?v.invest/net:null};
}
const root=document.querySelector('[data-se-svj-payback-calc-v1]');
if(!root)return;
const form=root.querySelector('form'),fields=[...form.querySelectorAll('input')],results=root.querySelector('[data-svj-results]'),error=root.querySelector('[data-svj-error]'),buttons=[...root.querySelectorAll('[data-svj-preset]')];
const fmt=(x,d=0)=>new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:d}).format(x),czk=x=>fmt(x,2)+' Kč';
const text=(selector,value)=>root.querySelector(selector).textContent=value;
function update(){
 const v=Object.fromEntries(fields.map(e=>[e.name,e.value===''?NaN:Number(e.value)])),m=calculate(v);
 for(const e of fields)e.setAttribute('aria-invalid',String(e.value===''||!e.checkValidity()));
 for(const btn of buttons)btn.setAttribute('aria-pressed',String(Number(btn.dataset.svjPreset)===v.share));
 if(!m){results.hidden=true;error.hidden=false;return;}
 error.hidden=true;results.hidden=false;
 text('[data-svj-net]',czk(m.net));
 text('[data-svj-years]',m.years===null?'Nevychází':m.years<0.1?'< 0,1 roku':fmt(m.years,1)+' let');
 text('[data-svj-energy]',fmt(m.used/1000,3)+' / '+fmt(m.rest/1000,3)+' MWh');
 text('[data-svj-percent]',fmt(v.share,1)+' % využito');
 root.querySelector('[data-svj-bar]').style.width=v.share+'%';
 text('[data-svj-breakdown]',czk(m.own)+' hodnota využití + '+czk(m.sold)+' hodnota zbytku − '+czk(v.cost)+' provoz.');
 root.querySelector('[data-svj-negative]').hidden=m.years!==null;
}
form.addEventListener('submit',e=>e.preventDefault());
form.addEventListener('input',update);
form.addEventListener('reset',()=>setTimeout(update,0));
for(const btn of buttons)btn.addEventListener('click',()=>{form.elements.share.value=btn.dataset.svjPreset;update();});
update();
})();</script>
</section>
SE_SVJ_PAYBACK;
    $offset=$m[0][0][1];
    $content=substr($content,0,$offset).$block.substr($content,$offset);
    $content=str_replace($lead,'<p class="se-note" id="se-svj-quote-v1"><strong>Chystáte společnou FVE pro SVJ?</strong>',$content);
    $start=$intro[0][1]+strlen($intro[0][0]);
    $summary='<p data-se-svj-summary-v1="1"><strong>Modelová FVE s výrobou 25 MWh:</strong> při investici 1 mil. Kč a stejných modelových cenách i provozních nákladech vychází při 40/72/90 % využití návratnost přibližně 20/12,2/10 let. <a href="#se-svj-payback-title">Přepočítat vlastní nabídku →</a></p>';
    return substr($content,0,$start).$summary.substr($content,$start);
}
add_filter('the_content','solar_expert_svj_payback_calc_v1',23);
