/** Existing cleaning guide: transparent service cost and break-even comparison. */
function solar_expert_pv_cleaning_economics_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='cisteni-solarnich-panelu-proc-kdy-jak' || strpos($content,'data-se-pv-cleaning-economics-v1')!==false) return $content;
    $pattern='~<h2(?:\s[^>]*)?>\s*Jak často čistit solární panely\s*</h2>~u';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1) return $content;
    $block=<<<'HTML'
<section data-se-pv-cleaning-economics-v1="1" aria-labelledby="se-cleaning-economics-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-pv-cleaning-economics-v1] *{box-sizing:border-box}[data-se-pv-cleaning-economics-v1] .se-ce-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-pv-cleaning-economics-v1] .se-ce-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-pv-cleaning-economics-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-pv-cleaning-economics-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktická ekonomika · údržba FVE</p>
<h2 id="se-cleaning-economics-title" style="margin:8px 0;color:#142e2b">Cena čištění solárních panelů: kdy se mytí zaplatí?</h2>
<p><strong>U běžného domu se placené čištění nemusí zaplatit pouze z dodatečné výroby.</strong> Rozhoduje cena zásahu, množství elektřiny skutečně získané navíc do dalšího znečištění a její hodnota. Pokud je důvodem zásahu závada, bezpečnost nebo požadavek výrobce, neřiďte se pouze návratností.</p>
<h3 style="color:#142e2b">Dva příklady veřejných ceníků v ČR</h3>
<div class="se-ce-grid">
<div class="se-ce-card"><strong>My Čistíme</strong><p style="font-size:1.45rem;font-weight:700;color:#205d53;margin:8px 0">119 Kč/m²</p><p>Při modelových 15 panelech o ploše 2 m² vychází samotná sazba na 3 570 Kč. Minimální zakázku, dopravu, přístup a DPH ověřte v nabídce.</p><a href="https://mycistime.cz/cenik">Veřejný ceník poskytovatele</a></div>
<div class="se-ce-card"><strong>ČistímeFotovoltaiky</strong><p style="font-size:1.45rem;font-weight:700;color:#205d53;margin:8px 0">4 900 Kč</p><p>Základní čištění rodinného domu do 30 km od Prahy 5 – Barrandov. Nad uvedenou vzdálenost ceník uvádí 12 Kč/km. Rozsah a DPH potvrďte před objednávkou.</p><a href="https://www.cistimefotovoltaiky.cz/clanky/cenik/">Veřejný ceník poskytovatele</a></div>
</div>
<p style="font-size:.92em">Ceníkové údaje z veřejných stránek kontrolovaných 29. 11. 2026; nejsou závaznou nabídkou, celostátním průměrem ani partnerským doporučením. Rozdílný rozsah služeb neumožňuje přímé cenové pořadí. Předem ověřte i soulad způsobu čištění s dokumentací panelů a pojištění dodavatele.</p>
<h3 style="color:#142e2b">Příklad: 6 000 kWh referenční roční výroby</h3>
<p>Pro ilustraci má dodatečná elektřina hodnotu 4 Kč/kWh (průměr vlastní spotřeby a přetoků). Procenta níže znamenají skutečně získanou energii během následujících 12 měsíců vůči referenční výrobě 6 000 kWh, nikoli okamžitý nárůst výkonu po umytí.</p>
<div class="se-ce-grid">
<div class="se-ce-card"><strong>1 % navíc · 60 kWh</strong><p style="font-size:1.3rem;font-weight:700;color:#205d53">240 Kč</p><p>Maximální ekonomická cena zásahu v tomto modelu.</p></div>
<div class="se-ce-card"><strong>3 % navíc · 180 kWh</strong><p style="font-size:1.3rem;font-weight:700;color:#205d53">720 Kč</p><p>Čištění za 3 570 Kč by se v daném roce nezaplatilo.</p></div>
<div class="se-ce-card"><strong>10 % navíc · 600 kWh</strong><p style="font-size:1.3rem;font-weight:700;color:#205d53">2 400 Kč</p><p>I při tomto výrazném modelovém přírůstku je cena 4 900 Kč vyšší.</p></div>
</div>
<p>Hranice návratnosti zásahu = cena čištění / hodnota dodatečné kWh. Při ceně 3 570 Kč a 4 Kč/kWh potřebujete získat nejméně <strong>892,5 kWh</strong> (14,875 % referenční roční výroby); při 4 900 Kč je to 1 225 kWh (20,42 %). Uvedená procenta nejsou typickými ztrátami znečištěním. Jednorázové mytí nemusí odstranit celoroční ztráty, protože se panely znovu zašpiní nebo by část nečistot mezitím odstranil déšť.</p>
<h3 style="color:#142e2b">Jak rozhodnout o objednávce ve třech krocích</h3>
<ol><li><strong>Nejdřív diagnostika:</strong> porovnejte monitoring podobně orientovaných panelů nebo období při srovnatelném ozáření a teplotě. Prověřte výpadky, omezení výkonu střídače a pravidelné stínění. Samotné srovnání dvou různých slunečných dnů nestačí.</li><li><strong>Odhadněte získatelné kWh:</strong> zvažte, jak dlouho by nečistota zůstala bez mytí, roční období a pravděpodobný návrat znečištění. Hodnotu dodatečného odběru a přetoku počítejte odděleně podle skutečného tarifu.</li><li><strong>Vyžádejte cenu celé služby:</strong> počet panelů, plochu, dopravu, DPH, bezpečný přístup, povolený způsob mytí, případný technický servis a jeho samostatnou cenu. Impregnaci či chemické přípravky používejte jen se souhlasem výrobce panelů.</li></ol>
<p>Podle <a href="https://www.pnnl.gov/projects/om-best-practices/solar-photovoltaic">metodiky provozu a údržby PNNL</a> závisí četnost čištění mimo jiné na srážkách, sklonu a místním znečištění vzduchu. Náklady častého mytí mohou snížit finanční přínos fotovoltaiky. Jejich obecná metodika nenahrazuje pokyny výrobce konkrétních modulů. Panely mohou za denního světla vytvářet nebezpečné DC napětí i při vypnutém střídači; na nepřístupnou střechu nevstupujte a při poškození skla, kabeláže nebo konektorů přizvěte odborníka.</p>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/castecne-zastineni-a-solarni-panely/#se-shade-optimizer-title">Vyloučit ztráty zastíněním →</a><a class="se-btn" href="/kolik-vyrobi-fotovoltaika-za-rok/">Odhadnout referenční roční výrobu →</a><a href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Kontrola nabídky nové FVE</a></p>
</section>
HTML;
    $offset=$m[0][0][1];
    return substr($content,0,$offset).$block.substr($content,$offset);
}
add_filter('the_content','solar_expert_pv_cleaning_economics_v1',20);
