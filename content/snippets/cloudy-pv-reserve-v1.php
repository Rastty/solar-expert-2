/** Cloudy PV guide: irradiance and multi-day reserve estimates, no matcher changes. */
function solar_expert_cloudy_pv_reserve_v1($content) {
    if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content))return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||$post->post_name!=='vykon-solarnich-panelu-pod-mrakem'||strpos($content,'data-se-cloudy-reserve-v1')!==false)return $content;
    if(!preg_match('~<h2\b[^>]*>~i',$content,$match,PREG_OFFSET_CAPTURE))return $content;
    $pos=$match[0][1];
    $block=<<<'HTML'
<section data-se-cloudy-reserve-v1="1" aria-labelledby="se-cloudy-reserve-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-cloudy-reserve-v1] *{box-sizing:border-box}[data-se-cloudy-reserve-v1] .se-cr-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-cloudy-reserve-v1] .se-cr-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-cloudy-reserve-v1] .se-cr-track{height:15px;background:#dce7e3;border-radius:8px;overflow:hidden;margin:6px 0}[data-se-cloudy-reserve-v1] .se-cr-fill{height:100%;background:#318477}[data-se-cloudy-reserve-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-cloudy-reserve-v1] :is(a,[tabindex]):focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktický odhad · výroba a energetická rezerva</p>
<h2 id="se-cloudy-reserve-title" style="margin:8px 0;color:#142e2b">Kolik vyrobí fotovoltaika pod mrakem a jak dlouho vydrží baterie?</h2>
<p><strong>Ano, fotovoltaika vyrábí také z rozptýleného světla. Neexistuje ale jedno procento výkonu pro každou oblačnost.</strong> Rozhoduje skutečné ozáření v rovině panelů, teplota článků, stín a provozní podmínky měniče. Pro první orientaci porovnejme tři hypotetické hodnoty ozáření, nikoliv pevné třídy počasí.</p>
<div class="se-cr-grid">
<div class="se-cr-card"><h3 style="margin:0;color:#142e2b">100 W/m²</h3><div class="se-cr-track" aria-hidden="true"><div class="se-cr-fill" style="width:10%"></div></div><p style="font-size:1.35rem;font-weight:750;color:#205d53;margin:8px 0">45 W</p><p style="margin:0">Panel 450 Wp · pole 5 kWp přibližně 0,5 kW DC.</p></div>
<div class="se-cr-card"><h3 style="margin:0;color:#142e2b">250 W/m²</h3><div class="se-cr-track" aria-hidden="true"><div class="se-cr-fill" style="width:25%"></div></div><p style="font-size:1.35rem;font-weight:750;color:#205d53;margin:8px 0">112,5 W</p><p style="margin:0">Panel 450 Wp · pole 5 kWp přibližně 1,25 kW DC.</p></div>
<div class="se-cr-card"><h3 style="margin:0;color:#142e2b">500 W/m²</h3><div class="se-cr-track" aria-hidden="true"><div class="se-cr-fill" style="width:50%"></div></div><p style="font-size:1.35rem;font-weight:750;color:#205d53;margin:8px 0">225 W</p><p style="margin:0">Panel 450 Wp · pole 5 kWp přibližně 2,5 kW DC.</p></div>
</div>
<p style="font-size:.92em">Zjednodušený lineární odhad DC výkonu: Wp × ozáření / 1 000 W/m², při stejné teplotě článku 25 °C a zanedbání změn účinnosti. Skutečný modul při nízkém ozáření nemusí být přesně lineární, měnič může být mimo pracovní rozsah a AC výkon může být výrazně menší nebo nulový. Sníh na modulu může světlo téměř úplně zakrýt. Pro návrh neodvozujte ozáření pouze z procenta oblačnosti.</p>
<h3 style="color:#142e2b">Výkon v jednom okamžiku není výroba za celý den</h3>
<p>Pro modelový den použijeme ekvivalentní plné sluneční hodiny H = denní ozáření v rovině panelů / 1 kW/m² a souhrnný hypotetický faktor 0,80 pro AC výrobu. Nejde o typické hodnoty konkrétního měsíce ani předpověď. Při nulovém využitelném ozáření je výroba nulová.</p>
<div role="region" aria-label="Denní model výroby při malém ozáření" tabindex="0" style="overflow-x:auto;max-width:100%;background:#fff;border:1px solid #c9ddd9;border-radius:10px">
<table style="min-width:420px;width:100%;margin:0"><thead><tr><th scope="col">Denní ozáření</th><th scope="col">5 kWp</th><th scope="col">10 kWp</th></tr></thead><tbody>
<tr><th scope="row">0,4 kWh/m²</th><td>1,6 kWh</td><td>3,2 kWh</td></tr>
<tr><th scope="row">1 kWh/m²</th><td>4 kWh</td><td>8 kWh</td></tr>
<tr><th scope="row">2 kWh/m²</th><td>8 kWh</td><td>16 kWh</td></tr>
</tbody></table></div>
<p>U domácnosti se spotřebou 6 kWh denně znamená první scénář s 5 kWp energetický deficit nejméně 4,4 kWh za den, pokud se celá výroba využije bez dalších ztrát. V praxi záleží také na hodinovém souběhu spotřeby a výroby. Pro skutečnou lokalitu použijte <a href="https://joint-research-centre.ec.europa.eu/photovoltaic-geographical-information-system-pvgis/using-pvgis-5/pvgis-5-user-manual_en">PVGIS Evropské komise</a> a jeho hodinová data v delším období. Vysvětlení zimních vlivů a rozptýleného záření: <a href="https://www.cezakademie.cz/tipy-na-uspory/fotovoltaika-a-solarni-energie/jak-funguje-fotovoltaika-v-zime-a-proc-mraz-solarnim-panelum-nevadi">ČEZ Akademie</a>.</p>
<h3 style="color:#142e2b">Tři dny špatného počasí: baterie nebo záložní zdroj?</h3>
<p>Uvažujme spotřebu nezbytných spotřebičů 6 kWh/den, začátek s plně dostupnou rezervou, 80 % využitelné nominální kapacity a 90 % účinnost vybíjecí cesty k AC spotřebičům. Baterie musí mít také potřebný trvalý a rozběhový výkon.</p>
<div class="se-cr-grid">
<div class="se-cr-card"><strong>5 kWp · 1,6 kWh/den z FVE</strong><p style="font-size:1.4rem;font-weight:750;color:#205d53;margin:8px 0">18,3 kWh</p><p style="margin:0">Minimální modelová nominální kapacita pro tři dny: (6 − 1,6) × 3 / (0,8 × 0,9), pokud se veškerá výroba přímo využije. Při ukládání části výroby přibudou nabíjecí ztráty.</p></div>
<div class="se-cr-card"><strong>Bez využitelné výroby</strong><p style="font-size:1.4rem;font-weight:750;color:#205d53;margin:8px 0">25 kWh</p><p style="margin:0">6 × 3 / (0,8 × 0,9). Při výpadku sítě musí měnič podporovat ostrovní zálohování; samotná přítomnost baterie ani panelů to nezaručuje.</p></div>
<div class="se-cr-card"><strong>Omezení odběru na 2 kWh/den</strong><p style="font-size:1.4rem;font-weight:750;color:#205d53;margin:8px 0">8,3 kWh</p><p style="margin:0">Pro tři dny bez výroby. Vyberte pouze nezbytné okruhy a ověřte rozběhy, příkon měniče i jeho klidovou spotřebu.</p></div>
</div>
<p>Kapacita je orientační dolní mez bez dalších rezerv na stárnutí, nízkou teplotu či klidový odběr měniče. Při dlouhém zatažení baterie energii nevytváří; rozhoduje i možnost následného dobití a vhodný záložní zdroj. Požadujte simulaci po hodinách, včetně stavu nabití a omezení výkonu. U síťové FVE bez zálohování se deficit obvykle pokryje ze sítě, nikoli větší baterií za každou cenu.</p>
<h3 style="color:#142e2b">Který další krok odpovídá vašemu systému?</h3>
<div class="se-cr-grid">
<div class="se-cr-card"><strong>Rodinný dům se sítí</strong><p>Porovnejte náklady a přínos větší baterie podle skutečného profilu, ne podle jednoho zataženého dne.</p><a class="se-btn se-btn-primary" href="/jak-velkou-baterii-k-fotovoltaice/#se-hbc-title">Spočítat kapacitu baterie →</a><p><a href="/kdy-ma-smysl-fotovoltaika/#se-bic-title">Návratnost baterie</a> · <a href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Kontrola nabídky FVE</a></p></div>
<div class="se-cr-card"><strong>Chata nebo samostatná záloha</strong><p>Zadejte vlastní spotřebiče, dobu autonomie a sezónu. Ověřte kompatibilní baterii, měnič a regulátor.</p><a class="se-btn se-btn-primary" href="/solarni-sestava-na-chatu/">Navrhnout sestavu podle spotřeby →</a><p><a href="/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-offgrid-buyer-hub-title">Porovnat řešení a sady</a></p></div>
</div>
<p style="margin-bottom:0"><strong>Před nákupem panelů:</strong> porovnejte skutečné technické listy, výkon při nízkém ozáření, parametry MPPT, teplotní korekce napětí a zastínění. Samotné označení TOPCon nebo vyšší Wp negarantuje určitý výkon pod mrakem. Viz <a href="/monokrystalicke-vs-polykrystalicke-solarni-panely/#se-mono-panel-temperature-title">srovnání konkrétních panelů</a>.</p>
</section>
HTML;
    return substr($content,0,$pos).$block.substr($content,$pos);
}
add_filter('the_content','solar_expert_cloudy_pv_reserve_v1',20);
