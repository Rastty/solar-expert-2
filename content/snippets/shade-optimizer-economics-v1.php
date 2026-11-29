/** Correct legacy shade statements and add a practical investment decision. */
function solar_expert_shade_optimizer_economics_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='castecne-zastineni-a-solarni-panely' || strpos($content,'data-se-shade-optimizer-economics-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Proč má zastínění tak dramatický dopad na výrobu energie\?\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $corrections=array(
      'Pokud například stín ze stromu nebo komína dopadá byť jen na jeden z panelů v řetězci, výkon celého řetězce se sníží prakticky na nulu po dobu, kdy tam stín sedí.'=>'Stín na jednom panelu může omezit výkon sériového stringu, ale neznamená automaticky nulový výkon. Záleží na rozsahu stínu, bypass diodách, napěťovém okně a algoritmu MPPT.',
      'Tato zařízení obcházejí problém částečného zastínění tím, že v první řadě eliminují potřebu nebo význam řetězců.'=>'Mikrostřídače převádějí DC na AC u jednotlivých modulů, zatímco běžné DC optimizéry nadále pracují ve stringu s kompatibilním střídačem.',
      'Mikroinvertory i optimalizátory výkonu v podstatě umožňují, aby každý solární panel v systému pracoval nezávisle, takže celková výroba energie v systému není neúměrně ovlivněna pouze jedním nebo dvěma zastíněnými panely.'=>'Obě technologie mohou snížit ztráty z rozdílných pracovních bodů panelů. Nevrátí však energii, která kvůli stínu na články vůbec nedopadla, ani nezaručují nezávislost všech modulů za všech podmínek.'
    );
    foreach($corrections as $old=>$new) { if(substr_count($content,$old)!==1) return $content; }
    $content=str_replace(array_keys($corrections),array_values($corrections),$content);
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $block=<<<'HTML'
<section data-se-shade-optimizer-economics-v1="1" aria-labelledby="se-shade-optimizer-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-shade-optimizer-economics-v1] *{box-sizing:border-box}[data-se-shade-optimizer-economics-v1] .se-so-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-shade-optimizer-economics-v1] .se-so-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-shade-optimizer-economics-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-shade-optimizer-economics-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktický výběr · zastíněná střecha</p>
<h2 id="se-shade-optimizer-title" style="margin:8px 0;color:#142e2b">Optimizéry solárních panelů: kdy se vyplatí a kdy ne?</h2>
<p><strong>Nejdříve řešte příčinu stínu, potom elektroniku.</strong> Pokud lze panel přesunout, vynechat nejhorší místo nebo využít samostatný MPPT pro odlišnou rovinu, porovnejte tyto možnosti s optimizéry a mikrostřídači. Žádné zařízení nedokáže nahradit chybějící sluneční záření.</p>
<div class="se-so-grid">
<div class="se-so-card"><strong>1. Běžný stringový střídač</strong><p>Vhodný výchozí návrh při malém stínění a vhodně rozdělených rovinách. Ověřte funkci vyhledávání globálního maxima, pracovní napětí při aktivních bypass diodách a skutečné ztráty.</p></div>
<div class="se-so-card"><strong>2. DC optimizéry</strong><p>Mohou snížit ztráty z nesouladu modulů při lokálním stínu. Zůstávají součástí konkrétní DC architektury. Ověřte podporu střídače, minimální délku stringu, napětí a proud.</p></div>
<div class="se-so-card"><strong>3. Mikrostřídače</strong><p>AC převod u modulů, vhodný k posouzení u členité střechy. Porovnejte omezení AC výkonu, počet vstupů a MPPT, síťové požadavky, servisní přístup a celkovou cenu.</p></div>
</div>
<h3 style="color:#142e2b">Kolik energie musí optimizéry získat zpět?</h3>
<p>Model: elektrárna by bez stínu vyráběla 6 000 kWh ročně. Příplatek za elektroniku včetně montáže předpokládejme 12 000 Kč, průměrnou hodnotu každé dodatečné kWh 4 Kč. Nejde o ceník ani předpověď výnosu konkrétní technologie.</p>
<div class="se-so-grid">
<div class="se-so-card"><strong>+60 kWh/rok (1 %)</strong><p style="font-size:1.3rem;font-weight:700;color:#205d53">50 let</p><p>240 Kč/rok navíc.</p></div>
<div class="se-so-card"><strong>+180 kWh/rok (3 %)</strong><p style="font-size:1.3rem;font-weight:700;color:#205d53">16,7 roku</p><p>720 Kč/rok navíc.</p></div>
<div class="se-so-card"><strong>+360 kWh/rok (6 %)</strong><p style="font-size:1.3rem;font-weight:700;color:#205d53">8,3 roku</p><p>1 440 Kč/rok navíc.</p></div>
</div>
<p>Pro jednoduchou desetiletou návratnost je potřeba získat alespoň <strong>300 kWh/rok</strong> navíc: 12 000 / (10 × 4). Porovnávejte dodatečnou AC výrobu proti stejně navržené variantě bez optimizérů, ne proti teoretickému výkonu bez stínu. Pokud stín způsobuje celkovou ztrátu jen 150 kWh/rok, samotná optimalizace stínění nemůže dodat 300 kWh. Při výpočtu započítejte skutečný podíl vlastní spotřeby dodatečné výroby, výkup přetoků, případnou výměnu elektroniky, servis a ztráty; prostá návratnost tyto budoucí náklady nezahrnuje.</p>
<h3 style="color:#142e2b">Příklad: Tigo TS4-A-O pouze na zastíněných panelech?</h3>
<p>Ne vždy. Podle aktuálních <a href="https://support.tigoenergy.com/hc/en-us/articles/209345667-TS4-O-Design-and-Placement-for-Different-Orientations-and-Tilts">návrhových pravidel Tigo</a> je částečné osazení možné jen při shodné orientaci a sklonu všech modulů v sérii, s vlastním nezávislým MPPT a při splnění dalších podmínek výrobce. U paralelních stringů na společném MPPT výrobce při použití optimalizace požaduje osazení všech příslušných modulů. Pro systémové bezpečnostní odpojení a monitoring platí další podmínky, viz <a href="https://support.tigoenergy.com/hc/en-us/articles/4618530325139-TS4-Systems-Partial-Deployment">Partial Deployment</a>. Zkontrolujte přesnou revizi TS4, kompatibilitu měniče a požadované příslušenství CCA/TAP podle <a href="https://www.tigoenergy.com/product/ts4-a-o">dokumentace výrobce</a>. Různé revize nemají totožné limity. Nejde o montážní návod.</p>
<h3 style="color:#142e2b">Co si vyžádat v nabídce montážní firmy</h3>
<ol><li>Mapu stínu během roku a simulaci hodinové výroby bez optimalizace a s ní při stejných meteorologických vstupech.</li><li>Přesné modely panelů, střídače a případné modulové elektroniky, rozdělení stringů a kontrolu elektrických mezí včetně mrazu.</li><li>Rozpad příplatku za komponenty, práci, monitoring a případný servis; odhad přírůstku kWh i realistickou ekonomiku.</li></ol>
<p>U fungující elektrárny porovnejte historii výroby a monitoring s počasím a známými stíny. Závadu, horká místa nebo podezření na vadný konektor musí prověřit odborník; neodpojujte DC konektory za provozu ani nepracujte na střeše bez odborného zajištění.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Porovnat nabídku FVE včetně optimizérů →</a><a class="se-btn" href="/polohovani-solarnich-panelu/#se-roof-orientation-title">Porovnat orientaci střechy →</a><a href="/jak-zapojit-solarni-panely/">Rozdělení stringů a MPPT</a></p>
</section>
HTML;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_shade_optimizer_economics_v1',20);
