/** 400Wp battery guide: two exact merchant offers, separate power and energy checks. */
function solar_expert_battery400_offers_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content) || strlen($content)>600000) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='jakou-baterii-k-solarnimu-panelu-400w' || strpos($content,'data-se-battery400-offers-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Co musí zvládnout MPPT regulátor pro 400 W\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $old='<a class="se-btn se-btn-primary" href="/vyber-baterii/?scenario=panel400">Otevřít model 400 W v Battery Selectoru →</a>';
    $new='<a class="se-btn se-btn-primary" data-se-b400-direct-calculator-v1="1" style="min-height:44px;white-space:normal" href="#se-b400-recharge-title">Spočítat kapacitu a dobíjení pro vlastní spotřebu →</a>';
    // Never disturb existing offer cards if the native opening anchor changes.
    if(substr_count($content,$old)===1){
        $content=str_replace($old,$new,$content);
        if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1)return $content;
    }
    $bases=get_option('solar_expert_affiliate_bases',array());
    $base=is_array($bases)&&isset($bases['vselektro-eu'])&&is_string($bases['vselektro-eu'])?$bases['vselektro-eu']:'';
    $u=wp_parse_url($base); $query=array();
    if(is_array($u)&&isset($u['query'])) parse_str($u['query'],$query);
    $approved=is_array($u)&&($u['scheme']??'')==='https'&&($u['host']??'')==='ehub.cz'&&($u['path']??'')==='/system/scripts/click.php'&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['port'])&&is_string($query['a_aid']??null)&&is_string($query['a_bid']??null)&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_aid'])&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_bid']);


    $rows=array(
      array('epever-12v-100ah','12,8 V / 100 Ah','041039619','lifepo4-baterie-12v-100ah-epever-lfp1-28kwh12-8v-p65l2ev50/','1,28 kWh','1,32 dne','468 W','10,4 V','LFP1.28KWH12.8V-P65L2EV50'),
      array('epever-24v-100ah','25,6 V / 100 Ah','041039621','lifepo4-baterie-24v-100ah-epever-lfp2-56kwh25-6v-p65l2ev50/','2,56 kWh','2,63 dne','936 W','20,8 V','LFP2.56KWH25.6V-P65L2EV50')
    );
    $block='<section data-se-battery400-offers-v1="1" aria-labelledby="se-battery400-offer-title" style="margin:22px 0;padding:clamp(16px,4vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.6"><p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Nákupní výběr · 400 Wp</p><h2 id="se-battery400-offer-title" style="margin:8px 0;color:#142e2b">Dvě konkrétní baterie k 400W panelu: kterou prověřit?</h2><p><strong>Pro stávající 12V sestavu zvažte 12,8V baterii, pro kompatibilní 24V systém větší 25,6V variantu.</strong> Obě jsou 100Ah LiFePO₄, ale druhá má dvojnásobnou nominální energii. Jsou to kandidáti ke kontrole, nikoli potvrzená kompatibilita s libovolným panelem, MPPT nebo měničem.</p><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:12px">';
    foreach($rows as $r) {
        $target='https://www.vselektro.eu/'.$r[3]; $href=$target;
        if($approved) $href='https://ehub.cz/system/scripts/click.php?'.http_build_query(array('a_aid'=>$query['a_aid'],'a_bid'=>$query['a_bid'],'desturl'=>$target),'','&',PHP_QUERY_RFC3986);
        $block.='<div style="background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;display:flex;flex-direction:column;gap:8px"><strong>EPEVER '.esc_html($r[1]).'</strong><span style="font-size:1.35rem;font-weight:700;color:#205d53">'.esc_html($r[4]).'</span><small style="overflow-wrap:anywhere">'.esc_html($r[8]).'</small><p style="margin:0">Modelově '.esc_html($r[5]).' při 700 Wh AC denně bez zvlášť započtené vlastní spotřeby měniče. Trvalý vybíjecí proud 50 A dle manuálu.</p><p style="margin:0">Ilustrační horní hranice AC výkonu z proudu při '.esc_html($r[7]).' a 90% účinnosti: '.esc_html($r[6]).'. Není to doporučený provozní výkon ani záruka rozběhu.</p><small>Kat. č. '.esc_html($r[2]).' · cenu a sklad ověřte u prodejce</small><a class="se-btn se-btn-primary se-offer" style="margin-top:auto" href="'.esc_url($href).'" data-se-product-id="'.esc_attr($r[0]).'" data-se-merchant="vselektro-eu" data-se-placement="battery400_editorial_offers" data-se-monetized="'.($approved?'true':'false').'" rel="sponsored nofollow noopener">Zobrazit u VSelektro →</a></div>';
    }
    $block.='</div><p style="font-size:.9em">Jde o nabídky jednoho prodejce, ne srovnání celého trhu. Ve veřejných výpisech se ceny mohou lišit, proto je zde neuvádíme. Odkazy mohou být partnerské; nákup za podmínek programu může přinést provizi.</p><h3 style="color:#142e2b">Kdy přestane stačit 100 Ah?</h3><p>V modelu 700 Wh denně na výstupu 230 V a účinnosti 90 % je odběr z baterie 778 Wh/den. Pokud navíc uvažujeme samostatný klidový odběr 15 W po celých 24 h, je konzervativní součet 1 138 Wh/den. Nejde o změřenou charakteristiku měniče; pokud je vlastní odběr už zahrnut v měření nebo účinnosti, nezapočítejte jej dvakrát.</p><div role="region" aria-label="Modelová autonomie baterie" tabindex="0" style="overflow-x:auto;background:#fff;border:1px solid #c9ddd9;border-radius:8px"><table style="width:100%;min-width:420px;margin:0"><thead><tr style="background:#205d53;color:#fff"><th scope="col">Model odběru</th><th scope="col">1 den, nominálně</th><th scope="col">2 dny, nominálně</th></tr></thead><tbody><tr><th scope="row">700 Wh AC, 90 %</th><td>0,97 kWh</td><td>1,94 kWh</td></tr><tr><th scope="row">Navíc 15 W × 24 h</th><td>1,42 kWh</td><td>2,84 kWh</td></tr></tbody></table></div><p>Při modelovém využití 80 % nestačí ani jedna z uvedených baterií na dva dny s dodatečným klidovým odběrem. Ani větší baterie však neřeší dlouhodobý deficit výroby. Při 400 Wp a třech ekvivalentních hodinách s faktorem 0,75 získáte v ilustračním dni 900 Wh využitelné energie; potřebujete porovnat energii na stejné straně systému, včetně skutečných ztrát. V zimě počítejte i energii spotřebovanou ohřevem akumulátoru.</p><h3 style="color:#142e2b">Proč nepočítat s 150 A?</h3><p>Výrobce 12V modulu v manuálu V1.2 uvádí 50 A trvale a 150 A pouze 30 minut; podobný trvalý limit je doložen i pro 24V modul. Maximální reklamní proud není trvalý proud BMS. Rozhoduje přesná revize a povolený pracovní rozsah. Ověřte nabíjecí profil, dovolený proud, chování vyhřívání, teplotu článků a ochrany; nikdy neobcházejte BMS. Primární zdroje: <a href="https://www.epever.com/wp-content/uploads/2024/10/LFP1.28KWH12.8V-P65L2EV50-Manual-EN-V1.2.pdf" rel="noopener">12V manuál V1.2</a> · <a href="https://www.epever.com/wp-content/uploads/2024/10/LFP2.56KWH25.6V-P65L2EV50-Manual-EN-V1.1.pdf" rel="noopener">24V manuál V1.1</a>.</p><p style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:0"><a class="se-btn se-btn-primary" href="/jak-vybrat-mppt-regulator-pro-400w-panel/#se-mppt-offer-title">Porovnat konkrétní MPPT →</a><a class="se-btn" href="#se-b400-recharge-title" style="min-height:44px;white-space:normal">Přepočítat vlastní spotřebu v tomto článku →</a><a class="se-btn" data-se-b400-100ah-handoff-v1="1" href="/lifepo4-baterie-12v-100ah-srovnani/#se-lfp100-offers-title" style="min-height:44px;white-space:normal">Porovnat další 12V/100Ah baterie →</a><a class="se-btn" href="/jakou-baterii-a-mppt-k-solarnim-panelum-800w/#se-800wp-offer-title">Pro dva panely 400 W →</a></p></section>';
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_battery400_offers_v1',20);
/** Keep the separate existing recharge calculator's manual selector link honest. */
add_filter('the_content',function($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content))return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||$p->post_name!=='jakou-baterii-k-solarnimu-panelu-400w'||strpos($content,'data-se-battery400-recharge-v1="1"')===false)return $content;
 $old='<a href="/vyber-baterii/?scenario=panel400">Prověřit napětí a proud</a>';
 $new='<a href="/vyber-baterii/">Prověřit napětí a proud – vlastní zadání</a>';
 return substr_count($content,$old)===1?str_replace($old,$new,$content):$content;
},24);
add_action('wp_footer',function(){
    $post=get_queried_object();
    if(!is_singular('post')||!($post instanceof WP_Post)||$post->post_name!=='jakou-baterii-k-solarnimu-panelu-400w') return;
    echo '<script id="se-battery400-offers-click-v1">document.addEventListener("click",function(e){if(!e.isTrusted)return;var a=e.target.closest&&e.target.closest("[data-se-battery400-offers-v1] a[data-se-product-id]");if(!a||!window.SolarExpertAnalytics)return;window.SolarExpertAnalytics.track("affiliate_click",{productId:a.dataset.seProductId,merchant:a.dataset.seMerchant,placement:a.dataset.sePlacement,monetized:a.dataset.seMonetized==="true"});});</script>';
},99);
