/** Garage load budget, directly before established kit offers. */
function solar_expert_garage_load_choice_v1($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||$p->post_name!=='solarni-panel-do-garaze-bez-elektriny'||strpos($content,'data-se-garage-load-v1')!==false||substr_count($content,'id="se-garage-kit-title"')!==1)return $content;
 $anchor='<section data-se-garage-kit-offers-v1="1"';
 if(substr_count($content,$anchor)!==1)return $content;
 $block=<<<'HTML'
<section data-se-garage-load-v1="1" aria-labelledby="se-garage-load-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-garage-load-v1] *{box-sizing:border-box}[data-se-garage-load-v1] [hidden]{display:none!important}[data-se-garage-load-v1] .se-gl-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:12px}[data-se-garage-load-v1] .se-gl-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-garage-load-v1] .se-gl-card p{margin:6px 0}[data-se-garage-load-v1] label{display:block;font-weight:650}[data-se-garage-load-v1] input{width:100%;min-width:0;min-height:44px;font:inherit;color:#142e2b;background:#fff;border:1px solid #839b96;border-radius:8px;padding:8px}[data-se-garage-load-v1] input[aria-invalid=true]{border:2px solid #a12020}[data-se-garage-load-v1] button,[data-se-garage-load-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;font:inherit;font-weight:650;border-radius:8px;padding:8px 12px}[data-se-garage-load-v1] button{border:1px solid #839b96;background:#fff;color:#142e2b;cursor:pointer}[data-se-garage-load-v1] :is(button,input,a):focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Interaktivní rozpočet · garáž bez sítě</p>
<h2 id="se-garage-load-title" style="margin:8px 0;color:#142e2b">Jak velkou solární sestavu potřebuje vaše garáž?</h2>
<p>Začněte spotřebou, ne velikostí panelu. Model odděluje nepřetržité DC odběry (například kamera a router), světla a občasný odběr 230 V. Výsledek platí pro energetickou bilanci, nikoli pro elektrický návrh nebo schválení pohonu vrat.</p>
<div data-gl-controls hidden>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0"><button type="button" data-gl-preset="light">Pouze světla</button><button type="button" data-gl-preset="camera">Kamera + světla</button><button type="button" data-gl-preset="ac">Také občasných 230 V</button><button type="button" data-gl-reset>Obnovit hodnoty</button></div>
<div class="se-gl-grid">
<div><label for="se-gl-constant">Stálý DC odběr (W)</label><input id="se-gl-constant" type="number" min="0" max="200" step="any" value="15" inputmode="decimal" required><small>Průměrný odběr z baterie včetně DC ztrát.</small></div>
<div><label for="se-gl-light">Světla a ostatní DC (Wh/den)</label><input id="se-gl-light" type="number" min="0" max="5000" step="any" value="60" inputmode="decimal" required><small>Energie z baterie včetně DC ztrát.</small></div>
<div><label for="se-gl-ac">Spotřebiče 230 V (Wh/den)</label><input id="se-gl-ac" type="number" min="0" max="10000" step="any" value="0" inputmode="decimal" required><small>Na AC výstupu, bez ztrát měniče.</small></div>
<div><label for="se-gl-idle">Klidový odběr měniče (Wh/den)</label><input id="se-gl-idle" type="number" min="0" max="2400" step="any" value="0" inputmode="decimal" required><small>Jen mimo dobu AC odběru, například 8 W × 24 h = 192 Wh, pokud je celý den bez zátěže.</small></div>
<div><label for="se-gl-sun">Ekvivalentní hodiny slunce</label><input id="se-gl-sun" type="number" min="0" max="8" step="any" value="2" inputmode="decimal" required><small>Nejde o délku dne.</small></div>
<div><label for="se-gl-days">Dny bez dobíjení</label><input id="se-gl-days" type="number" min="1" max="14" step="any" value="2" inputmode="decimal" required></div>
</div></div>
<p data-gl-error role="alert" hidden>Opravte označené vstupy.</p>
<div data-gl-results aria-live="polite" aria-atomic="true" style="margin-top:16px">
<div class="se-gl-grid">
<div class="se-gl-card"><strong>Denní odběr z baterie</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-gl-out="load">420 Wh</p><p>Včetně zadaných odběrů a ztrát měniče při AC provozu.</p></div>
<div class="se-gl-card"><strong>Teoretický výkon panelů</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-gl-out="wp">280 Wp</p><p>Pro vyrovnanou denní bilanci bez rezervy na dobití.</p></div>
<div class="se-gl-card"><strong>Minimální 12V GEL kapacita</strong><p style="font-size:1.45rem;font-weight:750;color:#205d53" data-gl-out="ah">140 Ah</p><p>Pro zadanou autonomii, při 50% využití jmenovité energie.</p></div>
</div>
<h3 style="color:#142e2b">Energetické porovnání variant sad Strakonice</h3>
<div class="se-gl-grid" style="margin-top:12px">
<div class="se-gl-card" data-gl-wp="110" data-gl-ah="100"><strong>110 Wp / 100 Ah</strong><p data-gl-yield>165 Wh/den</p><p data-gl-balance>Chybí 255 Wh/den</p><p data-gl-runtime>1,43 dne bez dobíjení</p></div>
<div class="se-gl-card" data-gl-wp="220" data-gl-ah="120"><strong>220 Wp / 120 Ah</strong><p data-gl-yield>330 Wh/den</p><p data-gl-balance>Chybí 90 Wh/den</p><p data-gl-runtime>1,71 dne bez dobíjení</p></div>
<div class="se-gl-card" data-gl-wp="450" data-gl-ah="150"><strong>450 Wp / 150 Ah</strong><p data-gl-yield>675 Wh/den</p><p data-gl-balance>Přebytek 255 Wh/den</p><p data-gl-runtime>2,14 dne bez dobíjení</p></div>
</div>
<p data-gl-advice style="font-weight:650">Pouze DC odběry: prověřte sadu bez měniče. Modelově 450 Wp a 150 Ah pokrývá obě energetické podmínky, nikoli elektrickou kompatibilitu.</p>
</div>
<noscript><p>Statický příklad: 15 W nepřetržitě, 60 Wh světel, bez AC, 2 hodiny slunce a dva dny rezervy.</p></noscript>
<p style="font-size:.92em">Výpočet: denní odběr = 24 × stálý DC příkon + ostatní DC + AC / 0,90 + klidový odběr; výroba k baterii = Wp × ekvivalentní hodiny × 0,75. Využitelná energie GEL = 12 V × Ah × 0,50. Zjednodušený model bez stárnutí, nabíjecích omezení, zimní rezervy a špičkových proudů. Koeficienty nejsou zárukou účinnosti konkrétního výrobku. Pro reálné podmínky použijte měření a dlouhodobá data, například <a href="https://joint-research-centre.ec.europa.eu/photovoltaic-geographical-information-system-pvgis_en">PVGIS</a>. Varianty odpovídají existujícímu srovnání; aktuální sestavu potvrďte u prodejce. U 230 V je nutné ověřit trvalý i rozběhový výkon a elektrickou ochranu. Žádná sada zde není schválena pro pohon vrat.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-garage-kit-title">Porovnat konkrétní tři sady →</a><a class="se-btn" href="/solarni-sestava-na-chatu/">Navrhnout vlastní sestavu →</a></p>
</section>
HTML;
 return str_replace($anchor,$block.$anchor,$content);
}
add_filter('the_content','solar_expert_garage_load_choice_v1',23);
add_action('wp_footer',function(){
 if(!is_singular('post'))return;$p=get_queried_object();
 if(!($p instanceof WP_Post)||$p->post_name!=='solarni-panel-do-garaze-bez-elektriny')return;
 echo <<<'HTML'
<script id="se-garage-load-js-v1">
(function(){
 const root=document.querySelector('[data-se-garage-load-v1]');if(!root)return;
 const fields=['constant','light','ac','idle','sun','days'].map(k=>root.querySelector('#se-gl-'+k));
 const controls=root.querySelector('[data-gl-controls]'),results=root.querySelector('[data-gl-results]'),error=root.querySelector('[data-gl-error]');
 if(fields.some(f=>!f)||!controls||!results||!error)return;
 const fmt=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:0});
 const dec=new Intl.NumberFormat('cs-CZ',{minimumFractionDigits:2,maximumFractionDigits:2});
 const out=(k,v)=>root.querySelector('[data-gl-out="'+k+'"]').textContent=v;
 function calc(){
 const valid=fields.map(f=>f.value!==''&&Number.isFinite(f.valueAsNumber)&&f.checkValidity());
 fields.forEach((f,i)=>f.setAttribute('aria-invalid',String(!valid[i])));
 const ok=valid.every(Boolean);error.hidden=ok;results.hidden=!ok;if(!ok)return;
 const [constant,light,ac,idle,sun,days]=fields.map(f=>f.valueAsNumber),load=constant*24+light+ac/.9+idle;
 out('load',fmt.format(load)+' Wh');out('wp',load===0?'0 Wp':sun===0?'Bez výroby':fmt.format(Math.ceil(load/(sun*.75)))+' Wp');out('ah',fmt.format(Math.ceil(load*days/6))+' Ah');
 let matches=[];
 root.querySelectorAll('[data-gl-wp]').forEach(card=>{
 const wp=Number(card.dataset.glWp),ah=Number(card.dataset.glAh),gen=wp*sun*.75,bal=gen-load,runtime=load?ah*6/load:Infinity;
 card.querySelector('[data-gl-yield]').textContent=fmt.format(gen)+' Wh/den';
 card.querySelector('[data-gl-balance]').textContent=Math.abs(bal)<.5?'Přibližně vyrovnáno':(bal<0?'Chybí ':'Přebytek ')+fmt.format(Math.abs(bal))+' Wh/den';
 card.querySelector('[data-gl-runtime]').textContent=load?dec.format(runtime)+' dne bez dobíjení':'Bez zadaného odběru';
 if(bal>=0&&runtime>=days)matches.push(wp+' Wp / '+ah+' Ah');
 });
 const route=ac>0||idle>0?'Zvažte variantu s měničem, jeho výkon a rozběh ověřte samostatně.':'Pouze DC odběry: prověřte sadu bez měniče.';
 root.querySelector('[data-gl-advice]').textContent=load===0?'Zadejte odběr pro smysluplné porovnání.':route+' '+(matches.length?'Obě energetické podmínky v modelu splňují: '+matches.join(', ')+'. Nejde o potvrzení kompatibility.':'Žádná z uvedených kombinací nesplňuje obě energetické podmínky. Zvažte větší sestavu, nižší odběr nebo další zdroj.');
 }
 const presets={light:[0,60,0,0,2,2],camera:[15,60,0,0,2,2],ac:[15,60,180,48,2,2]};
 fields.forEach(f=>f.addEventListener('input',calc));
 function fill(values){values.forEach((v,i)=>fields[i].value=v);calc();}
 root.querySelectorAll('[data-gl-preset]').forEach(b=>b.addEventListener('click',()=>fill(presets[b.dataset.glPreset])));
 root.querySelector('[data-gl-reset]').addEventListener('click',()=>fill(presets.camera));
 controls.hidden=false;calc();
})();
</script>
HTML;
},30);
