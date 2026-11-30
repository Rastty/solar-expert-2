/** Complete-kit guide: preselection by daily energy and continuous power; no compatibility approval. */
function solar_expert_complete_kit_choice_v1($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||$p->post_name!=='sady-pro-solarni-napajeni-kompletni-pruvodce'||strpos($content,'data-se-complete-kit-choice-v1')!==false)return $content;
 $anchor='<section data-se-complete-kit-offers-v1="1"';
 if(substr_count($content,$anchor)!==1)return $content;
 $block=<<<'HTML'
<section data-se-complete-kit-choice-v1="1" aria-labelledby="se-kit-choice-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-complete-kit-choice-v1] *{box-sizing:border-box}[data-se-complete-kit-choice-v1] [hidden]{display:none!important}[data-se-complete-kit-choice-v1] .se-kc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:12px}[data-se-complete-kit-choice-v1] .se-kc-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-complete-kit-choice-v1] .se-kc-card p{margin:6px 0}[data-se-complete-kit-choice-v1] label{display:block;font-weight:650}[data-se-complete-kit-choice-v1] input{width:100%;min-width:0;min-height:44px;font:inherit;color:#142e2b;background:#fff;border:1px solid #839b96;border-radius:8px;padding:8px}[data-se-complete-kit-choice-v1] input[aria-invalid=true]{border:2px solid #a12020}[data-se-complete-kit-choice-v1] button,[data-se-complete-kit-choice-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;font:inherit;font-weight:650;border-radius:8px;padding:8px 12px}[data-se-complete-kit-choice-v1] button{border:1px solid #839b96;background:#fff;color:#142e2b;cursor:pointer}[data-se-complete-kit-choice-v1] button[aria-pressed=true]{background:#205d53;color:#fff}[data-se-complete-kit-choice-v1] :is(button,input,a):focus-visible{outline:3px solid #205d53;outline-offset:3px}[data-se-complete-kit-choice-v1] .se-kc-list{display:grid;gap:8px;margin:12px 0}[data-se-complete-kit-choice-v1] .se-kc-status{font-weight:700;color:#205d53}[data-se-complete-kit-choice-v1] [data-state="excluded"] .se-kc-status{color:#8f2929}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Interaktivní předvýběr · kompletní ostrovní sady</p>
<h2 id="se-kit-choice-title" style="margin:8px 0;color:#142e2b">Kterou solární sadu prověřit podle vlastní spotřeby?</h2>
<p>Zadejte denní energii na straně 230 V včetně energetického ekvivalentu dalších odběrů, souběžný trvalý výkon a požadovanou rezervu. Poradce nejprve porovná výkon panelů a měniče; skutečná kapacita a proud baterie, rozběh a elektrická kompatibilita zůstávají k ověření.</p>
<div data-kc-controls hidden>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="button" data-kc-preset="1.5,1000" aria-pressed="false">Menší chata</button><button type="button" data-kc-preset="3,2600" aria-pressed="true">Komfortní chata</button><button type="button" data-kc-preset="5,4000" aria-pressed="false">Větší odběr</button><button type="button" data-kc-reset>Obnovit hodnoty</button></div>
<div class="se-kc-grid">
<div><label for="se-kc-energy">Denní spotřeba (kWh)</label><input id="se-kc-energy" type="number" min="0.1" max="40" step="any" value="3" inputmode="decimal" required></div>
<div><label for="se-kc-power">Souběžný trvalý výkon (W)</label><input id="se-kc-power" type="number" min="1" max="15000" step="any" value="2600" inputmode="decimal" required><small>Ne rozběhová špička.</small></div>
<div><label for="se-kc-sun">Ekvivalentní hodiny slunce</label><input id="se-kc-sun" type="number" min="0" max="10" step="any" value="3" inputmode="decimal" required><small>Nejde o délku dne.</small></div>
<div><label for="se-kc-days">Dny bez výroby</label><input id="se-kc-days" type="number" min="1" max="14" step="any" value="2" inputmode="decimal" required></div>
</div></div>
<p data-kc-error role="alert" hidden>Opravte označené vstupy.</p>
<div data-kc-results aria-live="polite" aria-atomic="true" style="margin-top:16px">
<div class="se-kc-grid">
<div class="se-kc-card"><strong>Minimální FV výkon</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-kc-out="pv">1,33 kWp</p><p>Jen denní rovnováha, bez dobíjení rezervy.</p></div>
<div class="se-kc-card"><strong>LiFePO₄ · nominálně</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-kc-out="lfp">8,33 kWh</p><p>80 % využití, 90 % účinnost měniče.</p></div>
<div class="se-kc-card"><strong>GEL · nominálně</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-kc-out="gel">13,33 kWh</p><p>50 % využití, 90 % účinnost měniče.</p></div>
</div>
<h3 style="color:#142e2b;margin:14px 0 6px">Předvýběr čtyř existujících sad</h3>
<div class="se-kc-list">
<div class="se-kc-card" data-kc-kit="musov" data-state="excluded"><strong>Mušov II · 2 kW · 0,90–1,35 kWp</strong><p class="se-kc-status">Nedostatečný trvalý výkon</p></div>
<div class="se-kc-card" data-kc-kit="victron" data-state="excluded"><strong>Victron Mušov II · 1,6 kW · 2–3 panely</strong><p class="se-kc-status">Nedostatečný trvalý výkon</p></div>
<div class="se-kc-card" data-kc-kit="hybrid1" data-state="candidate"><strong>Hybrid I · 3,5 kW · 1,80–4,05 kWp</strong><p class="se-kc-status">Kandidát k ověření · nejméně 4 panely</p></div>
<div class="se-kc-card" data-kc-kit="hybrid2" data-state="candidate"><strong>Hybrid II · 5,5 kW · 1,80–5,40 kWp</strong><p class="se-kc-status">Kandidát k ověření · nejméně 4 panely</p></div>
</div>
<p data-kc-out="summary" style="font-weight:650">Dva kandidáti podle výkonu a modelové denní energie; akumulace zatím neověřena.</p>
</div>
<noscript><p>Statický příklad: 3 kWh denně, souběh 2 600 W, tři ekvivalentní hodiny slunce a dva dny bez výroby.</p></noscript>
<p style="font-size:.92em">Výpočet FV = denní kWh / (hodiny × 0,75); modelový počet 450Wp panelů je zaokrouhlen nahoru a nejméně na spodní mez nabídky. Nula hodin znamená bez výroby; žádný konečný výkon panelů nezajistí denní rovnováhu. Katalogové rozsahy jsou z níže uvedených existujících nabídek, nikoli nově potvrzená konfigurace; u Victron Mušov II zde chybí přesný výkon panelů, proto jej energeticky neposuzujeme. Kapacita baterie = denní kWh × dny / (využití × účinnost). Při výběru ověřte přesný výkon měniče při teplotě, rozběhy, proud BMS, konfiguraci MPPT, počet panelů, reálnou využitelnou kapacitu, možnosti dobití rezervy a úplný rozsah instalace. Nejde o schválenou kombinaci. Pro lokalitu použijte <a href="https://joint-research-centre.ec.europa.eu/photovoltaic-geographical-information-system-pvgis_en">PVGIS</a>. Jednofázové ostrovní sady nejsou automaticky náhradou třífázové domovní FVE.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-complete-kit-offers-title">Porovnat konkrétní nabídky ↓</a><a class="se-btn" href="/solarni-sestava-na-chatu/">Navrhnout vlastní sestavu →</a><a href="/quote-checker/">Prověřit nabídku dodavatele</a></p>
</section>
HTML;
 return str_replace($anchor,$block.$anchor,$content);
}
add_filter('the_content','solar_expert_complete_kit_choice_v1',23);
add_action('wp_footer',function(){
 if(!is_singular('post'))return;$p=get_queried_object();
 if(!($p instanceof WP_Post)||$p->post_name!=='sady-pro-solarni-napajeni-kompletni-pruvodce')return;
 echo <<<'HTML'
<script id="se-kit-choice-js-v1">
(function(){
 const root=document.querySelector('[data-se-complete-kit-choice-v1]');if(!root)return;
 const fields=['energy','power','sun','days'].map(k=>root.querySelector('#se-kc-'+k));
 const controls=root.querySelector('[data-kc-controls]'),results=root.querySelector('[data-kc-results]'),error=root.querySelector('[data-kc-error]');
 if(fields.some(f=>!f)||!controls||!results||!error)return;
 const dec=new Intl.NumberFormat('cs-CZ',{minimumFractionDigits:2,maximumFractionDigits:2});
 const kits=[['musov',2000,2,3],['victron',1600,null,null],['hybrid1',3500,4,9],['hybrid2',5500,4,12]];
 function out(k,v){root.querySelector('[data-kc-out="'+k+'"]').textContent=v;}
 function calc(){
 const valid=fields.map(f=>f.value!==''&&Number.isFinite(f.valueAsNumber)&&f.checkValidity());
 fields.forEach((f,i)=>f.setAttribute('aria-invalid',String(!valid[i])));
 const ok=valid.every(Boolean);error.hidden=ok;results.hidden=!ok;if(!ok)return;
 const [e,p,s,d]=fields.map(f=>f.valueAsNumber),pv=s>0?e/(s*.75):Infinity;
 out('pv',s>0?dec.format(pv)+' kWp':'Bez výroby');out('lfp',dec.format(e*d/.72)+' kWh');out('gel',dec.format(e*d/.45)+' kWh');
 let candidates=0,unknown=0;
 for(const [id,w,min,max] of kits){
 const row=root.querySelector('[data-kc-kit="'+id+'"]');let state='excluded',label;
 if(p>w)label='Nedostatečný trvalý výkon';
 else if(s===0)label='Bez výroby – nutné jiné dobíjení';
 else if(min===null){state='unknown';label='Výkonově kandidát, FV výkon nutno ověřit';unknown++;}
 else {const n=Math.max(min,Math.ceil(pv/.45));if(n>max)label='Mimo uvedený rozsah panelů';else{state='candidate';label='Kandidát k ověření · nejméně '+n+' '+(n===2||n===3||n===4?'panely':'panelů');candidates++;}}
 row.dataset.state=state;row.querySelector('.se-kc-status').textContent=label;
 }
 out('summary',s===0?'Bez výroby nelze pokrýt denní spotřebu z panelů.':candidates>0?candidates+' '+(candidates===1?'kandidát':candidates<=4?'kandidáti':'kandidátů')+' podle výkonu a modelové denní energie; akumulace zatím neověřena.'+(unknown?' U další nabídky chybí údaj o FV výkonu.':''):unknown?'Žádný kompletně posouzený kandidát; u jedné nabídky chybí údaj o FV výkonu.':'Žádná z těchto čtyř sad nepokrývá modelové požadavky. Zvažte jinou sestavu, úpravu odběru nebo doplňkové dobíjení.');
 root.querySelectorAll('[data-kc-preset]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.kcPreset===e+','+p)));
 }
 fields.forEach(f=>f.addEventListener('input',calc));
 root.querySelectorAll('[data-kc-preset]').forEach(b=>b.addEventListener('click',()=>{const v=b.dataset.kcPreset.split(',');fields[0].value=v[0];fields[1].value=v[1];calc();}));
 root.querySelector('[data-kc-reset]').addEventListener('click',()=>{[3,2600,3,2].forEach((v,i)=>fields[i].value=v);calc();});
 controls.hidden=false;calc();
})();
</script>
HTML;
},30);
