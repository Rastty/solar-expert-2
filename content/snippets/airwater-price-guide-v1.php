/** Existing air-water guide #310: documented 2026 installation cost examples, not a market-wide estimate. */
function solar_expert_airwater_price_guide_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content) || strlen($content)>600000) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || (int)$post->ID!==310 || $post->post_name!=='tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji' || strpos($content,'data-se-airwater-price-guide-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Co musí obsahovat dobrá nabídka\s*</h2>~u';
    $lead='data-se-heatpump-intro-offer="v1"';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1 || substr_count($content,$lead)!==1) return $content;
    $block=<<<'SE_AIRWATER_PRICE'
<section data-se-airwater-price-guide-v1="1" aria-labelledby="se-airwater-price-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-airwater-price-guide-v1] *{box-sizing:border-box}[data-se-airwater-price-guide-v1] .se-awp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,205px),1fr));gap:12px}[data-se-airwater-price-guide-v1] .se-awp-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-airwater-price-guide-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}[data-se-airwater-price-guide-v1] a.se-btn{display:inline-flex;align-items:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Cenové příklady · ČR 2026</p>
<h3 id="se-airwater-price-title" style="margin:8px 0;color:#142e2b">Cena tepelného čerpadla vzduch–voda s instalací: tři konkrétní příklady</h3>
<p>Rozpočet na běžný rodinný dům může být ve stovkách tisíc korun. Pro konkrétnější orientaci porovnejte tři zveřejněné cenové příklady sestav Mitsubishi Electric Ecodan od dodavatele NUKUMI (13. 4. 2026). Jde o výchozí ceny instalace pro popsané podmínky, nikoli nabídky pro váš dům nebo průměr českého trhu.</p>
<div class="se-awp-grid">
<div class="se-awp-card"><strong>Tepelná ztráta do 5 kW</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53;margin:6px 0">od 206 620 Kč</p><p style="margin:0">Eco Inverter SUZ-SWM40VA2. Příklad při −12 °C; pro nízkou teplotu topné vody nebo odpovídající radiátory.</p><small>SCOP 5,1 / 3,5 podle režimu 35 / 55 °C.</small></div>
<div class="se-awp-card"><strong>Tepelná ztráta do 7 kW</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53;margin:6px 0">od 234 960 Kč</p><p style="margin:0">Eco Inverter SUZ-SHWM60VAH. Příklad při −12 °C; zkontrolujte výkon v návrhovém mrazu.</p><small>SCOP 4,5 / 3,3 podle režimu 35 / 55 °C.</small></div>
<div class="se-awp-card"><strong>Tepelná ztráta do 9 kW</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53;margin:6px 0">od 292 750 Kč</p><p style="margin:0">Power Inverter PUZ-SWM80YAA. Příklad při −12 °C; pro vyšší potřebu výkonu.</p><small>SCOP 4,7 / 3,3 podle režimu 35 / 55 °C.</small></div>
</div>
<p style="font-size:.9em"><strong>Co ceny zahrnují a nezahrnují:</strong> výchozí ceny s 12 % DPH podle <a href="https://www.nukumi.cz/aktualita/faq-cena-instalace-tepelneho-cerpadla-vzduch-voda-od-mitsubishi-electric-pro-2026" rel="noopener">cenových příkladů NUKUMI z dubna 2026</a>. Počítají s předpokládanou délkou chladivového propojení 5 m; nezahrnují stavební a elektrickou připravenost, napojení na otopnou soustavu ani dopravu. Zásobník TUV a konkrétní rozsah prací si nechte potvrdit. Uvedené SCOP jsou deklarované hodnoty sestav, ne naměřená roční účinnost domu. Nejmenší cenovou variantu nevybírejte jen podle tepelné ztráty nebo plochy.</p>
<p>Pro jiný rozsah dodávky uvádí <a href="https://www.easyheating.cz/poradna/cena-tepelneho-cerpadla-s-montazi" rel="noopener">EasyHeating v říjnu 2026</a> orientačně 240–350 tisíc Kč za instalaci Protherm 5–14 kW a 250–500 tisíc Kč za PZP/KERMI 8–20 kW. Ceny s 12 % DPH před případnou podporou zahrnují běžné úpravy radiátorů, nikoli základ venkovní jednotky; rozsáhlejší změny se naceňují zvlášť. Nejde o vzájemně srovnatelné nabídky ani závazný ceník. Ověřeno 29. 11. 2026; aktuální cenu vždy potvrzuje dodavatel.</p>
<h3 style="color:#142e2b">Jak může teplota vody změnit roční náklady?</h3>
<p>Pro stejný dům s hypotetickou roční potřebou 12 000 kWh tepla (vytápění a TUV) a modelovou cenou odebrané elektřiny 5 Kč/kWh porovnejte skutečný sezónní faktor celého systému (SPF), nikoli samotný okamžitý COP:</p>
<div role="region" aria-label="Model roční spotřeby a nákladů" tabindex="0" style="overflow-x:auto;max-width:100%;background:#fff;border:1px solid #c9ddd9;border-radius:10px"><table style="min-width:410px;width:100%;margin:0"><thead><tr><th scope="col">Modelový SPF</th><th scope="col">Elektřina za rok</th><th scope="col">Proměnná cena za rok</th></tr></thead><tbody><tr><th scope="row">2,5</th><td>4 800 kWh</td><td>24 000 Kč</td></tr><tr><th scope="row">3,0</th><td>4 000 kWh</td><td>20 000 Kč</td></tr><tr><th scope="row">3,5</th><td>3 429 kWh</td><td>17 143 Kč</td></tr></tbody></table></div>
<p>Rozdíl mezi SPF 2,5 a 3,5 představuje přibližně 6 857 Kč ročně. Pokud úprava radiátorů a hydrauliky umožní dosáhnout vyššího SPF, hypotetická dodatečná investice 40 000 Kč se v tomto zjednodušeném modelu vyrovná rozdílu za asi 5,8 roku. Nejde o předpověď, že konkrétní úprava zvýší SPF právě takto. Ve skutečnosti zohledněte dohřev, pomocné spotřebiče, TUV, klima, servis, změny tarifu, stálé platby a financování. Pomůže <a href="/prumerna-spotreba-tepelneho-cerpadla/">podrobný výpočet spotřeby tepelného čerpadla</a>.</p>
<h3 style="color:#142e2b">Srovnání nabídek podle stejného rozsahu</h3>
<p>Máte-li nabídku A na 230 000 Kč, k níž se připočte 30 000 Kč za elektro a 25 000 Kč za připojení hydrauliky, porovnáváte již 285 000 Kč. Nabídka B za 275 000 Kč s oběma pracemi zahrnutými je v tomto čistě modelovém příkladu o 10 000 Kč levnější. Teprve poté porovnejte stejnou funkci, výkon při návrhové teplotě, zásobník TUV, dohřev a záruky.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/">Porovnat konkrétní modely a výkon v mrazu →</a><a href="#se-airwater-quote">Vrátit se k nezávazné nabídce</a></p>
</section>
SE_AIRWATER_PRICE;
    $offset=$m[0][0][1];
    $content=substr($content,0,$offset).$block.substr($content,$offset);
    $needle='<aside class="se-heatpump-intro-offer" data-se-heatpump-intro-offer="v1"';
    if(substr_count($content,$needle)!==1) return $content;
    $intro='<p data-se-airwater-price-summary-v1="1" style="margin:12px 0"><strong>Kolik stojí vzduch–voda v roce 2026?</strong> Ve zveřejněných příkladech instalací Ecodan pro tepelné ztráty do 5, 7 a 9 kW začínají ceny na 206 620, 234 960 a 292 750 Kč včetně 12 % DPH, s důležitými výlukami. <a href="#se-airwater-price-title">Porovnat ceny a rozsah dodávky</a>.</p>';
    return str_replace($needle,$intro.'<span id="se-airwater-quote" aria-hidden="true"></span>'.$needle,$content);
}
add_filter('the_content','solar_expert_airwater_price_guide_v1',21);
