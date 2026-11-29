/** Existing Daikin guide: same-source cold-weather comparison and dated equipment prices. */
function solar_expert_daikin_altherma4_comparison_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content) || strlen($content)>600000) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='prehled-vzduchovych-tepelnych-cerpadel-daikin' || strpos($content,'data-se-daikin-altherma4-comparison-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Daikin Altherma 3 R MT: střední teplota a R32\s*</h2>~u';
    $price='~<h2(?:\s[^>]*)?>\s*Spotřeba: neporovnávejte jen COP\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1 || preg_match_all($price,$content,$p,PREG_OFFSET_CAPTURE)!==1) return $content;
    $block=<<<'SE_DAIKIN_MODELS'
<section data-se-daikin-altherma4-comparison-v1="1" aria-labelledby="se-daikin-model-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-daikin-altherma4-comparison-v1] *,[data-se-daikin-price-v1] *{box-sizing:border-box}[data-se-daikin-altherma4-comparison-v1] .se-dk-grid,[data-se-daikin-price-v1] .se-dk-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,205px),1fr));gap:12px}[data-se-daikin-altherma4-comparison-v1] .se-dk-card,[data-se-daikin-price-v1] .se-dk-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-daikin-altherma4-comparison-v1] a:focus-visible,[data-se-daikin-altherma4-comparison-v1] [tabindex]:focus-visible,[data-se-daikin-price-v1] a:focus-visible,[data-se-daikin-price-v1] [tabindex]:focus-visible{outline:3px solid #205d53;outline-offset:3px}[data-se-daikin-altherma4-comparison-v1] a.se-btn,[data-se-daikin-price-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Výběr konkrétní jednotky · český katalog 05/2026</p>
<h3 id="se-daikin-model-title" style="margin:8px 0;color:#142e2b">Daikin Altherma 4 H: porovnání 4 až 14 kW v mrazu</h3>
<p><strong>Pro dům, který při −15 °C potřebuje 8 kW a vodu 55 °C, je model EPSK10AW1 výkonově bližší požadavku než EPSK08AW1.</strong> V uvedeném bodě výrobce deklaruje 8,42 versus 6,98 kW. Nejde o výběr podle plochy domu ani záruku vhodnosti; rozhoduje kompletní projekt, minimální modulace a zvolená bivalence.</p>
<div class="se-dk-grid">
<div class="se-dk-card"><small>Menší jednofázová jednotka</small><p style="font-weight:700;margin:5px 0">EPSKS06AV3</p><p style="font-size:1.45rem;font-weight:700;color:#205d53;margin:4px 0">5,09 kW</p><p style="margin:0">Maximum při −15 °C / W55; při W35 6,51 kW.</p></div>
<div class="se-dk-card"><small>Třífázová jednotka</small><p style="font-weight:700;margin:5px 0">EPSK08AW1</p><p style="font-size:1.45rem;font-weight:700;color:#205d53;margin:4px 0">6,98 kW</p><p style="margin:0">Maximum při −15 °C / W55; při W35 6,51 kW.</p></div>
<div class="se-dk-card"><small>Třífázová jednotka</small><p style="font-weight:700;margin:5px 0">EPSK10AW1</p><p style="font-size:1.45rem;font-weight:700;color:#205d53;margin:4px 0">8,42 kW</p><p style="margin:0">Maximum při −15 °C / W55; při W35 7,85 kW.</p></div>
</div>
<h3 style="color:#142e2b">Sedm modelů: výkon, napájení a akustika</h3>
<div role="region" aria-label="Sedm modelů Daikin Altherma 4 H" tabindex="0" style="overflow-x:auto;max-width:100%;background:#fff;border:1px solid #c9ddd9;border-radius:10px"><table style="min-width:555px;width:100%;margin:0"><thead><tr><th scope="col">Venkovní jednotka</th><th scope="col">Max. A−15/W35</th><th scope="col">Max. A−15/W55</th><th scope="col">Napájení</th><th scope="col">Akustický výkon</th></tr></thead><tbody>
<tr><th scope="row">EPSKS04AV3</th><td>4,58 kW</td><td>4,22 kW</td><td>1f / 230 V</td><td>48 dB(A)</td></tr>
<tr><th scope="row">EPSKS06AV3</th><td>6,51 kW</td><td>5,09 kW</td><td>1f / 230 V</td><td>48 dB(A)</td></tr>
<tr><th scope="row">EPSKS07AV3</th><td>7,20 kW</td><td>6,61 kW</td><td>1f / 230 V</td><td>48 dB(A)</td></tr>
<tr><th scope="row">EPSK08AW1</th><td>6,51 kW</td><td>6,98 kW</td><td>3f / 400 V</td><td>45 dB(A)</td></tr>
<tr><th scope="row">EPSK10AW1</th><td>7,85 kW</td><td>8,42 kW</td><td>3f / 400 V</td><td>47 dB(A)</td></tr>
<tr><th scope="row">EPSK12AW1</th><td>9,83 kW</td><td>10,07 kW</td><td>3f / 400 V</td><td>52 dB(A)</td></tr>
<tr><th scope="row">EPSK14AW1</th><td>11,34 kW</td><td>13,94 kW</td><td>3f / 400 V</td><td>52 dB(A)</td></tr>
</tbody></table></div>
<p style="font-size:.9em">Zdroj: <a href="https://www.daikin.cz/content/dam/Affiliates/DACE/dace-cz/Katalogy/2026/Daikin-katalog-vyt%C3%A1p%C4%9Bn%C3%AD-20260507.pdf" rel="noopener">Daikin ČR, katalog vytápění 05/2026, str. 12 a 14</a>. A−15/W55 znamená venkovní vzduch −15 °C a výstupní vodu 55 °C. Výkonové údaje zahrnují odmrazování. Akustický výkon je jmenovitý údaj dle EN 12102 za podmínek EN 14825, nikoli hluk při maximálním výkonu ani tlak u sousedova okna. Porovnávané body neříkají, že vyšší teplota vody je úspornější; k tomu potřebujete příkon nebo COP ve stejném bodě. Katalog u EPSK uvádí 75 °C při −15 °C, u EPSKS odlišnou mez 70 °C při −10 °C a 50 °C při −28 °C. Nepřenášejte maximum větší řady na menší jednotky.</p>
<h3 style="color:#142e2b">Jak velké tepelné čerpadlo pro dům s radiátory?</h3>
<p>U modelového domu s potřebou 8 kW při −15 °C a W55 chybí proti uvedenému maximu EPSK08AW1 1,02 kW; EPSK10AW1 má rezervu 0,42 kW. EPSK12AW1 poskytuje 2,07 kW navíc, ale může být v mírném počasí předimenzované. Pokud by rozdíl 1,02 kW skutečně po 24 hodin nepřetržitě pokrýval elektrický dohřev s účinností 100 %, spotřeboval by 24,48 kWh navíc (122,40 Kč při ilustrativní ceně 5 Kč/kWh). To není předpověď ročního dohřevu ani porovnání celkové spotřeby modelů. Záleží na průběhu počasí, topné křivce, regulaci, TUV a zvoleném bodu bivalence.</p>
<p>Požadujte výkonové křivky pro skutečnou návrhovou teplotu lokality, minimální výkon při mírném počasí, návrh hydrauliky, elektrické přípojky, ochrany proti zamrznutí a umístění s ohledem na R290. Rozměry a napájení se mezi EPSKS a EPSK liší; jednofázová venkovní jednotka sama neznamená, že celá sestava včetně dohřevu vystačí s původní přípojkou.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="#se-daikin-price-title">Porovnat konkrétní ceny zařízení →</a><a href="/umisteni-tepelneho-cerpadla-od-hranice-pozemku-souseda/">Prověřit hluk a umístění</a></p>
</section>
SE_DAIKIN_MODELS;
    $prices=<<<'SE_DAIKIN_PRICES'
<section data-se-daikin-price-v1="1" aria-labelledby="se-daikin-price-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<h3 id="se-daikin-price-title" style="margin-top:0;color:#142e2b">Daikin Altherma 4 H: kolik stojí zařízení bez montáže?</h3>
<p>Pro představu čtyři veřejné prodejní ceny z nabídky AAAradiátory, zkontrolované 29. 11. 2026. Stejné venkovní modely porovnáváme s nástěnným hydroboxem W a s vnitřní jednotkou F se zásobníkem 180 l. Částky zahrnují 21 % DPH; nejsou cenami na klíč.</p>
<div class="se-dk-grid">
<div class="se-dk-card"><strong>EPSK08AW1 + EPBX10A9W</strong><p style="margin:5px 0;font-size:1.3rem;font-weight:700;color:#205d53">291 511 Kč</p><small>Nástěnná vnitřní jednotka, bez zásobníku TUV.</small></div>
<div class="se-dk-card"><strong>EPSK08AW1 + EPVX10S18A9W</strong><p style="margin:5px 0;font-size:1.3rem;font-weight:700;color:#205d53">358 647 Kč</p><small>Vnitřní jednotka s integrovaným zásobníkem 180 l.</small></div>
<div class="se-dk-card"><strong>EPSK10AW1 + EPBX10A9W</strong><p style="margin:5px 0;font-size:1.3rem;font-weight:700;color:#205d53">308 559 Kč</p><small>Nástěnná vnitřní jednotka, bez zásobníku TUV.</small></div>
<div class="se-dk-card"><strong>EPSK10AW1 + EPVX10S18A9W</strong><p style="margin:5px 0;font-size:1.3rem;font-weight:700;color:#205d53">375 695 Kč</p><small>Vnitřní jednotka s integrovaným zásobníkem 180 l.</small></div>
</div>
<p>V obou případech je rozdíl cen sestav F a W 67 136 Kč. Nejde jen o cenu samostatného zásobníku: porovnáváme rozdílné vnitřní jednotky. Pokud již máte zásobník, prověřte jeho vhodnost pro tepelné čerpadlo a náklady na jeho zapojení. Prodejce ceny zařízení uvádí jako akční a montáž naceňuje zvlášť. Nejde o aktuální závaznou nabídku, skladový údaj ani affiliate odkaz. Zdroj: <a href="https://www.aaaradiatory.cz/tepelne-cerpadlo-daikin/" rel="noopener">veřejný výpis AAAradiátory</a>.</p>
<p>Do celkové ceny přidejte podle projektu montáž, hydraulické napojení, elektroinstalaci, základ a odvod kondenzátu, příslušenství, uvedení do provozu a servisní podmínky. U instalace si nechte potvrdit použitelnou sazbu DPH; nesrovnávejte samotné zařízení s jinou značkou včetně montáže. E.ON je další srovnávací poptávka, nikoli potvrzený prodejce uvedených modelů.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/#se-airwater-price-title">Porovnat kompletní instalace →</a><a href="/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/#se-hp-frost-title">Porovnat výkon dalších značek</a></p>
</section>
SE_DAIKIN_PRICES;
    // Insert at the later original offset first so the earlier offset remains valid.
    $later=$p[0][0][1]; $earlier=$m[0][0][1];
    if($later<=$earlier) return $content;
    $content=substr($content,0,$later).$prices.substr($content,$later);
    return substr($content,0,$earlier).$block.substr($content,$earlier);
}
add_filter('the_content','solar_expert_daikin_altherma4_comparison_v1',21);
