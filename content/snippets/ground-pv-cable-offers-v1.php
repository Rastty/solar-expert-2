/** Ground PV guide: cable voltage-drop comparison and two conditional merchant candidates. */
function solar_expert_ground_pv_cable_offers_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='fotovoltaika-na-pozemku' || strpos($content,'data-se-ground-pv-cable-offers-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Kabelová trasa a ztráty\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $bases=get_option('solar_expert_affiliate_bases',array());
    $base=is_array($bases)&&isset($bases['vselektro-eu'])&&is_string($bases['vselektro-eu'])?$bases['vselektro-eu']:'';
    $u=wp_parse_url($base); $query=array();
    if(is_array($u)&&isset($u['query'])) parse_str($u['query'],$query);
    $approved=is_array($u)&&($u['scheme']??'')==='https'&&($u['host']??'')==='ehub.cz'&&($u['path']??'')==='/system/scripts/click.php'&&!isset($u['user'])&&!isset($u['pass'])&&!isset($u['port'])&&is_string($query['a_aid']??null)&&is_string($query['a_bid']??null)&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_aid'])&&preg_match('/^[a-zA-Z0-9_-]+$/D',$query['a_bid']);
    $rows=array(
      array('pv-cable-pair-20m-4mm2','2 × 4 mm² · 20 m','090030158','solarni-kabely-h1z2z2-k-s-konektory-mc4-mc4/','2,04 V','20,4 W','5,09 Ω/km'),
      array('pv-cable-pair-20m-6mm2','2 × 6 mm² · 20 m','090030159','solarni-kabely-h1z2z2-k-s-konektory-mc4-mc4-20metru-2-6mm/','1,36 V','13,6 W','3,39 Ω/km')
    );
    $block=<<<'HTML'
<section data-se-ground-pv-cable-offers-v1="1" aria-labelledby="se-ground-cable-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-ground-pv-cable-offers-v1] *{box-sizing:border-box}[data-se-ground-pv-cable-offers-v1] .se-gc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-ground-pv-cable-offers-v1] .se-gc-card{display:flex;flex-direction:column;gap:8px;min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-ground-pv-cable-offers-v1] .se-gc-card p{margin:0}[data-se-ground-pv-cable-offers-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-ground-pv-cable-offers-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktický návrh · vzdálenost panelů od domu</p>
<h2 id="se-ground-cable-title" style="margin:8px 0;color:#142e2b">Solární kabel 4 nebo 6 mm²: úbytek napětí na 20 metrech</h2>
<p><strong>Při stejné délce a proudu má 6 mm² asi o třetinu menší odpor než 4 mm².</strong> Na dlouhé DC trase ale nerozhoduje jen úbytek napětí. Projektant musí ověřit proudovou zatížitelnost, napětí v mrazu, ochrany, způsob uložení a kompatibilitu konektorů. Následující příklad není schválením kabeláže.</p>
<p>Model: jeden pár vodičů, 20 m jedním směrem (40 m celková délka mědi), 10 A provozního proudu, odpor při 20 °C. Karty porovnávají dva konkrétní hotové páry H1Z2Z2-K s konektory na obou koncích z katalogu VSelektro; vhodnost pro konkrétní instalaci musí být ověřena.</p>
<div class="se-gc-grid">
HTML;
    foreach($rows as $r) {
        $target='https://www.vselektro.eu/'.$r[3]; $href=$target;
        if($approved) $href='https://ehub.cz/system/scripts/click.php?'.http_build_query(array('a_aid'=>$query['a_aid'],'a_bid'=>$query['a_bid'],'desturl'=>$target),'','&',PHP_QUERY_RFC3986);
        $block.='<div class="se-gc-card"><strong style="font-size:1.1rem">'.esc_html($r[1]).'</strong><p style="font-weight:700;font-size:1.45rem;color:#205d53">'.esc_html($r[4]).' úbytek</p><p>'.esc_html($r[5]).' ztráta při 10 A · '.esc_html($r[6]).' při 20 °C (referenční odpor)</p><small>Kat. č. '.esc_html($r[2]).'</small><a class="se-btn se-btn-primary se-offer" style="margin-top:auto" href="'.esc_url($href).'" data-se-product-id="'.esc_attr($r[0]).'" data-se-merchant="vselektro-eu" data-se-placement="ground_pv_cable_editorial_offers" data-se-monetized="'.($approved?'true':'false').'" rel="sponsored nofollow noopener">Zobrazit u VSelektro →</a></div>';
    }
    $block.=<<<'HTML'
</div>
<p style="font-size:.92em">Referenční odpor podle <a href="https://www.etkkablo.com/en/product/h1z2z2-k-solar-cable/">tabulky ETK Kablo</a>; shodné hodnoty uvádějí popisy obou nabízených párů. Nejde o potvrzení shody výrobní revize ani aktuální dostupnosti, ceny či slevy. Odkazy mohou být partnerské; nákup za podmínek programu může přinést provizi.</p>
<h3 style="color:#142e2b">Proč záleží také na napětí stringu?</h3>
<p>Odpor smyčky = 2 × jednosměrná délka v km × odpor vodiče v Ω/km. Úbytek napětí = proud × odpor smyčky; tepelná ztráta = proud² × odpor smyčky. Při stejném proudu a délce je absolutní úbytek stejný, procentní ztráta však s rostoucím provozním napětím klesá.</p>
<div class="se-gc-grid"><div class="se-gc-card"><strong>20 m · 100 V · 10 A</strong><p>4 mm²: 2,04 %</p><p>6 mm²: 1,36 %</p></div><div class="se-gc-card"><strong>20 m · 400 V · 10 A</strong><p>4 mm²: 0,51 %</p><p>6 mm²: 0,34 %</p></div><div class="se-gc-card"><strong>50 m · 400 V · 10 A</strong><p>4 mm²: 1,27 %</p><p>6 mm²: 0,85 %</p></div></div>
<p>U 50 m jde pouze o matematické srovnání, nikoliv doporučení spojovat uvedené 20m páry. Napětí i proud jsou zadané provozní hodnoty, nikoli návod ke změně počtu panelů v sérii. Odpor roste s teplotou; v modelu při 60 °C orientačně o 16 % oproti 20 °C. Spoje a kontaktní odpory nejsou započtené.</p>
<h3 style="color:#142e2b">Vyplatí se připlatit za 6 mm²?</h3>
<p>Při modelovém příplatku 250 Kč, 1 000 ekvivalentních hodinách při 10 A ročně a hodnotě získané energie 4 Kč/kWh vychází rozdíl 6,8 kWh/rok, tedy asi 27 Kč/rok. Jednoduchá návratnost je přibližně 9,2 roku. Jde o předpoklady, nikoli aktuální prodejní ceny nebo předpověď skutečné výroby. Pro skutečný výpočet použijte průběh proudu během roku, protože ztráty závisí na jeho druhé mocnině. Pokud je větší průřez nezbytný z hlediska bezpečnosti nebo funkce, ekonomická návratnost není rozhodující.</p>
<h3 style="color:#142e2b">Co ověřit před nákupem kabelů pro pozemní FVE</h3>
<ol><li>Skutečnou délku obou vodičů, návrhový proud včetně požadované rezervy, napětí a teplotu.</li><li>Zatížitelnost při konkrétním uložení, mechanickou ochranu, UV odolnost, vlhkost, vhodnost pro zemní trasu a požární požadavky. Označení H1Z2Z2-K samo o sobě neprokazuje vhodnost pro přímé uložení do země.</li><li>Přesný typ a výrobce konektorů na obou stranách. Obchodní označení „MC4 kompatibilní“ není důkazem bezpečného spojení různých značek; vyžádejte schválenou kombinaci. Ochrany a montáž musí určit kvalifikovaný odborník.</li></ol>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Porovnat kompletní nabídku FVE →</a><a class="se-btn" href="/mppt-kalkulacka/">Ověřit parametry panelů a MPPT →</a><a href="/jak-zapojit-solarni-panely/">Série, paralelní větve a MPPT</a></p>
</section>
HTML;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_ground_pv_cable_offers_v1',20);
add_action('wp_footer',function(){
    $post=get_queried_object();
    if(!is_singular('post')||!($post instanceof WP_Post)||$post->post_name!=='fotovoltaika-na-pozemku') return;
    echo '<script id="se-ground-pv-cable-offers-click-v1">document.addEventListener("click",function(e){if(!e.isTrusted)return;var a=e.target.closest&&e.target.closest("[data-se-ground-pv-cable-offers-v1] a[data-se-product-id]");if(!a||!window.SolarExpertAnalytics)return;window.SolarExpertAnalytics.track("affiliate_click",{productId:a.dataset.seProductId,merchant:a.dataset.seMerchant,placement:a.dataset.sePlacement,monetized:a.dataset.seMonetized==="true"});});</script>';
},99);
