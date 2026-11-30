/** 800Wp guide: energy and continuous current constraints for the existing exact 24V battery candidate. */
function solar_expert_800wp_bank_sizing_v1($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||(int)$p->ID!==1632||$p->post_name!=='jakou-baterii-a-mppt-k-solarnim-panelum-800w'||strpos($content,'data-se-800wp-bank-sizing-v1')!==false)return $content;
 $anchor='<section data-se-800wp-component-offers-v1="1"';
 if(substr_count($content,$anchor)!==1)return $content;
 $block=<<<'HTML'
<section data-se-800wp-bank-sizing-v1="1" aria-labelledby="se-800-bank-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-800wp-bank-sizing-v1] *{box-sizing:border-box}[data-se-800wp-bank-sizing-v1] [hidden]{display:none!important}[data-se-800wp-bank-sizing-v1] .se-bank-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:12px}[data-se-800wp-bank-sizing-v1] .se-bank-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-800wp-bank-sizing-v1] .se-bank-card p{margin:6px 0}[data-se-800wp-bank-sizing-v1] label{display:block;font-weight:650}[data-se-800wp-bank-sizing-v1] input{width:100%;min-width:0;min-height:44px;font:inherit;color:#142e2b;background:#fff;border:1px solid #839b96;border-radius:8px;padding:8px}[data-se-800wp-bank-sizing-v1] input[aria-invalid=true]{border:2px solid #a12020}[data-se-800wp-bank-sizing-v1] button,[data-se-800wp-bank-sizing-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;font:inherit;font-weight:650;border-radius:8px;padding:8px 12px}[data-se-800wp-bank-sizing-v1] button{border:1px solid #839b96;background:#fff;color:#142e2b;cursor:pointer}[data-se-800wp-bank-sizing-v1] button[aria-pressed=true]{background:#205d53;color:#fff}[data-se-800wp-bank-sizing-v1] :is(button,input,a):focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Interaktivní výpočet · 24 V / 800 Wp</p>
<h2 id="se-800-bank-title" style="margin:8px 0;color:#142e2b">Jedna, dvě nebo více baterií k 800 Wp?</h2>
<p>Porovnejte dvě nezávislé podmínky: energii na zadaný počet dní a proud při plném požadovaném trvalém výkonu. Používáme konkrétní kandidát EPEVER LFP2.56KWH25.6V-P65L2EV50, 2,56 kWh a 50 A trvale na modul; modelová dolní mez 20,8 V, účinnost 90 % a využití 80 %. Výsledek je matematická dolní mez, nikoli schválená paralelní sestava.</p>
<div data-bank-controls hidden>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="button" data-bank-preset="500,500" aria-pressed="false">Lehké odběry · 500 Wh</button><button type="button" data-bank-preset="1000,1000" aria-pressed="true">Běžný model · 1 kWh</button><button type="button" data-bank-preset="1500,2000" aria-pressed="false">Vyšší odběr · 1,5 kWh</button><button type="button" data-bank-reset>Obnovit hodnoty</button></div>
<div class="se-bank-grid">
<div><label for="se-bank-energy">Spotřeba 230 V (Wh/den)</label><input id="se-bank-energy" type="number" min="0" max="20000" step="any" value="1000" inputmode="decimal" required></div>
<div><label for="se-bank-days">Dny bez dobíjení</label><input id="se-bank-days" type="number" min="1" max="14" step="any" value="2" inputmode="decimal" required></div>
<div><label for="se-bank-power">Trvalý souběžný výkon (W)</label><input id="se-bank-power" type="number" min="0" max="10000" step="any" value="1000" inputmode="decimal" required><small>Ne rozběhová špička.</small></div>
<div><label for="se-bank-idle">Další DC odběr (Wh/den)</label><input id="se-bank-idle" type="number" min="0" max="2400" step="any" value="0" inputmode="decimal" required><small>Jen pokud není už započten.</small></div>
</div></div>
<p data-bank-error role="alert" hidden>Opravte označené vstupy.</p>
<div data-bank-results aria-live="polite" aria-atomic="true" style="margin-top:16px">
<div class="se-bank-grid">
<div class="se-bank-card"><strong>Energetické minimum</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-bank-out="energy">2,78 kWh</p><p data-bank-out="energyN">2 moduly podle energie.</p></div>
<div class="se-bank-card"><strong>Odhad proudu DC</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-bank-out="current">53,4 A</p><p data-bank-out="powerN">2 moduly podle proudu.</p></div>
<div class="se-bank-card"><strong>Matematické minimum</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-bank-out="count">2 moduly</p><p data-bank-out="detail">5,12 kWh nominálně. Vyžaduje ověření výrobcem.</p></div>
</div>
<p data-bank-out="limiting" style="font-weight:650">Obě podmínky vycházejí na stejný počet.</p>
</div>
<noscript><p>Statický příklad: 1 000 Wh AC denně, dva dny rezervy, 1 000 W trvale, nulový dodatečný DC odběr.</p></noscript>
<p style="font-size:.92em">Výpočet energie: (AC Wh / 0,90 + dodatečný DC Wh) × dny / 0,80. Výpočet proudu: W / (20,8 × 0,90). Počty modulů jsou zaokrouhlené nahoru; vybíráme vyšší z obou. Proudový model předpokládá ideální rozdělení mezi shodné moduly a nezahrnuje další souběžný DC výkon, rozběh, nerovnoměrnost, teplotu ani stárnutí. Při nulovém trvalém výkonu a nenulové energii není proud posouzen. Nepředpokládejte provoz na hranici 50 A ani to, že maximální povolený počet modulů je vhodný. Manuál V1.1 uvádí nejvýše čtyři paralelní moduly; ověřte přesnou dodanou revizi a ochrany s odborníkem. <a href="https://www.epever.com/wp-content/uploads/2024/10/LFP2.56KWH25.6V-P65L2EV50-Manual-EN-V1.1.pdf">Manuál výrobce V1.1</a>. Větší baterie neodstraní dlouhodobý deficit výroby. Pro skutečný návrh prověřte i MPPT, nabíjení a energetickou bilanci.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-800wp-offer-title">Porovnat konkrétní baterii a MPPT →</a><a class="se-btn" href="/vyber-baterii/">Prověřit napětí a proud →</a><a href="/mppt-kalkulacka/">Ověřit parametry panelů</a></p>
</section>
HTML;
 return str_replace($anchor,$block.$anchor,$content);
}
add_filter('the_content','solar_expert_800wp_bank_sizing_v1',23);
add_action('wp_footer',function(){
 if(!is_singular('post'))return;$p=get_queried_object();
 if(!($p instanceof WP_Post)||(int)$p->ID!==1632||$p->post_name!=='jakou-baterii-a-mppt-k-solarnim-panelum-800w')return;
 echo <<<'HTML'
<script id="se-800-bank-js-v1">
(function(){
 const root=document.querySelector('[data-se-800wp-bank-sizing-v1]');if(!root)return;
 const fields=['energy','days','power','idle'].map(k=>root.querySelector('#se-bank-'+k));
 const controls=root.querySelector('[data-bank-controls]'),results=root.querySelector('[data-bank-results]'),error=root.querySelector('[data-bank-error]');
 if(fields.some(f=>!f)||!controls||!results||!error)return;
 const dec=new Intl.NumberFormat('cs-CZ',{minimumFractionDigits:2,maximumFractionDigits:2}),amps=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:1});
 function modules(n){return n+' '+(n===1?'modul':n>=2&&n<=4?'moduly':'modulů');}
 function out(k,v){root.querySelector('[data-bank-out="'+k+'"]').textContent=v;}
 function calc(){
 const valid=fields.map(f=>f.value!==''&&Number.isFinite(f.valueAsNumber)&&f.checkValidity());
 fields.forEach((f,i)=>f.setAttribute('aria-invalid',String(!valid[i])));
 const ok=valid.every(Boolean);error.hidden=ok;results.hidden=!ok;if(!ok)return;
 const [e,d,p,idle]=fields.map(f=>f.valueAsNumber),kwh=(e/.9+idle)*d/.8/1000,current=p/(20.8*.9),en=Math.ceil(kwh/2.56),pn=Math.ceil(current/50),n=Math.max(en,pn);
 const incomplete=p===0&&(e>0||idle>0),noLoad=n===0;
 out('energy',dec.format(kwh)+' kWh');out('energyN',modules(en)+' podle energie.');
 out('current',incomplete?'Nezadán':amps.format(current)+' A');out('powerN',incomplete?'Zadejte trvalý výkon a ověřte další DC zátěže.':modules(pn)+' podle proudu.');
 out('count',noLoad?'Bez odběru':incomplete?'Neúplný výsledek':n>4?'Mimo model':modules(n));
 out('detail',noLoad?'Zadejte skutečné odběry.':incomplete?'Energetické minimum: '+modules(en)+'. Proudová podmínka není ověřena.':n>4?'Matematicky '+modules(n)+', více než čtyři povolené v uvedeném manuálu. Zvažte jiný odborně navržený systém.':dec.format(n*2.56)+' kWh nominálně. Vyžaduje ověření výrobcem.');
 out('limiting',noLoad||incomplete?'Bez úplného zadání nelze určit oba požadavky.':en>pn?'Rozhoduje energie.':pn>en?'Rozhoduje trvalý proud.':'Obě podmínky vycházejí na stejný počet.');
 root.querySelectorAll('[data-bank-preset]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.bankPreset===e+','+p)));
 }
 fields.forEach(f=>f.addEventListener('input',calc));
 root.querySelectorAll('[data-bank-preset]').forEach(b=>b.addEventListener('click',()=>{const v=b.dataset.bankPreset.split(',');fields[0].value=v[0];fields[2].value=v[1];calc();}));
 root.querySelector('[data-bank-reset]').addEventListener('click',()=>{[1000,2,1000,0].forEach((v,i)=>fields[i].value=v);calc();});
 controls.hidden=false;calc();
})();
</script>
HTML;
},30);
