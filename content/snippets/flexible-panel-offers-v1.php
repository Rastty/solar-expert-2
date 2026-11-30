/** Flexible panel buyer guide: two exact merchant candidates and selection model. */
function solar_expert_flexible_panel_offers_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='flexibilni-solarni-panely-vyhody-nevyhody-a-naklady' || strpos($content,'data-se-flexible-panel-offers-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Rychlá odpověď: kdy flexibilní panel ano\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $bases=get_option('solar_expert_affiliate_bases',array());
    $base=is_array($bases)&&isset($bases['vselektro-eu'])&&is_string($bases['vselektro-eu'])?$bases['vselektro-eu']:'';
    $u=wp_parse_url($base); $query=array();
    if(is_array($u)&&isset($u['query'])) parse_str($u['query'],$query);
    $approved=is_array($u)&&($u['scheme']??'')==='https'&&($u['host']??'')==='ehub.cz'&&($u['path']??'')==='/system/scripts/click.php'&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['port'])&&is_string($query['a_aid']??null)&&is_string($query['a_bid']??null)&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_aid'])&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_bid']);
    $rows=array(
      array('vselektro-flex-panel-090027504','WAKS PVS-ELP-SF100W · 100 Wp','090027504','flexibilni-fv-panel-100w-pvs-elp-sf100w/','1150 × 510 mm','2,5 kg','19,86 / 23,70 V','5,34 A','225 Wh'),
      array('vselektro-flex-panel-090027507','Solarfam SZ-150-MC · 150 Wp','090027507','flexibilni-fv-panel-150w-sz-150-36mfe/','1010 × 790 mm','3,1 kg','23,2 / 27,2 V','6,86 A','337,5 Wh')
    );
    $block=<<<'HTML'
<section data-se-flexible-panel-offers-v1="1" aria-labelledby="se-flexible-panel-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-flexible-panel-offers-v1] *{box-sizing:border-box}[data-se-flexible-panel-offers-v1] .se-flex-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:12px}[data-se-flexible-panel-offers-v1] .se-flex-card{display:flex;flex-direction:column;gap:8px;min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-flexible-panel-offers-v1] .se-flex-card p{margin:0}[data-se-flexible-panel-offers-v1] .se-flex-card a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-flexible-panel-offers-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Nákupní průvodce · flexibilní panely</p>
<h2 id="se-flexible-panel-title" style="margin:8px 0;color:#142e2b">Flexibilní solární panel 100 nebo 150 Wp na karavan?</h2>
<p><strong>100 Wp zvolte k malé spotřebě a úzkému volnému místu, 150 Wp má smysl tam, kde potřebujete více denní energie a máte vhodnou širší plochu.</strong> Oba modely jsou konkrétní kandidáti z katalogu VSelektro; nejde o potvrzenou kompatibilitu s vaším regulátorem. Údaje v kartách jsou z popisů obchodníka, ne nezávislé měření nebo potvrzení přesné revize výrobcem.</p>
<div class="se-flex-grid">
HTML;
    foreach($rows as $r) {
        $target='https://www.vselektro.eu/'.$r[3]; $href=$target;
        if($approved) $href='https://ehub.cz/system/scripts/click.php?'.http_build_query(array('a_aid'=>$query['a_aid'],'a_bid'=>$query['a_bid'],'desturl'=>$target),'','&',PHP_QUERY_RFC3986);
        $block.='<div class="se-flex-card"><strong style="font-size:1.1rem">'.esc_html($r[1]).'</strong><p style="font-weight:700;font-size:1.4rem;color:#205d53">'.esc_html($r[8]).' / den*</p><p>Rozměry: '.esc_html($r[4]).'<br>Hmotnost: '.esc_html($r[5]).'<br>Vmp / Voc: '.esc_html($r[6]).'<br>Isc: '.esc_html($r[7]).'</p><small>Kat. č. '.esc_html($r[2]).'</small><a class="se-btn se-btn-primary se-offer" style="margin-top:auto" href="'.esc_url($href).'" data-se-product-id="'.esc_attr($r[0]).'" data-se-merchant="vselektro-eu" data-se-placement="flexible_panel_editorial_offers" data-se-monetized="'.($approved?'true':'false').'" rel="sponsored nofollow noopener">Zobrazit nabídku u VSelektro →</a></div>';
    }
    $block.=<<<'HTML'
</div>
<p style="font-size:.92em">*Ilustrační denní energie: výkon × 3 ekvivalentní hodiny slunce × souhrnný faktor 0,75. Skutečná výroba závisí na počasí, orientaci, stínu, teplotě a systému. Neuvádíme pevnou cenu ani garanci dostupnosti. Odkazy mohou být partnerské; nákup za podmínek programu může přinést provizi.</p>
<h3 style="color:#142e2b">Kolik panelů pro spotřebu 200 nebo 500 Wh denně?</h3>
<div class="se-flex-grid"><div class="se-flex-card"><strong>200 Wh/den · světla a telefon</strong><p>100 Wp: model 225 Wh, rezerva pouze 25 Wh. 150 Wp: 337,5 Wh, rezerva 137,5 Wh.</p></div><div class="se-flex-card"><strong>500 Wh/den · větší denní odběr</strong><p>Jeden panel nestačí ani v tomto modelu. Dva 150 Wp moduly: 675 Wh, rezerva 175 Wh před dalšími nezapočtenými ztrátami.</p></div></div>
<p>Po zataženém dni nebo při stínu může být výroba mnohem nižší. U 500 Wh denně na 12,8V LiFePO₄ baterii vychází při dvou dnech autonomie a využití 80 % kapacity energetické minimum 1 250 Wh / 12,8 V ≈ 98 Ah pro DC odběr na baterii; další ztráty, proud a rezervu ověřte zvlášť. Nejde o potvrzení konkrétní baterie.</p>
<h3 style="color:#142e2b">Změřte střechu a ověřte regulátor před objednávkou</h3>
<p>Samotná plocha modulu je asi 0,59 m² (100 Wp) nebo 0,80 m² (150 Wp). Přidejte prostor pro kabely, větrání, střešní průchodku a montáž podle výrobce. Dva shodné 150W moduly mají podle uvedených katalogových údajů při STC v sérii Voc 54,4 V, paralelně Isc 13,72 A. To nejsou návrhová maxima: ověřte Voc při nejnižší teplotě, Vmp za horka, povolený PV Isc, zapojení, proudy, jištění, konektory a limity konkrétního regulátoru a baterie. U 150W modelu si vyžádejte datasheet přesného SZ-150-MC, protože označení v URL prodejce se liší od technického popisu. Nezaměňujte s jinou revizí. Montáž a ochrany musí odpovídat výrobci a vozidlu.</p>
<p style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/solarni-panel-na-karavan-200w/">Porovnat sestavy pro karavan →</a><a class="se-btn" href="/mppt-kalkulacka/">Ověřit MPPT →</a><a href="/vyber-baterii/">Vybrat baterii</a></p>
</section>
HTML;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_flexible_panel_offers_v1',20);
add_action('wp_footer',function(){
    $post=get_queried_object();
    if(!is_singular('post')||!($post instanceof WP_Post)||$post->post_name!=='flexibilni-solarni-panely-vyhody-nevyhody-a-naklady') return;
    echo '<script id="se-flexible-panel-offers-click-v1">document.addEventListener("click",function(e){if(!e.isTrusted)return;var a=e.target.closest&&e.target.closest("[data-se-flexible-panel-offers-v1] a[data-se-product-id]");if(!a||!window.SolarExpertAnalytics)return;window.SolarExpertAnalytics.track("affiliate_click",{productId:a.dataset.seProductId,merchant:a.dataset.seMerchant,placement:a.dataset.sePlacement,monetized:a.dataset.seMonetized==="true"});});</script>';
},99);
