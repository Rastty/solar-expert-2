<?php
// Existing exact two scoped filters; local fixture only, no WordPress or merchant writes.
class WP_Post {public $post_name='co-je-1-kwp';}
function is_admin(){return false;} function is_singular($x){return true;} function in_the_loop(){return true;} function is_main_query(){return true;} function get_queried_object(){return new WP_Post();}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');} function esc_url($s){return esc_html($s);}
$filters=array();function add_filter($hook,$fn,$priority=10){global $filters;$filters[$priority][]=$fn;}
eval(file_get_contents('content/snippets/kwp-cabin-balance-v1.php'));
eval(file_get_contents('content/snippets/qualified-kit-entry-v1.php'));
$body=file_get_contents('content/rewrites/co-je-1-kwp.html');ksort($filters);
foreach($filters as $group)foreach($group as $fn)$body=$fn($body);
echo $body;
