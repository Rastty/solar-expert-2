/** Existing hourly PV guide: practical energy allocation, without modifying native calculators. */
function solar_expert_hourly_pv_energy_flow_v1($content) {
    if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content))return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||$post->post_name!=='kolik-vyrobi-fotovoltaika-za-hodinu'||strpos($content,'data-se-hourly-flow-v1')!==false)return $content;
    $anchor='<h2>Proč 10 kWp FVE nevyrobí každou hodinu 10 kWh</h2>';
    if(substr_count($content,$anchor)!==1)return $content;
    $block=<<<'HTML'
<section data-se-hourly-flow-v1="1" aria-labelledby="se-hourly-flow-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-hourly-flow-v1] *{box-sizing:border-box}[data-se-hourly-flow-v1] .se-hf-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-hourly-flow-v1] .se-hf-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-hourly-flow-v1] .se-hf-track{display:flex;height:18px;border-radius:8px;overflow:hidden;background:#e1e9e7;margin:8px 0}[data-se-hourly-flow-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-hourly-flow-v1] :is(a,[tabindex]):focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktický příklad · hodinová energetická bilance</p>
<h2 id="se-hourly-flow-title" style="margin:8px 0;color:#142e2b">Kolik z hodinové výroby FVE skutečně využijete doma?</h2>
<p><strong>Například 5 kWp FVE při průměrném střídavém výkonu 3 kW dodá za jednu hodinu 3 kWh.</strong> To ale není totéž co 3 kWh úspory ze sítě. Rozhoduje současný odběr domu a případná baterie. Následující příklady používají modelovou energii na AC straně měniče, nikoli odhad počasí nebo garantovaný výkon.</p>
<div class="se-hf-grid">
<div class="se-hf-card"><h3 style="margin:0;color:#142e2b">Bez baterie</h3><p style="font-size:1.4rem;font-weight:750;color:#205d53;margin:8px 0">3 kWh vyrobeno</p><div class="se-hf-track" aria-hidden="true"><div style="width:33.333%;background:#205d53"></div><div style="width:66.667%;background:#9eacaa"></div></div><p style="margin:0">1 kWh přímo do domu, 2 kWh do sítě při povoleném přetoku. Při ceně nákupu 5 Kč/kWh a výkupu 1 Kč/kWh má výroba modelovou hodnotu 7 Kč.</p></div>
<div class="se-hf-card"><h3 style="margin:0;color:#142e2b">S baterií a volnou kapacitou</h3><p style="font-size:1.4rem;font-weight:750;color:#205d53;margin:8px 0">3 kWh vyrobeno</p><div class="se-hf-track" aria-hidden="true"><div style="width:33.333%;background:#205d53"></div><div style="width:50%;background:#b77826"></div><div style="width:16.667%;background:#9eacaa"></div></div><p style="margin:0">1 kWh přímo, 1,5 kWh AC do nabíjení, 0,5 kWh přetok. Při 90% celkové účinnosti cyklu se později vrátí 1,35 kWh do domu. Modelová hodnota 12,25 Kč, pokud se tato energie skutečně využije místo nákupu.</p></div>
<div class="se-hf-card"><h3 style="margin:0;color:#142e2b">Vyšší okamžitý odběr</h3><p style="font-size:1.4rem;font-weight:750;color:#205d53;margin:8px 0">3 kWh vyrobeno</p><div class="se-hf-track" aria-hidden="true"><div style="width:100%;background:#205d53"></div></div><p style="margin:0">Při stálém odběru 4 kW využijete všechny 3 kWh z FVE a zbývající 1 kWh odeberete ze sítě. Modelová hodnota výroby 15 Kč. Baterie v této hodině nemusí mít z čeho nabíjet.</p></div>
</div>
<p style="font-size:.92em">Tmavě zelená = přímá spotřeba, okrová = vstup do baterie, šedá = přetok. Předpokládáme konstantní výkon v rámci hodiny a souběžnou spotřebu. Při zákazu přetoků může být výroba omezena. Výkupní cena, distribuční platby a ztráty jsou individuální. Hodnota bateriové varianty není čistým ziskem po započtení investice, degradace či servisu.</p>
<h3 style="color:#142e2b">Stejná denní výroba, odlišná úspora</h3>
<p>Porovnejte dvě čistě ilustrační rozložení 12 kWh výroby v třech dvouhodinových blocích. Dům má ve všech blocích stejné spotřeby v obou variantách: 3, 1 a 4 kWh. Bez baterie počítáme v každém bloku minimum výroby a spotřeby za předpokladu jejich rovnoměrného průběhu uvnitř bloku.</p>
<div role="region" aria-label="Modelová výroba a přímá spotřeba" tabindex="0" style="overflow-x:auto;max-width:100%;background:#fff;border:1px solid #c9ddd9;border-radius:10px">
<table style="min-width:460px;width:100%;margin:0"><thead><tr><th scope="col">Čas</th><th scope="col">Spotřeba</th><th scope="col">Výroba A</th><th scope="col">Výroba B</th></tr></thead><tbody>
<tr><th scope="row">8–10 h</th><td>3 kWh</td><td>2 kWh</td><td>4 kWh</td></tr>
<tr><th scope="row">12–14 h</th><td>1 kWh</td><td>8 kWh</td><td>4 kWh</td></tr>
<tr><th scope="row">16–18 h</th><td>4 kWh</td><td>2 kWh</td><td>4 kWh</td></tr>
<tr><th scope="row">Celkem</th><td>8 kWh</td><td>12 kWh</td><td>12 kWh</td></tr>
<tr><th scope="row">Přímo využito</th><td>—</td><td>5 kWh</td><td>8 kWh</td></tr>
<tr><th scope="row">Přetok</th><td>—</td><td>7 kWh</td><td>4 kWh</td></tr>
<tr><th scope="row">Odběr ze sítě</th><td>—</td><td>3 kWh</td><td>0 kWh</td></tr>
<tr><th scope="row">Hodnota při 5/1 Kč</th><td>—</td><td>32 Kč</td><td>44 Kč</td></tr>
</tbody></table></div>
<p>Rozdíl 12 Kč platí pouze pro uvedené časové bloky. Nejde o celý den ani o naměřenou výrobu jižní či východozápadní střechy. V reálném projektu použijte 15minutový odběrový profil nebo jemnější dostupná data, výrobu ve shodném časovém pásmu a omezení měniče. Stejné roční kWh mohou mít odlišnou hodnotu; tento příklad nelze násobit 365 jako roční úsporu.</p>
<h3 style="color:#142e2b">Jak to využít při výběru baterie a měniče?</h3>
<p>Rozlišujte kWh kapacity a kW nabíjecího nebo vybíjecího výkonu. Ani velká baterie nemusí přijmout celý krátký přebytek, pokud je plná nebo je omezen nabíjecí výkon. Například při 3 kW přebytku a maximálním AC nabíjecím výkonu 1,5 kW lze za hodinu přijmout nejvýše 1,5 kWh před ztrátami, pokud je volná kapacita. Požadujte od dodavatele simulaci se skutečnou spotřebou, limity měniče, využitelnou kapacitou a povolenými přetoky.</p>
<p style="font-size:.92em">Podklady: <a href="https://joint-research-centre.ec.europa.eu/photovoltaic-geographical-information-system-pvgis/using-pvgis-5/pvgis-5-user-manual_en">JRC PVGIS – hodinová data a metodika</a> a <a href="https://www.cezakademie.cz/tipy-na-uspory/fotovoltaika-a-solarni-energie/fotovoltaika-na-strechu">ČEZ Akademie – orientace a průběh spotřeby</a>. Všechny číselné příklady výše jsou vlastní modely, nikoli export z PVGIS.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/jak-velkou-baterii-k-fotovoltaice/#se-hbc-title">Spočítat potřebnou kapacitu baterie →</a><a class="se-btn" href="/kdy-ma-smysl-fotovoltaika/#se-bic-title">Spočítat návratnost baterie →</a><a class="se-btn" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Porovnat nabídku domovní FVE →</a></p>
</section>
HTML;
    return str_replace($anchor,$block.$anchor,$content);
}
add_filter('the_content','solar_expert_hourly_pv_energy_flow_v1',20);
