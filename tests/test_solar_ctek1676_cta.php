<?php
// Offline test: no actual WP calls, no affiliate navigation or events.
class WP_Post { public $ID=1676; public $post_name='ctek-mxs-5-0-recenze'; }
$GLOBALS['fixture_post']=new WP_Post();
$GLOBALS['fixture_bases']=array('battery-cz'=>'https://ehub.cz/system/scripts/click.php?a_aid=fixture& a_bid=bad','solar-import-cz'=>'https://ehub.cz/system/scripts/click.php?a_aid=fixture&a_bid=two');
function is_admin(){return false;}
function is_singular($type){return $type==='post';}
function in_the_loop(){return true;}
function is_main_query(){return true;}
function get_queried_object(){return $GLOBALS['fixture_post'];}
function get_option($name,$default){if($name!=='solar_expert_affiliate_bases')throw new Exception('Unexpected option');return $GLOBALS['fixture_bases'];}
function wp_parse_url($u){return parse_url($u);}
function esc_attr($s){return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function esc_html($s){return esc_attr($s);}
function esc_url($s){return esc_attr($s);}
function add_filter(...$args){}
function add_action(...$args){}
function ck($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
eval(file_get_contents(__DIR__.'/../content/snippets/ctek1676-cta-v1.php'));
$body=file_get_contents(__DIR__.'/../content/rewrites/ctek-mxs-5-0-recenze.html');
$GLOBALS['fixture_bases']['battery-cz']='https://ehub.cz/system/scripts/click.php?a_aid=fixture&a_bid=one';
$out=solar_expert_ctek1676_cta_v1($body);
ck(substr_count($out,'data-se-ctek1676-cta-v1="1"')===1,'unique card');
ck(substr_count($out,'data-se-monetized="true"')===2,'two mapped offers');
ck(substr_count($out,'https://www.youtube.com/watch?v=L1-H9rjhMbU')===2,'prominent video and original');
ck(strpos($out,'data-se-ctek1676-cta-v1="1"')<strpos($out,'aria-label="Obsah článku"'),'card before nav');
ck(preg_match('~<section data-se-ctek1676-cta-v1="1".*?</section>~s',$out,$m)===1,'exact card');
ck(str_replace($m[0],'',$out)===$body,'all original body bytes preserved');
ck(solar_expert_ctek1676_cta_v1($out)===$out,'idempotent');
foreach(array('https://evil.example/system/scripts/click.php?a_aid=x&a_bid=y','https://ehub.cz/system/scripts/click.php?a_aid=x&a_bid=y&desturl=https://evil.example','https://ehub.cz/system/scripts/click.php?a_aid=x&a_bid=y&a_bid=z','https://ehub.cz:443/system/scripts/click.php?a_aid=x&a_bid=y','https://ehub.cz/system/scripts/click.php?a_aid=x&a_bid=y#bad') as $bad){
  $GLOBALS['fixture_bases']=array('battery-cz'=>$bad,'solar-import-cz'=>$bad);
  $invalid=solar_expert_ctek1676_cta_v1($body);
  ck(!str_contains($invalid,'data-se-monetized="true"'),'reject unsafe map');
  ck(str_contains($invalid,'Přehrát video (6:34)'),'video survives map failure');
}
$GLOBALS['fixture_post']->ID=1675;ck(solar_expert_ctek1676_cta_v1($body)===$body,'wrong ID');
$GLOBALS['fixture_post']->ID=1676;$GLOBALS['fixture_post']->post_name='other';ck(solar_expert_ctek1676_cta_v1($body)===$body,'wrong slug');
$GLOBALS['fixture_post']->post_name='ctek-mxs-5-0-recenze';ck(solar_expert_ctek1676_cta_v1($body.'<nav aria-label="Obsah článku">x</nav>')===$body.'<nav aria-label="Obsah článku">x</nav>','duplicate anchor blocked');
echo "CTEK CTA offline: PASS\n";
