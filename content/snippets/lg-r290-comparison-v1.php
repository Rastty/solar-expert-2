/** Existing LG buyer guide: documented R290 models and two comparable temperature points. */
function solar_expert_lg_r290_comparison_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content) || strlen($content)>600000) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='tepelne-cerpadla-lg-vyhody-nevyhody-ceny' || strpos($content,'data-se-lg-r290-comparison-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*R290 vs\. starší LG THERMA V: proč nemíchat zkušenosti\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $lead='~<h2(?:\s[^>]*)?>\s*Nezávazná alternativa pro srovnání nabídky\s*</h2>~u';
    if(preg_match_all($lead,$content)!==1) return $content;
    $block=<<<'SE_LG_R290'
<section data-se-lg-r290-comparison-v1="1" aria-labelledby="se-lg-r290-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-lg-r290-comparison-v1] *{box-sizing:border-box}[data-se-lg-r290-comparison-v1] .se-lg-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,205px),1fr));gap:12px}[data-se-lg-r290-comparison-v1] .se-lg-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-lg-r290-comparison-v1] a:focus-visible,[data-se-lg-r290-comparison-v1] [tabindex]:focus-visible{outline:3px solid #205d53;outline-offset:3px}[data-se-lg-r290-comparison-v1] a.se-btn{display:inline-flex;align-items:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Výběr konkrétního modelu · THERMA V R290</p>
<h2 id="se-lg-r290-title" style="margin:8px 0;color:#142e2b">LG THERMA V R290: Monobloc S, nebo Premium?</h2>
<p><strong>Pro radiátorový dům nestačí srovnávat jmenovitých 9 kW.</strong> V uvedených technických listech má Monobloc S 9 kW při A−7/W35 výkon 9 kW, při A−7/W55 už 8 kW. R290 Monobloc 9 kW z dokumentace 2024 má při stejných bodech 8,9 a 7 kW. Starší sestava má přitom v těchto listech vyšší COP a nižší deklarovaný akustický výkon. Nejde o univerzální vítězství jedné řady: jde o konkrétní revize a deklarované pracovní body.</p>
<div class="se-lg-grid">
<div class="se-lg-card"><small>Monobloc S · 9 kW</small><p style="font-size:1.45rem;font-weight:700;color:#205d53;margin:5px 0">8,0 kW</p><p style="margin:0">Při −7 °C a vodě 55 °C; COP 1,80. HM091HFS / HM093HFS UA41.</p></div>
<div class="se-lg-card"><small>R290 Monobloc · 9 kW</small><p style="font-size:1.45rem;font-weight:700;color:#205d53;margin:5px 0">7,0 kW</p><p style="margin:0">Při −7 °C a vodě 55 °C; COP 2,43. HM093HFX UB60 (3f).</p></div>
</div>
<h3 style="color:#142e2b">Výkon v mrazu, účinnost a hlučnost: pět modelových variant</h3>
<div role="region" aria-label="Srovnání modelů LG THERMA V R290" tabindex="0" style="overflow-x:auto;max-width:100%;background:#fff;border:1px solid #c9ddd9;border-radius:10px"><table style="min-width:650px;width:100%;margin:0"><thead><tr><th scope="col">Model / řada</th><th scope="col">A−7/W35 kW / COP</th><th scope="col">A−7/W55 kW / COP</th><th scope="col">SCOP 35 / 55 °C</th><th scope="col">Akustický výkon jmen.</th></tr></thead><tbody>
<tr><th scope="row">S 5 · HM051HFS UA41</th><td>5,50 / 2,85</td><td>5,50 / 1,90</td><td>4,58 / 3,58</td><td>53 dB(A)</td></tr>
<tr><th scope="row">S 7 · HM071/073HFS UA41</th><td>7,00 / 2,05</td><td>7,00 / 1,85</td><td>4,75 / 3,60</td><td>54 dB(A)</td></tr>
<tr><th scope="row">S 9 · HM091/093HFS UA41</th><td>9,00 / 2,00</td><td>8,00 / 1,80</td><td>4,70 / 3,66</td><td>56 dB(A)</td></tr>
<tr><th scope="row">Monobloc 9 · HM093HFX UB60</th><td>8,90 / 3,44</td><td>7,00 / 2,43</td><td>5,23 / 3,75</td><td>49 dB(A)</td></tr>
<tr><th scope="row">Monobloc 12 · HM121/123HF UB60</th><td>11,80 / 3,27</td><td>9,30 / 2,32</td><td>5,45 / 3,97</td><td>49 dB(A)</td></tr>
</tbody></table></div>
<p style="font-size:.9em">Zdroje: LG <a href="https://www.lg.com/content/dam/channelbtb/lgcom/global/business/download/airsolution/2026%20LG%20R290%20Monobloc%20S%20Leaflet_20260915_145424_.pdf" rel="noopener">Monobloc S, katalog 2026, 5–9 kW</a> a <a href="https://www.lg.com/rs/business/download/airsolution/2024_THERMA%20V%20R290%20Monobloc%208P%20leaflet_web_holo_O%28with%20links%29%5B20240322_201047622%5D.pdf" rel="noopener">R290 Monobloc Hydro Unit, katalog 2024</a>. A−7/W55 znamená vzduch −7 °C a výstupní vodu 55 °C. Uvedeny jsou deklarované jmenovité body, nikoli kompletní výkonové mapy nebo naměřené hodnoty v českém domě. Dokumentace 2024 se týká konkrétního provedení UB60, ne všech dnešních Premium sestav. Ověřte přesnou českou revizi i vnitřní sestavu. SCOP se týká vytápění, ne ohřevu TUV. Hluk je akustický výkon, nikoli tlak u sousedova okna.</p>
<h3 style="color:#142e2b">Příklad: dům potřebuje 8 kW při −7 °C</h3>
<p>Pokud potřebuje i vodu 55 °C, první 9kW model v uvedeném bodě právě dosahuje 8 kW. Druhý má v tabulce 7 kW, tedy modelový rozdíl 1 kW vůči potřebě domu. Dvanáctikilowattová varianta UB60 v tomto bodě nabízí 9,3 kW, ale může být zbytečně velká v přechodném období. Než vyberete, vyžádejte si minimální a maximální výkon v celé návrhové oblasti, zohledněte odmrazování, bivalentní zdroj, přípravu TUV, vodní objem a hydrauliku. Jediný bod A−7/W55 nenahrazuje projekt.</p>
<h3 style="color:#142e2b">Kolik stojí provoz s radiátory?</h3>
<p>Při modelové potřebě 12 000 kWh tepla za rok pouze na vytápění a hypotetickém dosažení SCOP Monobloc S 9 kW vychází při 35 °C asi 2 553 kWh elektřiny a při 55 °C asi 3 279 kWh. Při ilustrativní ceně 5 Kč/kWh jde o 12 766 a 16 393 Kč, rozdíl asi 3 627 Kč ročně. Nejde o předpověď úspory při výměně radiátorů. Zohledněte skutečný sezónní faktor celého systému, TUV, dohřev, pomocné příkony, klima a tarif. Výpočet: roční potřeba tepla / SCOP × cena elektřiny.</p>
<p><strong>Před objednáním:</strong> porovnejte rozsah vnitřní jednotky, regulátor, bivalentní zdroj, zásobník TUV, podmínky umístění a bezpečnostní zóny R290, ochranu vody proti zamrznutí a servis. Monobloc S má podle <a href="https://www.lg.com/cz/business/klimatizace/tepelna-cerpadla-awhp/monobloc-s-r290/" rel="noopener">LG ČR</a> integrované klíčové hydronické komponenty; další díly závisejí na návrhu. Cenu ani dostupnost přesných modelů zde nepotvrzujeme.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-lg-quote">Porovnat s další nabídkou →</a><a href="/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/#se-airwater-price-title">Ceny instalací a jejich rozsah</a><a href="/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/">Srovnání dalších značek</a></p>
</section>
SE_LG_R290;
    $offset=$m[0][0][1];
    $content=substr($content,0,$offset).$block.substr($content,$offset);
    return preg_replace($lead,'<span id="se-lg-quote" aria-hidden="true"></span>$0',$content,1);
}
add_filter('the_content','solar_expert_lg_r290_comparison_v1',21);
