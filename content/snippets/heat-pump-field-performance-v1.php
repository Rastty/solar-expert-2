/** Existing heat-pump principle guide: visual energy balance, field measurements and qualified buyer paths. */
function solar_expert_heat_pump_field_performance_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||$post->post_name!=='jak-funguje-tepelne-cerpadlo'||strpos($content,'data-se-hp-field-v1')!==false)return $content;
    $anchor='<h2>Princip ve 4 krocích</h2>';
    if(substr_count($content,$anchor)!==1)return $content;
    $block=<<<'HTML'
<section data-se-hp-field-v1="1" aria-labelledby="se-hp-field-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-hp-field-v1] *{box-sizing:border-box}[data-se-hp-field-v1] .se-hpf-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-hp-field-v1] .se-hpf-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-hp-field-v1] .se-hpf-track{display:flex;height:18px;border-radius:8px;overflow:hidden;background:#d9e7e4;margin:8px 0}[data-se-hp-field-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-hp-field-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Prakticky · od principu ke spotřebě</p>
<h2 id="se-hp-field-title" style="margin:8px 0;color:#142e2b">Jak z 1 kWh elektřiny získá tepelné čerpadlo více tepla?</h2>
<p>Čerpadlo využije elektřinu k pohonu chladivového cyklu, který přenese další teplo z okolí do domu. V modelovém pracovním bodě s COP 3 dodá za jednu hodinu při elektrickém příkonu 1 kW celkem 3 kWh tepla. Zjednodušená energetická bilance bez dalších ztrát je 1 + 2 = 3 kWh.</p>
<div class="se-hpf-card" aria-label="Modelová energetická bilance při COP 3">
<div class="se-hpf-grid">
<div><strong>1 kWh</strong><p style="margin:0">Elektřina pro pohon</p></div>
<div><strong>2 kWh</strong><p style="margin:0">Teplo odebrané okolí</p></div>
<div><strong>3 kWh</strong><p style="margin:0">Teplo dodané domu</p></div>
</div>
<div class="se-hpf-track" aria-hidden="true"><div style="width:33.333%;background:#c78d36"></div><div style="width:66.667%;background:#318477"></div></div>
<p style="margin:0;font-size:.9em">Žlutá = elektrická energie; zelená = energie z okolí. Celý pruh představuje dodané teplo. Výkon kW není totéž co energie kWh.</p>
</div>
<h3 style="color:#142e2b">Co ukazují měření ve skutečných domech?</h3>
<p>Fraunhofer ISE sledoval ve čtyřletém německém projektu WP-QS im Bestand 77 tepelných čerpadel ve stávajících budovách. V hlavním vyhodnocení roku 2024 dosáhlo 49 vzduchových jednotek ročního topného faktoru (SPF) 2,6–4,9 s průměrem 3,4; 13 jednotek se zemními vrty dosáhlo 3,6–5,4. Jde o výsledky konkrétního měřeného souboru, nikoli garantované české hodnoty nebo univerzální limity.</p>
<div class="se-hpf-grid">
<div class="se-hpf-card"><strong>Vzduch · dolní naměřená hodnota</strong><p style="margin:6px 0;color:#205d53;font-size:1.5rem;font-weight:700">SPF 2,6</p><p style="margin:0">12 MWh tepla ÷ 2,6 = přibližně 4 615 kWh elektřiny.</p><p style="margin:6px 0 0;font-weight:700">23 077 Kč/rok</p></div>
<div class="se-hpf-card"><strong>Vzduch · průměr souboru</strong><p style="margin:6px 0;color:#205d53;font-size:1.5rem;font-weight:700">SPF 3,4</p><p style="margin:0">12 MWh tepla ÷ 3,4 = přibližně 3 529 kWh elektřiny.</p><p style="margin:6px 0 0;font-weight:700">17 647 Kč/rok</p></div>
<div class="se-hpf-card"><strong>Vzduch · horní naměřená hodnota</strong><p style="margin:6px 0;color:#205d53;font-size:1.5rem;font-weight:700">SPF 4,9</p><p style="margin:0">12 MWh tepla ÷ 4,9 = přibližně 2 449 kWh elektřiny.</p><p style="margin:6px 0 0;font-weight:700">12 245 Kč/rok</p></div>
</div>
<p style="font-size:.92em">Výše je vlastní model s totožnou roční dodávkou tepla a hypotetickou variabilní cenou 5 Kč/kWh; nezahrnuje investici, servis ani stálé poplatky. Použitá hranice měření SPF musí odpovídat spotřebě, kterou počítáte (vytápění, případně TUV a pomocná elektřina). Zdroj výsledků: <a href="https://www.ise.fraunhofer.de/de/forschungsprojekte/wp-qs-im-bestand.html">Fraunhofer ISE – WP-QS im Bestand</a>, publikované výsledky projektu 2025.</p>
<h3 style="color:#142e2b">COP, SCOP a SPF nejsou zaměnitelné</h3>
<div class="se-hpf-grid">
<div class="se-hpf-card"><strong>COP</strong><p style="margin:6px 0 0">Poměr výkonů v konkrétním pracovním bodě, např. A7/W35 (vzduch 7 °C, výstupní voda 35 °C). Není to roční spotřeba.</p></div>
<div class="se-hpf-card"><strong>SCOP</strong><p style="margin:6px 0 0">Normový sezonní faktor pro předepsaný teplotní režim a klimatickou oblast. Porovnávejte shodné podmínky, např. W35 nebo W55.</p></div>
<div class="se-hpf-card"><strong>SPF</strong><p style="margin:6px 0 0">Skutečný poměr dodaného tepla a spotřebované elektřiny za určité období při jasně vymezené hranici systému.</p></div>
</div>
<h3 style="color:#142e2b">Jak poznat, zda čerpadlo dává smysl pro váš dům?</h3>
<ol><li>Zjistěte návrhovou tepelnou ztrátu v kW a roční potřebu tepla v kWh. Nezaměňujte teplo za dřívější spotřebu plynu či elektřiny.</li><li>Prověřte, jakou teplotu topné vody potřebujete v mrazu. U starších radiátorů požadujte výpočet výkonu při nižší teplotě, ne automatickou výměnu všech radiátorů.</li><li>Porovnejte výkon konkrétní jednotky při stejné venkovní teplotě a teplotě vody, minimální modulaci, odmrazování, případný elektrický dohřev a odhad celoroční spotřeby.</li><li>U celkové nabídky započítejte zásobník TUV, montáž, elektro, hlukové a bezpečnostní odstupy, uvedení do provozu a dostupný servis.</li></ol>
<p>U fotovoltaiky počítejte pouze současně využitou elektřinu; letní přebytek neřeší celou zimní spotřebu. Pro podrobnější vysvětlení cyklu viz <a href="https://www.viessmann.cz/cs/rady-a-tipy/typy-a-navody/jak-funguje-tepelne-cerpadlo.html">princip tepelného čerpadla od Viessmannu</a>.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/tepelne-cerpadlo-nebo-elektrokotel/#se-hpb-title">Spočítat náklady a návratnost →</a><a class="se-btn" href="/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/">Porovnat ceny kompletní instalace →</a><a href="/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/">Vybrat konkrétní značku</a></p>
</section>
HTML;
    return str_replace($anchor,$block.$anchor,$content);
}
add_filter('the_content','solar_expert_heat_pump_field_performance_v1',20);
