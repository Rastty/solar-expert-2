/** Existing roof guide: incremental panel economics with explicit illustrative assumptions. */
function solar_expert_roof_marginal_economics_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='fve-panely-na-strechu' || strpos($content,'data-se-roof-marginal-economics-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*5\. Počet panelů musí sedět i elektricky\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $block=<<<'HTML'
<section data-se-roof-marginal-economics-v1="1" aria-labelledby="se-roof-marginal-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-roof-marginal-economics-v1] *{box-sizing:border-box}[data-se-roof-marginal-economics-v1] .se-rm-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-roof-marginal-economics-v1] .se-rm-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-roof-marginal-economics-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-roof-marginal-economics-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktické rozhodnutí · velikost FVE</p>
<h2 id="se-roof-marginal-title" style="margin:8px 0;color:#142e2b">Vyplatí se přidat další čtyři solární panely na střechu?</h2>
<p><strong>Neporovnávejte pouze celkovou cenu za kWp.</strong> Vyžádejte si dvě nabídky stejného rozsahu: například 14 a 18 panelů. Rozhodující je přírůstek využitelné elektřiny a skutečný rozdíl celkové ceny, včetně případně většího střídače, konstrukce a úprav rozvaděče.</p>
<h3 style="color:#142e2b">Model: 14 vs. 18 panelů po 450 Wp</h3>
<div class="se-rm-grid">
<div class="se-rm-card"><strong>Menší sestava</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53;margin:8px 0">6,3 kWp</p><p>14 modulů, přibližně 27,8 m² samotných panelů při modelovém rozměru 1,76 × 1,13 m.</p></div>
<div class="se-rm-card"><strong>Větší sestava</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53;margin:8px 0">8,1 kWp</p><p>18 modulů, přibližně 35,8 m² samotných panelů. Navíc 1,8 kWp a asi 8,0 m² modulů.</p></div>
</div>
<p>Pro přírůstek 1,8 kWp předpokládejme ilustrativně 900 kWh/kWp za rok, tedy 1 620 kWh dodatečné výroby. Dodatečná investice 30 000 Kč, hodnota přímo využité elektřiny 6 Kč/kWh a přetoků 1 Kč/kWh jsou pouze modelové vstupy, nikoli nabídka či aktuální tarif.</p>
<div class="se-rm-grid">
<div class="se-rm-card"><strong>20 % dodatečné výroby doma</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53">3 240 Kč/rok</p><p>324 kWh vlastní spotřeba a 1 296 kWh přetoky. Prostá návratnost 9,3 roku.</p></div>
<div class="se-rm-card"><strong>50 % dodatečné výroby doma</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53">5 670 Kč/rok</p><p>810 kWh vlastní spotřeba a 810 kWh přetoky. Prostá návratnost 5,3 roku.</p></div>
<div class="se-rm-card"><strong>80 % dodatečné výroby doma</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53">8 100 Kč/rok</p><p>1 296 kWh vlastní spotřeba a 324 kWh přetoky. Prostá návratnost 3,7 roku.</p></div>
</div>
<p>Pro desetiletou prostou návratnost potřebujete 3 000 Kč ročně. Při uvedených vstupech vychází minimální podíl přímo využité dodatečné elektřiny na přibližně 17 %. Pokud přetoky nemají žádnou hodnotu, stejná hranice vzroste na přibližně 31 %. Výpočet nezahrnuje financování, degradaci, servis ani změny tarifů; nejde o zaručený výnos.</p>
<h3 style="color:#142e2b">Co si vyžádat od dodavatele před rozšířením</h3>
<ol><li><strong>Dvě varianty stejné nabídky:</strong> stejný rozsah prací, záruky, baterie a servis; všechny cenové rozdíly uvést samostatně.</li><li><strong>Výrobu navíc po měsících:</strong> vyžádejte si výpočet pro skutečné umístění přidaných panelů, ne průměr celé střechy. Srovnejte orientační model v <a href="https://photovoltaic-geographic-information-system.ec.europa.eu/en/about-pvgis-6">PVGIS Evropské komise</a> a zohledněte lokální stínění.</li><li><strong>Vlastní spotřebu navíc:</strong> odhadněte ji z hodinového profilu spotřeby a obou variant výroby. Podíl využité výroby celé elektrárny není totéž co podíl využitý ze čtyř přidaných panelů. U baterie započítejte ztráty a omezení její kapacity a výkonu.</li><li><strong>Technické limity:</strong> projektant musí zkontrolovat konstrukci, bezpečné odstupy, napětí a proudy stringu, MPPT, AC výkon střídače a sjednané omezení přetoků. Samotný počet modulů kompatibilitu nezaručuje.</li></ol>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Porovnat dvě nabídky FVE →</a><a class="se-btn" href="/kolik-vyrobi-fotovoltaika-za-rok/">Odhadnout roční výrobu →</a><a href="/velikost-rozmery-a-hmotnost-solarnich-panelu/#se-panel-dimensions-title">Porovnat rozměry konkrétních panelů</a></p>
</section>
HTML;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_roof_marginal_economics_v1',20);
