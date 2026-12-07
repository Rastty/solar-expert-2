/** Staged 100Ah buyer offers; activate only after native post publication and exact post identity verification. */
function solar_expert_lfp100_offers_v1($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||(int)$p->ID!==1665||$p->post_name!=='lifepo4-baterie-12v-100ah-srovnani'||strpos($content,'se-lfp100-guide')===false||strpos($content,'data-se-lfp100-offers-v1')!==false)return $content;
 $pattern='~<h2\b[^>]*\bid="nakup"[^>]*>[^<]+</h2>~u';
 if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1)return $content;
    $bases=get_option('solar_expert_affiliate_bases',array());
    $base=is_array($bases)&&isset($bases['vselektro-eu'])&&is_string($bases['vselektro-eu'])?$bases['vselektro-eu']:'';
    $u=wp_parse_url($base); $query=array();
    if(is_array($u)&&isset($u['query'])) parse_str($u['query'],$query);
    $approved=is_array($u)&&($u['scheme']??'')==='https'&&($u['host']??'')==='ehub.cz'&&($u['path']??'')==='/system/scripts/click.php'&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['port'])&&is_string($query['a_aid']??null)&&is_string($query['a_bid']??null)&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_aid'])&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_bid']);


 // Rewrite only the exact existing Sunstone seller anchor if the approved mapping exists.
 $original=$content;
 $sunstone='https://www.vselektro.eu/lifepo4-baterie-12v-100ah-sunstone-power-slpo12-100n/';
 if($approved){
  $patternSeller='~<a\\b([^>]*?)href=(["\'])'.preg_quote($sunstone,'~').'\\2([^>]*)>~i';
  $mapped='https://ehub.cz/system/scripts/click.php?'.http_build_query(array('a_aid'=>$query['a_aid'],'a_bid'=>$query['a_bid'],'desturl'=>$sunstone),'','&',PHP_QUERY_RFC3986);
  $content=preg_replace_callback($patternSeller,function($m)use($mapped){
   $attrs=$m[1].$m[3];
   $attrs=preg_replace('~\\s+rel\\s*=\\s*(["\']).*?\\1~i','',$attrs);
   return '<a'.$attrs.' href="'.esc_url($mapped).'" rel="sponsored nofollow noopener">';
  },$content);
  if(!is_string($content))return $original;
  if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1)return $original;
 }
 $rows=array(
 array('epever-12v-100ah','EPEVER P65L2EV50','041039619','lifepo4-baterie-12v-100ah-epever-lfp1-28kwh12-8v-p65l2ev50/','50 A trvale · ohřev dle výrobce','Před objednávkou ověřte sklad, přesnou revizi, trvalý proud BMS a podmínky ohřevu. Údaj o maximálním proudu není trvalý limit.'),
 array('sunstone-slpo12-100n','Sunstone SLPO12-100N','041039601','lifepo4-baterie-12v-100ah-sunstone-power-slpo12-100n/','50 A jmenovitě · 100 A maximum','Ověřte skutečný termín dodání a revizi. Ohřev není potvrzen; maximální proud nenahrazuje doložený trvalý odběr.')
 );
 $block='<section data-se-lfp100-offers-v1="1" aria-labelledby="se-lfp100-offers-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55"><style>[data-se-lfp100-offers-v1] *{box-sizing:border-box}[data-se-lfp100-offers-v1] .se-lfo-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-lfp100-offers-v1] .se-lfo-card{display:flex;flex-direction:column;min-width:0;gap:8px;padding:14px;background:#fff;border:1px solid #c9ddd9;border-radius:12px;overflow-wrap:anywhere}[data-se-lfp100-offers-v1] a.se-btn{display:inline-flex;align-items:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;margin-top:auto}[data-se-lfp100-offers-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style><h3 id="se-lfp100-offers-title" style="margin:8px 0;color:#142e2b">Kde prověřit dvě konkrétní baterie 12,8 V / 100 Ah?</h3><p>Oba modely mají stejnou jmenovitou energii 1,28 kWh. Aktuální sklad ani ceny nemáme potvrzené. Starší výpisy se v dostupnosti Sunstone rozcházejí, proto žádný model neoznačujeme jako skladem. Porovnejte skutečnou cenu, podmínky a kompatibilitu. Victron zůstává technickou referencí bez potvrzené přímé provizní nabídky.</p><div class="se-lfo-grid">';
 foreach($rows as $r){
 $target='https://www.vselektro.eu/'.$r[3];$href=$target;
 if($approved)$href='https://ehub.cz/system/scripts/click.php?'.http_build_query(array('a_aid'=>$query['a_aid'],'a_bid'=>$query['a_bid'],'desturl'=>$target),'','&',PHP_QUERY_RFC3986);
 $block.='<div class="se-lfo-card"><strong>'.esc_html($r[1]).'</strong><p style="margin:0">'.esc_html($r[4]).'</p><p style="margin:0">'.esc_html($r[5]).'</p><small>Kat. č. '.esc_html($r[2]).'</small><a class="se-btn se-btn-primary" href="'.esc_url($href).'" data-se-product-id="'.esc_attr($r[0]).'" data-se-merchant="vselektro-eu" data-se-placement="lfp100_editorial_offers" data-se-monetized="'.($approved?'true':'false').'" rel="sponsored nofollow noopener">'.($r[0]==='sunstone-slpo12-100n'?'Ověřit cenu a termín dodání →':'Ověřit cenu a dostupnost →').'</a></div>';
 }
 $block.='</div><p style="font-size:.9em">Dvě nabídky jednoho prodejce, nikoli dva nezávislé obchody. Tyto nákupní karty jsou samostatným partnerským umístěním; odkazy na schváleného prodejce v hlavním textu používají stejné partnerské směrování, pokud je dostupné. Nákup přes platný partnerský odkaz může přinést provizi. Nejvyšší proud není doporučený trvalý odběr a žádná nabídka není potvrzením kompatibility s konkrétním měničem.</p></section>';
 $pos=$m[0][0][1];return substr($content,0,$pos).$block.substr($content,$pos);
}
add_filter('the_content','solar_expert_lfp100_offers_v1',34);
add_action('wp_footer',function(){
 $p=get_queried_object();if(!is_singular('post')||!($p instanceof WP_Post)||(int)$p->ID!==1665||$p->post_name!=='lifepo4-baterie-12v-100ah-srovnani')return;
 echo '<script id="se-lfp100-offers-click-v1">document.addEventListener("click",function(e){if(!e.isTrusted)return;var a=e.target.closest&&e.target.closest("[data-se-lfp100-offers-v1] a[data-se-product-id]");if(!a||!window.SolarExpertAnalytics)return;window.SolarExpertAnalytics.track("affiliate_click",{productId:a.dataset.seProductId,merchant:a.dataset.seMerchant,placement:a.dataset.sePlacement,monetized:a.dataset.seMonetized==="true"});});</script>';
},99);
