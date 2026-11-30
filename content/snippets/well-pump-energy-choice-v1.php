/** Well pump: daily energy and battery reserve, scoped to existing comparison. */
function solar_expert_well_pump_energy_choice_v1($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||(int)$p->ID!==1641||$p->post_name!=='solarni-cerpadlo-do-studny-bez-elektriny'||strpos($content,'data-se-well-energy-v1')!==false||substr_count($content,'id="se-well-inverter-title"')!==1)return $content;
 $anchor='<section data-se-well-pump-inverter-offers-v1="1"';
 if(substr_count($content,$anchor)!==1)return $content;
 $block=<<<'HTML'
<section data-se-well-energy-v1="1" aria-labelledby="se-well-energy-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-well-energy-v1] *{box-sizing:border-box}[data-se-well-energy-v1] [hidden]{display:none!important}[data-se-well-energy-v1] .se-we-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:12px}[data-se-well-energy-v1] .se-we-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-well-energy-v1] .se-we-card p{margin:6px 0}[data-se-well-energy-v1] label{display:block;font-weight:650}[data-se-well-energy-v1] input{width:100%;min-width:0;min-height:44px;font:inherit;color:#142e2b;background:#fff;border:1px solid #839b96;border-radius:8px;padding:8px}[data-se-well-energy-v1] input[aria-invalid=true]{border:2px solid #a12020}[data-se-well-energy-v1] button,[data-se-well-energy-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;font:inherit;font-weight:650;border-radius:8px;padding:8px 12px}[data-se-well-energy-v1] button{border:1px solid #839b96;background:#fff;color:#142e2b;cursor:pointer}[data-se-well-energy-v1] button[aria-pressed=true]{background:#205d53;color:#fff}[data-se-well-energy-v1] :is(button,input,a):focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Interaktivní výpočet · existující čerpadlo 230 V</p>
<h2 id="se-well-energy-title" style="margin:8px 0;color:#142e2b">Kalkulačka spotřeby čerpadla a rezervy baterie</h2>
<p>Zadejte skutečný elektrický příkon při čerpání, ne mechanický výkon motoru. Porovnejte dvě hypotetické situace: měnič s klidovým odběrem po zbytek dne a měnič bez tohoto odběru. Druhá varianta je pouze energetická dolní mez, nikoli doporučení vypínat zařízení nebo ochrany; proveditelnost musí potvrdit odborník.</p>
<div data-we-controls hidden>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="button" data-we-minutes="15" aria-pressed="false">15 min</button><button type="button" data-we-minutes="45" aria-pressed="true">45 min</button><button type="button" data-we-minutes="120" aria-pressed="false">120 min</button><button type="button" data-we-reset>Obnovit hodnoty</button></div>
<div class="se-we-grid">
<div><label for="se-we-power">Příkon čerpadla (W)</label><input id="se-we-power" type="number" min="10" max="5000" step="any" value="750" inputmode="decimal" required><small>Činný elektrický příkon při běhu.</small></div>
<div><label for="se-we-minutes">Provoz za den (min)</label><input id="se-we-minutes" type="number" min="0" max="1440" step="any" value="45" inputmode="decimal" required></div>
<div><label for="se-we-idle">Klidový odběr z baterie (W)</label><input id="se-we-idle" type="number" min="0" max="100" step="any" value="10" inputmode="decimal" required><small>Mimo dobu čerpání.</small></div>
<div><label for="se-we-days">Dny bez dobíjení</label><input id="se-we-days" type="number" min="1" max="14" step="any" value="2" inputmode="decimal" required></div>
</div>
<details style="margin:12px 0"><summary style="cursor:pointer;font-weight:650;min-height:44px;display:flex;align-items:center">Upřesnit účinnost a využití baterie</summary><div class="se-we-grid">
<div><label for="se-we-eff">Účinnost při běhu (%)</label><input id="se-we-eff" type="number" min="50" max="100" step="any" value="90" inputmode="decimal" required></div>
<div><label for="se-we-usable">Využitelný podíl baterie (%)</label><input id="se-we-usable" type="number" min="10" max="100" step="any" value="80" inputmode="decimal" required></div>
</div></details></div>
<p data-we-error role="alert" hidden>Opravte označené vstupy.</p>
<div data-we-results aria-live="polite" aria-atomic="true" style="margin-top:16px">
<div class="se-we-grid">
<div class="se-we-card"><strong>Čerpání · z baterie</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-we-out="pump">625 Wh/den</p><p>Včetně modelové ztráty měniče při běhu.</p></div>
<div class="se-we-card"><strong>Včetně klidového odběru</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-we-out="total">858 Wh/den</p><p>Klidový odběr tvoří <strong data-we-out="share">27,1 %</strong> denní energie.</p></div>
<div class="se-we-card"><strong>Minimální nominální kapacita</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-we-out="reserve">2,14 kWh</p><p>Bez klidového odběru: <strong data-we-out="lower">1,56 kWh</strong>. Bez další rezervy.</p></div>
</div></div>
<noscript><p>Statický příklad: 750 W, 45 minut denně, 10 W klidového odběru, 2 dny, 90 % účinnost a 80 % využití baterie.</p></noscript>
<p style="font-size:.92em">Výpočet: energie čerpání = příkon × hodiny / účinnost; klidový odběr = W × zbývající hodiny dne; nominální rezerva = součet denní energie × dny / využitelný podíl. Klidový odběr nezapočítáváme současně s účinností při běhu. Bez dalších spotřebičů, stárnutí, nízké teploty, ztrát při nabíjení a bezpečnostní rezervy. Výsledek neověřuje výkon měniče, rozběh motoru, zdánlivý výkon, BMS ani proudové limity baterie. U vody je nezbytné odborné posouzení elektrické ochrany a prostředí. Pro skutečný návrh použijte měření a přesné údaje výrobce.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-well-inverter-title">Porovnat měniče 1 200 a 2 000 W →</a><a class="se-btn" href="/vyber-baterii/">Prověřit kapacitu a proud baterie →</a><a href="/vyber-menice/">Výběr měniče</a></p>
</section>
HTML;
 return str_replace($anchor,$block.$anchor,$content);
}
add_filter('the_content','solar_expert_well_pump_energy_choice_v1',23);
add_action('wp_footer',function(){
 if(!is_singular('post'))return;$p=get_queried_object();
 if(!($p instanceof WP_Post)||(int)$p->ID!==1641||$p->post_name!=='solarni-cerpadlo-do-studny-bez-elektriny')return;
 echo <<<'HTML'
<script id="se-well-energy-js-v1">
(function(){
 const root=document.querySelector('[data-se-well-energy-v1]');if(!root)return;
 const fields=['power','minutes','idle','days','eff','usable'].map(k=>root.querySelector('#se-we-'+k));
 const controls=root.querySelector('[data-we-controls]'),results=root.querySelector('[data-we-results]'),error=root.querySelector('[data-we-error]');
 if(fields.some(f=>!f)||!controls||!results||!error)return;
 const fmt=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:0});
 const dec=new Intl.NumberFormat('cs-CZ',{minimumFractionDigits:2,maximumFractionDigits:2});
 const pct=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:1});
 function out(k,v){root.querySelector('[data-we-out="'+k+'"]').textContent=v;}
 function calc(){
 const valid=fields.map(f=>f.value!==''&&Number.isFinite(f.valueAsNumber)&&f.checkValidity());
 fields.forEach((f,i)=>f.setAttribute('aria-invalid',String(!valid[i])));
 const ok=valid.every(Boolean);error.hidden=ok;results.hidden=!ok;if(!ok)return;
 const [w,m,idle,days,eff,usable]=fields.map(f=>f.valueAsNumber),h=m/60,pump=w*h/(eff/100),standby=idle*(24-h),total=pump+standby;
 out('pump',fmt.format(pump)+' Wh/den');out('total',fmt.format(total)+' Wh/den');out('share',pct.format(total?standby/total*100:0)+' %');
 out('reserve',dec.format(total*days/(usable/100)/1000)+' kWh');out('lower',dec.format(pump*days/(usable/100)/1000)+' kWh');
 root.querySelectorAll('[data-we-minutes]').forEach(b=>b.setAttribute('aria-pressed',String(Number(b.dataset.weMinutes)===m)));
 }
 fields.forEach(f=>f.addEventListener('input',calc));
 root.querySelectorAll('[data-we-minutes]').forEach(b=>b.addEventListener('click',()=>{fields[1].value=b.dataset.weMinutes;calc();}));
 root.querySelector('[data-we-reset]').addEventListener('click',()=>{[750,45,10,2,90,80].forEach((v,i)=>fields[i].value=v);calc();});
 controls.hidden=false;calc();
})();
</script>
HTML;
},30);
