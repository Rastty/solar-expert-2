/** Existing shortlist hub and four reciprocal contextual paths. No new post or lead. */
function solar_expert_heatpump_buyer_hub_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content) || strlen($content)>600000) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || strpos($content,'data-se-hp-buyer-hub-v1')!==false) return $content;
    $slug=$post->post_name;
    $rows=array(
      'prehled-vzduchovych-tepelnych-cerpadel-daikin'=>array('daikin','Daikin Altherma 4 H','Sedm modelů při −15 °C, ceny zařízení a rozdíl mezi hydroboxem a zásobníkem.','se-daikin-model-title','data-se-daikin-altherma4-comparison-v1="1"'),
      'tepelna-cerpadla-mitsubishi-vyhody-nevyhody-ceny-vlastnosti'=>array('mitsubishi','Mitsubishi Ecodan','Čtyři modely R32/R290, výkon při −7 °C a hlučnost Ultra Quiet.','se-mitsubishi-model-title','data-se-mitsubishi-model-comparison-v1="1"'),
      'tepelne-cerpadla-lg-vyhody-nevyhody-ceny'=>array('lg','LG THERMA V R290','Pět modelových variant, rozdíly Monobloc S a UB60 při vodě 35 a 55 °C.','se-lg-r290-title','data-se-lg-r290-comparison-v1="1"'),
      'recenze-tepelneho-cerpadla-samsung-klady-zapory-a-naklady'=>array('samsung','Samsung EHS','Model roční spotřeby a kritéria pro srovnání nabídek.','se-samsung-cost-title','data-se-samsung-annual-cost="v1"')
    );
    if($slug==='nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu') {
        if(substr_count($content,'data-se-heatpump-frost-comparison-v1="1"')!==1 || substr_count($content,'id="se-hp-frost-quote"')!==1 || !preg_match('/<\/p\s*>/i',$content,$m,PREG_OFFSET_CAPTURE)) return $content;
        $block=<<<'SE_HUB'
<section data-se-hp-buyer-hub-v1="hub" aria-labelledby="se-hp-buyer-hub-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-hp-buyer-hub-v1] *{box-sizing:border-box}[data-se-hp-buyer-hub-v1] .se-hpb-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,205px),1fr));gap:12px}[data-se-hp-buyer-hub-v1] .se-hpb-card{display:flex;flex-direction:column;min-width:0;background:#fff;color:#142e2b;border:1px solid #c9ddd9;border-radius:12px;padding:14px;gap:8px;overflow-wrap:anywhere}[data-se-hp-buyer-hub-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}[data-se-hp-buyer-hub-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-hp-buyer-hub-v1] .se-hpb-nav{display:flex;flex-wrap:wrap;gap:8px}[data-se-hp-buyer-hub-v1] .se-hpb-nav a{min-height:44px;display:inline-flex;align-items:center;padding:6px 10px;border:1px solid #c9ddd9;border-radius:8px;background:#fff;color:#205d53;max-width:100%;overflow-wrap:anywhere}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Nákupní průvodce · od výběru po nabídku</p>
<h2 id="se-hp-buyer-hub-title" style="margin:8px 0;color:#142e2b">Jak vybrat tepelné čerpadlo vzduch–voda: 3 kroky</h2>
<p>Nejdříve určete potřebný výkon ve skutečném mrazu a teplotu vody. Potom vyberte několik konkrétních jednotek a teprve nakonec srovnejte kompletní instalační cenu. Níže jsou naše podrobné značkové průvodce; nejsou placeným pořadím ani výčtem všech vhodných výrobců.</p>
<h3 style="color:#142e2b">1. Ujasněte si požadavky domu</h3>
<div class="se-hpb-nav"><a href="#se-hp-frost-title">Výkon v mrazu</a><a href="/prumerna-spotreba-tepelneho-cerpadla/">Roční spotřeba</a><a href="/umisteni-tepelneho-cerpadla-od-hranice-pozemku-souseda/">Hluk a umístění</a></div>
<p style="margin-top:12px">Pro rekonstrukci s radiátory žádejte výkon i účinnost při skutečné vyšší teplotě topné vody. Pro podlahové vytápění navíc porovnejte minimální modulaci při mírném počasí. U malého pozemku prověřte umístění a akustiku před výběrem modelu.</p>
<h3 style="color:#142e2b">2. Porovnejte konkrétní značky a modely</h3>
<div class="se-hpb-grid">
SE_HUB;
        foreach($rows as $target=>$row) {
            $block.='<div class="se-hpb-card"><strong style="font-size:1.1rem">'.esc_html($row[1]).'</strong><p style="margin:0">'.esc_html($row[2]).'</p><a class="se-btn se-btn-primary" style="margin-top:auto" data-se-hpb-link="'.esc_attr($row[0]).'" href="/'.esc_attr($target).'/#'.esc_attr($row[3]).'">Porovnat '.esc_html($row[1]).' →</a></div>';
        }
        $block.=<<<'SE_HUB_END'
</div>
<p style="font-size:.9em">Parametry v jednotlivých průvodcích jsou z různých dokumentací a provozních bodů. Nesrovnávejte různé teploty, režimy nebo SCOP s okamžitým COP. Pro Vaillant, NIBE a Viessmann pokračujte také na shortlist a zimní srovnání níže.</p>
<h3 style="color:#142e2b">3. Porovnejte cenu a rozsah dodávky</h3>
<p>Vyžádejte si od dvou dodavatelů stejný návrhový bod, předpoklady roční spotřeby, přesné modely a položkovou cenu. Zařízení bez montáže nesrovnávejte s instalací na klíč. V poptávce uveďte tepelnou ztrátu, návrhovou teplotu, radiátory či podlahovku, potřebu TUV a místo venkovní jednotky.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn" href="/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/#se-airwater-price-title">Porovnat ceny instalací →</a><a class="se-btn se-btn-primary" href="#se-hp-frost-quote">Získat srovnávací poptávku →</a></p>
</section>
SE_HUB_END;
        $offset=$m[0][1]+strlen($m[0][0]);
        return substr($content,0,$offset).$block.substr($content,$offset);
    }
    if(!isset($rows[$slug])) return $content;
    $row=$rows[$slug];
    if(substr_count($content,$row[4])!==1) return $content;
    if($row[0]==='samsung') {
        $old='<h2>Samsung EHS: kolik elektřiny spotřebuje za rok?</h2>';
        if(substr_count($content,$old)!==1 || strpos($content,'id="'.$row[3].'"')!==false) return $content;
        $content=str_replace($old,'<h2 id="'.$row[3].'">Samsung EHS: kolik elektřiny spotřebuje za rok?</h2>',$content);
    }
    $pattern='~<h[23]\b[^>]*\bid="'.preg_quote($row[3],'~').'"[^>]*>[^<]+</h[23]>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $offset=$m[0][0][1]+strlen($m[0][0][0]);
    $block='<p data-se-hp-buyer-hub-v1="'.esc_attr($row[0]).'" style="margin:12px 0;padding:12px 14px;border:1px solid #c9ddd9;border-radius:10px;background:#f7faf8;color:#142e2b;overflow-wrap:anywhere"><strong>Porovnáváte více značek?</strong> <a style="display:inline-block;padding:10px 0;min-height:44px;text-decoration:underline;text-underline-offset:3px" href="/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/#se-hp-buyer-hub-title">Otevřít přehled Daikin, Mitsubishi, LG a Samsung →</a></p>';
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_heatpump_buyer_hub_v1',25);
