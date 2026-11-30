/** Seasonal energy balance for the existing FVE + heat-pump buyer guide. */
function solar_expert_fve_heatpump_seasonal_balance_v1($content) {
    if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||$post->post_name!=='kolik-stoji-fotovoltaika-s-tepelnym-cerpadlem'||strpos($content,'data-se-fve-heatpump-balance-v1')!==false)return $content;
    if(!preg_match('~<h2\b[^>]*>~i',$content,$m,PREG_OFFSET_CAPTURE))return $content;
    $pos=$m[0][1];
    $block=<<<'SE_FVE_HP'
<section data-se-fve-heatpump-balance-v1="1" aria-labelledby="se-fve-heatpump-balance-title" style="box-sizing:border-box;min-width:0;margin:24px 0;color:#142e2b;line-height:1.6">
<style>[data-se-fve-heatpump-balance-v1] *{box-sizing:border-box}[data-se-fve-heatpump-balance-v1] .se-hpb-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:12px}[data-se-fve-heatpump-balance-v1] .se-hpb-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px}[data-se-fve-heatpump-balance-v1] .se-hpb-action{display:inline-flex;align-items:center;min-height:44px;background:#205d53;color:#fff;padding:10px 14px;border-radius:9px;text-decoration:none;font-weight:700;max-width:100%;overflow-wrap:anywhere}[data-se-fve-heatpump-balance-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<div style="padding:clamp(16px,4vw,25px);background:#eff8f5;border:1px solid #c9ddd9;border-radius:16px">
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Rozhodovací průvodce · fotovoltaika a vytápění</p>
<h2 id="se-fve-heatpump-balance-title" style="margin:8px 0;color:#142e2b">Kolik spotřeby tepelného čerpadla skutečně pokryje fotovoltaika?</h2>
<p><strong>Roční výroba FVE může převyšovat roční spotřebu čerpadla, a přesto většinu zimního vytápění zaplatíte ze sítě.</strong> Rozhoduje souběh po hodinách, ne rozdíl dvou ročních čísel. Domácí baterie může pomoci večer, ale běžně nepřenese letní energii do zimy.</p>
<div class="se-hpb-grid">
<div class="se-hpb-card"><strong>Už máte čerpadlo</strong><p>Získejte jeho skutečnou měsíční a hodinovou elektrickou spotřebu včetně dohřevu. Podle ní prověřte velikost FVE.</p></div>
<div class="se-hpb-card"><strong>Už máte FVE</strong><p>Zjistěte skutečné přebytky, zvláště na jaře a na podzim. Nepočítejte celou výrobu jako energii dostupnou čerpadlu.</p></div>
<div class="se-hpb-card"><strong>Kupujete obojí</strong><p>Nechte zvlášť nacenit vytápění a FVE. Porovnejte varianty bez baterie i s ní, při stejné tepelné potřebě domu.</p></div>
</div></div>
<h3>Model 8 kWp a tepelného čerpadla se spotřebou 4 000 kWh ročně</h3>
<p>Ilustrační, nikoli naměřená domácnost: roční AC výroba FVE 8 000 kWh, roční elektrická spotřeba TČ 4 000 kWh včetně přípravy vody. Rozdělení do tří čtyřměsíčních období slouží pouze k vysvětlení sezónnosti. Ostatní spotřebu domu zde zatím neuvažujeme.</p>
<div class="se-hpb-grid">
<div class="se-hpb-card"><strong>Listopad–únor</strong><p>Výroba FVE: 800 kWh<br>Spotřeba TČ: 3 000 kWh</p><p><strong>Nejméně 2 200 kWh ze sítě</strong><br>I při ideálním využití veškeré zimní výroby.</p></div>
<div class="se-hpb-card"><strong>Březen–duben, září–říjen</strong><p>Výroba FVE: 3 200 kWh<br>Spotřeba TČ: 850 kWh</p><p><strong>Nejvýše 850 kWh z FVE</strong><br>Skutečný souběh bude nižší nebo stejný.</p></div>
<div class="se-hpb-card"><strong>Květen–srpen</strong><p>Výroba FVE: 4 000 kWh<br>Spotřeba TČ: 150 kWh</p><p><strong>Nejvýše 150 kWh z FVE</strong><br>Zbytek potřebuje jiné využití nebo výkup.</p></div>
</div>
<p style="padding:14px;border:1px solid #c9ddd9;border-radius:10px;background:#eff8f5"><strong>45 % je zde pouze horní mez pokrytí:</strong> (800 + 850 + 150) / 4 000 = 1 800 kWh / 4 000 kWh. Při hodinovém výpočtu, omezené baterii a souběžné spotřebě domácnosti může být výsledek podstatně nižší. Uvažujeme bez sezonního úložiště či smluvního započtení přetoků; nejde o předpověď pro konkrétní střechu.</p>
<h3>Jak spočítat, kolik navíc ušetří řízení tepelného čerpadla</h3>
<p>Pokud skutečně přesunete 1 200 kWh jinak prodaných přebytků do provozu TČ, při hypotetickém ušetřeném odběru 5 Kč/kWh a čistém výkupu 1 Kč/kWh je rozdíl hodnoty 4 800 Kč za rok. To není celková úspora FVE ani celého vytápění: 6 000 Kč neodebrané elektřiny minus 1 200 Kč neuskutečněného výkupu. Při rozdílu cen jen 2 Kč/kWh činí přínos 2 400 Kč. Zahrňte pouze skutečně ušetřené proměnné složky faktury; nezapočítávejte stejnou kWh zároveň do úspor domu, baterie a TČ.</p>
<h3>Co požadovat v nabídce, než se rozhodnete</h3>
<ol><li>Měsíční výrobu pro vaši střechu a hodinový profil z <a href="https://joint-research-centre.ec.europa.eu/photovoltaic-geographical-information-system-pvgis/using-pvgis-5/pvgis-5-user-manual_en" rel="noopener">PVGIS Evropské komise</a>, nikoli pouze roční součet.</li><li>Tepelnou ztrátu domu, požadovanou teplotu topné vody, reálnou sezónní účinnost, přípravu TUV, dohřev a pomocné spotřeby.</li><li>Porovnání hodinového odběru, přetoků a vlastní spotřeby bez baterie i s baterií, včetně účinnosti a omezeného výkonu baterie.</li><li>Samostatnou cenu FVE, TČ a případného řízení; náklady na servis, obnovu komponent a případné financování.</li></ol>
<p><strong>Má smysl přetápět dům nebo bojler kvůli přebytkům?</strong> Pouze v mezích komfortu, hygieny, povolených nastavení výrobce a vhodného zásobníku. Zvýšení teploty topné vody může zhoršit účinnost čerpadla; samotný přebytek neospravedlňuje zbytečné ztráty. Úpravy regulace řešte s odborným dodavatelem.</p>
<p style="margin:0;padding:14px;background:#eff8f5;border:1px solid #c9ddd9;border-radius:10px"><a class="se-hpb-action" href="/quote-checker/">Zkontrolovat rozsah nabídky →</a><br><a href="/prumerna-spotreba-tepelneho-cerpadla/">Výpočet spotřeby TČ</a> · <a href="/kolik-vyrobi-fotovoltaika-za-rok/">Výpočet výroby FVE</a> · <a href="/jak-velkou-baterii-k-fotovoltaice/">Velikost baterie</a> · <a href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Porovnání domovních nabídek</a>.</p>
</section>
SE_FVE_HP;
    return substr($content,0,$pos).$block.substr($content,$pos);
}
add_filter('the_content','solar_expert_fve_heatpump_seasonal_balance_v1',21);
