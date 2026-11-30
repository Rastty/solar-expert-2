/** Cable loss comparison; existing two exact merchant offers remain untouched. */
function solar_expert_pv_cable_loss_calculator_v1($content) {
    if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||strpos($content,'data-se-pv-cable-calculator-v1')!==false||strpos($content,'data-se-pv-cable-path-v1')!==false)return $content;
    if($post->post_name==='kolik-panelu-je-potreba-na-jeden-string'){
        $pattern='~<section\s+data-se-string-temperature-v1="1"[^>]*>.*?</section>~s';
        if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1)return $content;
        $pos=$m[0][0][1]+strlen($m[0][0][0]);
        $block='<aside data-se-pv-cable-path-v1="1" style="box-sizing:border-box;margin:16px 0;padding:16px;border:1px solid #c9ddd9;border-left:4px solid #205d53;border-radius:10px;background:#eff8f5;color:#142e2b"><p style="margin:0 0 8px"><strong>Máte již pracovní napětí a proud stringu?</strong> Další krok je porovnání ztrát na skutečné délce DC trasy. Zadejte jednosměrnou délku, pracovní proud, napětí a teplotu vodiče; výsledek není potvrzením proudové zatížitelnosti.</p><a class="se-btn se-btn-primary" style="display:inline-flex;align-items:center;min-height:44px;white-space:normal;max-width:100%;box-sizing:border-box" href="/fotovoltaika-na-pozemku/#se-pv-cable-calc-title">Spočítat ztráty kabelu 4 vs. 6 mm² →</a></aside>';
        return substr($content,0,$pos).$block.substr($content,$pos);
    }
    if($post->post_name!=='fotovoltaika-na-pozemku'||substr_count($content,'id="se-ground-cable-title"')!==1)return $content;
    $anchor='<section data-se-ground-pv-cable-offers-v1="1"';
    if(substr_count($content,$anchor)!==1)return $content;
    $block=<<<'HTML'
<section data-se-pv-cable-calculator-v1="1" aria-labelledby="se-pv-cable-calc-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-pv-cable-calculator-v1] *{box-sizing:border-box}[data-se-pv-cable-calculator-v1] [hidden]{display:none!important}[data-se-pv-cable-calculator-v1] .se-pcc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:12px}[data-se-pv-cable-calculator-v1] .se-pcc-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-pv-cable-calculator-v1] .se-pcc-card p{margin:8px 0 0}[data-se-pv-cable-calculator-v1] label{display:block;font-weight:650}[data-se-pv-cable-calculator-v1] input{display:block;width:100%;min-width:0;min-height:44px;font:inherit;color:#142e2b;background:#fff;border:1px solid #839b96;border-radius:8px;padding:8px 10px}[data-se-pv-cable-calculator-v1] input[aria-invalid=true]{border:2px solid #a12020}[data-se-pv-cable-calculator-v1] button,[data-se-pv-cable-calculator-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;font:inherit;font-weight:650;border-radius:8px;padding:8px 12px}[data-se-pv-cable-calculator-v1] button{border:1px solid #839b96;background:#fff;color:#142e2b;cursor:pointer}[data-se-pv-cable-calculator-v1] button[aria-pressed=true]{background:#205d53;color:#fff}[data-se-pv-cable-calculator-v1] :is(button,input,a):focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Interaktivní výpočet · jeden DC okruh</p>
<h2 id="se-pv-cable-calc-title" style="margin:8px 0;color:#142e2b">Kalkulačka úbytku napětí: solární kabel 4 nebo 6 mm²</h2>
<p>Zadejte vlastní pracovní podmínky. Porovnáváme dva měděné vodiče stejného průřezu, nikoli celý návrh elektroinstalace. Délka je jednosměrná; zpáteční vodič započteme automaticky.</p>
<div data-pcc-controls hidden>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="button" data-pcc-length="10" aria-pressed="false">10 m</button><button type="button" data-pcc-length="20" aria-pressed="true">20 m</button><button type="button" data-pcc-length="50" aria-pressed="false">50 m</button><button type="button" data-pcc-reset>Obnovit hodnoty</button></div>
<div class="se-pcc-grid">
<div><label for="se-pcc-length">Délka trasy (m)</label><input id="se-pcc-length" type="number" min="1" max="200" step="any" value="20" inputmode="decimal" required><small>Jedním směrem, ne součet vodičů.</small></div>
<div><label for="se-pcc-current">Pracovní proud (A)</label><input id="se-pcc-current" type="number" min="0.1" max="50" step="any" value="10" inputmode="decimal" required><small>Skutečný proud jedné trasy, nikoli povolený limit kabelu.</small></div>
<div><label for="se-pcc-voltage">Pracovní napětí (V DC)</label><input id="se-pcc-voltage" type="number" min="10" max="1500" step="any" value="400" inputmode="decimal" required><small>Napětí před úbytkem; ne maximální Voc.</small></div>
<div><label for="se-pcc-temp">Teplota vodiče (°C)</label><input id="se-pcc-temp" type="number" min="0" max="90" step="any" value="20" inputmode="decimal" required><small>Teplota mědi, ne venkovního vzduchu.</small></div>
</div></div>
<p data-pcc-error role="alert" hidden>Opravte označené vstupy.</p>
<div data-pcc-results aria-live="polite" aria-atomic="true" style="margin-top:16px">
<div class="se-pcc-grid">
<div class="se-pcc-card"><strong>4 mm²</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-pcc-out="drop4">2,04 V</p><p><strong data-pcc-out="pct4">0,51 %</strong> pracovního napětí · <span data-pcc-out="loss4">20,4 W</span> ztráta</p></div>
<div class="se-pcc-card"><strong>6 mm²</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-pcc-out="drop6">1,36 V</p><p><strong data-pcc-out="pct6">0,34 %</strong> pracovního napětí · <span data-pcc-out="loss6">13,6 W</span> ztráta</p></div>
<div class="se-pcc-card"><strong>Rozdíl ztrát</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-pcc-out="saving">6,8 W</p><p>O tolik nižší ztráta při uvedeném proudu. Nejde o garantovanou roční úsporu.</p></div>
</div><p data-pcc-warning hidden style="font-weight:700">Pozor: vypočtený úbytek je velký vzhledem k pracovnímu napětí. Tento jednoduchý model v takové situaci nepopisuje skutečný pracovní bod. Nechte návrh přepočítat odborníkem.</p>
</div>
<noscript><p>Bez JavaScriptu zůstává uvedený příklad 20 m, 10 A, 400 V a 20 °C. Vlastní výpočet lze provést podle vztahů níže.</p></noscript>
<details style="margin:12px 0"><summary style="cursor:pointer;font-weight:700;min-height:44px;display:flex;align-items:center">Jak počítáme a co výsledek neověřuje</summary><p>Referenční odpor při 20 °C: 5,09 a 3,39 Ω/km podle <a href="https://www.etkkablo.com/en/product/h1z2z2-k-solar-cable/">tabulky ETK Kablo</a>. Přibližná teplotní korekce mědi 1 + 0,00393 × (T − 20); odpor smyčky = 2 × délka v km × korigovaný odpor vodiče. Úbytek = I × R, ztráta = I² × R, procento = úbytek / zadané pracovní napětí × 100. Bez konektorů a kontaktních odporů. Výpočet neověřuje zatížitelnost, jištění, izolaci, teplotní limity ani vhodnost uložení; zadané rozsahy nejsou povolené provozní limity. Návrhový proud včetně korekcí a ochrany musí ověřit odborník.</p></details>
<p style="margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-ground-cable-title">Porovnat konkrétní kabelové páry 4 a 6 mm² →</a></p>
</section>
HTML;
    return str_replace($anchor,$block.$anchor,$content);
}
add_filter('the_content','solar_expert_pv_cable_loss_calculator_v1',23);
add_action('wp_footer',function(){
    if(!is_singular('post'))return;$post=get_queried_object();
    if(!($post instanceof WP_Post)||$post->post_name!=='fotovoltaika-na-pozemku')return;
    echo <<<'HTML'
<script id="se-pv-cable-calc-js-v1">
(function(){
 const root=document.querySelector('[data-se-pv-cable-calculator-v1]');if(!root)return;
 const fields=['length','current','voltage','temp'].map(k=>root.querySelector('#se-pcc-'+k));
 const controls=root.querySelector('[data-pcc-controls]'),results=root.querySelector('[data-pcc-results]'),error=root.querySelector('[data-pcc-error]'),warning=root.querySelector('[data-pcc-warning]');
 if(fields.some(f=>!f)||!controls||!results||!error||!warning)return;
 const fmt=new Intl.NumberFormat('cs-CZ',{minimumFractionDigits:0,maximumFractionDigits:2});
 function out(k,v){const el=root.querySelector('[data-pcc-out="'+k+'"]');if(el)el.textContent=v;}
 function calc(){
   const valid=fields.map(f=>f.value!==''&&Number.isFinite(f.valueAsNumber)&&f.checkValidity());
   fields.forEach((f,i)=>f.setAttribute('aria-invalid',String(!valid[i])));
   const ok=valid.every(Boolean);error.hidden=ok;results.hidden=!ok;if(!ok)return;
   const [length,current,voltage,temp]=fields.map(f=>f.valueAsNumber);
   const multiplier=2*length/1000*(1+.00393*(temp-20));
   const r4=5.09*multiplier,r6=3.39*multiplier;
   [ [4,r4],[6,r6] ].forEach(([size,r])=>{out('drop'+size,fmt.format(current*r)+' V');out('pct'+size,fmt.format(current*r/voltage*100)+' %');out('loss'+size,fmt.format(current*current*r)+' W');});
   out('saving',fmt.format(current*current*(r4-r6))+' W');
   warning.hidden=current*r4/voltage<.1;
   root.querySelectorAll('[data-pcc-length]').forEach(b=>b.setAttribute('aria-pressed',String(Number(b.dataset.pccLength)===length)));
 }
 fields.forEach(f=>f.addEventListener('input',calc));
 root.querySelectorAll('[data-pcc-length]').forEach(b=>b.addEventListener('click',()=>{fields[0].value=b.dataset.pccLength;calc();}));
 root.querySelector('[data-pcc-reset]').addEventListener('click',()=>{[20,10,400,20].forEach((v,i)=>fields[i].value=v);calc();});
 controls.hidden=false;calc();
})();
</script>
HTML;
},30);
