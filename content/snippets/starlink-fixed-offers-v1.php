/** Starlink Mini: three fixed PV component candidates with recovery budget. */
function solar_expert_starlink_fixed_offers_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='starlink-mini-na-chate-solarni-panel-baterie-mppt' || strpos($content,'data-se-starlink-fixed-offers-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Co konkrétně koupit a co nejprve ověřit\?\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $bases=get_option('solar_expert_affiliate_bases',array());
    $base=is_array($bases)&&isset($bases['vselektro-eu'])&&is_string($bases['vselektro-eu'])?$bases['vselektro-eu']:'';
    $u=wp_parse_url($base); $query=array();
    if(is_array($u)&&isset($u['query'])) parse_str($u['query'],$query);
    $approved=is_array($u)&&($u['scheme']??'')==='https'&&($u['host']??'')==='ehub.cz'&&($u['path']??'')==='/system/scripts/click.php'&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['port'])&&is_string($query['a_aid']??null)&&is_string($query['a_bid']??null)&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_aid'])&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_bid']);
    if(strpos($content,'data-se-starlink-power-budget-v1="1"')===false) return $content;
    $rows=array(
      array('epever-24v-100ah','EPEVER 25,6 V / 100 Ah','041039621','lifepo4-baterie-24v-100ah-epever-lfp2-56kwh25-6v-p65l2ev50/','2,56 kWh','P65L2EV50. Při 80 % využitelné energie poskytne 2 048 Wh; při návrhovém odběru 828 Wh/den přibližně 2,47 dne bez slunce.'),
      array('mppt-victron-100-30','Victron SmartSolar 100/30','090031301','solarni-regulator-victron-energy-smartsolar-30a/','30 A · 880 Wp při 24 V','Výrobce uvádí absolutní maximum PV Voc 100 V, max. PV Isc 35 A. Nepotvrzuje kompatibilitu bez kontroly pole a baterie.'),
      array('trina-385-de0905','Trina TSM-385DE09.05','090038511','fv-panel-385w-trina-solar-tsm-de09-05-full-black/','385 Wp · 770 Wp ve dvou kusech','Vmp 33,6 V, Voc 40,6 V, Isc 12,07 A při STC. Dva kusy jsou výkonový kandidát, nikoliv schválené zapojení.')
    );
    $block=<<<'HTML'
<section data-se-starlink-fixed-offers-v1="1" aria-labelledby="se-starlink-fixed-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-starlink-fixed-offers-v1] *{box-sizing:border-box}[data-se-starlink-fixed-offers-v1] .se-sf-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-starlink-fixed-offers-v1] .se-sf-card{display:flex;flex-direction:column;gap:8px;min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-starlink-fixed-offers-v1] .se-sf-card p{margin:0}[data-se-starlink-fixed-offers-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-starlink-fixed-offers-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Nákupní výběr · dlouhodobý provoz Starlink Mini</p>
<h2 id="se-starlink-fixed-title" style="margin:8px 0;color:#142e2b">Které konkrétní panely, baterii a MPPT prověřit pro chatu?</h2>
<p><strong>Pro nepřetržitý internet nestačí vyřešit jen dva dny baterie; pole musí zvládnout zároveň běžný odběr a doplnění zásoby.</strong> Pro model 30 W a 15% návrhovou rezervu (828 Wh/den, stejná energetická hranice jako výše) dává smysl prověřit 24V řešení s baterií kolem 2,5 kWh a polem přibližně 800 Wp. Níže jsou konkrétní komponenty jednoho prodejce, ne schválená sestava.</p>
<div class="se-sf-grid">
HTML;
    foreach($rows as $r) {
        $target='https://www.vselektro.eu/'.$r[3]; $href=$target;
        if($approved) $href='https://ehub.cz/system/scripts/click.php?'.http_build_query(array('a_aid'=>$query['a_aid'],'a_bid'=>$query['a_bid'],'desturl'=>$target),'','&',PHP_QUERY_RFC3986);
        $block.='<div class="se-sf-card"><strong style="font-size:1.1rem">'.esc_html($r[1]).'</strong><p style="font-weight:700;font-size:1.35rem;color:#205d53">'.esc_html($r[4]).'</p><p>'.esc_html($r[5]).'</p><small>Kat. č. '.esc_html($r[2]).'</small><a class="se-btn se-btn-primary se-offer" style="margin-top:auto" href="'.esc_url($href).'" data-se-product-id="'.esc_attr($r[0]).'" data-se-merchant="vselektro-eu" data-se-placement="starlink_fixed_editorial_offers" data-se-monetized="'.($approved?'true':'false').'" rel="sponsored nofollow noopener">Zobrazit u VSelektro →</a></div>';
    }
    $block.=<<<'HTML'
</div>
<p style="font-size:.92em">Konkrétní modely a parametry ověřeny v produktových popisech a dokumentaci. Aktuální cenu a dostupnost ověřte u prodejce; nejde o srovnání celého trhu. Odkazy mohou být partnerské; nákup za podmínek programu může přinést provizi.</p>
<h3 style="color:#142e2b">Jeden nebo dva panely? Rozhoduje i dobití po špatném počasí</h3>
<p>Stejný model jako výše: 828 Wh denně, 3 ekvivalentní hodiny slunce, souhrnný faktor 0,75 na stejné energetické hranici. Po dvou dnech bez slunce je deficit 1 656 Wh. Následující hodnoty jsou pouze ilustrace, nikoli předpověď výroby.</p>
<div class="se-sf-grid"><div class="se-sf-card"><strong>1 × 385 Wp</strong><p style="font-weight:700;color:#205d53;font-size:1.3rem">866 Wh/den</p><p>Přebytek pouze 38 Wh/den. Obnova rezervy přibližně 43 dní; malá odchylka počasí znamená deficit.</p></div><div class="se-sf-card"><strong>2 × 385 Wp</strong><p style="font-weight:700;color:#205d53;font-size:1.3rem">1 733 Wh/den</p><p>Přebytek asi 905 Wh/den, obnova rezervy přibližně 1,83 dne. Při jediné ekvivalentní hodině však výroba klesne na 578 Wh a zásoba se nedoplňuje.</p></div></div>
<p>Model nezohledňuje omezení nabíjecího proudu, volnou kapacitu, teplotu článků ani další odběr; pokud nejsou v souhrnném faktoru zahrnuté, připočtěte je. Na trvale dostupný internet v zimě plánujte nezávislou zálohu.</p>
<h3 style="color:#142e2b">Elektrická kontrola před nákupem</h3>
<p>Pro uvedený panel při STC mají dva kusy v sérii Voc 81,2 V a Isc 12,07 A; paralelně Voc 40,6 V a Isc 24,14 A. To jsou jen referenční hodnoty, nikoli doporučení zapojení. Návrhové Voc při nejnižší teplotě musí zůstat pod 100 V, návrhový Isc včetně příslušných korekcí pod limitem 35 A a provozní napětí Vmp musí stačit k nabíjení i v horku. Například nominální 33,6 V u paralelní varianty nemusí mít dostatečnou napěťovou rezervu proti nabité 24V baterii. Zkontrolujte také nabíjecí proud a profil, omezení BMS, teplotu, jištění, konektory, mechanickou konstrukci a pokyny výrobců. Nejde o montážní návod.</p>
<p><strong>Starlink nepřipojujte přímo k libovolné baterii ani slabému USB-C.</strong> Pro oficiální USB-C kabel požaduje Starlink 100 W PD (20 V / 5 A). U pevné sestavy použijte výrobcem povolenou napájecí cestu a ověřte její vstupní napěťový rozsah, ochrany, účinnost i automatické obnovení po výpadku. Běžný 60W USB-C port nestačí. Cena napájecího adaptéru a ochranných prvků není v kartách zahrnuta. Výběr a instalaci má potvrdit odborník.</p>
<p style="font-size:.9em">Zdroje: <a href="https://starlink.com/support/article/a7fe6525-5356-a837-48e6-33df176cdbc5">Starlink – podporované napájení</a> · <a href="https://www.victronenergy.com/media/pg/Manual_SmartSolar_MPPT_100-30__100-50/en/technical-specifications.html">Victron – technické specifikace</a> · <a href="https://www.epever.com/wp-content/uploads/2024/10/LFP2.56KWH25.6V-P65L2EV50-Manual-EN-V1.2.pdf">EPEVER – manuál</a>. Datasheet panelu TSM-DE09.05 je u přesného produktu výše.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/mppt-kalkulacka/">Ověřit parametry panelů a MPPT →</a><a class="se-btn" href="/vyber-baterii/">Přepočítat kapacitu baterie →</a><a href="/solarni-panel-pro-wifi-kameru-a-router-na-chate/#se-cabin-power-title">Napájení kamery a routeru</a></p>
</section>
HTML;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_starlink_fixed_offers_v1',21);
add_action('wp_footer',function(){
    $post=get_queried_object();
    if(!is_singular('post')||!($post instanceof WP_Post)||$post->post_name!=='starlink-mini-na-chate-solarni-panel-baterie-mppt') return;
    echo '<script id="se-starlink-fixed-offers-click-v1">document.addEventListener("click",function(e){if(!e.isTrusted)return;var a=e.target.closest&&e.target.closest("[data-se-starlink-fixed-offers-v1] a[data-se-product-id]");if(!a||!window.SolarExpertAnalytics)return;window.SolarExpertAnalytics.track("affiliate_click",{productId:a.dataset.seProductId,merchant:a.dataset.seMerchant,placement:a.dataset.sePlacement,monetized:a.dataset.seMonetized==="true"});});</script>';
},99);
