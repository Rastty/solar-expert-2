/** Fridge label energy to weekend reserve; existing offers remain intact. */
function solar_expert_fridge_weekend_energy_v1($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||(int)$p->ID!==1613||$p->post_name!=='solarni-sestava-na-chatu-pro-lednici'||strpos($content,'data-se-fridge-weekend-v1')!==false||substr_count($content,'id="se-fridge-offer-title"')!==1)return $content;
 $anchor='<section data-se-fridge-component-offers-v1="1"';
 if(substr_count($content,$anchor)!==1)return $content;
 $block=<<<'HTML'
<section data-se-fridge-weekend-v1="1" aria-labelledby="se-fridge-weekend-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-fridge-weekend-v1] *{box-sizing:border-box}[data-se-fridge-weekend-v1] [hidden]{display:none!important}[data-se-fridge-weekend-v1] .se-fw-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:12px}[data-se-fridge-weekend-v1] .se-fw-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-fridge-weekend-v1] .se-fw-card p{margin:6px 0}[data-se-fridge-weekend-v1] label{display:block;font-weight:650}[data-se-fridge-weekend-v1] input{width:100%;min-width:0;min-height:44px;font:inherit;color:#142e2b;background:#fff;border:1px solid #839b96;border-radius:8px;padding:8px}[data-se-fridge-weekend-v1] input[aria-invalid=true]{border:2px solid #a12020}[data-se-fridge-weekend-v1] button,[data-se-fridge-weekend-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;font:inherit;font-weight:650;border-radius:8px;padding:8px 12px}[data-se-fridge-weekend-v1] button{border:1px solid #839b96;background:#fff;color:#142e2b;cursor:pointer}[data-se-fridge-weekend-v1] :is(button,input,a):focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Interaktivní výpočet · víkend bez slunce</p>
<h2 id="se-fridge-weekend-title" style="margin:8px 0;color:#142e2b">Kalkulačka baterie pro lednici podle energetického štítku</h2>
<p>Zadejte roční spotřebu lednice v kWh ze štítku nebo přepočítejte vlastní měření: naměřená denní spotřeba v kWh × 365. U občasně využívané chaty je měření během skutečného pobytu přesnější než roční průměr ze štítku: teplota, otevírání dveří a ochlazování potravin mění spotřebu. Přidejte ostatní odběry 230 V a samostatný klidový odběr měniče z baterie.</p>
<div data-fw-controls hidden>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="button" data-fw-days="1">1 den</button><button type="button" data-fw-days="2">Víkend · 2 dny</button><button type="button" data-fw-days="3">3 dny</button><button type="button" data-fw-reset>Obnovit hodnoty</button></div>
<div class="se-fw-grid">
<div><label for="se-fw-year">Lednice (kWh/rok)</label><input id="se-fw-year" type="number" min="1" max="2000" step="any" value="200" inputmode="decimal" required></div>
<div><label for="se-fw-extra">Ostatní AC odběry (Wh/den)</label><input id="se-fw-extra" type="number" min="0" max="10000" step="any" value="300" inputmode="decimal" required></div>
<div><label for="se-fw-idle">Klidový příkon měniče (W DC)</label><input id="se-fw-idle" type="number" min="0" max="100" step="any" value="8" inputmode="decimal" required></div>
<div><label for="se-fw-hours">Hodiny bez AC zátěže denně</label><input id="se-fw-hours" type="number" min="0" max="24" step="any" value="18" inputmode="decimal" required></div>
<div><label for="se-fw-days">Dny bez dobíjení</label><input id="se-fw-days" type="number" min="1" max="14" step="any" value="2" inputmode="decimal" required></div>
</div></div>
<p data-fw-error role="alert" hidden>Opravte označené vstupy.</p>
<div data-fw-results aria-live="polite" aria-atomic="true" style="margin-top:16px">
<div class="se-fw-grid">
<div class="se-fw-card"><strong>Lednice · průměr ze štítku</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-fw-out="fridge">548 Wh/den</p><p>Před ztrátami napájení.</p></div>
<div class="se-fw-card"><strong>Celkem z baterie</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-fw-out="total">1 086 Wh/den</p><p>Včetně ztrát a klidového odběru.</p></div>
<div class="se-fw-card"><strong>Minimální nominální kapacita</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-fw-out="capacity">2,72 kWh</p><p>Při 80 % využitelné energie.</p></div>
</div>
<h3 style="color:#142e2b">Porovnání existujícího 2,56kWh modulu</h3>
<div class="se-fw-grid">
<div class="se-fw-card"><strong>1 modul · 2,56 kWh</strong><p data-fw-out="one">1,89 dne</p><p data-fw-out="one-state">Energeticky nedostačuje</p></div>
<div class="se-fw-card"><strong>2 moduly · 5,12 kWh</strong><p data-fw-out="two">3,77 dne</p><p data-fw-out="two-state">Energeticky pokrývá požadavek</p></div>
</div>
<p data-fw-out="advice" style="font-weight:650">Jedna baterie v modelu nestačí. Dvě mají dostatečnou energii, pokud výrobce dovoluje konkrétní konfiguraci; proudy a rozběh ověřte samostatně.</p></div>
<noscript><p>Statický příklad: 200 kWh/rok, další odběr 300 Wh/den, klidový příkon 8 W po 18 hodin, 2 dny bez dobíjení.</p></noscript>
<p style="font-size:.92em">Výpočet: denní AC energie = roční kWh × 1 000 / 365 + ostatní AC; odběr z baterie = AC / 0,90 + klidový příkon × hodiny bez zátěže; kapacita = denní odběr × dny / 0,80. Účinnost 90 % a využití 80 % jsou modelové, nikoli garantované parametry. Nezapočítáváme nabíjení, stárnutí, teplotu ani další rezervu. U lednice musí měnič zvládnout skutečný rozběh, zdánlivý výkon a délku špičky a baterie musí splnit proudové limity. Dva moduly nejsou automaticky schválenou kombinací; ověřte konkrétní konfiguraci, BMS, ochrany a instalaci s odborníkem.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-fridge-offer-title">Porovnat konkrétní baterii a dva měniče →</a><a class="se-btn" href="/solarni-sestava-na-chatu/">Navrhnout celou solární sestavu →</a></p>
</section>
HTML;
 return str_replace($anchor,$block.$anchor,$content);
}
add_filter('the_content','solar_expert_fridge_weekend_energy_v1',23);
add_action('wp_footer',function(){
 if(!is_singular('post'))return;$p=get_queried_object();
 if(!($p instanceof WP_Post)||(int)$p->ID!==1613||$p->post_name!=='solarni-sestava-na-chatu-pro-lednici')return;
 echo <<<'HTML'
<script id="se-fridge-weekend-js-v1">
(function(){
 const root=document.querySelector('[data-se-fridge-weekend-v1]');if(!root)return;
 const fields=['year','extra','idle','hours','days'].map(k=>root.querySelector('#se-fw-'+k));
 const controls=root.querySelector('[data-fw-controls]'),results=root.querySelector('[data-fw-results]'),error=root.querySelector('[data-fw-error]');
 if(fields.some(f=>!f)||!controls||!results||!error)return;
 const fmt=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:0});
 const dec=new Intl.NumberFormat('cs-CZ',{minimumFractionDigits:2,maximumFractionDigits:2});
 const out=(k,v)=>root.querySelector('[data-fw-out="'+k+'"]').textContent=v;
 function calc(){
 const valid=fields.map(f=>f.value!==''&&Number.isFinite(f.valueAsNumber)&&f.checkValidity());
 fields.forEach((f,i)=>f.setAttribute('aria-invalid',String(!valid[i])));
 const ok=valid.every(Boolean);error.hidden=ok;results.hidden=!ok;if(!ok)return;
 const [year,extra,idle,hours,days]=fields.map(f=>f.valueAsNumber),fridge=year*1000/365,total=(fridge+extra)/.9+idle*hours,need=total*days/.8/1000,one=2048/total,two=4096/total;
 out('fridge',fmt.format(fridge)+' Wh/den');out('total',fmt.format(total)+' Wh/den');out('capacity',dec.format(need)+' kWh');
 out('one',dec.format(one)+' dne');out('two',dec.format(two)+' dne');
 out('one-state',one>=days?'Energeticky pokrývá požadavek':'Energeticky nedostačuje');out('two-state',two>=days?'Energeticky pokrývá požadavek':'Energeticky nedostačuje');
 out('advice',one>=days?'Jeden modul má v modelu dostatek energie; proud a rozběh ověřte samostatně.':two>=days?'Jedna baterie v modelu nestačí. Dvě mají dostatečnou energii, pokud výrobce dovoluje konkrétní konfiguraci; proudy a rozběh ověřte samostatně.':'Ani dva moduly nepokrývají zadanou autonomii. Prověřte větší banku, menší odběr nebo další zdroj.');
 }
 fields.forEach(f=>f.addEventListener('input',calc));
 root.querySelectorAll('[data-fw-days]').forEach(b=>b.addEventListener('click',()=>{fields[4].value=b.dataset.fwDays;calc();}));
 root.querySelector('[data-fw-reset]').addEventListener('click',()=>{[200,300,8,18,2].forEach((v,i)=>fields[i].value=v);calc();});
 controls.hidden=false;calc();
})();
</script>
HTML;
},30);
