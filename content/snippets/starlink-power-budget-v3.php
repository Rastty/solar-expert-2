/** Existing Starlink Mini buyer article: power source selection and autonomy budget. */
function solar_expert_starlink_power_budget_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content) || strlen($content)>600000) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='starlink-mini-na-chate-solarni-panel-baterie-mppt' || strpos($content,'data-se-starlink-power-budget-v1')!==false) return $content;
    // Preserve native table cells verbatim; contain only the three reviewed model tables.
    $labels=['Modelový průměr'=>'Modelová denní spotřeba',
             'Příkon při provozu 24/7'=>'Modelová kapacita baterie',
             'FV pole'=>'Modelová denní výroba'];
    $table_pattern='~<table(?:\s[^>]*)?>\s*<thead(?:\s[^>]*)?>\s*<tr(?:\s[^>]*)?>\s*<th(?:\s[^>]*)?>\s*(Modelový průměr|Příkon při provozu 24/7|FV pole)\s*</th>.*?</table>~su';
    $seen=[];
    $wrapped=preg_replace_callback($table_pattern,function($match) use (&$seen,$labels){
        $key=$match[1];
        $seen[]=$key;
        return '<div data-se-starlink-native-table="1" role="region" aria-label="'.$labels[$key].'" tabindex="0" style="display:block;width:100%;max-width:100%;min-width:0;box-sizing:border-box;overflow-x:auto;margin:0 0 1em">'.$match[0].'</div>';
    },$content);
    if(is_string($wrapped) && count($seen)===3 && count(array_unique($seen))===3) $content=$wrapped;
    $pattern='~<h2(?:\s[^>]*)?>\s*Co konkrétně koupit a co nejprve ověřit\?\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $block=<<<'SE_STARLINK_BUDGET'
<section data-se-starlink-power-budget-v1="1" aria-labelledby="se-starlink-budget-title" style="margin:22px 0;line-height:1.6;color:#142e2b">
<div style="padding:clamp(16px,4vw,25px);background:#eff8f5;border:1px solid #c9ddd9;border-radius:16px">
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktický nákupní výběr · Starlink Mini</p>
<h2 id="se-starlink-budget-title" style="margin:8px 0;color:#142e2b">Powerbanka, nabíjecí stanice, nebo pevná solární sestava?</h2>
<p><strong>Pro několik hodin internetu může stačit vhodná powerbanka, pro celý pracovní den je praktičtější stanice kolem 500 Wh. Pro dva dny provozu 24/7 plánujte v modelu 30 W přibližně 2,07 kWh nominální baterie včetně dříve uvedené rezervy.</strong> Výkon zdroje, jeho napětí a využitelná energie jsou tři různé podmínky.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:10px">
<div style="background:white;border:1px solid #c9ddd9;border-radius:12px;padding:14px"><strong>Krátká cesta</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53;margin:4px 0">99,9 Wh</p><p style="margin:0">Powerbanka 27 000 mAh při nominálních 3,7 V: model 2,7 h při 30 W. Musí mít samostatný USB-C PD výstup 20 V / 5 A.</p></div>
<div style="background:white;border:1px solid #c9ddd9;border-radius:12px;padding:14px"><strong>Pracovní den</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53;margin:4px 0">512 Wh</p><p style="margin:0">Např. EcoFlow RIVER 2 Max: model 13,7 h při 30 W, USB-C 100 W, solární vstup nejvýše 220 W. Nejde o potvrzenou kombinaci.</p><p style="margin-bottom:0"><a href="https://eu.ecoflow.com/products/river-2-max-portable-power-station" rel="noopener">Parametry výrobce →</a></p></div>
<div style="background:white;border:1px solid #c9ddd9;border-radius:12px;padding:14px"><strong>Delší pobyt</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53;margin:4px 0">1 056 Wh</p><p style="margin:0">Např. Anker SOLIX C1000 (A1761): model 28,2 h při 30 W, jeden USB-C 100 W, solární vstup nejvýše 600 W.</p><p style="margin-bottom:0"><a href="https://service.anker.com/article-description/Anker-SOLIX-C1000-C1000X-Portable-Power-Station-USER-GUIDE-A1761-en-GB" rel="noopener">Parametry výrobce →</a></p></div>
</div>
<p style="font-size:.9em;margin-bottom:0">Výdrž = nominální Wh × modelových 0,80 / průměrný odběr W; faktor 0,80 zde souhrnně reprezentuje dostupnost energie a ztráty výstupu, ne další rezervu nad předchozím modelem. Nejde o výsledky měření, záruku funkčnosti ani affiliate nabídky uvedených stanic. Skutečné Wh, dostupnost a kompatibilitu ověřte.</p>
</div>
<p data-se-starlink-station-comparison="1" style="padding:14px;background:#fff;border:1px solid #c9ddd9;border-radius:12px"><strong>Vybíráte stanici kolem 1 kWh?</strong> Novější EcoFlow DELTA 3 Plus a Anker SOLIX C1000 Gen 2 mají jiné vstupy a výstupy než výše uvedené starší modely. Porovnejte jejich využitelnou energii, nabíjení a omezení; napájení Starlinku ověřte pro konkrétní port a kabel. <a style="display:inline-flex;align-items:center;min-height:44px;font-weight:700;color:#205d53" href="/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/">Srovnat EcoFlow DELTA 3 Plus a Anker C1000 Gen 2 →</a></p>
<h3>Kolik hodin vydrží Starlink Mini na powerbance nebo stanici?</h3>
<div role="region" aria-label="Modelová výdrž zdrojů" tabindex="0" style="overflow-x:auto;border:1px solid #c9ddd9;border-radius:10px"><table style="width:100%;min-width:430px;margin:0"><thead><tr style="background:#205d53;color:#fff"><th scope="col">Nominální energie</th><th scope="col">20 W</th><th scope="col">30 W</th><th scope="col">40 W</th></tr></thead><tbody><tr><th scope="row">99,9 Wh</th><td>4,0 h</td><td>2,7 h</td><td>2,0 h</td></tr><tr><th scope="row">512 Wh</th><td>20,5 h</td><td>13,7 h</td><td>10,2 h</td></tr><tr><th scope="row">1 056 Wh</th><td>42,2 h</td><td>28,2 h</td><td>21,1 h</td></tr><tr><th scope="row">2 560 Wh</th><td>102,4 h</td><td>68,3 h</td><td>51,2 h</td></tr></tbody></table></div>
<p>U powerbanky se mAh na štítku zpravidla vztahují k vnitřním článkům, nikoli výstupním 20 V. Použijte údaje Wh na štítku a měřenou výstupní energii, pokud jsou dostupné. Při nepřetržitém provozu počítejte také s klidovým odběrem zdroje, dalšími spotřebiči a případným ohřevem; při vypínání nebo nečinnosti neměřte jen spotřebu antény.</p>
<h3>Proč samotný nápis USB-C 100 W nestačí?</h3>
<p>Starlink uvádí pro oficiální USB-C kabel požadavek <strong>100 W, 20 V / 5 A</strong>, nikoli součet výkonů několika portů. Vybírejte jeden konkrétní kompatibilní port a kabel. Podívejte se, zda současné použití jiných výstupů nesníží jeho výkon, zda se při dobíjení nepřeruší výstup a zda zdroj po vybití nebo výpadku znovu nastartuje. <a href="https://starlink.com/support/article/7c9fb509-e3c4-c6af-b2f5-ef95e645c046" rel="noopener">Oficiální příslušenství Starlink</a>. Vstup antény 12–48 V DC není schválením přímého připojení libovolné baterie: 48V LiFePO₄ může mít při nabíjení více než 48 V, 12V baterie může za zátěže klesnout pod 12 V. Použijte výrobcem povolené napájení a odborně vyřešené ochrany.</p>
<h3>Jak dlouho dobíjet po dvou tmavých dnech?</h3>
<p>Navazujeme na model 828 Wh/den včetně 15% návrhové rezervy a na dříve uvedený souhrnný faktor solární výroby 0,75. Dva dny bez výroby znamenají deficit 1 656 Wh. Pokud pak nastanou dny se třemi ekvivalentními hodinami slunce, 400Wp pole dodá v modelu 900 Wh/den, přebytek po odběru je jen 72 Wh/den. Obnova rezervy by trvala přibližně 23 dní. U 800 Wp vychází 1 800 Wh/den, přebytek 972 Wh/den a obnova přibližně 1,7 dne. Tyto výsledky předpokládají stejnou energetickou hranici, dostatečnou volnou kapacitu a žádné omezení nabíjecího výkonu či další ztráty nad zahrnuté faktory. Nejsou zárukou počasí.</p>
<p>U přenosné stanice nelze automaticky připojit libovolný velký panel: RIVER 2 Max má podle výrobce solární vstup 11–50 V, 13 A a 220 W max.; C1000 11–32 V / 10 A nebo 32–60 V / 12,5 A, nejvýše 600 W. Ověřte přesný manuál, studené Voc, proud a konektory; u stanice se vstupem 220 W nelze model 800 Wp jednoduše převzít. Obě stanice mají výrobní limit nabíjení od 0 °C. U nepřetržitého zimního provozu je třeba samostatná záloha nebo řízené omezení odběru.</p>
<p style="padding:14px;background:#eff8f5;border:1px solid #c9ddd9;border-radius:10px"><strong>Pokud už máte panely, nekupujte přenosnou stanici bez porovnání:</strong> <a href="/jakou-baterii-k-solarnimu-panelu-400w/#se-battery400-offer-title">baterie pro 400 Wp</a> · <a href="/jakou-baterii-a-mppt-k-solarnim-panelum-800w/#se-800wp-offer-title">baterie a MPPT pro 800 Wp</a> · <a href="/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-complete-kit-offers-title">kompletní sady pro chatu</a>. V navazujících průvodcích jsou i partnerské nabídky; jejich kompatibilitu s napájením Starlinku musí potvrdit odborník.</p>
</section>
SE_STARLINK_BUDGET;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_starlink_power_budget_v1',20);
