/** Correct and expand the existing solar water heating article, preserving existing CTAs and media. */
function solar_expert_water_heating_comparison_v1($content) {
    if(is_admin() || !is_singular('post') || !in_the_loop() || !is_main_query() || !is_string($content)) return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post) || $post->post_name!=='jaky-je-rozdil-mezi-termickym-a-fotovoltaickym-ohrevem-vody' || strpos($content,'data-se-water-heating-v1')!==false) return $content;
    $patterns=array(
        '~<p>\s*<!DOCTYPE html>.*?</html>\s*</p>~isu',
        '~<p>Termický ohřev vody využívá například solární panely nebo tepelná čerpadla.*?</p>~su',
        '~<p>\s*<h2>Jaký je rozdíl mezi termickým a fotovoltaickým ohřevem vody\?\s*(?:&#8211;|&ndash;|–|–|-)\s*Závěr</h2>\s*</p>\s*<ul>\s*<li>V dnešní době se často diskutuje o různých způsobech ohřevu vody\.</li>.*?</ul>~isu'
    );
    foreach($patterns as $p) if(preg_match_all($p,$content)!==1) return $content;
    $block=<<<'HTML'
<section data-se-water-heating-v1="1" aria-labelledby="se-water-heating-title" style="box-sizing:border-box;min-width:0;margin:20px 0;padding:clamp(14px,3vw,24px);background:#eff8f5;color:#142e2b;border:1px solid #c9ddd9;border-radius:16px;line-height:1.55">
<style>[data-se-water-heating-v1] *{box-sizing:border-box}[data-se-water-heating-v1] .se-wh-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-water-heating-v1] .se-wh-card{min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:12px;padding:14px;overflow-wrap:anywhere}[data-se-water-heating-v1] a.se-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere}[data-se-water-heating-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<p style="margin:0;color:#205d53;font-weight:700;font-size:.85em;text-transform:uppercase">Praktický výběr · solární ohřev vody</p>
<h2 id="se-water-heating-title" style="margin:8px 0;color:#142e2b">Solární termický, fotovoltaický nebo přebytkový ohřev vody?</h2>
<p><strong>Solární termický kolektor získává ze slunečního záření přímo teplo, fotovoltaický panel vyrábí elektřinu.</strong> Pokud už máte domovní FVE, začněte posouzením využití přebytků. Jestli chcete ohřívat pouze vodu a FVE nemáte, porovnejte samostatnou fotovoltaickou sestavu s termickými kolektory. Při celoročním vysokém odběru stojí za srovnání také bojler s tepelným čerpadlem.</p>
<div class="se-wh-grid">
<div class="se-wh-card"><h3 style="margin-top:0;color:#142e2b">Solární termika</h3><p><strong>Kolektor → kapalina → výměník → zásobník</strong></p><p>Vhodná při potřebě tepla a omezeném prostoru. Vyžaduje hydraulický okruh, regulaci, ochranu proti mrazu a přehřátí, servis a záložní zdroj.</p></div>
<div class="se-wh-card"><h3 style="margin-top:0;color:#142e2b">Samostatná FVE na bojler</h3><p><strong>FV panely → speciální regulátor/měnič → topné těleso</strong></p><p>Bez solárního kapalinového okruhu. Musí být navržena pro konkrétní napětí, výkon, ochrany a kompatibilní těleso. Elektrická energie nesmí být bez schváleného řešení přivedena do sítě.</p></div>
<div class="se-wh-card"><h3 style="margin-top:0;color:#142e2b">Přebytky stávající FVE</h3><p><strong>Stávající FVE → regulace přebytků → bojler</strong></p><p>Nejdřív prověřte dostupný výkon a objem zásobníku. Náklady mohou být nižší než výstavba dalšího samostatného systému. Přebytky ale mohou mít výkupní hodnotu.</p></div>
</div>
<h3 style="color:#142e2b">Příklady cen sestav pro ohřev vody v ČR</h3>
<p>Ve veřejném katalogu Regulus jsou k 29. 11. 2026 uvedené následující ceny. Jde o ceny konkrétních katalogových sestav, ne o srovnatelné kompletní instalace; před objednávkou ověřte DPH, montáž, dopravu, nosnou konstrukci a rozsah dodávky.</p>
<div class="se-wh-grid">
<div class="se-wh-card"><strong>FVE-TV 1,8 kWp</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53">37 900 Kč</p><p>Menší sestava pro samostatný fotovoltaický ohřev vody.</p></div>
<div class="se-wh-card"><strong>FVE-TV 2,25 kWp</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53">42 900 Kč</p><p>Střední výkon; ověřte soulad se spotřebou a zásobníkem.</p></div>
<div class="se-wh-card"><strong>FVE-TV 2,7 kWp</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53">47 900 Kč</p><p>Vyšší výkon; využití dodatečné výroby není automatické.</p></div>
<div class="se-wh-card"><strong>Termická SOL 250/1</strong><p style="font-size:1.4rem;font-weight:700;color:#205d53">54 900 Kč</p><p>Termická sestava se zásobníkem 250 l a jedním výměníkem. Jiný rozsah dodávky než FVE-TV.</p></div>
</div>
<p style="font-size:.92em">Zdroje: <a href="https://www.regulus.cz/cz/fotovoltaicke-sestavy">fotovoltaické sestavy Regulus</a> a <a href="https://www.regulus.cz/cz/solarni-sestava-sol-250-1.16790">SOL 250/1</a>. Ceny jsou historickým snímkem, nikoli garantovanou nabídkou nebo tvrzením o skladové dostupnosti. Nejde o affiliate doporučení výrobce.</p>
<h3 style="color:#142e2b">Kolik energie a peněz lze ušetřit?</h3>
<p>Model čtyřčlenné domácnosti: 160 litrů smíšené vody 40 °C denně, studená voda 10 °C. Samotný ohřev odebrané vody potřebuje přibližně 2 038 kWh tepla za rok (160 × 30 × 0,001163 × 365). Pro přehled zaokrouhlujeme na 2 000 kWh, bez ztrát zásobníku a rozvodů. Při nahrazení odporového ohřevu za 5 Kč/kWh vychází tento model:</p>
<div class="se-wh-grid">
<div class="se-wh-card"><strong>40 % využitého solárního tepla</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53">4 000 Kč/rok</p><p>800 kWh nahrazeného odběru elektřiny.</p></div>
<div class="se-wh-card"><strong>60 % využitého solárního tepla</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53">6 000 Kč/rok</p><p>1 200 kWh nahrazeného odběru elektřiny.</p></div>
<div class="se-wh-card"><strong>80 % využitého solárního tepla</strong><p style="font-size:1.35rem;font-weight:700;color:#205d53">8 000 Kč/rok</p><p>1 600 kWh nahrazeného odběru elektřiny.</p></div>
</div>
<p>Podíly 40–80 % jsou scénáře, ne předpověď ani příslib konkrétní technologie. Počítejte jen energii skutečně využitou v bojleru; letní přebytek, který už není kam uložit, nezvyšuje úsporu. Zimní dohřev, sezónní změny, pomocná elektřina čerpadel, servis a výměny zařízení mění výsledek.</p>
<h3 style="color:#142e2b">Návratnost: proč nestačí porovnat pořizovací ceny</h3>
<p>Při shodné hrubé úspoře 6 000 Kč/rok a modelové celkové investici 60 000 Kč s dodatečnými náklady 500 Kč ročně je prostá návratnost 10,9 roku. Při investici 80 000 Kč a dodatečných nákladech 1 000 Kč ročně vychází 16 let. Částky jsou ilustrativní, bez dotací, diskontování a budoucích změn cen. Ani jednomu scénáři nepřiřazujeme konkrétní technologii; použijte cenu své skutečné nabídky.</p>
<p><strong>Již máte FVE?</strong> Pokud lze novou regulací skutečně přesměrovat 1 000 kWh ročně z výkupu za 1 Kč/kWh do bojleru namísto nákupu elektřiny za 5 Kč/kWh, přírůstková hrubá úspora je 4 000 Kč/rok. Modelová investice 10 000 Kč do regulace a montáže má prostou návratnost 2,5 roku před dalšími náklady. Jestliže přebytky dnes využíváte pro jiné spotřebiče nebo baterii, vypočtěte jinou alternativní hodnotu.</p>
<h3 style="color:#142e2b">Jak vybrat správnou variantu v pěti krocích</h3>
<ol><li>Změřte spotřebu teplé vody a zjistěte, kolik platíte za její současný ohřev. U tepelného čerpadla nebo plynu použijte náklady skutečně nahrazované energie, nikoli automaticky 5 Kč/kWh tepla.</li><li>U existující FVE zjistěte množství časově dostupných přebytků, výkupní cenu a možnosti střídače. Příkladem specializované regulace je <a href="https://solarcontrols.cz/cz/wattrouter_eco.html">WATTrouter ECO</a>.</li><li>Ověřte zásobník, topné těleso, výkon, možnost regulace a bezpečnostní prvky. <a href="https://www.dzd.cz/instruktazni-videa-a-casto-kladene-dotazy/casto-kladene-dotazy/fotovoltaika-faq">Dražice ve svém FAQ</a> řeší také akumulaci přebytků a směšovací ventil.</li><li>Požadujte měsíční odhad využité energie, ne jen roční výrobu panelů. U termiky zohledněte stagnaci, mráz a servis kapaliny, u fotovoltaiky elektrické ochrany a kompatibilitu.</li><li>Porovnejte dvě kompletní nabídky se stejnou hranicí dodávky: zařízení, montáž, regulace, zásobník, revize, záruka a následný servis. Instalaci a hygienické nastavení teplé vody svěřte odborníkovi.</li></ol>
<p style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:0"><a class="se-btn se-btn-primary" href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">Porovnat nabídku domovní FVE →</a><a class="se-btn" href="/mohou-tepelna-cerpadla-se-zdrojem-tepla-ze-vzduchu-dodavat-teplou-vodu/">Bojler s tepelným čerpadlem →</a><a href="/kolik-vyrobi-fotovoltaika-za-rok/">Odhad roční výroby FVE</a></p>
</section>
HTML;
    $faq='<p>Solární termické kolektory přenášejí teplo přes kapalinu a výměník do zásobníku. Fotovoltaické panely vyrábějí elektřinu, kterou může vhodná regulace využít k ohřevu vody. Tepelné čerpadlo je třetí technologie, která přenáší teplo z okolí.</p><h3>Funguje solární ohřev také v zimě?</h3><p>Ano, pokud jsou podmínky příznivé, ale dostupné množství energie je sezónní. Obě varianty potřebují záložní zdroj pro období s nízkým solárním ziskem.</p><h3>Je nutná baterie?</h3><p>Ne, u samostatného fotovoltaického ohřevu ani využívání přebytků není baterie automatickou podmínkou. Zásobník ukládá energii ve formě tepla, ne elektřiny.</p><h3>Musím vyměnit stávající bojler?</h3><p>Ne vždy. Záleží na kompatibilitě zásobníku, topného tělesa, regulace a bezpečnostních prvků. Termický systém vyžaduje odpovídající výměník nebo jiné odborně navržené propojení.</p>';
    $end='<h2>Závěr: který solární ohřev vody dává smysl?</h2><p>U stávající FVE nejprve prověřte přebytkovou regulaci. Bez FVE porovnejte kompletní solární termickou a samostatnou fotovoltaickou sestavu podle měsíčního využití tepla a skutečné ceny instalace. Při vysoké celoroční spotřebě zvažte i bojler s tepelným čerpadlem. Výhodnější technologie není pro všechny domácnosti stejná.</p>';
    // Callback replacements avoid replacement-string interpretation of prices and HTML.
    $replacements=array($block,$faq,$end);
    foreach($patterns as $i=>$p) { $next=preg_replace_callback($p,function() use ($replacements,$i){return $replacements[$i];},$content,1,$count); if(!is_string($next)||$count!==1) return $content; $content=$next; }
    return $content;
}
add_filter('the_content','solar_expert_water_heating_comparison_v1',20);
