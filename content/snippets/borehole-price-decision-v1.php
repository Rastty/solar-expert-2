/** Existing borehole article: answer-first budget and comparison, plus correction of oversimplified depth rule. */
function solar_expert_borehole_price_decision_v1($content){
 if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
 $p=get_queried_object();
 if(!($p instanceof WP_Post)||$p->post_name!=='vrt-pro-tepelne-cerpadlo'||strpos($content,'data-se-borehole-price-v1')!==false)return $content;
 $old='Na 1 kW výkonu tepelného čerpadla je potřeba zhruba 12 m hloubky.';
 $new='Počet a celkovou délku vrtů nelze spolehlivě určit univerzálním počtem metrů na kW topného výkonu.';
 if(substr_count($content,$old)!==1||!preg_match('/<h2\b[^>]*>/i',$content,$m,PREG_OFFSET_CAPTURE))return $content;
 $content=str_replace($old,$new,$content);
 $block=<<<'SE_VRT'
<section data-se-borehole-price-v1="1" aria-labelledby="se-borehole-price-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-borehole-price-v1] *{box-sizing:border-box}[data-se-borehole-price-v1] .se-vrt-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-borehole-price-v1] .se-vrt-card{background:#fff;min-width:0;padding:14px;border:1px solid #c9ddd9;border-radius:12px;overflow-wrap:anywhere}[data-se-borehole-price-v1] .se-vrt-card p{margin:6px 0}[data-se-borehole-price-v1] a.se-btn{display:inline-flex;align-items:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-borehole-price-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Rozpočet před poptávkou · modelové příklady</p>
<h2 id="se-borehole-price-title" style="margin:8px 0;color:#142e2b">Kolik stojí vrt pro tepelné čerpadlo země–voda?</h2>
<p>Pro předběžný rozpočet vynásobte projektovanou celkovou délku vrtů cenou za metr a přičtěte všechny položky, které dodavatel nezahrnul do metrové sazby. Samotná cena vrtu není cena kompletního vytápění. Například při zadaných 1 800 Kč/m, délce 120 m a 45 000 Kč za další práce vychází <strong>261 000 Kč za modelový primární okruh</strong>. Nejde o aktuální ceník ani doporučenou hloubku. Sazbu, délku i jednorázové náklady nahraďte skutečnou nabídkou ve stejném režimu DPH.</p>
<div class="se-vrt-grid">
<div class="se-vrt-card"><strong>120 m celkem</strong><p style="font-size:1.4rem;color:#205d53;font-weight:750">261 000 Kč</p><p>120 × 1 800 + 45 000 Kč.</p></div>
<div class="se-vrt-card"><strong>160 m celkem</strong><p style="font-size:1.4rem;color:#205d53;font-weight:750">333 000 Kč</p><p>160 × 1 800 + 45 000 Kč.</p></div>
<div class="se-vrt-card"><strong>200 m celkem</strong><p style="font-size:1.4rem;color:#205d53;font-weight:750">405 000 Kč</p><p>200 × 1 800 + 45 000 Kč.</p></div>
</div>
<p style="font-size:.9em">Rozdíl 40 m znamená při uvedené sazbě 72 000 Kč. Více vrtů nemusí mít stejné fixní náklady jako jeden; příklady pouze ukazují citlivost rozpočtu. Vhodnost počtu a délky stanovuje projektant.</p>
<h3 style="color:#142e2b">Proč nelze automaticky přepočítat 1 kW na určitý počet metrů?</h3>
<p>Topný výkon čerpadla zahrnuje i elektřinu dodanou kompresoru. Pro ilustraci: při 8 kW dodaného tepla a okamžitém COP 4 připadá přibližně 2 kW na elektrický příkon a 6 kW na odběr z primárního zdroje. Teprve od tohoto odběru a místních podmínek se odvíjí návrh vrtů. Dlouhodobá teplotní bilance horniny, roční odběr, proudění podzemní vody, vzájemné ovlivnění vrtů, konstrukce sondy a provozní teploty mohou výsledkem výrazně pohnout. Zjednodušený převod metrů na kW není návrhový podklad. Viz <a href="https://www.viessmann.cz/cs/rady-a-tipy/technologie/tepelna-cerpadla/vrty-pro-tepelna-cerpadla.html" rel="noopener">technické vysvětlení výrobce Viessmann</a> a <a href="https://mapy.geology.cz/" rel="noopener">mapy České geologické služby</a>; mapy nenahrazují individuální posudek.</p>
<h3 style="color:#142e2b">Co musí být v cenové nabídce za vrt?</h3>
<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse"><thead><tr><th scope="col">Položka</th><th scope="col">Co porovnat</th></tr></thead><tbody>
<tr><td>Geologická příprava</td><td>Průzkum, posouzení lokality, projekt a odpovědnost za potřebná vyjádření či povolení.</td></tr>
<tr><td>Vrtání</td><td>Počet a délka vrtů, průměr, pažení, případný příplatek za nepředvídané podloží.</td></tr>
<tr><td>Výstroj vrtu</td><td>Sonda, tepelně vodivá výplň, zkoušky a protokol, garance provedení.</td></tr>
<tr><td>Propojení do domu</td><td>Výkopy, rozvody, rozdělovač, náplň, napojení a oběhové čerpadlo.</td></tr>
<tr><td>Staveniště</td><td>Doprava soupravy, přístup, odvoz materiálu, voda a elektřina, úprava pozemku.</td></tr>
<tr><td>Kompletní vytápění</td><td>Samostatně jednotka TČ, zásobník, montáž, elektroinstalace, uvedení do provozu a servis.</td></tr>
</tbody></table></div>
<h3 style="color:#142e2b">Vyplatí se zemní vrt oproti vzduch–voda?</h3>
<p>Nejde o návratnost celé investice proti původnímu topení, ale o to, zda vyšší investici do varianty země–voda vyrovná její nižší provozní spotřeba. Porovnejte dvě nabídky pro stejný dům a stejný komfort, ne katalogový COP v různých podmínkách.</p>
<div class="se-vrt-grid">
<div class="se-vrt-card"><strong>Vzduch–voda</strong><p>Model 18 000 kWh tepla/rok ÷ sezónní faktor 3,0.</p><p style="font-weight:750">6 000 kWh elektřiny/rok</p></div>
<div class="se-vrt-card"><strong>Země–voda</strong><p>Stejný odběr tepla ÷ sezónní faktor 4,5.</p><p style="font-weight:750">4 000 kWh elektřiny/rok</p></div>
</div>
<p>Modelový rozdíl 2 000 kWh/rok při 5 Kč/kWh znamená 10 000 Kč ročně. Pokud kompletní zemní varianta stojí o 150 000 Kč více, jednoduchá návratnost příplatku je <strong>15 let</strong>. Při skutečném rozdílu spotřeby 1 000 kWh je to za stejných podmínek 30 let. Nezapočítáváme změny cen, financování, servis, dotace ani výměnu zařízení. Sezónní faktory jsou pouze scénáře pro obě celé soustavy se stejnou hranicí měření, nikoliv doložená účinnost konkrétního výrobku.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/">Porovnat alternativu bez vrtu →</a><a class="se-btn" href="/prumerna-spotreba-tepelneho-cerpadla/">Spočítat spotřebu vytápění →</a><a href="/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/#se-hp-buyer-hub-title">Porovnat modely vzduch–voda</a></p>
<h3 style="color:#142e2b">Co si připravit před poptávkou vrtů?</h3>
<p>Projektovou tepelnou ztrátu domu, odhad roční potřeby tepla, teplotu vody v otopné soustavě, situační plán a informace o studnách, sítích i přístupu pro techniku. V první nabídce chtějte vysvětlení, na jakých geologických a energetických údajích je délka vrtů založena. Požadovaný postup posouzení a povolování si nechte potvrdit odborníkem a příslušnými úřady pro konkrétní parcelu ještě před objednávkou. Uzavřený zemní okruh není totéž co systém voda–voda s odběrem podzemní vody.</p>
</section>
SE_VRT;
 $offset=$m[0][1];
 // The corrected sentence occurs after the opening H2; derive the offset again.
 if(!preg_match('/<h2\b[^>]*>/i',$content,$m,PREG_OFFSET_CAPTURE))return $content;
 $offset=$m[0][1];
 return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_borehole_price_decision_v1',20);
