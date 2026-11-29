/** Four contextual, crawlable links to the verified household battery guide. */
function solar_expert_household_battery_guide_links_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content) || strlen($content)>600000) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || strpos($content,'data-se-household-battery-guide-v1')!==false || strpos($content,'/jak-velkou-baterii-k-fotovoltaice/')!==false) return $content;
    $rows=array(
        1171=>array('kdy-ma-smysl-fotovoltaika','grid-calculator','<a class="se-btn se-btn-primary" data-se-grid-battery-path-v1="grid-calculator" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Zkontrolovat nabídku domovní FVE →</a>','5-10-15-kwh','Než porovnáte ceny, vyberte vhodnou kapacitu:','Srovnání baterií 5, 10 a 15 kWh'),
        1158=>array('co-je-potreba-k-fotovoltaice','grid-components','<a data-se-grid-battery-path-v1="grid-components" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">kontrola nabídky domovní FVE</a>','vykon-a-kompatibilita','Při výběru domácího úložiště zkontrolujte také výkon a kompatibilitu:','Jak dimenzovat baterii k FVE'),
        1186=>array('kolik-se-usetri-s-fotovoltaikou','savings','<a class="se-btn se-btn-primary" href="/kdy-ma-smysl-fotovoltaika/#se-bic-title">Spočítat návratnost samotné baterie →</a>','ekonomika','Rozdíl mezi kapacitami závisí na skutečně využitých přebytcích:','Ekonomika baterií 5, 10 a 15 kWh'),
        1168=>array('jak-dlouho-vydrzi-baterie-fotovoltaika','runtime','<a class="se-btn se-btn-primary" href="/kdy-ma-smysl-fotovoltaika/#se-bic-title">Přepočítat ekonomiku větší baterie →</a>','zaloha','Potřebujete baterii i při výpadku sítě?','Výpočet kapacity pro zálohu domácnosti')
    );
    $id=(int)$post->ID;
    if(!isset($rows[$id])) return $content;
    list($slug,$kind,$old,$fragment,$intro,$label)=$rows[$id];
    if($post->post_name!==$slug || substr_count($content,$old)!==1 || strpos($content,'data-se-grid-battery-path-v1=')===false) return $content;
    $link='<span data-se-household-battery-guide-v1="'.$kind.'" style="display:block;margin-top:12px;line-height:1.55;overflow-wrap:anywhere">'.$intro.' <a style="text-decoration:underline;text-underline-offset:3px" href="/jak-velkou-baterii-k-fotovoltaice/#'.$fragment.'">'.$label.' →</a></span>';
    return str_replace($old,$old.$link,$content);
}
add_filter('the_content','solar_expert_household_battery_guide_links_v1',25);
