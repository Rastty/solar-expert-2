/** Flat roof guide: compare mounting architectures and request project-specific load documentation. */
function solar_expert_flat_roof_mounting_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='kotveni-fotovoltaickych-panelu-na-ploche-strese' || strpos($content,'data-se-flat-roof-mounting-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Jaký sklon panelů na ploché střeše\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $block=<<<'HTML'
<section data-se-flat-roof-mounting-v1="1" aria-labelledby="se-flat-roof-mounting-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-flat-roof-mounting-v1] *{box-sizing:border-box}[data-se-flat-roof-mounting-v1] .se-fr-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-flat-roof-mounting-v1] .se-fr-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-flat-roof-mounting-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-flat-roof-mounting-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Průvodce výběrem konstrukce · rovná střecha</p>
<h2 id="se-flat-roof-mounting-title" style="margin:8px 0;color:#142e2b">Jaké uchycení solárních panelů zvolit na plochou střechu?</h2>
<p><strong>Nejdřív si nechte potvrdit únosnost a skladbu střechy.</strong> Teprve poté porovnávejte konkrétní balastní, kotvené a kombinované systémy. Cena samotného držáku není cenou bezpečně navržené konstrukce.</p>
<div class="se-fr-grid">
<div class="se-fr-card"><h3 style="color:#142e2b;margin-top:0">Balastní</h3><p><strong>Bez běžného mechanického kotvení</strong></p><p>Výhoda: méně prostupů hydroizolací. Omezení: hmotnost závaží, místní tlak podpěr, tření a sání větru. Nutný projektový výpočet pro konkrétní střechu.</p></div>
<div class="se-fr-card"><h3 style="color:#142e2b;margin-top:0">Mechanicky kotvená</h3><p><strong>Přenos sil do nosné části</strong></p><p>Výhoda: může omezit nutnou hmotnost balastu. Omezení: ověřená únosnost kotev a detail prostupů, vodotěsnost a záruka střešní skladby.</p></div>
<div class="se-fr-card"><h3 style="color:#142e2b;margin-top:0">Kombinovaná</h3><p><strong>Kotvy a balast podle projektu</strong></p><p>Možnost při specifických zatěžovacích podmínkách. Nejde o univerzální kompromis: přípustnost, počty kotev i rozmístění závaží určuje výrobce systému a projektant.</p></div>
</div>
<h3 style="color:#142e2b">Příklad z praxe výrobce: K2 Dome 6</h3>
<p>Výrobce <a href="https://k2-systems.com/en/product-solutions/dome-6-system/">K2 Systems</a> nabízí varianty pro jižní i východo-západní orientaci. Jeho <a href="https://catalogue.k2-systems.com/mounting-systems/flat-roof-systems/k2-dome-6-system/">technický katalog Dome 6</a> uvádí možnost balastního řešení bez prostupů při sklonu střechy nejvýše 3° za stanovených podmínek. Nejde o sklon samotného panelu ani automatické povolení pro každou střechu. Vyžádejte si konkrétní variantu a výstup návrhového softwaru K2 Base, včetně ověření modulů, střešní krytiny a místního zatížení. Katalog je technický zdroj, nikoli nabídka ceny nebo kompatibility s vaší střechou.</p>
<h3 style="color:#142e2b">Model hmotnosti: 12 panelů na střeše</h3>
<p>Předpokládejme 12 panelů po 450 Wp a 22 kg, celkem 5,4 kWp a 264 kg panelů. Modelová konstrukce váží 96 kg. Následující tři hypotetické hmotnosti závaží nejsou výpočtem potřebného balastu ani doporučením pro montáž.</p>
<div class="se-fr-grid">
<div class="se-fr-card"><strong>Model A · 120 kg závaží</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53;margin:8px 0">480 kg</p><p>Celková přidaná hmotnost sestavy, průměrně 8 kg/m² při rozpočítání na 60 m² střechy.</p></div>
<div class="se-fr-card"><strong>Model B · 360 kg závaží</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53;margin:8px 0">720 kg</p><p>Průměrně 12 kg/m² na stejné modelové ploše.</p></div>
<div class="se-fr-card"><strong>Model C · 600 kg závaží</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53;margin:8px 0">960 kg</p><p>Průměrně 16 kg/m² na stejné modelové ploše.</p></div>
</div>
<p><strong>Pozor:</strong> průměrná hmotnost na celé ploše není skutečné zatížení pod podpěrami, únosnost střechy ani podklad pro statické schválení. Skutečné působení zahrnuje mimo jiné sníh, vítr, místní tlak, kombinace zatížení a stávající zatížení budovy. Vyšší hmotnost závaží sama o sobě nezaručuje bezpečnost. Závaží ani kotvy neurčujte svépomocí podle tohoto příkladu.</p>
<h3 style="color:#142e2b">Pět podkladů, které požadujte v nabídce montážní firmy</h3>
<ol><li><strong>Výkres rozmístění:</strong> počet panelů, orientace, rozměry řad, servisní koridory, odstupy, vpusti a překážky.</li><li><strong>Statické posouzení:</strong> hmotnost konstrukce, panelů a balastu, mapa reakcí v podpěrách a posouzení nosné konstrukce i střešního pláště.</li><li><strong>Montážní systém:</strong> přesný typ, podmínky výrobce, projektový výpočet působení větru a případného kotvení.</li><li><strong>Hydroizolace a záruka:</strong> vhodnost podložek, řešení prostupů, odvodnění, odpovědnost za opravy a zachování záruky.</li><li><strong>Úplná cena:</strong> konstrukce, závaží, kotvy, projekt, doprava a manipulace na střeše, elektroinstalace a případné stavební úpravy. Porovnejte dvě nabídky stejného rozsahu, nikoli pouze cenu jednoho držáku.</li></ol>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Porovnat nabídku fotovoltaiky →</a><a class="se-btn" href="/velikost-rozmery-a-hmotnost-solarnich-panelu/#se-panel-dimensions-title">Porovnat konkrétní rozměry panelů →</a><a href="/polohovani-solarnich-panelu/#se-roof-orientation-title">Jih versus východ–západ</a></p>
</section>
HTML;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_flat_roof_mounting_v1',20);
