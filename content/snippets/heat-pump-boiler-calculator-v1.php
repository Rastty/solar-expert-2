/** Heat pump vs electric boiler: transparent, editable total-cost comparison, scoped to existing guide. */
function solar_expert_heat_pump_boiler_calculator_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||$post->post_name!=='tepelne-cerpadlo-nebo-elektrokotel'||strpos($content,'data-se-hpb-calculator-v1')!==false)return $content;
    $anchor='<h2>Rychlé rozhodnutí</h2>';
    if(substr_count($content,$anchor)!==1)return $content;
    $block=<<<'HTML'
<section data-se-hpb-calculator-v1="1" aria-labelledby="se-hpb-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>
[data-se-hpb-calculator-v1] *{box-sizing:border-box}
[data-se-hpb-calculator-v1] .se-hpb-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}
[data-se-hpb-calculator-v1] .se-hpb-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}
[data-se-hpb-calculator-v1] label{display:block;font-weight:600;font-size:.95rem}
[data-se-hpb-calculator-v1] input{display:block;width:100%;min-width:0;min-height:44px;margin:6px 0 0;padding:8px 10px;border:1px solid #68837d;border-radius:8px;background:#fff;color:#142e2b;font:inherit}
[data-se-hpb-calculator-v1] button,[data-se-hpb-calculator-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;padding:8px 12px;border-radius:9px}
[data-se-hpb-calculator-v1] button{border:1px solid #68837d;background:#fff;color:#142e2b;font:inherit;cursor:pointer}
[data-se-hpb-calculator-v1] button[aria-pressed=true]{background:#205d53;color:#fff}
[data-se-hpb-calculator-v1] :is(button,input,a):focus-visible{outline:3px solid #205d53;outline-offset:3px}
[data-se-hpb-calculator-v1] .se-hpb-number{display:block;font-weight:750;color:#205d53;font-size:clamp(1.25rem,4vw,1.65rem);margin:6px 0}
[data-se-hpb-calculator-v1] .se-hpb-track{height:12px;border-radius:10px;background:#e1e9e7;overflow:hidden}
[data-se-hpb-calculator-v1] .se-hpb-bar{height:100%;background:#205d53;border-radius:10px}
[data-se-hpb-calculator-v1] [hidden]{display:none!important}
</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Interaktivní kalkulačka · náklady na vytápění</p>
<h2 id="se-hpb-title" style="margin:8px 0;color:#142e2b">Vyplatí se tepelné čerpadlo místo elektrokotle?</h2>
<p>Zadejte roční potřebu dodaného tepla, celkové ceny montáže a očekávaný sezónní topný faktor (SPF). Výsledek porovnává <strong>obě zařízení od dneška za stejný počet let</strong>, nikoli jen cenu elektřiny. Výchozí údaje jsou modelové, nikoli nabídka dodavatele.</p>
<div data-hpb-controls hidden>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin:8px 0" role="group" aria-label="Modelová roční potřeba tepla"><button type="button" data-hpb-preset="5" aria-pressed="false">Úsporný dům · 5 MWh</button><button type="button" data-hpb-preset="12" aria-pressed="true">Běžný model · 12 MWh</button><button type="button" data-hpb-preset="20" aria-pressed="false">Vyšší potřeba · 20 MWh</button></p>
<div class="se-hpb-grid">
<div class="se-hpb-card"><label for="se-hpb-heat">Roční potřeba tepla (MWh)</label><input id="se-hpb-heat" type="number" min="0.1" max="200" step="any" value="12" inputmode="decimal"><small>Vytápění, případně TUV u obou variant stejně.</small></div>
<div class="se-hpb-card"><label for="se-hpb-spf">Skutečný sezónní faktor TČ (SPF)</label><input id="se-hpb-spf" type="number" min="1" max="8" step="any" value="3" inputmode="decimal"><small>Včetně pomocné elektřiny a dohřevu pro stejnou potřebu tepla.</small></div>
<div class="se-hpb-card"><label for="se-hpb-price">Cena elektřiny (Kč/kWh)</label><input id="se-hpb-price" type="number" min="0" max="100" step="any" value="5" inputmode="decimal"><small>Stejná variabilní cena; stálé poplatky zahrňte níže.</small></div>
<div class="se-hpb-card"><label for="se-hpb-years">Horizont (roky)</label><input id="se-hpb-years" type="number" min="1" max="40" step="1" value="15" inputmode="numeric"></div>
<div class="se-hpb-card"><label for="se-hpb-boiler">Investice do elektrokotle (Kč)</label><input id="se-hpb-boiler" type="number" min="0" max="5000000" step="any" value="55000" inputmode="decimal"><small>U již zaplaceného funkčního kotle může být 0 Kč.</small></div>
<div class="se-hpb-card"><label for="se-hpb-pump">Investice do TČ (Kč)</label><input id="se-hpb-pump" type="number" min="0" max="5000000" step="any" value="235000" inputmode="decimal"><small>Kompletní montáž, případně skutečně přiznaná dotace odečtená.</small></div>
<div class="se-hpb-card"><label for="se-hpb-bs">Roční ostatní náklady kotle (Kč)</label><input id="se-hpb-bs" type="number" min="0" max="1000000" step="any" value="1000" inputmode="decimal"></div>
<div class="se-hpb-card"><label for="se-hpb-ps">Roční ostatní náklady TČ (Kč)</label><input id="se-hpb-ps" type="number" min="0" max="1000000" step="any" value="4000" inputmode="decimal"></div>
</div>
<p style="margin:8px 0"><small>Ostatní náklady: servis, rozdílné stálé poplatky a další opakované výdaje. Případnou velkou výměnu posuďte zvlášť. <button type="button" data-hpb-reset>Obnovit výchozí hodnoty</button></small></p>
</div>
<p data-hpb-error role="alert" hidden>Opravte označené vstupy. Výsledek nelze pro zadané hodnoty vypočítat.</p>
<div data-hpb-results aria-live="polite" aria-atomic="true">
<div class="se-hpb-grid">
<div class="se-hpb-card"><strong>Elektrokotel</strong><span class="se-hpb-number" data-hpb-out="boilerTotal">970 000 Kč</span><small>Celkové náklady za <span data-hpb-out="years">15</span> let</small><div class="se-hpb-track" aria-hidden="true"><div class="se-hpb-bar" data-hpb-bar="boiler" style="width:100%"></div></div><p style="margin-bottom:0"><span data-hpb-out="boilerEnergy">12 000 kWh</span> elektřiny/rok · <strong data-hpb-out="boilerAnnual">61 000 Kč</strong>/rok včetně ostatních nákladů</p></div>
<div class="se-hpb-card"><strong>Tepelné čerpadlo</strong><span class="se-hpb-number" data-hpb-out="pumpTotal">595 000 Kč</span><small>Celkové náklady za <span data-hpb-out="years">15</span> let</small><div class="se-hpb-track" aria-hidden="true"><div class="se-hpb-bar" data-hpb-bar="pump" style="width:61.34%"></div></div><p style="margin-bottom:0"><span data-hpb-out="pumpEnergy">4 000 kWh</span> elektřiny/rok · <strong data-hpb-out="pumpAnnual">24 000 Kč</strong>/rok včetně ostatních nákladů</p></div>
<div class="se-hpb-card"><strong data-hpb-out="winner">V modelu vychází lépe TČ</strong><span class="se-hpb-number" data-hpb-out="difference">375 000 Kč</span><small>Rozdíl celkových nákladů ve zvoleném horizontu.</small><p style="margin-bottom:0"><strong>Prostá návratnost příplatku za TČ:</strong> <span data-hpb-out="payback">4,9 roku</span><br><strong>Roční rozdíl provozních nákladů:</strong> <span data-hpb-out="annualDifference">TČ o 37 000 Kč méně</span></p></div>
</div>
</div>
<noscript><p>Výše je dostupný statický příklad 12 MWh, SPF 3, 5 Kč/kWh a 15 let. Pro vlastní výpočet použijte níže uvedené vztahy.</p></noscript>
<details style="margin:16px 0"><summary style="cursor:pointer;font-weight:700;min-height:44px;display:flex;align-items:center">Jak kalkulačka počítá a co nezahrnuje</summary><p>Elektrokotel: roční teplo × 1 000 kWh/MWh (modelová účinnost 100 %). TČ: stejné teplo / SPF. Roční náklady = spotřeba × cena + ostatní roční náklady. Celkové náklady = počáteční investice + horizont × roční náklady. Prostá návratnost = vyšší investice TČ / roční úspora, pouze pokud jsou obě kladné. Bez růstu cen, financování, diskontování a budoucích výměn. SPF není COP z jednoho testu ani záruka spotřeby. Metodické pozadí: <a href="https://www.energy.gov/articles/pump-your-savings-heat-pumps">U.S. Department of Energy – princip přenosu tepla</a>. Zadejte náklady ze svého vyúčtování a nabídky. Pokud se tarify podstatně liší, spočítejte varianty samostatně.</p></details>
<p><strong>Než poptáte zařízení:</strong> vyžádejte si výpočet tepelné ztráty, výkon při návrhové venkovní teplotě, teplotu otopné vody, odhad celoroční spotřeby včetně dohřevu a kompletní cenu montáže. Kalkulačka neurčuje potřebný výkon ani vhodnost instalace.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-hpb-offer">Přejít k nezávazné nabídce TČ →</a><a class="se-btn" href="/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/">Porovnat konkrétní značky →</a><a href="/kolik-stoji-fotovoltaika-s-tepelnym-cerpadlem/">Kombinace s FVE</a></p>
</section>
HTML;
    $content=str_replace($anchor,$block.$anchor,$content);
    $offer='<h2>Nezávazná nabídka pro srovnání</h2>';
    if(substr_count($content,$offer)===1)$content=str_replace($offer,'<h2 id="se-hpb-offer">Nezávazná nabídka pro srovnání</h2>',$content);
    else $content=str_replace('href="#se-hpb-offer"','href="/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/"',$content);
    return $content;
}
add_filter('the_content','solar_expert_heat_pump_boiler_calculator_v1',20);
add_action('wp_footer',function(){
    if(!is_singular('post'))return; $post=get_queried_object();
    if(!($post instanceof WP_Post)||$post->post_name!=='tepelne-cerpadlo-nebo-elektrokotel')return;
    echo <<<'HTML'
<script id="se-hpb-calculator-js-v1">
(function(){
 const root=document.querySelector('[data-se-hpb-calculator-v1]'); if(!root)return;
 const ids=['heat','spf','price','years','boiler','pump','bs','ps'];
 const defaults=[12,3,5,15,55000,235000,1000,4000];
 const fields=ids.map(k=>root.querySelector('#se-hpb-'+k));
 const controls=root.querySelector('[data-hpb-controls]'),results=root.querySelector('[data-hpb-results]'),error=root.querySelector('[data-hpb-error]');
 if(fields.some(x=>!x)||!controls||!results||!error)return;
 const fmt=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:0});
 const dec=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:1});
 const czk=v=>fmt.format(v)+' Kč';const kwh=v=>fmt.format(v)+' kWh';
 function out(key,value){root.querySelectorAll('[data-hpb-out="'+key+'"]').forEach(el=>{el.textContent=value;});}
 function calculate(){
   const valid=fields.map(f=>f.value!==''&&Number.isFinite(f.valueAsNumber)&&f.checkValidity());
   fields.forEach((f,i)=>f.setAttribute('aria-invalid',valid[i]?'false':'true'));
   const ok=valid.every(Boolean);error.hidden=ok;results.hidden=!ok;if(!ok)return;
   const [heat,spf,price,years,boiler,pump,bs,ps]=fields.map(f=>f.valueAsNumber);
   const be=heat*1000,pe=be/spf,ba=be*price+bs,pa=pe*price+ps;
   const bt=boiler+years*ba,pt=pump+years*pa,annual=ba-pa,capex=pump-boiler,diff=bt-pt;
   out('years',fmt.format(years));out('boilerEnergy',kwh(be));out('pumpEnergy',kwh(pe));out('boilerAnnual',czk(ba));out('pumpAnnual',czk(pa));out('boilerTotal',czk(bt));out('pumpTotal',czk(pt));out('difference',czk(Math.abs(diff)));
   out('winner',Math.abs(diff)<.005?'Celkové náklady jsou stejné':diff>0?'V modelu vychází lépe TČ':'V modelu vychází lépe elektrokotel');
   out('annualDifference',Math.abs(annual)<.005?'stejné náklady':annual>0?'TČ o '+czk(annual)+' méně':'TČ o '+czk(-annual)+' více');
   out('payback',capex<=0?'TČ nemá vyšší vstupní investici':annual<=0?'bez kladné provozní úspory':dec.format(capex/annual)+' roku'+(capex/annual>years?' (mimo horizont)':''));
   const max=Math.max(bt,pt,1);root.querySelector('[data-hpb-bar="boiler"]').style.width=(bt/max*100)+'%';root.querySelector('[data-hpb-bar="pump"]').style.width=(pt/max*100)+'%';
   root.querySelectorAll('[data-hpb-preset]').forEach(b=>b.setAttribute('aria-pressed',String(Number(b.dataset.hpbPreset)===heat)));
 }
 fields.forEach(f=>f.addEventListener('input',calculate));
 root.querySelectorAll('[data-hpb-preset]').forEach(b=>b.addEventListener('click',()=>{fields[0].value=b.dataset.hpbPreset;calculate();}));
 root.querySelector('[data-hpb-reset]').addEventListener('click',()=>{fields.forEach((f,i)=>f.value=defaults[i]);calculate();});
 controls.hidden=false;calculate();
})();
</script>
HTML;
},30);
