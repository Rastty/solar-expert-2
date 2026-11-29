/** Cabin continuous-load guide: four source-backed power component candidates. */
function solar_expert_cabin_power_offers_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || (int)$post->ID!==1626 || $post->post_name!=='solarni-panel-pro-wifi-kameru-a-router-na-chate' || strpos($content,'data-se-cabin-power-offers-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Kolik Wh denně spotřebuje router a IP kamera\?\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $bases=get_option('solar_expert_affiliate_bases',array());
    $base=is_array($bases)&&isset($bases['vselektro-eu'])&&is_string($bases['vselektro-eu'])?$bases['vselektro-eu']:'';
    $u=wp_parse_url($base); $query=array();
    if(is_array($u)&&isset($u['query'])) parse_str($u['query'],$query);
    $approved=is_array($u)&&($u['scheme']??'')==='https'&&($u['host']??'')==='ehub.cz'&&($u['path']??'')==='/system/scripts/click.php'&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['port'])&&is_string($query['a_aid']??null)&&is_string($query['a_bid']??null)&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_aid'])&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_bid']);
    if(strpos($content,'data-se-camera-autonomy-v1="1"')===false) return $content;
    $rows=array(
      array('epever-12v-100ah','EPEVER 12,8 V / 100 Ah','041039619','lifepo4-baterie-12v-100ah-epever-lfp1-28kwh12-8v-p65l2ev50/','1,28 kWh · 2,22 dne','Pro kompatibilní 12V systém. Na tři dny při modelové spotřebě nestačí.','9 108'),
      array('epever-24v-100ah','EPEVER 25,6 V / 100 Ah','041039621','lifepo4-baterie-24v-100ah-epever-lfp2-56kwh25-6v-p65l2ev50/','2,56 kWh · 4,44 dne','Pro kompatibilní 24V systém. Tři dny v modelu zvládne, pět nikoli.','17 535'),
      array('victron-smartsolar-100-30','Victron SmartSolar 100/30','090031301','solarni-regulator-victron-energy-smartsolar-30a/','440 / 880 Wp','Nominální FV výkon při 12 / 24 V, 30 A nabíjení, max. PV Isc 35 A.','3 444'),
      array('victron-smartsolar-100-50','Victron SmartSolar 100/50','090031303','solarni-regulator-victron-energy-mppt-smartsolar-100v-50a/','700 / 1 400 Wp','Nominální FV výkon při 12 / 24 V, 50 A nabíjení, max. PV Isc 60 A podle výrobce.','4 946')
    );
    $block=<<<'HTML'
<section data-se-cabin-power-offers-v1="1" aria-labelledby="se-cabin-power-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-cabin-power-offers-v1] *{box-sizing:border-box}[data-se-cabin-power-offers-v1] .se-cpo-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));gap:12px}[data-se-cabin-power-offers-v1] .se-cpo-card{display:flex;flex-direction:column;gap:8px;min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-cabin-power-offers-v1] .se-cpo-card p{margin:0}[data-se-cabin-power-offers-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-cabin-power-offers-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Nákupní výběr · nepřetržité napájení na chatě</p>
<h2 id="se-cabin-power-title" style="margin:8px 0;color:#142e2b">Konkrétní baterie a MPPT pro nepřetržité napájení routeru a kamery</h2>
<p><strong>Pro modelový odběr 461 Wh/den a tři dny bez výroby potřebujete alespoň 1,73 kWh nominální kapacity při 80% využití.</strong> Pokud chcete zůstat u 12 V, jedna 100Ah baterie nestačí. Při novém 24V návrhu má jeden 100Ah modul dvojnásobek energie, ale zařízení musí mít odpovídající napájení. Níže jsou konkrétní samostatní kandidáti od jednoho prodejce, nikoli schválená sestava.</p>
<h3 style="color:#142e2b">1. Vyberte kapacitu baterie podle autonomie</h3><div class="se-cpo-grid">
HTML;
    foreach($rows as $i=>$r) {
        if($i===2) $block.='</div><h3 style="color:#142e2b">2. Prověřte MPPT podle napětí baterie a pole</h3><div class="se-cpo-grid">';
        $target='https://www.vselektro.eu/'.$r[3]; $href=$target;
        if($approved) $href='https://ehub.cz/system/scripts/click.php?'.http_build_query(array('a_aid'=>$query['a_aid'],'a_bid'=>$query['a_bid'],'desturl'=>$target),'','&',PHP_QUERY_RFC3986);
        $price=gmdate('Y-m-d')<='2026-12-05'?'<p><strong>'.esc_html($r[6]).' Kč</strong> <small>vč. DPH · 29. 11. 2026</small></p>':'';
        $block.='<div class="se-cpo-card"><strong style="font-size:1.1rem">'.esc_html($r[1]).'</strong><p style="font-weight:700;font-size:1.35rem;color:#205d53">'.esc_html($r[4]).'</p><p>'.esc_html($r[5]).'</p>'.$price.'<small>Kat. č. '.esc_html($r[2]).'</small><a class="se-btn se-btn-primary se-offer" style="margin-top:auto" href="'.esc_url($href).'" data-se-product-id="'.esc_attr($r[0]).'" data-se-merchant="vselektro-eu" data-se-placement="cabin_power_editorial_offers" data-se-monetized="'.($approved?'true':'false').'" rel="sponsored nofollow noopener">Zobrazit u VSelektro →</a></div>';
    }
    $block.=<<<'HTML'
</div>
<p style="font-size:.92em">Ceny jsou datovaný snímek veřejných nabídek VSelektro z 29. 11. 2026, nikoli garantované ceny či skladové zásoby. Po 5. 12. se přestanou zobrazovat. Odkazy mohou být partnerské; nákup za podmínek programu může přinést provizi.</p>
<h3 style="color:#142e2b">3. Zvolte napájení s co nejnižší vlastní spotřebou</h3>
<p>Pro původní příkon 16 W po 24 hodinách (384 Wh/den na straně zařízení) porovnejte dvě čistě ilustrační napájecí cesty. Nejde o měření konkrétních výrobků. Uvažujeme samostatný klidový odběr, který v předpokládané účinnosti není započítán:</p>
<div class="se-cpo-grid"><div class="se-cpo-card"><strong>Kompatibilní DC/DC cesta</strong><p style="font-weight:700;color:#205d53;font-size:1.3rem">451 Wh/den</p><p>90 % účinnost při zátěži a 1 W vlastní odběr: 384 ÷ 0,9 + 24. Baterie 2,56 kWh při 80 % využití: asi 4,54 dne.</p></div><div class="se-cpo-card"><strong>Cesta přes 230 V</strong><p style="font-weight:700;color:#205d53;font-size:1.3rem">644 Wh/den</p><p>80 % celková účinnost měniče a adaptérů a 6,8 W vlastní odběr: 384 ÷ 0,8 + 163,2. Stejná baterie: asi 3,18 dne.</p></div></div>
<p>Modelový rozdíl činí přibližně 193 Wh/den. Změřte skutečný odběr na straně baterie včetně nočního provozu a MPPT. Pokud už měření nebo účinnost obsahuje vlastní spotřebu, nepřičítejte ji znovu. Tyto dvě varianty nahrazují původní model 461 Wh/den; nejde o další přirážku k němu.</p>
<p><strong>Pozor:</strong> jmenovité napětí baterie není stabilizované napětí pro elektroniku. Prověřte celé povolené vstupní napětí napájecího zdroje, výstupní toleranci, konektor, polaritu a PoE standard. U vyhřívaných LiFePO₄ může ohřev spotřebovat energii potřebnou k nabíjení; ověřte konkrétní BMS, teplotu článků a dostupný proud. Pro MPPT musí vyhovět Voc i v mrazu (oba modely nejvýše 100 V), návrhový Isc, Vmp, nabíjecí profil a proudy baterie. U 100/50 prodejce uvádí 35 A v popisu ochrany proti přepólování, výrobce uvádí max. PV Isc 60 A; vyžádejte potvrzení přesné revize a limitů. Nejde o návod k zapojení, ochrany a instalaci má posoudit odborník.</p>
<p style="font-size:.9em">Výrobní zdroje: <a href="https://www.epever.com/wp-content/uploads/2024/10/LFP1.28KWH12.8V-P65L2EV50-Manual-EN-V1.2.pdf">EPEVER 12V manuál</a> · <a href="https://www.epever.com/wp-content/uploads/2024/10/LFP2.56KWH25.6V-P65L2EV50-Manual-EN-V1.2.pdf">EPEVER 24V manuál</a> · <a href="https://www.victronenergy.com/media/pg/Manual_SmartSolar_MPPT_100-30__100-50/en/technical-specifications.html">Victron 100/30 a 100/50</a>.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/vyber-baterii/">Přepočítat baterii pro vlastní spotřebu →</a><a class="se-btn" href="/mppt-kalkulacka/">Ověřit parametry panelů a MPPT →</a><a href="/jakou-baterii-a-mppt-k-solarnim-panelum-800w/#se-800wp-offer-title">Komponenty pro 800 Wp</a></p>
</section>
HTML;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_cabin_power_offers_v1',21);
add_action('wp_footer',function(){
    $post=get_queried_object();
    if(!is_singular('post')||!($post instanceof WP_Post)||(int)$post->ID!==1626||$post->post_name!=='solarni-panel-pro-wifi-kameru-a-router-na-chate') return;
    echo '<script id="se-cabin-power-offers-click-v1">document.addEventListener("click",function(e){if(!e.isTrusted)return;var a=e.target.closest&&e.target.closest("[data-se-cabin-power-offers-v1] a[data-se-product-id]");if(!a||!window.SolarExpertAnalytics)return;window.SolarExpertAnalytics.track("affiliate_click",{productId:a.dataset.seProductId,merchant:a.dataset.seMerchant,placement:a.dataset.sePlacement,monetized:a.dataset.seMonetized==="true"});});</script>';
},99);
