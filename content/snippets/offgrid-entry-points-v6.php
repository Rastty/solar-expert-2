/** Two server-rendered off-grid buying-guide entries, outside the Builder state. */
function solar_expert_offgrid_entry_points_v1_render($html,$phase=PHP_OUTPUT_HANDLER_FINAL) {
    static $partial=false;
    if(($phase & PHP_OUTPUT_HANDLER_FINAL)===0) { $partial=true; return $html; }
    if($partial || !is_string($html) || strlen($html)>1500000 ||
        stripos($html,'</body>')===false || stripos($html,'</html>')===false ||
        strpos($html,'data-se-offgrid-entry-points-v1=')!==false ||
        (!is_category('solarni-panely') && strpos($html,'x-data="solarExpertBuilder()"')===false)) return $html;
    if(is_front_page()) {
        $pattern='~<h2 class="se-title">Samostatné nástroje pro konkrétní rozhodnutí\.</h2>\s*<div class="se-tools">~u';
        if(preg_match_all($pattern,$html,$m,PREG_OFFSET_CAPTURE)!==1) return $html;
        $block=<<<'SE_HOME'
<a class="se-tool" data-se-offgrid-entry-points-v1="home" href="/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-offgrid-buyer-hub-title"><span class="se-chip">Nákupní průvodce</span><h3>Solární sestavy podle použití</h3><p>Lednice, Wi-Fi, Starlink, studna, garáž nebo karavan. Vyberte si konkrétní průvodce s modelovými výpočty a nabídkami komponent.</p></a>
<section class="se-tool" data-se-home-buyer-discovery-v1="1" aria-labelledby="se-home-buyer-discovery-title" style="box-sizing:border-box;min-width:0;overflow-wrap:anywhere"><span class="se-chip">Praktický výběr</span><h3 id="se-home-buyer-discovery-title">Záloha a malé solární sestavy</h3><p>Vyberte podle toho, co potřebujete napájet.</p><ul style="list-style:none;padding:0;margin:0"><li><a href="/zalozni-zdroj-elektriny-pro-domacnost/" style="display:flex;align-items:center;min-height:44px;padding:4px 0;text-decoration:underline">Domácnost při výpadku elektřiny →</a></li><li><a href="/lifepo4-baterie-12v-100ah-srovnani/" style="display:flex;align-items:center;min-height:44px;padding:4px 0;text-decoration:underline">Porovnat 100Ah LiFePO₄ baterie →</a></li><li><a href="/solarni-panel-pro-wifi-kameru-a-router-na-chate/" style="display:flex;align-items:center;min-height:44px;padding:4px 0;text-decoration:underline">Kamera a router bez elektřiny →</a></li><li><a href="/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/" style="display:flex;align-items:center;min-height:44px;padding:4px 0;text-decoration:underline">Přenosná nabíjecí stanice: EcoFlow vs. Anker →</a></li></ul></section>
SE_HOME;
        $offset=$m[0][0][1]+strlen($m[0][0][0]);
    } elseif(is_page('solarni-sestava-na-chatu')) {
        $pattern='~<h2(?:\s[^>]*)?>\s*Co kalkulačka počítá\s*</h2>~u';
        if(preg_match_all($pattern,$html,$m,PREG_OFFSET_CAPTURE)!==1) return $html;
        $offset=$m[0][0][1];
        $block=<<<'SE_BUILDER'
<section class="se-note" data-se-offgrid-entry-points-v1="builder" aria-labelledby="se-offgrid-entry-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-offgrid-entry-points-v1="builder"] *{box-sizing:border-box}[data-se-offgrid-entry-points-v1="builder"] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-offgrid-entry-points-v1="builder"] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Další krok · od výpočtu k nákupu</p>
<h2 id="se-offgrid-entry-title" style="margin:8px 0;color:#142e2b">Máte výpočet? Porovnejte sestavy podle spotřebičů</h2>
<p>Pokud kalkulačka nemá kompletní technicky doloženou sestavu, nezaměňujte následující příklady za schválenou náhradu. Pro lednici, nepřetržité napájení Wi-Fi, Starlink, čerpadlo, garáž a karavan najdete samostatné návody s požadavky na baterii, panely a měnič. Pro více spotřebičů porovnejte rozsah kompletních sad.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" data-se-offgrid-entry-link="scenarios" href="/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-offgrid-buyer-hub-title">Vybrat podle použití →</a><a class="se-btn" data-se-offgrid-entry-link="kits" href="/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-complete-kit-offers-title">Porovnat čtyři kompletní sady →</a></p>
<p style="font-size:.9em;margin:10px 0 0">Navazující průvodce obsahují i partnerské nabídky. Přesnou kompatibilitu, ochrany a cenu konkrétní konfigurace ověřte před nákupem.</p>
</section>
SE_BUILDER;
    } elseif(is_category('solarni-panely') && !is_paged()) {
        $pattern='~<h2 class="se-category-archive-title">\s*Další průvodci k solárním panelům\s*</h2>~u';
        if(preg_match_all($pattern,$html,$m,PREG_OFFSET_CAPTURE)!==1) return $html;
        $links=array(
            '/zalozni-zdroj-elektriny-pro-domacnost/'=>'Záloha domácnosti při výpadku',
            '/lifepo4-baterie-12v-100ah-srovnani/'=>'Srovnání 100Ah LiFePO₄ baterií',
            '/solarni-panel-pro-wifi-kameru-a-router-na-chate/'=>'Solár pro Wi-Fi kameru a router',
            '/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/'=>'Přenosné stanice EcoFlow a Anker',
            '/solarni-panely-na-balkone-je-to-mozne/'=>'Balkonová fotovoltaika 800 Wp'
        );
        foreach($links as $url=>$label) {
            if(strpos($html,'href="'.$url.'"')!==false || strpos($html,'href="https://solar-expert.cz'.$url.'"')!==false || strpos($html,"href='".$url."'")!==false || strpos($html,"href='https://solar-expert.cz".$url."'")!==false) return $html;
        }
        $offset=$m[0][0][1];
        $block=<<<'SE_CATEGORY'
<section data-se-offgrid-entry-points-v1="category" aria-labelledby="se-category-backup-buyers" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<h2 id="se-category-backup-buyers" style="margin:0 0 8px;color:#142e2b">Záloha elektřiny a malé solární sestavy</h2>
<p>Vyberte podle použití: záloha domácnosti, samostatná baterie, kamera mimo síť, přenosná stanice, balkonová elektrárna nebo návrh systémového napětí.</p>
<div class="se-category-curated-grid se-category-choice-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px">
<a class="se-category-guide" style="box-sizing:border-box;min-width:0;min-height:44px;overflow-wrap:anywhere" href="/zalozni-zdroj-elektriny-pro-domacnost/"><strong>Záloha domácnosti při výpadku</strong><span>Potřebná energie, výkon a volba technologie →</span></a>
<a class="se-category-guide" style="box-sizing:border-box;min-width:0;min-height:44px;overflow-wrap:anywhere" href="/lifepo4-baterie-12v-100ah-srovnani/"><strong>Srovnání 100Ah LiFePO₄ baterií</strong><span>Kapacita, BMS a kompatibilní nabíjení →</span></a>
<a class="se-category-guide" style="box-sizing:border-box;min-width:0;min-height:44px;overflow-wrap:anywhere" href="/solarni-panel-pro-wifi-kameru-a-router-na-chate/"><strong>Solár pro Wi-Fi kameru a router</strong><span>Celodenní provoz a rezerva bez slunce →</span></a>
<a class="se-category-guide" style="box-sizing:border-box;min-width:0;min-height:44px;overflow-wrap:anywhere" href="/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/"><strong>Přenosné stanice EcoFlow a Anker</strong><span>Porovnání dvou modelů kolem 1 kWh →</span></a>
<a class="se-category-guide" style="box-sizing:border-box;min-width:0;min-height:44px;overflow-wrap:anywhere" href="/solarni-panely-na-balkone-je-to-mozne/"><strong>Balkonová fotovoltaika 800 Wp</strong><span>Úspory, baterie a podmínky připojení v Česku →</span></a>
<a class="se-category-guide" style="box-sizing:border-box;min-width:0;min-height:44px;overflow-wrap:anywhere" href="/ostrovni-fotovoltaika-12v-24v-nebo-48v/"><strong>Ostrovní sestava: 12, 24 nebo 48 V?</strong><span>Výkon, proud baterie a výběr kompatibilních komponent →</span></a>
</div></section>
SE_CATEGORY;
        // A newly published guide can later enter the native archive. Keep
        // all five previous cards and omit only the redundant voltage link.
        $voltage='/ostrovni-fotovoltaika-12v-24v-nebo-48v/';
        foreach(array('href="'.$voltage.'"','href="https://solar-expert.cz'.$voltage.'"',"href='".$voltage."'","href='https://solar-expert.cz".$voltage."'") as $href) {
            if(strpos($html,$href)!==false) {
                $block=preg_replace('~<a class="se-category-guide"[^>]*href="/ostrovni-fotovoltaika-12v-24v-nebo-48v/">.*?</a>\s*~s','',$block,1);
                break;
            }
        }
    } else return $html;
    return substr($html,0,$offset)."\n".$block."\n".substr($html,$offset);
}
function solar_expert_offgrid_entry_points_v1_start() {
    if(is_admin() || !(is_front_page() || is_page('solarni-sestava-na-chatu') || (is_category('solarni-panely') && !is_paged())) || is_feed() || is_preview() ||
       is_robots() || is_trackback() || wp_doing_ajax() ||
       (defined('REST_REQUEST') && REST_REQUEST) ||
       ($_SERVER['REQUEST_METHOD']??'')!=='GET') return;
    ob_start('solar_expert_offgrid_entry_points_v1_render');
}
add_action('template_redirect','solar_expert_offgrid_entry_points_v1_start',98);
