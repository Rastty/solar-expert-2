/** Existing complete-kit guide: six scenario purchase paths and reciprocal links. */
function solar_expert_offgrid_buyer_hub_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content) || strlen($content)>600000) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || strpos($content,'data-se-offgrid-buyer-hub-v1')!==false) return $content;
    $slug=$post->post_name;
    $rows=array(
      'solarni-sestava-na-chatu-pro-lednici'=>array('fridge','Lednice na chatě','Komponenty pro lednici, víkendovou autonomii a rozběh kompresoru.','se-fridge-offer-title','data-se-fridge-component-offers-v1="1"'),
      'solarni-panel-pro-wifi-kameru-a-router-na-chate'=>array('camera','Kamera a Wi-Fi 24/7','Spotřeba přes noc, baterie na 3–5 dní a rozdíl mezi DC a 230 V.','se-cabin-power-title','data-se-cabin-power-offers-v1="1"'),
      'starlink-mini-na-chate-solarni-panel-baterie-mppt'=>array('starlink','Internet Starlink Mini','Výdrž a rychlost dobití rezervy; panely, baterie a MPPT.','se-starlink-fixed-title','data-se-starlink-fixed-offers-v1="1"'),
      'solarni-cerpadlo-do-studny-bez-elektriny'=>array('pump','Čerpadlo do studny','Výtlak a průtok, proud při startu a výběr měniče pro existující čerpadlo.','se-well-inverter-title','data-se-well-pump-inverter-offers-v1="1"'),
      'solarni-panel-do-garaze-bez-elektriny'=>array('garage','Garáž bez elektřiny','Malé DC sady, osvětlení, dobíjení a omezení pohonu vrat.','se-garage-kit-title','data-se-garage-kit-offers-v1="1"'),
      'solarni-panel-na-karavan-200w'=>array('caravan','Karavan a obytné auto','Pevné a flexibilní sady, prostor na střeše a energetická rezerva.','se-caravan-kit-title','data-se-caravan-kit-offers-v1="1"')
    );
    if($slug==='sady-pro-solarni-napajeni-kompletni-pruvodce') {
        if(substr_count($content,'data-se-kit-buying-guide-v1="1"')!==1 || substr_count($content,'data-se-complete-kit-offers-v1="1"')!==1 || substr_count($content,'id="se-complete-kit-offers-title"')!==1) return $content;
        $pattern='~<h2(?:\s[^>]*)?>\s*Jak velkou solární sadu koupit\? Tři modely podle spotřeby\s*</h2>~u';
        if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
        // Insert outside the existing model section, before its opening tag.
        $anchor='<section data-se-kit-buying-guide-v1="1"';
        $offset=strpos($content,$anchor);
        if($offset===false || $offset>$m[0][0][1]) return $content;
        $block=<<<'SE_HUB'
<section data-se-offgrid-buyer-hub-v1="hub" aria-labelledby="se-offgrid-buyer-hub-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-offgrid-buyer-hub-v1] *{box-sizing:border-box}[data-se-offgrid-buyer-hub-v1] .se-ob-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,215px),1fr));gap:12px}[data-se-offgrid-buyer-hub-v1] .se-ob-card{display:flex;flex-direction:column;min-width:0;background:#fff;color:#142e2b;border:1px solid #c9ddd9;border-radius:12px;padding:14px;gap:8px;overflow-wrap:anywhere}[data-se-offgrid-buyer-hub-v1] .se-ob-card p{margin:0}[data-se-offgrid-buyer-hub-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}[data-se-offgrid-buyer-hub-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-offgrid-buyer-hub-v1] .se-ob-nav{display:flex;flex-wrap:wrap;gap:8px}[data-se-offgrid-buyer-hub-v1] .se-ob-nav a{min-height:44px;display:inline-flex;align-items:center;padding:6px 10px;border:1px solid #c9ddd9;border-radius:8px;background:#fff;color:#205d53;max-width:100%;overflow-wrap:anywhere}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktický nákupní rozcestník · ostrovní fotovoltaika</p>
<h2 id="se-offgrid-buyer-hub-title" style="margin:8px 0;color:#142e2b">Jakou solární sestavu vybrat podle použití?</h2>
<p><strong>Nejdříve vyberte spotřebič nebo účel, potom spočítejte energii a rozběhový výkon. Až nakonec porovnejte konkrétní nabídky.</strong> Pro samotnou kameru není potřeba stejný systém jako pro lednici, čerpadlo nebo celou chatu.</p>
<h3 style="color:#142e2b">1. Co chcete napájet?</h3>
<div class="se-ob-grid">
SE_HUB;
        foreach($rows as $target=>$row) {
            $block.='<div class="se-ob-card"><strong style="font-size:1.1rem">'.esc_html($row[1]).'</strong><p>'.esc_html($row[2]).'</p><a class="se-btn se-btn-primary" style="margin-top:auto" data-se-ob-link="'.esc_attr($row[0]).'" href="/'.esc_attr($target).'/#'.esc_attr($row[3]).'">Výběr: '.esc_html($row[1]).' →</a></div>';
        }
        $block.=<<<'SE_HUB_END'
</div>
<p style="font-size:.9em">V navazujících průvodcích jsou konkrétní produktoví kandidáti a partnerské nabídky. Výběr není žebříčkem celého trhu ani potvrzením kompatibility.</p>
<h3 style="color:#142e2b">2. Chcete koupit jen chybějící komponentu?</h3>
<div class="se-ob-nav"><a href="/jakou-baterii-k-solarnimu-panelu-400w/#se-battery400-offer-title">Baterie pro 400 Wp</a><a href="/jak-vybrat-mppt-regulator-pro-400w-panel/#se-mppt-offer-title">MPPT pro 400 Wp</a><a href="/jakou-baterii-a-mppt-k-solarnim-panelum-800w/#se-800wp-offer-title">Komponenty pro 800 Wp</a></div>
<p style="margin-top:12px">U existující sestavy je nutné ověřit skutečné napětí, teplotní Voc, návrhový Isc, nabíjecí profil a proudové limity baterie i měniče. Nezvětšujte pole ani bateriovou banku jen podle součtu wattů či ampérhodin.</p>
<h3 style="color:#142e2b">3. Stavíte od nuly nebo napájíte více spotřebičů?</h3>
<p>Sečtěte všechny denní odběry včetně klidové spotřeby a zvažte jejich současný provoz. Výsledky specializovaných průvodců nesčítejte bez sjednocení předpokladů. Například 600 Wh/den na straně 230 V a dva dny bez výroby znamenají při 80% využití baterie a 90% účinnosti měniče minimálně 1,67 kWh nominální kapacity, zatímco 1 800 Wh/den znamená 5 kWh. Jde jen o model energie bez další rezervy a bez potvrzení proudové kompatibility.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/solarni-sestava-na-chatu/">Spočítat vlastní sestavu →</a><a class="se-btn" href="#se-complete-kit-offers-title">Porovnat čtyři kompletní sady ↓</a></p>
</section>
SE_HUB_END;
        return substr($content,0,$offset).$block.substr($content,$offset);
    }
    if(!isset($rows[$slug])) return $content;
    $row=$rows[$slug];
    if(substr_count($content,$row[4])!==1) return $content;
    $pattern='~<h2\b[^>]*\bid="'.preg_quote($row[3],'~').'"[^>]*>[^<]+</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $offset=$m[0][0][1]+strlen($m[0][0][0]);
    $block='<p data-se-offgrid-buyer-hub-v1="'.esc_attr($row[0]).'" style="margin:12px 0;padding:12px 14px;border:1px solid #c9ddd9;border-radius:10px;background:#f7faf8;color:#142e2b;overflow-wrap:anywhere"><strong>Napájíte více spotřebičů?</strong> <a style="display:inline-block;padding:10px 0;min-height:44px;text-decoration:underline;text-underline-offset:3px" href="/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-offgrid-buyer-hub-title">Porovnat použití a kompletní solární sady →</a></p>';
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_offgrid_buyer_hub_v1',25);
