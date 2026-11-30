/** Contextual routes to the existing flexible-panel offers; no new offer inventory. */
function solar_expert_flexible_panel_buyer_paths_v1($content) {
    if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||strpos($content,'data-se-flexible-panel-buyer-path-v1')!==false)return $content;
    $target='/flexibilni-solarni-panely-vyhody-nevyhody-a-naklady/#se-flexible-panel-title';
    $rows=array(
        'solarni-panel-na-karavan-200w'=>array('se-caravan-choice','Máte málo místa nebo nosnosti na střeše karavanu?','Pevný 190Wp panel z příkladu zabírá přibližně 1 m² samotné plochy. Alternativou pro menší nebo tvarově omezenou plochu jsou lehké flexibilní panely 100 nebo 150 Wp. Dva 100Wp moduly mají 200 Wp dohromady, ale potřebují asi 1,17 m² samotné plochy. Při stejných 3,5 ekvivalentních hodinách a faktoru 0,75 jde modelově o 525 Wh/den; montážní mezery, stín a teplotu ověřte zvlášť.','Porovnat flexibilní panely 100 a 150 Wp'),
        'velikost-rozmery-a-hmotnost-solarnich-panelu'=>array('se-panel-dimensions-title','Vybíráte lehký panel na dodávku, loď nebo karavan?','Rezidenční moduly v tomto přehledu nejsou automaticky vhodné na vozidlo. Pro omezenou nosnost nebo nízkou montážní výšku porovnejte speciální lehké moduly. Samotný 100Wp flexibilní kandidát má podle obchodníka 2,5 kg a zabírá asi 0,59 m²; 150Wp kandidát 3,1 kg a asi 0,80 m². Hmotnost montáže, větrání, povolený ohyb, zatížení při jízdě a elektrické limity jsou samostatné podmínky.','Zobrazit lehké panely a nákupní možnosti')
    );
    if(!isset($rows[$post->post_name]))return $content;
    $r=$rows[$post->post_name];
    $pattern='~<h2\b[^>]*\bid="'.preg_quote($r[0],'~').'"[^>]*>.*?</h2>~s';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1)return $content;
    $pos=$m[0][0][1]+strlen($m[0][0][0]);
    $block='<aside data-se-flexible-panel-buyer-path-v1="1" aria-label="Alternativní lehké solární panely" style="box-sizing:border-box;min-width:0;margin:12px 0;padding:14px;background:#fff;border:1px solid #c9ddd9;border-left:4px solid #205d53;border-radius:10px;color:#142e2b"><style>[data-se-flexible-panel-buyer-path-v1] a{display:inline-flex;align-items:center;min-height:44px;max-width:100%;box-sizing:border-box;white-space:normal;overflow-wrap:anywhere;padding:8px 12px;border-radius:8px;background:#205d53;color:#fff;text-decoration:none;font-weight:650}[data-se-flexible-panel-buyer-path-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style><p style="font-weight:750;margin:0 0 6px">'.esc_html($r[1]).'</p><p style="margin:0 0 8px">'.esc_html($r[2]).'</p><a href="'.esc_url($target).'">'.esc_html($r[3]).' →</a></aside>';
    return substr($content,0,$pos).$block.substr($content,$pos);
}
add_filter('the_content','solar_expert_flexible_panel_buyer_paths_v1',23);
