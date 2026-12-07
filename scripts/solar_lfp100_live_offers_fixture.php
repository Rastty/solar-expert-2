<?php
// Pure rendering fixture, never connects to WordPress. Mock ID is NOT production identity.
class WP_Post {public $ID=1665;public $post_name='lifepo4-baterie-12v-100ah-srovnani';}
$p=new WP_Post();$approved=in_array('--approved-fixture',$argv,true);
function is_admin(){return false;} function is_singular($x){return true;} function in_the_loop(){return true;} function is_main_query(){return true;} function get_queried_object(){return $GLOBALS['p'];}
function get_option($x,$default){return $GLOBALS['approved']?array('vselektro-eu'=>'https://ehub.cz/system/scripts/click.php?a_aid=fixture_only&a_bid=fixture_only'):$default;}
function wp_parse_url($u){return parse_url($u);} function esc_html($s){return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');} function esc_attr($s){return esc_html($s);} function esc_url($s){return esc_html($s);} function add_filter(...$x){} function add_action(...$x){}
eval(file_get_contents('content/snippets/lfp100-offers-v3-live.php'));
$original=file_get_contents('content/rewrites/lifepo4-baterie-12v-100ah-srovnani.html');
$render=solar_expert_lfp100_offers_v1($original);
if(substr_count($render,'data-se-lfp100-offers-v1="1"')!==1||solar_expert_lfp100_offers_v1($render)!==$render)throw new RuntimeException('Mount/idempotence mismatch');
$p->ID=1666;if(solar_expert_lfp100_offers_v1($original)!==$original)throw new RuntimeException('Wrong ID scope mismatch');$p->ID=1665;
$p->post_name='other';if(solar_expert_lfp100_offers_v1($original)!==$original)throw new RuntimeException('Scope mismatch');
if($approved&&strpos($render,'href="https://www.vselektro.eu/')!==false)throw new RuntimeException('Approved merchant direct link left behind');
if($approved&&substr_count($render,'data-se-monetized="true"')!==2)throw new RuntimeException('Fixture mapping mismatch');
if(!$approved&&substr_count($render,'data-se-monetized="false"')!==2)throw new RuntimeException('Fallback mismatch');
echo $render;
