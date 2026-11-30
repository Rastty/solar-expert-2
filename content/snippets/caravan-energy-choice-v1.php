/** Caravan daily energy comparison; no compatibility or native matcher changes. */
function solar_expert_caravan_energy_choice_v1($content){
    if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||strpos($content,'data-se-caravan-energy-choice-v1')!==false||strpos($content,'data-se-caravan-energy-path-v1')!==false)return $content;
    if($post->post_name==='flexibilni-solarni-panely-vyhody-nevyhody-a-naklady'){
        $pattern='~<section\s+data-se-flexible-panel-offers-v1="1"[^>]*>.*?</section>~s';
        if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1)return $content;
        $pos=$m[0][0][1]+strlen($m[0][0][0]);
        $block='<aside data-se-caravan-energy-path-v1="1" style="box-sizing:border-box;margin:16px 0;padding:16px;background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-left:4px solid #205d53;border-radius:10px"><p style="margin:0 0 8px"><strong>Stačí vám 150 Wp, nebo potřebujete více?</strong> Zadejte denní spotřebu karavanu a dostupné sluneční hodiny. Porovnejte pět výkonových variant sad bez slibu kompatibility.</p><a class="se-btn se-btn-primary" style="display:inline-flex;align-items:center;min-height:44px;max-width:100%;white-space:normal;box-sizing:border-box" href="/solarni-panel-na-karavan-200w/#se-caravan-energy-title">Spočítat denní energetickou bilanci →</a></aside>';
        return substr($content,0,$pos).$block.substr($content,$pos);
    }
    if($post->post_name!=='solarni-panel-na-karavan-200w'||(int)$post->ID!==1618||substr_count($content,'id="se-caravan-kit-title"')!==1)return $content;
    $anchor='<section data-se-caravan-kit-offers-v1="1"';
    if(substr_count($content,$anchor)!==1)return $content;
    $block=<<<'HTML'
<section data-se-caravan-energy-choice-v1="1" aria-labelledby="se-caravan-energy-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-caravan-energy-choice-v1] *{box-sizing:border-box}[data-se-caravan-energy-choice-v1] [hidden]{display:none!important}[data-se-caravan-energy-choice-v1] .se-ce-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:10px}[data-se-caravan-energy-choice-v1] .se-ce-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:10px;padding:12px;overflow-wrap:anywhere}[data-se-caravan-energy-choice-v1] .se-ce-card p{margin:4px 0}[data-se-caravan-energy-choice-v1] label{display:block;font-weight:650}[data-se-caravan-energy-choice-v1] input{width:100%;min-width:0;min-height:44px;font:inherit;color:#142e2b;background:#fff;border:1px solid #839b96;border-radius:8px;padding:8px}[data-se-caravan-energy-choice-v1] input[aria-invalid=true]{border:2px solid #a12020}[data-se-caravan-energy-choice-v1] button,[data-se-caravan-energy-choice-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;font:inherit;font-weight:650;border-radius:8px;padding:8px 12px}[data-se-caravan-energy-choice-v1] button{border:1px solid #839b96;background:#fff;color:#142e2b;cursor:pointer}[data-se-caravan-energy-choice-v1] button[aria-pressed=true]{background:#205d53;color:#fff}[data-se-caravan-energy-choice-v1] :is(button,input,a):focus-visible{outline:3px solid #205d53;outline-offset:3px}[data-se-caravan-energy-choice-v1] [data-ce-state=deficit]{color:#8e321e}[data-se-caravan-energy-choice-v1] [data-ce-state=surplus]{color:#205d53}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Interaktivní výpočet · karavan</p>
<h2 id="se-caravan-energy-title" style="margin:8px 0;color:#142e2b">Jaký výkon panelů potřebujete pro svou denní spotřebu?</h2>
<p>Zadejte denní odběr včetně ztrát na straně spotřebičů, přepočtený na stejnou energetickou hranici jako výroba: vstup do nástavbové baterie. Započítejte například lednici, světla, elektroniku i vlastní spotřebu měniče. Koeficient zahrnuje zjednodušené ztráty od panelu k baterii. Jde o orientační denní bilanci, nikoli výpočet skutečného stavu nabití.</p>
<div data-ce-controls hidden>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="button" data-ce-preset="300" aria-pressed="false">300 Wh</button><button type="button" data-ce-preset="800" aria-pressed="true">800 Wh</button><button type="button" data-ce-preset="1500" aria-pressed="false">1 500 Wh</button><button type="button" data-ce-reset>Obnovit hodnoty</button></div>
<div class="se-ce-grid">
<div><label for="se-ce-load">Denní spotřeba (Wh)</label><input id="se-ce-load" type="number" min="50" max="10000" step="any" value="800" inputmode="decimal" required><small>1 kWh = 1 000 Wh.</small></div>
<div><label for="se-ce-sun">Ekvivalentní hodiny slunce</label><input id="se-ce-sun" type="number" min="0" max="8" step="any" value="3.5" inputmode="decimal" required><small>Nejde o délku dne. Zkuste i 1 h.</small></div>
<div><label for="se-ce-factor">Souhrnný faktor (%)</label><input id="se-ce-factor" type="number" min="30" max="100" step="any" value="75" inputmode="decimal" required><small>Model ztrát od panelu k baterii.</small></div>
</div></div>
<p data-ce-error role="alert" hidden>Opravte označené vstupy.</p>
<div data-ce-results aria-live="polite" aria-atomic="true" style="margin-top:16px">
<div class="se-ce-card"><strong>Teoretický výkon pro vyrovnanou denní bilanci</strong><p style="font-size:1.6rem;font-weight:750;color:#205d53" data-ce-out="required">305 Wp</p><p data-ce-out="summary">Dvě z uvedených variant v modelu pokryjí zadanou spotřebu. Nejde o potvrzení vhodnosti sestavy.</p></div>
<div class="se-ce-grid" style="margin-top:12px">
<div class="se-ce-card" data-ce-wp="150"><strong>150 Wp · flexi</strong><p data-ce-yield>394 Wh</p><p data-ce-balance data-ce-state="deficit">Chybí 406 Wh</p></div>
<div class="se-ce-card" data-ce-wp="180"><strong>180 Wp · pevná</strong><p data-ce-yield>473 Wh</p><p data-ce-balance data-ce-state="deficit">Chybí 328 Wh</p></div>
<div class="se-ce-card" data-ce-wp="300"><strong>300 Wp · flexi</strong><p data-ce-yield>788 Wh</p><p data-ce-balance data-ce-state="deficit">Chybí 13 Wh</p></div>
<div class="se-ce-card" data-ce-wp="360"><strong>360 Wp · flexi</strong><p data-ce-yield>945 Wh</p><p data-ce-balance data-ce-state="surplus">Přebytek 145 Wh</p></div>
<div class="se-ce-card" data-ce-wp="380"><strong>380 Wp · pevná</strong><p data-ce-yield>998 Wh</p><p data-ce-balance data-ce-state="surplus">Přebytek 198 Wh</p></div>
</div></div>
<noscript><p>Bez JavaScriptu je zobrazen model 800 Wh, 3,5 ekvivalentní hodiny a faktor 75 %. Pro vlastní výpočet použijte vztah níže.</p></noscript>
<p style="font-size:.92em">Výroba = Wp × ekvivalentní hodiny × faktor. Potřebný výkon zaokrouhlujeme nahoru; výrobu a bilanci samostatně na celé Wh. Při nulovém osvitu nepokryje odběr žádný konečný výkon panelů. Pro návrh použijte dlouhodobá data, například <a href="https://joint-research-centre.ec.europa.eu/photovoltaic-geographical-information-system-pvgis_en">PVGIS</a>, a přidejte rezervu na zastínění a nepříznivé dny. Model neověřuje střechu, elektrické limity, nabíjení ani kapacitu baterie. Varianty vycházejí z existujícího srovnání sad; cenu, skutečnou dostupnost a kompatibilitu ověřte u prodejce a odborníka.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-caravan-kit-title">Porovnat konkrétní sady Bydlík →</a><a class="se-btn" href="/flexibilni-solarni-panely-vyhody-nevyhody-a-naklady/#se-flexible-panel-title">Samostatné flexibilní panely →</a><a href="/vyber-baterii/">Výběr baterie</a></p>
</section>
HTML;
    return str_replace($anchor,$block.$anchor,$content);
}
add_filter('the_content','solar_expert_caravan_energy_choice_v1',23);
add_action('wp_footer',function(){
    if(!is_singular('post'))return;$p=get_queried_object();
    if(!($p instanceof WP_Post)||$p->post_name!=='solarni-panel-na-karavan-200w')return;
    echo <<<'HTML'
<script id="se-caravan-energy-js-v1">
(function(){
 const root=document.querySelector('[data-se-caravan-energy-choice-v1]');if(!root)return;
 const fields=['load','sun','factor'].map(k=>root.querySelector('#se-ce-'+k));
 const controls=root.querySelector('[data-ce-controls]'),results=root.querySelector('[data-ce-results]'),error=root.querySelector('[data-ce-error]');
 if(fields.some(f=>!f)||!controls||!results||!error)return;
 const fmt=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:0});
 function calc(){
   const valid=fields.map(f=>f.value!==''&&Number.isFinite(f.valueAsNumber)&&f.checkValidity());
   fields.forEach((f,i)=>f.setAttribute('aria-invalid',String(!valid[i])));
   const ok=valid.every(Boolean);error.hidden=ok;results.hidden=!ok;if(!ok)return;
   const [load,sun,pct]=fields.map(f=>f.valueAsNumber),factor=pct/100;
   root.querySelector('[data-ce-out="required"]').textContent=sun===0?'Bez výroby':fmt.format(Math.ceil(load/(sun*factor)))+' Wp';
   let count=0;
   root.querySelectorAll('[data-ce-wp]').forEach(card=>{
     const gen=Number(card.dataset.ceWp)*sun*factor,bal=gen-load;
     card.querySelector('[data-ce-yield]').textContent=fmt.format(gen)+' Wh';
     const b=card.querySelector('[data-ce-balance]');
     if(bal>=0)count++;
     b.dataset.ceState=bal>=0?'surplus':'deficit';
     b.textContent=Math.abs(bal)<.5?'Přibližně vyrovnáno':(bal<0?'Chybí ':'Přebytek ')+fmt.format(Math.abs(bal))+' Wh';
   });
   root.querySelector('[data-ce-out="summary"]').textContent=sun===0?'Při nulovém osvitu nepokryje spotřebu žádný výkon panelů.':count===0?'Žádná z uvedených variant nepokryje denní odběr v tomto modelu. Zvažte menší spotřebu, větší pole nebo další zdroj.':count+' z 5 variant v modelu pokrývá spotřebu. Nejde o potvrzení vhodnosti sestavy.';
   root.querySelectorAll('[data-ce-preset]').forEach(b=>b.setAttribute('aria-pressed',String(Number(b.dataset.cePreset)===load)));
 }
 fields.forEach(f=>f.addEventListener('input',calc));
 root.querySelectorAll('[data-ce-preset]').forEach(b=>b.addEventListener('click',()=>{fields[0].value=b.dataset.cePreset;calc();}));
 root.querySelector('[data-ce-reset]').addEventListener('click',()=>{[800,3.5,75].forEach((v,i)=>fields[i].value=v);calc();});
 controls.hidden=false;calc();
})();
</script>
HTML;
},30);
