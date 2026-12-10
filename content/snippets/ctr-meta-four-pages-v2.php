/** Exact four GSC-observed articles: communicate existing value, preserve titles/canonicals. */
function solar_expert_ctr_meta_three_pages_v1($old){
 if(is_admin()||!is_singular('post'))return $old;
 $p=get_queried_object();if(!($p instanceof WP_Post))return $old;
 $rows=array(
  377=>array('navratnost-fotovoltaicke-elektrarny-v-bytovem-dome','Spočítejte návratnost fotovoltaiky pro SVJ: vlastní investice, roční výroba, sdílení elektřiny a tři scénáře využití. Zjistěte i dopad na rozpočet domu.'),
  310=>array('tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji','Porovnejte ceny tepelného čerpadla vzduch–voda s montáží, roční spotřebu a výkon v mrazu. Co prověřit v nabídce pro radiátory i podlahovku?'),
  578=>array('jak-funguje-tepelne-cerpadlo','Jak tepelné čerpadlo získává teplo i v mrazu? Princip ve 4 krocích, příklad COP 4, odmrazování a vliv teploty topné vody. Co ověřit před nákupem.'),
  1186=>array('kolik-se-usetri-s-fotovoltaikou','Kolik Kč ročně ušetří fotovoltaika? Porovnejte tři modely využití výroby 5 000 kWh, výkup přebytků a návratnost po odečtení provozních nákladů.')
 );
 return isset($rows[(int)$p->ID])&&$p->post_name===$rows[(int)$p->ID][0]?$rows[(int)$p->ID][1]:$old;
}
add_filter('wpseo_metadesc','solar_expert_ctr_meta_three_pages_v1',99999);
