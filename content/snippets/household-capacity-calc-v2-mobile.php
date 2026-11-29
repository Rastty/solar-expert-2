/** Household grid battery sizing; only the existing published guide. */
function solar_expert_household_capacity_calc_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content) || strlen($content)>600000) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || (int)$post->ID!==1663 || $post->post_name!=='jak-velkou-baterii-k-fotovoltaice' || strpos($content,'data-se-household-capacity-calc-v1')!==false) return $content;
    $anchor='<h2 id="kapacita">1. Jak spočítat potřebnou kapacitu baterie v kWh?</h2>';
    if(substr_count($content,$anchor)!==1) return $content;
    $block=<<<'SE_HBC'
<section data-se-household-capacity-calc-v1="1" aria-labelledby="se-hbc-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);border:1px solid #c9ddd9;border-radius:16px;background:#eff8f5;color:#142e2b;line-height:1.55">
<style>[data-se-household-capacity-calc-v1] *{box-sizing:border-box}[data-se-household-capacity-calc-v1] [hidden]{display:none!important}[data-se-household-capacity-calc-v1] input{width:100%;min-width:0;min-height:44px;padding:8px 10px;border:1px solid #8aaca3;border-radius:8px;background:#fff;color:#142e2b;font:inherit}[data-se-household-capacity-calc-v1] button{min-height:44px;padding:8px 12px;border:1px solid #205d53;border-radius:8px;background:#fff;color:#205d53;font:inherit;cursor:pointer}[data-se-household-capacity-calc-v1] a:focus-visible,[data-se-household-capacity-calc-v1] button:focus-visible,[data-se-household-capacity-calc-v1] input:focus-visible{outline:3px solid #205d53;outline-offset:3px}[data-se-household-capacity-calc-v1] .se-hbc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:12px}[data-se-household-capacity-calc-v1] .se-hbc-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-household-capacity-calc-v1] .se-hbc-cta{display:inline-flex;align-items:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Interaktivní nákupní poradce · kapacita domácí baterie</p>
<h3 id="se-hbc-title" style="color:#142e2b;margin:8px 0">Jak velkou baterii potřebuji? Spočítejte si vlastní variantu</h3>
<p>Porovnejte 5, 10 a 15 kWh podle spotřeby po západu slunce a energie, kterou máte k dispozici k uložení.</p>
<form><p style="margin:0 0 8px"><strong>1. Zadejte večerní potřebu</strong></p><div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px"><button type="button" data-hbc-preset="3">3 kWh</button><button type="button" data-hbc-preset="6">6 kWh</button><button type="button" data-hbc-preset="9">9 kWh</button></div>
<div class="se-hbc-grid"><label for="se-hbc-need"><strong>Večerní a noční potřeba (kWh)</strong><input id="se-hbc-need" name="need" type="number" inputmode="decimal" min="0" max="100" step="0.1" value="6" required></label><label for="se-hbc-surplus"><strong>Denní přebytek před baterií (kWh)</strong><input id="se-hbc-surplus" name="surplus" type="number" inputmode="decimal" min="0" max="100" step="0.1" value="8" required></label></div>
<details style="margin:14px 0"><summary style="cursor:pointer;font-weight:700;min-height:44px;padding:10px 0">2. Upřesnit parametry baterie</summary><div class="se-hbc-grid"><label for="se-hbc-usable"><strong>Dostupný pracovní rozsah (%)</strong><input id="se-hbc-usable" name="usable" type="number" inputmode="decimal" min="1" max="100" step="1" value="80" required></label><label for="se-hbc-discharge"><strong>Účinnost vybíjení do AC (%)</strong><input id="se-hbc-discharge" name="discharge" type="number" inputmode="decimal" min="1" max="100" step="1" value="90" required></label><label for="se-hbc-cycle"><strong>Celková účinnost cyklu AC → AC (%)</strong><input id="se-hbc-cycle" name="cycle" type="number" inputmode="decimal" min="1" max="100" step="1" value="90" required></label><label for="se-hbc-health"><strong>Zbývající původní kapacita (%)</strong><input id="se-hbc-health" name="health" type="number" inputmode="decimal" min="1" max="100" step="1" value="100" required></label></div><p><small>Pracovní rozsah už zahrnuje rezervu, kterou nechcete běžně vybíjet. Celková účinnost cyklu nemůže převýšit účinnost vybíjení.</small></p></details><button type="reset">Obnovit příklad</button></form>
<p data-hbc-error role="alert" hidden style="padding:12px;background:#fff;color:#8b2525;border-radius:8px">Zkontrolujte hodnoty: energie 0–100 kWh, procenta nad 0 do 100 a účinnost cyklu nejvýše jako účinnost vybíjení.</p>
<div data-hbc-results aria-live="polite" aria-atomic="true"><h3 style="margin:18px 0 8px;color:#142e2b">3. Výsledek pro váš modelový den</h3><div class="se-hbc-grid"><div class="se-hbc-card"><small>Jmenovitá kapacita pro celou potřebu</small><p data-hbc-required style="font-size:1.65rem;font-weight:700;margin:4px 0;color:#205d53">8,33 kWh</p></div><div class="se-hbc-card"><small>Max. energie z přebytků po ztrátách</small><p data-hbc-available style="font-size:1.65rem;font-weight:700;margin:4px 0;color:#205d53">7,2 kWh</p></div></div><p data-hbc-message style="font-weight:700">Nejmenší z porovnávaných modelových kapacit, která pokryje zadanou potřebu: 10 kWh.</p><div class="se-hbc-grid"><div class="se-hbc-card" data-hbc-size="5"><strong>5 kWh jmenovitě</strong><p data-hbc-covered style="font-size:1.4rem;font-weight:700;color:#205d53;margin:6px 0">3,6 kWh</p><div aria-hidden="true" style="height:10px;border-radius:6px;background:#dce7e3;overflow:hidden"><div data-hbc-bar style="height:100%;width:60%;background:#205d53"></div></div><small data-hbc-percent>60 % potřeby</small><p data-hbc-gap style="margin:6px 0 0">Zbývá ze sítě: 2,4 kWh</p></div><div class="se-hbc-card" data-hbc-size="10"><strong>10 kWh jmenovitě</strong><p data-hbc-covered style="font-size:1.4rem;font-weight:700;color:#205d53;margin:6px 0">6 kWh</p><div aria-hidden="true" style="height:10px;border-radius:6px;background:#dce7e3;overflow:hidden"><div data-hbc-bar style="height:100%;width:100%;background:#205d53"></div></div><small data-hbc-percent>100 % potřeby</small><p data-hbc-gap style="margin:6px 0 0">Zbývá ze sítě: 0 kWh</p></div><div class="se-hbc-card" data-hbc-size="15"><strong>15 kWh jmenovitě</strong><p data-hbc-covered style="font-size:1.4rem;font-weight:700;color:#205d53;margin:6px 0">6 kWh</p><div aria-hidden="true" style="height:10px;border-radius:6px;background:#dce7e3;overflow:hidden"><div data-hbc-bar style="height:100%;width:100%;background:#205d53"></div></div><small data-hbc-percent>100 % potřeby</small><p data-hbc-gap style="margin:6px 0 0">Zbývá ze sítě: 0 kWh</p></div></div></div>
<p><small>Model jednoho dne předpokládá dostupnou kapacitu, dostatečný výkon a žádné další odběry. Neurčuje kompatibilitu, zimní autonomii ani návratnost. Pro reálný výběr použijte hodinová data a dokumentaci dodavatele.</small></p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 0"><a class="se-btn se-btn-primary se-hbc-cta" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Zkontrolovat nabídku FVE →</a><a class="se-btn se-hbc-cta" href="/kdy-ma-smysl-fotovoltaika/#se-bic-title">Spočítat návratnost baterie →</a></p><noscript><p>Pro vlastní přepočet zapněte JavaScript; výše je výchozí příklad 6 kWh.</p></noscript>
<script id="se-hbc-script-v1">(function(){
'use strict';
function calculate(v){
 if(Object.values(v).some(x=>!Number.isFinite(x))||v.need<0||v.need>100||v.surplus<0||v.surplus>100||['usable','discharge','cycle','health'].some(k=>v[k]<=0||v[k]>100)||v.cycle>v.discharge)return null;
 const factor=v.usable*v.discharge*v.health/1000000, available=v.surplus*v.cycle/100;
 return {required:v.need/factor,available,rows:[5,10,15].map(size=>({size,covered:Math.min(size*factor,available,v.need)}))};
}
const root=document.querySelector('[data-se-household-capacity-calc-v1]');
if(!root)return;
const form=root.querySelector('form'),fields=[...form.querySelectorAll('input')],results=root.querySelector('[data-hbc-results]'),error=root.querySelector('[data-hbc-error]');
const fmt=x=>new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:2}).format(x);
const text=(selector,value)=>root.querySelector(selector).textContent=value;
function update(){
 const v=Object.fromEntries(fields.map(e=>[e.name,e.value===''?NaN:Number(e.value)])),m=calculate(v);
 if(!m){results.hidden=true;error.hidden=false;return;}
 error.hidden=true;results.hidden=false;
 text('[data-hbc-required]',fmt(m.required)+' kWh');
 text('[data-hbc-available]',fmt(m.available)+' kWh');
 const match=m.rows.find(x=>x.covered>=v.need-1e-8);
 text('[data-hbc-message]',v.need===0?'Bez večerního odběru není pro tento účel potřeba baterie.':m.available<v.need-1e-8?'Přebytky nestačí. Ani větší baterie sama chybějící energii nedodá.':match?'Nejmenší z porovnávaných modelových kapacit, která pokryje zadanou potřebu: '+match.size+' kWh.':'Ani 15 kWh v tomto modelu nepokryje celou potřebu.');
 for(const row of m.rows){
 const card=root.querySelector('[data-hbc-size="'+row.size+'"]'),percent=v.need===0?0:Math.min(100,row.covered/v.need*100);
 card.querySelector('[data-hbc-covered]').textContent=fmt(row.covered)+' kWh';
 card.querySelector('[data-hbc-gap]').textContent='Zbývá ze sítě: '+fmt(Math.max(0,v.need-row.covered))+' kWh';
 card.querySelector('[data-hbc-bar]').style.width=percent+'%';
 card.querySelector('[data-hbc-percent]').textContent=Math.round(percent)+' % potřeby';
 }
}
form.addEventListener('submit',e=>e.preventDefault());
form.addEventListener('input',update);
form.addEventListener('reset',()=>setTimeout(update,0));
root.querySelectorAll('[data-hbc-preset]').forEach(btn=>btn.addEventListener('click',()=>{form.elements.need.value=btn.dataset.hbcPreset;update();}));
update();
})();</script></section>
SE_HBC;
    return str_replace($anchor,$anchor.$block,$content);
}
add_filter('the_content','solar_expert_household_capacity_calc_v1',23);

/** Preserve all five comparison tables; constrain scrolling to each table on this guide. */
function solar_expert_household_capacity_tables_v2() {
    if(is_admin() || !is_singular('post')) return;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || (int)$post->ID!==1663 || $post->post_name!=='jak-velkou-baterii-k-fotovoltaice') return;
    echo <<<'SE_HBC_TABLES'
<style id="se-hbc-table-layout-v2">
article.se-content figure.wp-block-table{box-sizing:border-box;max-width:100%;min-width:0;margin-inline:0;overflow-x:auto}
article.se-content figure.wp-block-table table{min-width:420px;max-width:none}
article.se-content figure.wp-block-table:focus-visible{outline:2px solid #205d53;outline-offset:2px}
</style>
SE_HBC_TABLES;
}
add_action('wp_head','solar_expert_household_capacity_tables_v2',30);
