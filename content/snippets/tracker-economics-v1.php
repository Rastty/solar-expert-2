/** Existing tracker guide: transparent incremental investment comparison. */
function solar_expert_tracker_economics_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='nataceni-solarnich-panelu-za-sluncem' || strpos($content,'data-se-tracker-economics-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Někdy je levnější přidat panely než tracker\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $block=<<<'HTML'
<section data-se-tracker-economics-v1="1" aria-labelledby="se-tracker-economics-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-tracker-economics-v1] *{box-sizing:border-box}[data-se-tracker-economics-v1] .se-te-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-tracker-economics-v1] .se-te-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-tracker-economics-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-tracker-economics-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktické rozhodnutí · návratnost trackeru</p>
<h2 id="se-tracker-economics-title" style="margin:8px 0;color:#142e2b">Kdy se vyplatí solární tracker místo pevné konstrukce?</h2>
<p><strong>Rozhoduje čistá hodnota elektřiny vyrobené navíc, nikoli procento vyššího poledního výkonu.</strong> U malé pozemní FVE si nejprve nechte porovnat pevné panely, stejně velké natáčecí pole a větší pevné pole. Pokud máte volnou plochu, další panely mohou dosáhnout podobného výsledku bez pohyblivých dílů.</p>
<h3 style="color:#142e2b">Model tří nabídek pro stejnou lokalitu</h3>
<p>Hypotetická základní pevná sestava 4 kWp vyrábí 4 000 kWh/rok. Pro tracker uvažujeme 25 % hrubé dodatečné AC výroby, 100 kWh/rok dodatečné vlastní spotřeby pohonu (pro jednoduchost pokryté výrobou) a 1 200 Kč/rok vyššího servisu. Dodatečnou energii oceňujeme průměrně 3 Kč/kWh. Vše jsou zvolené vstupy pro srovnání, ne naměřená výroba, ceny trhu ani cenová nabídka.</p>
<div class="se-te-grid">
<div class="se-te-card"><strong>Pevná konstrukce · 4 kWp</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53;margin:8px 0">4 000 kWh/rok</p><p>Referenční varianta, bez dodatečné investice. Minimální počet pohyblivých dílů.</p></div>
<div class="se-te-card"><strong>Tracker · 4 kWp</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53;margin:8px 0">4 900 kWh/rok</p><p>+900 kWh využitelné výroby po odečtu pohonu. Příplatek 45 000 Kč, čistý přírůstek 1 500 Kč/rok po servisu. Prostá návratnost 30 let.</p></div>
<div class="se-te-card"><strong>Více pevných panelů · 5 kWp</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53;margin:8px 0">5 000 kWh/rok</p><p>+1 000 kWh/rok při stejném měrném výnosu, příplatek 25 000 Kč a modelový přírůstek 3 000 Kč/rok bez dodatečného servisu. Prostá návratnost 8,3 roku.</p></div>
</div>
<h3 style="color:#142e2b">Jakou cenu trackeru obhájí dodatečná výroba?</h3>
<p>Pro desetiletou prostou návratnost v uvedeném modelu smí být příplatek maximálně 10 × (900 × hodnota kWh − 1 200 Kč). Pokud dodatečná výroba míří převážně do levných přetoků, investice se nemusí vrátit vůbec.</p>
<div class="se-te-grid">
<div class="se-te-card"><strong>1 Kč/kWh</strong><p><strong>−300 Kč/rok</strong><br>Dodatečný servis převyšuje hodnotu energie.</p></div>
<div class="se-te-card"><strong>3 Kč/kWh</strong><p><strong>15 000 Kč</strong><br>Maximální příplatek při desetiletém cíli.</p></div>
<div class="se-te-card"><strong>6 Kč/kWh</strong><p><strong>42 000 Kč</strong><br>Maximální příplatek při desetiletém cíli.</p></div>
</div>
<p>Jde o prostý model bez financování, degradace, výměny pohonu, výpadků, daní nebo zůstatkové hodnoty. Nezapočítáváme stejné náklady obou variant dvakrát. Hodnotu dodatečné kWh určete ze skutečných hodinových profilů: vlastní spotřeba, přetoky, omezení výkonu a ztráty baterie se liší.</p>
<h3 style="color:#142e2b">Co porovnat v konkrétní nabídce</h3>
<ol><li><strong>Stejné podmínky výpočtu:</strong> stejná lokalita, technologie modulů a model počasí. V <a href="https://samrepo.nlr.gov/help/pvwatts_system_design.html">PVWatts/SAM</a> lze rozlišit pevné, jednoosé a dvouosé pole a zohlednit vzájemné stínění řad. Vyžádejte si měsíční i hodinové výsledky, včetně bezpečnostních poloh a odstávek.</li><li><strong>Celková cena:</strong> porovnejte základy, konstrukci, pohon, řídicí jednotku, kabeláž, střídač a montáž. Samotná cena mechanismu nestačí.</li><li><strong>Provoz a servis:</strong> vlastní spotřeba pohonu, intervaly údržby, cena náhradních dílů, záruka a řešení výpadku napájení.</li><li><strong>Bezpečnost:</strong> dodavatel a projektant musí ověřit zatížení větrem a sněhem, základy, pohybový prostor, bezpečnostní polohu a elektrické limity. Model není montážní návod.</li></ol>
<p><strong>Kdy tracker zvažovat:</strong> pokud máte omezenou plochu a vysokou hodnotu výroby v ranních či odpoledních hodinách, nebo prokazatelně nízký příplatek a údržbu. Pro běžnou střechu je zpravidla praktičtější pevná konstrukce; konkrétní střechu musí posoudit odborník.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Porovnat nabídku FVE →</a><a class="se-btn" href="/fotovoltaika-na-pozemku/">Vybrat pozemní konstrukci →</a><a href="/kolik-vyrobi-fotovoltaika-za-rok/">Odhadnout roční výrobu</a></p>
</section>
HTML;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_tracker_economics_v1',20);
