/** Existing orientation guide: decision economics, no canonical or lead mutation. */
function solar_expert_roof_orientation_economics_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='polohovani-solarnich-panelu' || strpos($content,'data-se-roof-orientation-economics-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Co znamená poloha panelu\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $block=<<<'HTML'
<section data-se-roof-orientation-economics-v1="1" aria-labelledby="se-roof-orientation-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-roof-orientation-economics-v1] *{box-sizing:border-box}[data-se-roof-orientation-economics-v1] .se-ro-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-roof-orientation-economics-v1] .se-ro-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-roof-orientation-economics-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-roof-orientation-economics-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktické rozhodnutí · domácí FVE</p>
<h2 id="se-roof-orientation-title" style="color:#142e2b;margin:8px 0">Jih, nebo východ–západ? Porovnejte roční hodnotu elektřiny</h2>
<p><strong>Nižší roční výroba nemusí znamenat horší ekonomiku.</strong> Pokud domácnost spotřebuje více vlastní elektřiny ve chvíli, kdy se vyrábí, může být výhodnější i střecha s nižším ročním výnosem. Rozhoduje skutečný profil spotřeby, nikoliv jen počet kWh v nabídce.</p>
<div class="se-ro-grid">
<div class="se-ro-card"><strong>Jih · 6 kWp</strong><p style="font-size:1.6rem;font-weight:750;color:#205d53;margin:8px 0">19 800 Kč/rok</p><p>Model: 6 000 kWh výroby, 40 % využito doma. 2 400 kWh vlastní spotřeby a 3 600 kWh přetoků.</p></div>
<div class="se-ro-card"><strong>Východ–západ · 6 kWp</strong><p style="font-size:1.6rem;font-weight:750;color:#205d53;margin:8px 0">21 420 Kč/rok</p><p>Model: 5 100 kWh výroby, 60 % využito doma. 3 060 kWh vlastní spotřeby a 2 040 kWh přetoků.</p></div>
</div>
<p style="font-size:.92em">Ilustrační scénář, nikoliv výpočet PVGIS ani naměřená data. Obě varianty mají stejný instalovaný DC výkon. Předpokládaná výroba, podíly vlastní spotřeby, hodnota ušetřeného odběru 6 Kč/kWh a čistá hodnota přetoku 1,50 Kč/kWh jsou vstupy příkladu, ne aktuální ceník. Model nepočítá bateriové ztráty samostatně, servis, fixní platby, financování ani dotace.</p>
<h3 style="color:#142e2b">Kdy východ–západ vyrovná jižní variantu?</h3>
<p>Roční hodnota = výroba × (podíl vlastní spotřeby × ušetřená cena odběru + zbývající podíl × čistá cena přetoku). Při výše uvedených vstupech potřebuje východ–západ využít doma přibližně <strong>53 %</strong> vyrobené elektřiny, aby dosáhl hodnoty jižního systému. Při 60 % vede o 1 620 Kč za rok. Pokud by jeho instalace stála navíc 18 000 Kč, jednoduchá návratnost tohoto rozdílu by činila přibližně 11,1 roku, při neměnných podmínkách a před dalšími náklady.</p>
<div class="se-ro-grid"><div class="se-ro-card"><strong>40 % využito doma</strong><p>16 830 Kč/rok · jih vede o 2 970 Kč.</p></div><div class="se-ro-card"><strong>53 % využito doma</strong><p>19 814 Kč/rok · přibližně stejná hodnota.</p></div><div class="se-ro-card"><strong>70 % využito doma</strong><p>23 715 Kč/rok · východ–západ vede o 3 915 Kč.</p></div></div>
<p>Pokud je odměna za přetok stejná jako ušetřená jednotková cena, při stejné ceně instalace rozhoduje více roční výroba. Pokud jsou přetoky bez odměny nebo omezené, může být vlastní využití ještě důležitější. U dynamického tarifu je vhodné použít hodnoty pro jednotlivé časové intervaly, ne pouze roční průměr.</p>
<h3 style="color:#142e2b">Tři podklady, které si vyžádejte od montážní firmy</h3>
<ol><li><strong>Dvě srovnatelné simulace:</strong> stejná lokalita, technologie, výkon, systémové ztráty a zdroj meteorologických dat. U východu a západu simulujte každou rovinu se skutečným výkonem a sečtěte časově sladěnou výrobu.</li><li><strong>Časový profil vlastní spotřeby:</strong> porovnejte výrobu a odběr ve stejných intervalech. Bez baterie lze v intervalu přímo využít nejvýše menší z hodnot výroby a spotřeby. S baterií zohledněte kapacitu, výkon, účinnost a stav nabití.</li><li><strong>Stejný rozsah ceny:</strong> panely, konstrukce, střídač, ochrany, kabeláž, montáž a připojení. U více rovin ověřte samostatné vhodné MPPT vstupy, rozsahy napětí, proudy, stínění a nosnost.</li></ol>
<p>Pro skutečné výroby použijte <a href="https://joint-research-centre.ec.europa.eu/photovoltaic-geographical-information-system-pvgis/using-pvgis-5/pvgis-5-tools/grid-connected-pv_en">PVGIS – výpočet síťové FVE (JRC Evropské komise)</a>. Azimut zadávejte podle konvence PVGIS: jih 0°, východ −90°, západ +90°. Roční výrobu nezaměňujte s úsporou za nakoupenou elektřinu. Ušetřená cena má zahrnovat jen skutečně ušetřené proměnné složky, nikoliv fixní platby.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Porovnat cenu a rozsah nabídky FVE →</a><a class="se-btn" href="/velikost-rozmery-a-hmotnost-solarnich-panelu/#se-panel-dimensions-title">Kolik panelů se vejde na střechu →</a><a href="/kolik-vyrobi-fotovoltaika-za-rok/">Roční výroba a PVGIS</a></p>
</section>
HTML;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_roof_orientation_economics_v1',20);
