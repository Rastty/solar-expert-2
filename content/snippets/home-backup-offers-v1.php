/** Current purchase alternatives on the already published premium home-backup article. */
function solar_expert_home_backup_offers_v1($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||$p->ID!==1664||$p->post_name!=='zalozni-zdroj-elektriny-pro-domacnost'||strpos($content,'data-se-home-backup-offers-v1')!==false)return $content;
 $pattern='~<h2\b[^>]*\bid="bezpecnost"[^>]*>[^<]+</h2>~u';
 if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1)return $content;
    $bases=get_option('solar_expert_affiliate_bases',array());
    $base=is_array($bases)&&isset($bases['vselektro-eu'])&&is_string($bases['vselektro-eu'])?$bases['vselektro-eu']:'';
    $u=wp_parse_url($base); $query=array();
    if(is_array($u)&&isset($u['query'])) parse_str($u['query'],$query);
    $approved=is_array($u)&&($u['scheme']??'')==='https'&&($u['host']??'')==='ehub.cz'&&($u['path']??'')==='/system/scripts/click.php'&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['port'])&&is_string($query['a_aid']??null)&&is_string($query['a_bid']??null)&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_aid'])&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_bid']);


 $rows=array(
 array('vselektro-sinus-ups-800-55ah','VOLT SINUS UPS 800 + 55 Ah','032035902','zalozni-zdroj-500w-sinus-ups-800-55ah/','500 W / 800 VA · vestavěná AGM','5,6 h / 2,6 h','Kompaktní záloha kompatibilního spotřebiče. Výrobce EAN 5904100450121; při přepnutí může dojít k obrácení polarity výstupu.'),
 array('vselektro-sinuspro-2000e-120ah','VOLT SinusPRO 2000 E + 120 Ah','031016982','zalozni-zdroj-1250w-sinuspro-2000e-plus-aku-120ah/','1 250 W / 2 000 VA · externí GEL','12,1 h / 5,7 h','Větší zásoba energie a výkonová rezerva, nikoliv automatická záloha celého domu. Řada E je určena pro podporované olověné baterie.')
 );
 $block='<section data-se-home-backup-offers-v1="1" aria-labelledby="se-home-backup-offers-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55"><style>[data-se-home-backup-offers-v1] *{box-sizing:border-box}[data-se-home-backup-offers-v1] .se-hbo-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-home-backup-offers-v1] .se-hbo-card{display:flex;flex-direction:column;min-width:0;gap:8px;padding:14px;background:#fff;border:1px solid #c9ddd9;border-radius:12px;overflow-wrap:anywhere}[data-se-home-backup-offers-v1] a.se-btn{display:inline-flex;align-items:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;margin-top:auto}[data-se-home-backup-offers-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style><p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Aktuální nákupní výběr · dva rozdílné zdroje</p><h3 id="se-home-backup-offers-title" style="margin:8px 0;color:#142e2b">Dvě konkrétní sestavy pro zálohu jednotlivých spotřebičů</h3><p>Původní sestavy SinusPRO 800 E s 55 a 120 Ah nebylo při kontrole 6. 12. 2026 možné u prodejce objednat. Níže jsou alternativy s odlišným zdrojem, u kterých prodejce v kontrolovaném výpisu uváděl dostupnost. Stav se může změnit; ověřte přesné provedení, cenu a kompatibilitu.</p><div class="se-hbo-grid">';
 foreach($rows as $r){
 $target='https://www.vselektro.eu/'.$r[3];$href=$target;
 if($approved)$href='https://ehub.cz/system/scripts/click.php?'.http_build_query(array('a_aid'=>$query['a_aid'],'a_bid'=>$query['a_bid'],'desturl'=>$target),'','&',PHP_QUERY_RFC3986);
 $block.='<div class="se-hbo-card"><strong>'.esc_html($r[1]).'</strong><p style="margin:0">'.esc_html($r[4]).'</p><strong style="color:#205d53">'.esc_html($r[5]).'</strong><small>Model výdrže při 40 W / 100 W AC</small><p style="margin:0">'.esc_html($r[6]).'</p><small>Kat. č. '.esc_html($r[2]).'</small><a class="se-btn se-btn-primary" href="'.esc_url($href).'" data-se-deal-id="'.esc_attr($r[0]).'" data-se-merchant="vselektro-eu" data-se-placement="home_backup_editorial_offers" data-se-monetized="'.($approved?'true':'false').'" rel="sponsored nofollow noopener">Ověřit cenu a dostupnost →</a></div>';
 }
 $block.='</div><p><strong>Metodika:</strong> oba příklady počítají s 12 V nominálně, 50 % využitelné energie olověné baterie, 90 % účinnosti a hypotetickým samostatným klidovým odběrem 15 W. To není naměřená spotřeba těchto zdrojů. Při 40 W je modelový odběr z baterie 59,4 W, při 100 W 126,1 W. Zásoba 330/720 Wh tedy odpovídá uvedeným časům; vyšší jmenovitý výkon měniče nezvyšuje energii baterie. Ani větší příklad nepokrývá model celé domácnosti z kapitoly 3 na jeden den.</p><p>Primární údaje: <a href="https://voltpolska.pl/produkty/sinus-ups-800-aku-55ah-500-800w-zasilacz-awaryjny/">VOLT SINUS UPS 800</a> a <a href="https://voltpolska.pl/produkty/sinus-pro-2000-e-12-230v-1600-2000w-zasilacz-awaryjny/">VOLT SinusPRO 2000 E</a>. Zkontrolujte skutečný klidový odběr, rozběh, dobu přepnutí, povolenou chemii a kompatibilitu zejména s fázově citlivými kotli; nezávislé bezpečnostní ochrany vytápění zůstávají nezbytné. <a href="/zalozni-zdroj-pro-obehove-cerpadlo/#se-urc-title">Přepočítat vlastní odběr a baterii</a>.</p><p style="font-size:.9em">Jde o dvě nabídky jednoho prodejce, nikoli výsledek laboratorního testu ani žebříček trhu. Odkazy mohou být partnerské; nákup za podmínek programu může přinést provizi.</p></section>';
 $pos=$m[0][0][1];return substr($content,0,$pos).$block.substr($content,$pos);
}
add_filter('the_content','solar_expert_home_backup_offers_v1',34);
add_action('wp_footer',function(){
 $p=get_queried_object();if(!is_singular('post')||!($p instanceof WP_Post)||$p->ID!==1664||$p->post_name!=='zalozni-zdroj-elektriny-pro-domacnost')return;
 echo '<script id="se-home-backup-offers-click-v1">document.addEventListener("click",function(e){if(!e.isTrusted)return;var a=e.target.closest&&e.target.closest("[data-se-home-backup-offers-v1] a[data-se-deal-id]");if(!a||!window.SolarExpertAnalytics)return;window.SolarExpertAnalytics.track("bundle_deal_click",{dealId:a.dataset.seDealId,merchant:a.dataset.seMerchant,placement:a.dataset.sePlacement,monetized:a.dataset.seMonetized==="true"});});</script>';
},99);
