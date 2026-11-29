/** Viessmann model comparison and price benchmarks on existing canonical review. */
function solar_expert_viessmann_model_economics_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||$post->post_name!=='recenze-tepelneho-cerpadla-viessman-klady-zapory-a-naklady'||strpos($content,'data-se-viessmann-economics-v1')!==false)return $content;
    $anchor='<h2>Proč je zajímavý pro radiátory</h2>';
    $offer='<h2>Nezávazná alternativa pro srovnání</h2>';
    if(substr_count($content,$anchor)!==1||substr_count($content,$offer)!==1)return $content;
    $block=<<<'HTML'
<section data-se-viessmann-economics-v1="1" aria-labelledby="se-viessmann-economics-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-viessmann-economics-v1] *{box-sizing:border-box}[data-se-viessmann-economics-v1] .se-vm-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-viessmann-economics-v1] .se-vm-card{display:flex;flex-direction:column;min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;gap:8px;overflow-wrap:anywhere}[data-se-viessmann-economics-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-viessmann-economics-v1] :is(a,[tabindex]):focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktický výběr · dva konkrétní modely</p>
<h2 id="se-viessmann-economics-title" style="margin:8px 0;color:#142e2b">Viessmann Vitocal 250-A: A10 nebo A13?</h2>
<p><strong>Nevybírejte podle čísla 10 nebo 13 v názvu.</strong> Porovnejte výkon při stejné venkovní teplotě, teplotě topné vody a minimální modulaci. Následující hodnoty platí pro 400V provedení AWO-E-AC/AWO-E-AC-AF 251.A10 a 251.A13 podle technického listu výrobce č. 6179584, strany 10 a 12. Novější konfigurace Modular mohou mít odlišné označení a parametry: pro objednávanou revizi požadujte její vlastní list.</p>
<div class="se-vm-grid">
<div class="se-vm-card"><h3 style="margin:0;color:#142e2b">251.A10 · 400 V</h3><span style="font-size:1.4rem;font-weight:700;color:#205d53">9,7 kW při −7 °C</span><p style="margin:0">COP 3,16 při A−7/W35. Při A2/W35 rozsah 2,2–11,0 kW. SCOP W35 / W55: 4,99 / 3,91.</p><p style="margin:0">Nižší minimální výkon v uvedeném bodě A2/W35; prověřte zejména u domu s nízkou potřebou tepla.</p></div>
<div class="se-vm-card"><h3 style="margin:0;color:#142e2b">251.A13 · 400 V</h3><span style="font-size:1.4rem;font-weight:700;color:#205d53">11,1 kW při −7 °C</span><p style="margin:0">COP 2,97 při A−7/W35. Při A2/W35 rozsah 2,6–12,3 kW. SCOP W35 / W55: 4,60 / 3,75.</p><p style="margin:0">Vyšší výkon v uvedeném zimním bodě, nikoli automaticky lepší volba pro každý dům.</p></div>
</div>
<div role="region" aria-label="Výkon a COP dvou jednotek Viessmann" tabindex="0" style="overflow-x:auto;max-width:100%;background:#fff;border:1px solid #c9ddd9;border-radius:10px;margin:12px 0"><table style="min-width:460px;width:100%;margin:0"><thead><tr><th scope="col">Provozní bod</th><th scope="col">A10: kW / COP</th><th scope="col">A13: kW / COP</th></tr></thead><tbody><tr><th scope="row">A7/W35</th><td>7,3 / 5,31</td><td>8,1 / 5,21</td></tr><tr><th scope="row">A2/W35</th><td>5,8 / 4,46</td><td>6,7 / 3,98</td></tr><tr><th scope="row">A−7/W35</th><td>9,7 / 3,16</td><td>11,1 / 2,97</td></tr></tbody></table></div>
<p style="font-size:.92em">A znamená teplotu venkovního vzduchu, W teplotu výstupní topné vody. Jmenovité výkony v normových bodech nejsou maximálními výkony ani přímým doporučením pro tepelnou ztrátu domu. Zdroj: <a href="https://svt.sfzp.cz/stahnout-soubor/MA6JMRz6sIk1UGgwvFEFpzkXJkZBSRpoiGVOL2be">Viessmann, technický list v databázi SFŽP</a>.</p>
<h3 style="color:#142e2b">Kolik stojí vyšší teplota vody?</h3>
<p>Pro ilustraci použijme 12 000 kWh tepla na vytápění ročně a cenu 5 Kč/kWh elektřiny. Vypočtená spotřeba = teplo / uvedený laboratorní SCOP. SCOP je normový sezonní údaj pro průměrné klima, nikoliv naměřený SPF domu. Model nezahrnuje TUV, ostatní spotřebu, rozdílné tarify ani skutečné ztráty instalace.</p>
<div class="se-vm-grid">
<div class="se-vm-card"><strong>A10 při W35</strong><span style="font-size:1.3rem;font-weight:700;color:#205d53">12 024 Kč/rok</span><p style="margin:0">Asi 2 405 kWh elektřiny.</p></div>
<div class="se-vm-card"><strong>A10 při W55</strong><span style="font-size:1.3rem;font-weight:700;color:#205d53">15 345 Kč/rok</span><p style="margin:0">Asi 3 069 kWh elektřiny.</p></div>
<div class="se-vm-card"><strong>A13 při W35</strong><span style="font-size:1.3rem;font-weight:700;color:#205d53">13 043 Kč/rok</span><p style="margin:0">Asi 2 609 kWh elektřiny.</p></div>
<div class="se-vm-card"><strong>A13 při W55</strong><span style="font-size:1.3rem;font-weight:700;color:#205d53">16 000 Kč/rok</span><p style="margin:0">3 200 kWh elektřiny.</p></div>
</div>
<p>Rozdíl mezi aplikacemi W35 a W55 v tomto modelu u A10 činí přibližně 3 321 Kč/rok. Pokud by například úprava radiátorů stála 25 000 Kč a skutečně přinesla takovou úsporu, jednoduchá návratnost by byla 7,5 roku. Nejde o garantovaný efekt úpravy: dodavatel musí ověřit potřebný výkon radiátorů, hydrauliku a ekvitermní křivku.</p>
<h3 style="color:#142e2b">Cenové příklady českého prodejce</h3>
<p>Ve veřejných nabídkách společnosti PANTUMA (tepelne-cerpadla.cz) jsme 29. 11. 2026 dohledali tyto konfigurace s 21% DPH. Ceny se vztahují k přesným objednacím číslům prodejce, nikoli automaticky k revizi z výše uvedeného technického listu. Nejde o kompletní instalace.</p>
<div class="se-vm-grid">
<div class="se-vm-card"><strong>250-A Modular A10 · V101</strong><span style="font-size:1.3rem;font-weight:700;color:#205d53">339 993 Kč</span><p style="margin:0">400 V, venkovní a vnitřní jednotka, bez zásobníku TV. Z032481.</p><a href="https://www.tepelne-cerpadla.cz/hydraulicke-a-ridici-moduly/4348-viessmann-vitocal-250-a-modular-a10-400-v-v101-tepelne-cerpadlo-vzduch-voda-venkovni-jednotka-vnitrni-jednotka.html">Zdroj ceny A10</a></div>
<div class="se-vm-card"><strong>250-A Modular A13 · V101</strong><span style="font-size:1.3rem;font-weight:700;color:#205d53">348 768 Kč</span><p style="margin:0">400 V, venkovní a vnitřní jednotka, bez zásobníku TV. Z032482; termín dodání na dotaz.</p><a href="https://www.tepelne-cerpadla.cz/hydraulicke-a-ridici-moduly/4349-viessmann-vitocal-250-a-modular-a13-400-v-v101-tepelne-cerpadlo-vzduch-voda-venkovni-jednotka-vnitrni-jednotka.html">Zdroj ceny A13</a></div>
<div class="se-vm-card"><strong>250-A A10 · V115 2C</strong><span style="font-size:1.3rem;font-weight:700;color:#205d53">450 604 Kč</span><p style="margin:0">400 V, dva okruhy, externí zásobník Vitocell 250 l. Z033865. Rozdílný rozsah dodávky.</p><a href="https://www.tepelne-cerpadla.cz/split-a-kompakt-se-zasobnikem-tuv/4452-viessmann-vitocal-250-a-a10-400-v-v115-2c-vitocell-100-v-250-l-balikova-sestava-tepelne-cerpadlo-se-zasobnikem-tv.html">Zdroj ceny sestavy 2C</a></div>
</div>
<p>Jde o datovaný cenový snímek, nikoliv garantovanou cenu či dostupnost. Montáž, uvedení do provozu, připojovací sady, úpravy radiátorů a případné další díly nechte nacenit samostatně. Odkazy na tento ceník nejsou partnerské. Alternativní partnerská poptávka E.ON níže není nabídkou konkrétní značky Viessmann.</p>
<h3 style="color:#142e2b">Co si nechat spočítat před podpisem nabídky</h3>
<ol><li>Tepelnou ztrátu v místní návrhové teplotě a skutečně potřebnou teplotu vody.</li><li>Výkonovou křivku přesného objednacího čísla při požadované teplotě vody, minimální modulaci a podíl elektrického dohřevu.</li><li>Potřebu teplé vody: samostatný zásobník nebo kompaktní 252-A s integrovanými 190 l podle údajů výrobce.</li><li>Hluk na chráněném místě, prostor a bezpečnostní odstupy R290 podle výrobce, ochranu proti zamrznutí a servis.</li><li>Kompletní cenu ve stejném rozsahu, předpokládanou roční spotřebu, délku záruky a servisní podmínky.</li></ol>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-viessmann-comparison-offer">Přejít ke srovnávací poptávce →</a><a class="se-btn" href="/tepelne-cerpadlo-nebo-elektrokotel/#se-hpb-title">Spočítat náklady a návratnost →</a><a href="/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/">Porovnat další značky</a></p>
</section>
HTML;
    return str_replace(array($anchor,$offer),array($block.$anchor,'<h2 id="se-viessmann-comparison-offer">Nezávazná alternativa pro srovnání</h2>'),$content);
}
add_filter('the_content','solar_expert_viessmann_model_economics_v1',20);
