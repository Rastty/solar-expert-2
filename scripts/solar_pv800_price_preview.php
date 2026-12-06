<?php
class WP_Post {public $ID=1632;public $post_name='jakou-baterii-a-mppt-k-solarnim-panelum-800w';}
function is_admin(){return false;} function is_singular($x){return true;} function in_the_loop(){return true;} function is_main_query(){return true;} function get_queried_object(){return new WP_Post();}
function get_option($x,$default){return $default;} function wp_parse_url($u){return parse_url($u);} function esc_html($s){return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');} function esc_attr($s){return esc_html($s);} function esc_url($s){return esc_html($s);} function add_action(...$x){} function add_filter(...$x){}
function current_time($f){return in_array('--expired',$GLOBALS['argv'],true)?'2026-12-14':'2026-12-06';}
eval(file_get_contents('content/snippets/800wp-component-offers-v2-price.php'));
$h='<h2>Co koupit jako první a na co navázat?</h2>';
echo str_replace($h,'',solar_expert_800wp_component_offers_v1($h));
