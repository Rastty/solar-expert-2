/** Well pump guide: two inverter candidates and motor starting current model. */
function solar_expert_well_pump_inverter_offers_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || (int)$post->ID!==1641 || $post->post_name!=='solarni-cerpadlo-do-studny-bez-elektriny' || strpos($content,'data-se-well-pump-inverter-offers-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Kolik elektřiny spotřebuje čerpadlo za den\?\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $bases=get_option('solar_expert_affiliate_bases',array());
    $base=is_array($bases)&&isset($bases['vselektro-eu'])&&is_string($bases['vselektro-eu'])?$bases['vselektro-eu']:'';
    $u=wp_parse_url($base); $query=array();
    if(is_array($u)&&isset($u['query'])) parse_str($u['query'],$query);
    $approved=is_array($u)&&($u['scheme']??'')==='https'&&($u['host']??'')==='ehub.cz'&&($u['path']??'')==='/system/scripts/click.php'&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['port'])&&is_string($query['a_aid']??null)&&is_string($query['a_bid']??null)&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_aid'])&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_bid']);
    if(strpos($content,'data-se-well-pump-hydraulic-v1="1"')===false) return $content;
    $rows=array(
      array('inverter-carspa-px1200-24','CarSpa PX1200-24','02235500','menic-napeti-carspa-px1200-24-24v-230v-plus-usb-1200w-cista-sinusovka/','1 200 W · špička 2 400 W','Menší kandidát. Plný jmenovitý výkon odpovídá v modelu 64 A z baterie; při špičce 128 A.'),
      array('inverter-carspa-p2000u-24','CarSpa P2000U-24','022009500','menic-napeti-carspa-p2000-24v-230v-2000w-sinus-usb/','2 000 W · špička 4 000 W','Větší kandidát. Plný jmenovitý výkon odpovídá v modelu 107 A; při špičce 214 A. Vyžaduje odpovídající bateriovou banku.')
    );
    $block=<<<'HTML'
<section data-se-well-pump-inverter-offers-v1="1" aria-labelledby="se-well-inverter-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-well-pump-inverter-offers-v1] *{box-sizing:border-box}[data-se-well-pump-inverter-offers-v1] .se-wio-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-well-pump-inverter-offers-v1] .se-wio-card{display:flex;flex-direction:column;gap:8px;min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-well-pump-inverter-offers-v1] .se-wio-card p{margin:0}[data-se-well-pump-inverter-offers-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-well-pump-inverter-offers-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Nákupní výběr · existující čerpadlo 230 V</p>
<h2 id="se-well-inverter-title" style="margin:8px 0;color:#142e2b">Jaký měnič pro čerpadlo do studny? 1 200 W nebo 2 000 W</h2>
<p><strong>Měnič vybírejte podle skutečného příkonu, zdánlivého výkonu a rozběhu čerpadla, nikoliv pouze podle výkonu na štítku motoru.</strong> Pokud už máte funkční čerpadlo 230 V a výrobce umožňuje provoz z měniče, jsou následující dva modely s čistým sinusem kandidáty k ověření. Pro nový hluboký vrt může být vhodnější specializovaný solární pohon s nádrží, popsaný výše.</p>
<div class="se-wio-grid">
HTML;
    foreach($rows as $r) {
        $target='https://www.vselektro.eu/'.$r[3]; $href=$target;
        if($approved) $href='https://ehub.cz/system/scripts/click.php?'.http_build_query(array('a_aid'=>$query['a_aid'],'a_bid'=>$query['a_bid'],'desturl'=>$target),'','&',PHP_QUERY_RFC3986);
        $block.='<div class="se-wio-card"><strong style="font-size:1.1rem">'.esc_html($r[1]).'</strong><p style="font-weight:700;font-size:1.3rem;color:#205d53">'.esc_html($r[4]).'</p><p>'.esc_html($r[5]).'</p><small>Kat. č. '.esc_html($r[2]).' · 24 V DC / 230 V AC</small><a class="se-btn se-btn-primary se-offer" style="margin-top:auto" href="'.esc_url($href).'" data-se-product-id="'.esc_attr($r[0]).'" data-se-merchant="vselektro-eu" data-se-placement="well_pump_inverter_editorial_offers" data-se-monetized="'.($approved?'true':'false').'" rel="sponsored nofollow noopener">Zobrazit u VSelektro →</a></div>';
    }
    $block.=<<<'HTML'
</div>
<p style="font-size:.92em">Výkony podle výrobce a přesných produktových popisů prodejce. Délku povolené špičky a kompatibilitu s konkrétním motorem je nutné ověřit, aktuální cenu a dostupnost zjistíte u prodejce. Nejde o srovnání celého trhu. Odkazy mohou být partnerské; nákup za podmínek programu může přinést provizi.</p>
<h3 style="color:#142e2b">Příklad čerpadla s příkonem 750 W: energie versus rozběh</h3>
<p>Uvažujme měřený činný příkon 750 W při běhu, 45 minut provozu denně a hypotetickou účinnost měniče 90 %. Spotřeba je 562,5 Wh na výstupu, přibližně 625 Wh z baterie za den bez dalších odběrů. Při dvou dnech bez slunce a 80% využití baterie vychází nejméně 1,56 kWh nominální kapacity. Klidový odběr měniče, ovládání, chlad a další spotřebiče mohou požadavek zvýšit. Například samostatný klidový odběr 10 W po zbývajících 23,25 h zvýší denní spotřebu na asi 858 Wh, dvoudenní požadavek na 2,14 kWh.</p>
<div class="se-wio-grid"><div class="se-wio-card"><strong>Běžný provoz 750 W</strong><p style="font-weight:700;color:#205d53;font-size:1.3rem">40 A</p><p>750 ÷ (20,8 × 0,9), modelové napětí baterie pod zatížením.</p></div><div class="se-wio-card"><strong>Ilustrační rozběh 2 250 W</strong><p style="font-weight:700;color:#205d53;font-size:1.3rem">120 A</p><p>Hypotetický trojnásobný činný příkon, nikoli měření nebo univerzální násobek.</p></div><div class="se-wio-card"><strong>Ilustrační rozběh 3 000 W</strong><p style="font-weight:700;color:#205d53;font-size:1.3rem">160 A</p><p>Hypotetický čtyřnásobný činný příkon. Přesahuje uváděnou 2 400W špičku menšího měniče.</p></div></div>
<p>Výpočty proudu jsou orientační pro činný výkon, při stejném hypotetickém napětí a účinnosti i v rozběhu. Motor může vyžadovat vyšší zdánlivý výkon (VA) a rozběhový proud AC; z údaje ve wattech nelze odvodit dobu rozběhu, účiník ani vhodnost měniče. Vyžádejte si rozběhový proud, dobu špičky, povolené zatížení měniče ve VA, teplotní derating a pokles napětí baterie. Nepoužívejte 20,8 V jako doporučenou mez odpojení, je pouze ilustrativní výpočet.</p>
<h3 style="color:#142e2b">Proč nemusí stačit jedna 100Ah baterie?</h3>
<p>Například EPEVER 25,6 V / 100 Ah má 2,56 kWh nominálně a podle manuálu trvalý vybíjecí proud 50 A. Energeticky může v uvedeném modelu pokrýt dva dny, ale ani trvalý limit 50 A, ani časově omezený vyšší proud samy o sobě nepotvrzují bezpečný start motoru. Při 20,8 V a 90% účinnosti odpovídá 50 A pouze 936 W činného AC výkonu. Dva nebo více modulů posuzujte výhradně v konfiguraci povolené výrobcem, s kontrolou proudového sdílení, BMS, ochranných prvků a kabeláže. Nepřemosťujte ochrany.</p>
<p style="font-size:.9em">Výrobní zdroje: <a href="https://carspa.cc/px1200-1200w-pure-sine-wave-power-inverter-with-lcd-and-rs485-port/">CarSpa PX1200</a> · <a href="https://carspa.cc/p2000-2000-watts-pure-sine-wave-power-inverter-with-usb-port/">CarSpa P2000U</a> · <a href="https://www.epever.com/wp-content/uploads/2024/10/LFP2.56KWH25.6V-P65L2EV50-Manual-EN-V1.2.pdf">EPEVER manuál</a>.</p>
<p>U instalace u vody musí kvalifikovaný odborník posoudit napájecí soustavu, ochranu před úrazem, uzemnění, vhodnost ochranných přístrojů a prostředí. Před nákupem ověřte také vydatnost studny, ochranu proti chodu nasucho a skutečný průtok při dopravní výšce. Není to schválení sestavy ani návod k zapojení.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/vyber-menice/">Přepočítat výkon měniče →</a><a class="se-btn" href="/vyber-baterii/">Prověřit proud a kapacitu baterie →</a><a href="/jakou-baterii-k-menici-2000w/">Baterie pro měnič 2 000 W</a></p>
</section>
HTML;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_well_pump_inverter_offers_v1',21);
add_action('wp_footer',function(){
    $post=get_queried_object();
    if(!is_singular('post')||!($post instanceof WP_Post)||(int)$post->ID!==1641||$post->post_name!=='solarni-cerpadlo-do-studny-bez-elektriny') return;
    echo '<script id="se-well-pump-inverter-offers-click-v1">document.addEventListener("click",function(e){if(!e.isTrusted)return;var a=e.target.closest&&e.target.closest("[data-se-well-pump-inverter-offers-v1] a[data-se-product-id]");if(!a||!window.SolarExpertAnalytics)return;window.SolarExpertAnalytics.track("affiliate_click",{productId:a.dataset.seProductId,merchant:a.dataset.seMerchant,placement:a.dataset.sePlacement,monetized:a.dataset.seMonetized==="true"});});</script>';
},99);
