/** 400Wp battery guide: daily energy and reserve recovery, separate from compatibility. */
function solar_expert_battery400_recharge_v1($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||$p->post_name!=='jakou-baterii-k-solarnimu-panelu-400w'||strpos($content,'data-se-battery400-recharge-v1')!==false)return $content;
 $anchor='<section data-se-battery400-offers-v1="1"';
 if(substr_count($content,$anchor)!==1)return $content;
 $block=<<<'HTML'
<section data-se-battery400-recharge-v1="1" aria-labelledby="se-b400-recharge-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-battery400-recharge-v1] *{box-sizing:border-box}[data-se-battery400-recharge-v1] [hidden]{display:none!important}[data-se-battery400-recharge-v1] .se-br-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:12px}[data-se-battery400-recharge-v1] .se-br-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-battery400-recharge-v1] .se-br-card p{margin:6px 0}[data-se-battery400-recharge-v1] label{display:block;font-weight:650}[data-se-battery400-recharge-v1] input{width:100%;min-width:0;min-height:44px;font:inherit;color:#142e2b;background:#fff;border:1px solid #839b96;border-radius:8px;padding:8px}[data-se-battery400-recharge-v1] input[aria-invalid=true]{border:2px solid #a12020}[data-se-battery400-recharge-v1] button,[data-se-battery400-recharge-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;font:inherit;font-weight:650;border-radius:8px;padding:8px 12px}[data-se-battery400-recharge-v1] button{border:1px solid #839b96;background:#fff;color:#142e2b;cursor:pointer}[data-se-battery400-recharge-v1] button[aria-pressed=true]{background:#205d53;color:#fff}[data-se-battery400-recharge-v1] :is(button,input,a):focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Interaktivní výpočet · 400 Wp</p>
<h2 id="se-b400-recharge-title" style="margin:8px 0;color:#142e2b">Jak velkou baterii potřebujete a stihne se dobít?</h2>
<p>Zadejte spotřebu na výstupu 230 V a samostatný klidový odběr ze strany baterie. Výsledek porovnává denní bilanci na straně baterie, nikoli pouze výkon panelu. Počítáme s 90% účinností při napájení spotřebičů, 80% využitím baterie a souhrnným faktorem FV výroby a uložení 0,75.</p>
<div data-br-controls hidden>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="button" data-br-sun="1" aria-pressed="false">Slabý den · 1 h</button><button type="button" data-br-sun="3" aria-pressed="true">Model · 3 h</button><button type="button" data-br-sun="5" aria-pressed="false">Silný den · 5 h</button><button type="button" data-br-reset>Obnovit hodnoty</button></div>
<div class="se-br-grid">
<div><label for="se-br-load">Denní spotřeba 230 V (Wh)</label><input id="se-br-load" type="number" min="0" max="20000" step="any" value="700" inputmode="decimal" required></div>
<div><label for="se-br-idle">Další klidový odběr (Wh/den)</label><input id="se-br-idle" type="number" min="0" max="2400" step="any" value="0" inputmode="decimal" required><small>Např. 15 W × 24 h = 360 Wh, pouze není-li už započten.</small></div>
<div><label for="se-br-sun">Ekvivalentní hodiny slunce</label><input id="se-br-sun" type="number" min="0" max="10" step="any" value="3" inputmode="decimal" required><small>Nejde o délku dne.</small></div>
<div><label for="se-br-days">Dny rezervy bez výroby</label><input id="se-br-days" type="number" min="1" max="14" step="any" value="2" inputmode="decimal" required></div>
</div></div>
<p data-br-error role="alert" hidden>Opravte označené vstupy.</p>
<div data-br-results aria-live="polite" aria-atomic="true" style="margin-top:16px">
<div class="se-br-grid">
<div class="se-br-card"><strong>Minimální nominální kapacita</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-br-out="capacity">1,94 kWh</p><p data-br-out="size">Energeticky: 2,56 kWh vyhovuje modelové rezervě, 1,28 kWh nestačí.</p></div>
<div class="se-br-card"><strong>Denní bilance</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-br-out="balance">+122 Wh/den</p><p data-br-out="flow">Výroba 900 Wh · odběr 778 Wh.</p></div>
<div class="se-br-card"><strong>Obnova vyčerpané rezervy</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-br-out="recovery">12,7 dne</p><p data-br-out="detail">Při opakování modelového dne a zachování spotřeby.</p></div>
</div></div>
<noscript><p>Statický příklad: 700 Wh AC denně, nulový další klidový odběr, 3 ekvivalentní hodiny a 2 dny rezervy.</p></noscript>
<p style="font-size:.92em">Výpočet: odběr = AC Wh / 0,90 + dodatečný DC odběr. Výroba na straně baterie = 400 × hodiny × 0,75; nominální rezerva = odběr × dny / 0,80. Doba obnovy vyčerpané modelové rezervy = odběr × dny / kladný denní přebytek. Při nulovém nebo záporném přebytku se rezerva za stejných podmínek neobnoví. Je to hrubý energetický model bez časového průběhu, omezení nabíjení, stárnutí, rozběhů a teplot. Použijte měření a <a href="https://joint-research-centre.ec.europa.eu/photovoltaic-geographical-information-system-pvgis_en">PVGIS</a> pro konkrétní místo. Kapacita sama neprokazuje vhodnost BMS, MPPT ani napětí.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-battery400-offer-title">Porovnat dvě konkrétní baterie →</a><a class="se-btn" href="/jakou-baterii-a-mppt-k-solarnim-panelum-800w/#se-800wp-offer-title">Zvážit 800 Wp →</a><a href="/vyber-baterii/?scenario=panel400">Prověřit napětí a proud</a></p>
</section>
HTML;
 return str_replace($anchor,$block.$anchor,$content);
}
add_filter('the_content','solar_expert_battery400_recharge_v1',23);
add_action('wp_footer',function(){
 if(!is_singular('post'))return;$p=get_queried_object();
 if(!($p instanceof WP_Post)||$p->post_name!=='jakou-baterii-k-solarnimu-panelu-400w')return;
 echo <<<'HTML'
<script id="se-b400-recharge-js-v1">
(function(){
 const root=document.querySelector('[data-se-battery400-recharge-v1]');if(!root)return;
 const fields=['load','idle','sun','days'].map(k=>root.querySelector('#se-br-'+k));
 const controls=root.querySelector('[data-br-controls]'),results=root.querySelector('[data-br-results]'),error=root.querySelector('[data-br-error]');
 if(fields.some(f=>!f)||!controls||!results||!error)return;
 const fmt=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:0});
 const dec=new Intl.NumberFormat('cs-CZ',{minimumFractionDigits:2,maximumFractionDigits:2});
 const daysFmt=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:1});
 function out(k,v){root.querySelector('[data-br-out="'+k+'"]').textContent=v;}
 function calc(){
 const valid=fields.map(f=>f.value!==''&&Number.isFinite(f.valueAsNumber)&&f.checkValidity());
 fields.forEach((f,i)=>f.setAttribute('aria-invalid',String(!valid[i])));
 const ok=valid.every(Boolean);error.hidden=ok;results.hidden=!ok;if(!ok)return;
 const [load,idle,sun,days]=fields.map(f=>f.valueAsNumber),demand=load/.9+idle,pv=400*sun*.75,delta=pv-demand,capacity=demand*days/.8/1000;
 out('capacity',dec.format(capacity)+' kWh');
 out('size',demand===0?'Bez zadaného odběru nelze určit praktickou velikost baterie.':capacity<=1.28?'Energeticky: oba modely 1,28 a 2,56 kWh pokrývají zadanou rezervu.':capacity<=2.56?'Energeticky: 2,56 kWh vyhovuje modelové rezervě, 1,28 kWh nestačí.':'Energeticky: ani 2,56 kWh nestačí na zadanou rezervu.');
 out('balance',(delta>0?'+':'')+fmt.format(delta)+' Wh/den');
 out('flow','Výroba '+fmt.format(pv)+' Wh · odběr '+fmt.format(demand)+' Wh.');
 out('recovery',demand===0?'Bez odběru':delta<=0?'Neobnoví se':daysFmt.format(demand*days/delta)+' dne');
 out('detail',demand===0?'Zadejte skutečný odběr.':delta<=0?'Při stejných podmínkách chybí přebytek. Zvažte nižší odběr, větší FV pole nebo jiné dobíjení.':'Při opakování modelového dne a zachování spotřeby.');
 root.querySelectorAll('[data-br-sun]').forEach(b=>b.setAttribute('aria-pressed',String(Number(b.dataset.brSun)===sun)));
 }
 fields.forEach(f=>f.addEventListener('input',calc));
 root.querySelectorAll('[data-br-sun]').forEach(b=>b.addEventListener('click',()=>{fields[2].value=b.dataset.brSun;calc();}));
 root.querySelector('[data-br-reset]').addEventListener('click',()=>{[700,0,3,2].forEach((v,i)=>fields[i].value=v);calc();});
 controls.hidden=false;calc();
})();
</script>
HTML;
},30);
