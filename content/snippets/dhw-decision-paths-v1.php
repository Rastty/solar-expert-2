/** Three contextual decision links to established hot-water offers; no new tracking or offer inventory. */
function solar_expert_dhw_decision_paths_v1($content) {
    if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||strpos($content,'data-se-dhw-decision-path-v1')!==false)return $content;
    $target='/jaky-je-rozdil-mezi-termickym-a-fotovoltaickym-ohrevem-vody/#se-dhw-kit-title';
    $rows=array(
        'jaky-je-rozdil-mezi-termickym-a-fotovoltaickym-ohrevem-vody'=>array('se-water-heating-title','Hledáte přímo sadu pro ohřev bojleru?','Nemáte FVE a chcete samostatné panely? Porovnejte regulátor pro vhodné stávající těleso (Green Boost) a integrovanou patronu ELWA. Pokud už máte síťovou FVE, začněte porovnáním přebytkové regulace níže.','Porovnat dvě konkrétní sady', '#se-dhw-kit-title'),
        'mohou-tepelna-cerpadla-se-zdrojem-tepla-ze-vzduchu-dodavat-teplou-vodu'=>array('se-dhw-buyer-title','Bojler s tepelným čerpadlem, nebo samostatná fotovoltaika?','Tepelné čerpadlo snižuje potřebu elektřiny pro ohřev i bez slunce. Samostatný FV ohřev může využívat sluneční energii přímo ve stávajícím kompatibilním zásobníku. Porovnejte celou investici, zimní dohřev a skutečně využitou energii; ne pouze COP nebo Wp.','Porovnat FV sady pro bojler',$target),
        'vysvetleni-solarnich-panelu-pv-t'=>array('se-pvt-economics-title','Potřebujete pouze teplou vodu, nikoli hybridní kolektor?','Před nákupem PVT porovnejte jednodušší variantu: běžné FV panely a specializovaný regulátor nebo integrovanou patronu. Pro čistě odporový ohřev není automaticky potřeba baterie ani hydraulický okruh PVT. Při stávající FVE nejprve prověřte přebytky.','Zobrazit alternativy pro bojler',$target)
    );
    if(!isset($rows[$post->post_name]))return $content;
    $r=$rows[$post->post_name];
    if($post->post_name==='jaky-je-rozdil-mezi-termickym-a-fotovoltaickym-ohrevem-vody'&&substr_count($content,'id="se-dhw-kit-title"')!==1)return $content;
    $pattern='~<h2\b[^>]*\bid="'.preg_quote($r[0],'~').'"[^>]*>.*?</h2>~s';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1)return $content;
    $pos=$m[0][0][1]+strlen($m[0][0][0]);
    $block='<aside data-se-dhw-decision-path-v1="1" aria-label="Další krok při výběru ohřevu vody" style="box-sizing:border-box;min-width:0;margin:12px 0;padding:14px;background:#fff;border:1px solid #c9ddd9;border-left:4px solid #205d53;border-radius:10px;color:#142e2b"><style>[data-se-dhw-decision-path-v1] a{display:inline-flex;align-items:center;min-height:44px;max-width:100%;box-sizing:border-box;white-space:normal;overflow-wrap:anywhere;padding:8px 12px;border-radius:8px;background:#205d53;color:#fff;text-decoration:none;font-weight:650}[data-se-dhw-decision-path-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style><p style="font-weight:750;margin:0 0 6px">'.esc_html($r[1]).'</p><p style="margin:0 0 8px">'.esc_html($r[2]).'</p><a href="'.esc_url($r[4]).'">'.esc_html($r[3]).' →</a></aside>';
    return substr($content,0,$pos).$block.substr($content,$pos);
}
add_filter('the_content','solar_expert_dhw_decision_paths_v1',22);
