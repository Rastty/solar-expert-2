/** Owner-approved CTEK preview/offer card. Exact WP1676 only; original post remains unchanged. */
function solar_expert_ctek1676_cta_v1($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||(int)$p->ID!==1676||$p->post_name!=='ctek-mxs-5-0-recenze'||strpos($content,'se-ctek-guide')===false||strpos($content,'data-se-ctek1676-cta-v1')!==false)return $content;
 $pattern='~<nav\b[^>]*\baria-label="Obsah článku"[^>]*>~u';
 if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1)return $content;
 $bases=get_option('solar_expert_affiliate_bases',array());
 $offers=array(
 'battery-cz'=>array('Battery.cz','https://www.battery.cz/nabijecka-ctek-mxs-5-0--12v-0-8a-5a-s-teplotnim-cidlem/'),
 'solar-import-cz'=>array('Solar-Import.cz','https://www.solar-import.cz/nabijecky-2/ctek-nabijecka-mxs-5-0-12v-0-8a-5a-s-teplotnim-cidlem/')
 );
 $block='<section data-se-ctek1676-cta-v1="1" aria-labelledby="se-ctek1676-cta-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55"><style>[data-se-ctek1676-cta-v1] *{box-sizing:border-box}[data-se-ctek1676-cta-v1] .se-ctek-cta-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:10px}[data-se-ctek1676-cta-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;text-align:center}[data-se-ctek1676-cta-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style><h2 id="se-ctek1676-cta-title" style="margin:0 0 8px;color:#142e2b">CTEK MXS 5.0: video a kde koupit</h2><p>Podívejte se na 6minutového průvodce nebo ověřte nabídku správné evropské 12V olověné nabíječky.</p><div class="se-ctek-cta-grid"><a class="se-btn se-btn-primary" href="https://www.youtube.com/watch?v=L1-H9rjhMbU" target="_blank" rel="noopener noreferrer">▶ Přehrát video (6:34)</a>';
 $tracked=0;
 foreach($offers as $merchant=>$offer){
   $base=is_array($bases)&&isset($bases[$merchant])&&is_string($bases[$merchant])?$bases[$merchant]:'';
   $u=wp_parse_url($base);$q=array();
   if(is_array($u)&&isset($u['query']))parse_str($u['query'],$q);
   $approved=is_array($u)&&($u['scheme']??'')==='https'&&($u['host']??'')==='ehub.cz'&&($u['path']??'')==='/system/scripts/click.php'&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['port'])&&!isset($u['fragment'])&&count($q)===2&&is_string($q['a_aid']??null)&&is_string($q['a_bid']??null)&&preg_match('/^[a-zA-Z0-9_-]+$/D',$q['a_aid'])&&preg_match('/^[a-zA-Z0-9_-]+$/D',$q['a_bid'])&&preg_match('/^a_aid=[a-zA-Z0-9_-]+&a_bid=[a-zA-Z0-9_-]+$|^a_bid=[a-zA-Z0-9_-]+&a_aid=[a-zA-Z0-9_-]+$/D',$u['query']);
   if(!$approved)continue;
   $href='https://ehub.cz/system/scripts/click.php?'.http_build_query(array('a_aid'=>$q['a_aid'],'a_bid'=>$q['a_bid'],'desturl'=>$offer[1]),'','&',PHP_QUERY_RFC3986);
   $block.='<a class="se-btn se-btn-primary" href="'.esc_url($href).'" target="_blank" data-se-product-id="ctek-mxs-5-0" data-se-merchant="'.esc_attr($merchant).'" data-se-placement="ctek1676_editorial_offers" data-se-monetized="true" rel="sponsored nofollow noopener noreferrer">Ověřit cenu na '.esc_html($offer[0]).' →</a>';
   $tracked++;
 }
 $block.='</div>';
 if($tracked>0)$block.='<p style="font-size:.9em;margin:12px 0 0">Partnerské odkazy: při nákupu můžeme získat provizi. Battery.cz a Solar-Import.cz provozuje stejná společnost. Cenu a dostupnost ověřte přímo v obchodě.</p>';
 else $block.='<p style="font-size:.9em;margin:12px 0 0">Partnerská nabídka teď není ověřená. Informační odkazy na prodejce najdete níže v nákupním kontrolním seznamu.</p>';
 $block.='</section>';
 $pos=$m[0][0][1];return substr($content,0,$pos).$block.substr($content,$pos);
}
add_filter('the_content','solar_expert_ctek1676_cta_v1',34);
add_action('wp_footer',function(){
 $p=get_queried_object();if(!is_singular('post')||!($p instanceof WP_Post)||(int)$p->ID!==1676||$p->post_name!=='ctek-mxs-5-0-recenze')return;
 echo '<script id="se-ctek1676-cta-click-v1">document.addEventListener("click",function(e){if(!e.isTrusted)return;var a=e.target.closest&&e.target.closest("[data-se-ctek1676-cta-v1] a[data-se-product-id]");if(!a||!window.SolarExpertAnalytics)return;window.SolarExpertAnalytics.track("affiliate_click",{productId:a.dataset.seProductId,merchant:a.dataset.seMerchant,placement:a.dataset.sePlacement,monetized:true});});</script>';
},99);
