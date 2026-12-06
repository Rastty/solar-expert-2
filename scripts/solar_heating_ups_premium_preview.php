<?php
class WP_Post {public $post_name='zalozni-zdroj-pro-obehove-cerpadlo';}
function is_admin(){return false;} function is_singular($x){return true;} function in_the_loop(){return true;} function is_main_query(){return true;} function get_queried_object(){return new WP_Post();}
function get_option($x,$default){return $default;} function wp_parse_url($u){return parse_url($u);} function esc_html($s){return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');} function esc_attr($s){return esc_html($s);} function esc_url($s){return esc_html($s);} function add_action(...$x){}
$filters=array();function add_filter($hook,$fn,$priority=10){global $filters;$filters[$priority][]=$fn;}
eval(file_get_contents('content/snippets/heating-ups-offers-v2-premium.php'));
eval(file_get_contents('content/snippets/heating-ups-runtime-calculator-v1.php'));
$body=file_get_contents('content/rewrites/zalozni-zdroj-pro-obehove-cerpadlo.html');ksort($filters);
foreach($filters as $group)foreach($group as $fn)$body=$fn($body);
echo $body;
