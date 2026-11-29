/** Existing string guide: cold Voc and hot Vmp decision, no matcher changes. */
function solar_expert_string_temperature_window_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||$post->post_name!=='kolik-panelu-je-potreba-na-jeden-string'||strpos($content,'data-se-string-temperature-v1')!==false)return $content;
    $anchor='<h2>Příklad</h2>';
    $old='<p>Má-li panel Vmp 41 V a Voc 49 V a hybridní měnič pracovní MPPT rozsah 120–430 V s maximálním PV Voc 500 V:</p>';
    $last='<p>Konkrétní výsledek vždy závisí na skutečném teplotním koeficientu panelu a datasheetu zařízení.</p>';
    if(substr_count($content,$anchor)!==1||substr_count($content,$old)!==1||substr_count($content,$last)!==1)return $content;
    $start=strpos($content,$anchor);$end=strpos($content,$last,$start);
    if($end===false||$end-$start>4000||strpos($content,$old,$start)>$end)return $content;
    $block=<<<'HTML'
<section data-se-string-temperature-v1="1" aria-labelledby="se-string-temperature-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-string-temperature-v1] *{box-sizing:border-box}[data-se-string-temperature-v1] .se-st-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-string-temperature-v1] .se-st-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-string-temperature-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-string-temperature-v1] :is(a,[tabindex]):focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktický příklad · napětí stringu v létě a zimě</p>
<h2 id="se-string-temperature-title" style="margin:8px 0;color:#142e2b">Proč tři panely mohou být málo a deset už příliš?</h2>
<p><strong>Počet panelů v sérii musí vyhovět při horku i mrazu.</strong> Modelový modul má při STC (25 °C článku) Voc 49 V a Vmp 41 V. Použijeme hypotetické koeficienty Voc −0,28 %/°C a Vmp −0,35 %/°C, teplotu článku −15 °C v chladu a 70 °C v horku. Měnič v tomto příkladu má MPPT okno 120–430 V a absolutní vstupní maximum 500 V. Nejde o reálný produkt ani doporučení zapojení.</p>
<div class="se-st-grid">
<div class="se-st-card"><h3 style="margin:0;color:#142e2b">Horký článek · 70 °C</h3><p style="font-size:1.45rem;font-weight:750;color:#205d53;margin:8px 0">Vmp 34,54 V</p><p style="margin:0">3 moduly = 103,63 V. Nedosáhnou na modelové minimum 120 V. Čtyři mají 138,17 V při zadaném ozáření, ale musí se zvlášť ověřit startovací napětí a rezerva.</p></div>
<div class="se-st-card"><h3 style="margin:0;color:#142e2b">Studený článek · −15 °C</h3><p style="font-size:1.45rem;font-weight:750;color:#205d53;margin:8px 0">Voc 54,49 V</p><p style="margin:0">10 modulů = 544,88 V. Překročí absolutní maximum 500 V. Devět modulů má přibližně 490,39 V, tedy velmi malou rezervu; nejde o bezpečný návrh.</p></div>
</div>
<h3 style="color:#142e2b">Modelový přehled pro 3 až 10 panelů</h3>
<div role="region" aria-label="Napětí stringu v chladu a horku" tabindex="0" style="overflow-x:auto;max-width:100%;background:#fff;border:1px solid #c9ddd9;border-radius:10px">
<table style="min-width:490px;width:100%;margin:0"><thead><tr><th scope="col">Počet</th><th scope="col">Vmp za horka</th><th scope="col">Vmp za chladu</th><th scope="col">Voc za chladu</th><th scope="col">První kontrola</th></tr></thead><tbody>
<tr><th scope="row">3</th><td>103,6 V</td><td>140,2 V</td><td>163,5 V</td><td>Pod dolní mezí MPPT</td></tr>
<tr><th scope="row">4</th><td>138,2 V</td><td>187,0 V</td><td>218,0 V</td><td>Dále prověřit</td></tr>
<tr><th scope="row">8</th><td>276,3 V</td><td>373,9 V</td><td>435,9 V</td><td>Dále prověřit</td></tr>
<tr><th scope="row">9</th><td>310,9 V</td><td>420,7 V</td><td>490,4 V</td><td>Malá rezerva k maximu</td></tr>
<tr><th scope="row">10</th><td>345,4 V</td><td>467,4 V</td><td>544,9 V</td><td>Mimo horní limity</td></tr>
</tbody></table></div>
<p style="font-size:.92em">Výpočet: U(T) = U(STC) × [1 + β × (T − 25 °C)]. Koeficient β se zadává v desetinném tvaru na °C a používá se samostatně pro Voc a Vmp. Koeficient výkonu Pmax není koeficientem napětí Vmp. Uvedené výsledky jsou zaokrouhlené a modelují pouze změnu teploty; napětí závisí také na ozáření. Výrobce nemusí Vmp koeficient samostatně uvádět, použijte jeho křivky či schválený návrhový nástroj. Čistě aritmeticky vychází 4–9 kusů pro tři uvedené meze, nikoli povolený rozsah montáže. Před návrhem je třeba zohlednit tolerance, skutečné návrhové teploty, startovací napětí, doporučené rezervy a proudy.</p>
<h3 style="color:#142e2b">Jde o ostrovní regulátor, nebo síťový měnič?</h3>
<div class="se-st-grid">
<div class="se-st-card"><strong>Ostrovní sestava · 48 V</strong><p>Victron SmartSolar 150/70 VE.Can uvádí 150 V absolutně, 145 V pro spuštění a provoz, 50 A max. PV Isc a jmenovitě 4 kWp při 48 V. Model 250/100 VE.Can uvádí 250/245 V, 70 A PV Isc a jmenovitě 5,8 kWp při 48 V. Nezaměňujte proud panelů a nabíjecí proud baterie.</p><a class="se-btn se-btn-primary" href="/mppt-kalkulacka/">Ověřit vlastní parametry v MPPT poradci →</a></div>
<div class="se-st-card"><strong>Domovní FVE připojená k síti</strong><p>Vyžádejte si návrh po jednotlivých MPPT vstupech od dodavatele konkrétního střídače. Zkontrolujte zvlášť pracovní proud, Isc, Voc, startovací napětí a MPPT rozsah. Ostrovní kalkulačka nenahrazuje návrh síťového měniče.</p><a class="se-btn" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Zkontrolovat nabídku domovní FVE →</a></div>
</div>
<p>Zdroj konkrétních limitů: <a href="https://www.victronenergy.com/media/pg/Manual_SmartSolar_MPPT_150-70_up_to_250-100_VE.Can/en/technical-specifications.html">Victron SmartSolar VE.Can – technické specifikace</a> (kapitoly 9.1 a 9.2). U Victronu musí PV napětí pro start překročit napětí baterie o 5 V, za provozu o 1 V. Ověřte konkrétní výrobní číslo; některé varianty 150/85 a 150/100 mají omezení jen na 12/24 V.</p>
<p style="margin-bottom:0"><strong>Před nákupem:</strong> porovnejte <a href="/velikost-rozmery-a-hmotnost-solarnich-panelu/#se-panel-dimensions-title">konkrétní modely panelů</a>, doplňte jejich údaje do poradce a teprve poté zvažujte regulátor a baterii. Konečný návrh a bezpečnou instalaci musí potvrdit odborník. Nejde o postup zapojení.</p>
</section>
HTML;
    return substr($content,0,$start).$block.substr($content,$end+strlen($last));
}
add_filter('the_content','solar_expert_string_temperature_window_v1',20);
