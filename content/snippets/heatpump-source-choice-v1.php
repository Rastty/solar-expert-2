/** Distinguish water-water and air-air demand on existing air-water guide, without altering original lead or canonical. */
function solar_expert_heatpump_source_choice_v1($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||(int)$p->ID!==310||$p->post_name!=='tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji'||strpos($content,'data-se-hp-source-choice-v1')!==false)return $content;
 if(!preg_match('/<h2\b[^>]*>Nejdřív tepelná ztráta, potom výkon čerpadla<\/h2\s*>/iu',$content,$m,PREG_OFFSET_CAPTURE))return $content;
 $block=<<<'SE_SOURCE'
<section data-se-hp-source-choice-v1="1" aria-labelledby="se-hp-source-choice-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-hp-source-choice-v1] *{box-sizing:border-box}[data-se-hp-source-choice-v1] .se-hps-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-hp-source-choice-v1] .se-hps-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;display:flex;flex-direction:column;gap:8px;overflow-wrap:anywhere}[data-se-hp-source-choice-v1] .se-hps-card p{margin:0}[data-se-hp-source-choice-v1] a.se-btn{display:inline-flex;align-items:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;margin-top:auto}[data-se-hp-source-choice-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;font-size:.85em;color:#205d53;font-weight:700;text-transform:uppercase">Volba zdroje tepla · před objednávkou</p>
<h2 id="se-hp-source-choice-title" style="margin:8px 0;color:#142e2b">Vzduch–voda, země–voda nebo voda–voda: kdy kterou technologii prověřit?</h2>
<p>První slovo označuje zdroj tepla, druhé způsob jeho předání. Voda–voda tedy není jiné označení pro vzduch–voda. Pokud vybíráte vytápění celého domu, nejdřív prověřte dostupný zdroj a otopnou soustavu, teprve potom cenu jednotky.</p>
<div class="se-hps-grid">
<div class="se-hps-card"><strong>Vzduch–voda</strong><p>Venkovní vzduch → voda v topném okruhu. Bez zemního vrtu; rozhoduje výkon v mrazu, umístění a hluk.</p><a class="se-btn" href="/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/#se-hp-buyer-hub-title">Porovnat konkrétní jednotky →</a></div>
<div class="se-hps-card"><strong>Země–voda</strong><p>Uzavřený zemní okruh s vrty nebo plošným kolektorem. Započítejte projekt, primární okruh a práce na pozemku.</p><a class="se-btn" href="/vrt-pro-tepelne-cerpadlo/#se-borehole-price-title">Rozpočet zemních vrtů →</a></div>
<div class="se-hps-card"><strong>Voda–voda</strong><p>U otevřeného systému s podzemní vodou je klíčová vydatnost, možnost vracení vody, její kvalita a povolitelnost. Samotná studna není důkaz vhodnosti.</p><a class="se-btn" href="#se-hps-water-check">Co ověřit u studny ↓</a></div>
<div class="se-hps-card"><strong>Vzduch–vzduch</strong><p>Přímé vytápění místností vzduchem; bez běžného vodního okruhu a přípravy TUV. Zvažte dispozici a počet vnitřních jednotek.</p><a class="se-btn" href="/tepelne-cerpadlo-vzduch-vzduch/">Výběr a náklady vzduch–vzduch →</a></div>
</div>
<h3 id="se-hps-water-check" style="color:#142e2b">Tepelné čerpadlo voda–voda: kolik vody potřebuje a co rozhoduje?</h3>
<p>Ilustrační výpočet: při topném výkonu 8 kW a okamžitém COP 4 činí odběr ze zdroje 6 kW. Při ochlazení vody o 3 °C a měrné tepelné kapacitě přibližně 4,18 kJ/(kg·K) vychází průtok 6 ÷ (4,18 × 3) ≈ 0,48 kg/s, tedy přibližně <strong>1,72 m³/h</strong>. Při 2 °C je to asi 2,58 m³/h a při 4 °C asi 1,29 m³/h. Jde o fyzikální model, nikoli povolený odběr, zaručenou vydatnost či doporučené nastavení teploty konkrétního zařízení.</p>
<p>Před objednávkou nechte odborně posoudit dlouhodobou vydatnost a vracení vody, chemické složení a zanášení výměníku, vliv na okolní studny a energii potřebnou k čerpání. V ČR potřebuje čerpání a následné vypouštění vody za účelem získávání tepelné energie povolení vodoprávního úřadu; další postup závisí na konkrétním záměru. Viz <a href="https://portal.gov.cz/sluzby-vs/udeleni-povoleni-k-odebirani-vod-a-jejich-vypousteni-k-ziskani-tepelne-energie-S11010">oficiální služba Portálu veřejné správy</a> a <a href="https://www.vtei.cz/2024/10/hydrogeologicke-aspekty-vrtu-pro-tepelna-cerpadla-2/">odborný přehled hydrogeologických aspektů vrtů</a>.</p>
<h3 style="color:#142e2b">Vyšší COP nemusí znamenat nižší náklady celé soustavy</h3>
<p>Model 8 kW tepla, COP jednotky 4: příkon jednotky 2 kW. Pokud tento údaj nezahrnuje studniční čerpadlo s příkonem 400 W, celkový příkon už je 2,4 kW a okamžitý systémový poměr přibližně 3,33. Při porovnávání nabídek používejte stejnou hranici měření a započítejte pomocné pohony, dohřev i servis. Roční náklady se neurčují z jediného bodu COP. <a href="/prumerna-spotreba-tepelneho-cerpadla/">Porovnejte roční spotřebu podle potřeb domu.</a></p>
</section>
SE_SOURCE;
 $offset=$m[0][1];return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_heatpump_source_choice_v1',23);
