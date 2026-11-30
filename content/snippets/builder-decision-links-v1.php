/** Three contextual shortcuts inside existing Builder buying section, without modifying native state. */
function solar_expert_builder_decision_links_v1_render($html,$phase=PHP_OUTPUT_HANDLER_FINAL){
 static $partial=false;
 if(($phase & PHP_OUTPUT_HANDLER_FINAL)===0){$partial=true;return $html;}
 if($partial||!is_string($html)||strlen($html)>1500000||stripos($html,'</body>')===false||stripos($html,'</html>')===false||strpos($html,'data-se-builder-decision-links-v1=')!==false||strpos($html,'x-data="solarExpertBuilder()"')===false)return $html;
 $pattern='~<section\b[^>]*\bdata-se-offgrid-entry-points-v1="builder"[^>]*>.*?</section>~s';
 if(preg_match_all($pattern,$html,$m,PREG_OFFSET_CAPTURE)!==1)return $html;
 $section=$m[0][0][0];
 if(substr_count($section,'data-se-offgrid-entry-link="kits"')!==1||substr_count($section,'id="se-offgrid-entry-title"')!==1)return $html;
 $block=<<<'SE_LINKS'
<div data-se-builder-decision-links-v1="1" aria-labelledby="se-builder-decision-title" style="box-sizing:border-box;min-width:0;margin:16px 0 0;padding-top:14px;border-top:1px solid #c9ddd9">
<style>[data-se-builder-decision-links-v1] *{box-sizing:border-box}[data-se-builder-decision-links-v1] .se-bdl-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:10px}[data-se-builder-decision-links-v1] .se-bdl-card{display:flex;flex-direction:column;gap:8px;min-width:0;background:#fff;border:1px solid #c9ddd9;border-radius:10px;padding:12px;overflow-wrap:anywhere}[data-se-builder-decision-links-v1] .se-bdl-card p{margin:0}[data-se-builder-decision-links-v1] a{display:inline-flex;align-items:center;min-height:44px;max-width:100%;margin-top:auto;color:#205d53;font-weight:700;text-decoration:underline;text-underline-offset:3px}[data-se-builder-decision-links-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<h3 id="se-builder-decision-title" style="margin:0 0 8px;color:#142e2b">Upřesněte nákup podle výsledku svého výpočtu</h3>
<p>Pokud již máte panely, nekupujte automaticky celou novou sestavu. Zvolte odpovídající dílčí výpočet. Pro novou chatu porovnejte modelové požadavky s rozsahem hotových sad.</p>
<div class="se-bdl-grid">
<div class="se-bdl-card"><strong>Mám jeden panel 400 Wp</strong><p>Kapacita baterie, denní energetická bilance a doba obnovy rezervy.</p><a href="/jakou-baterii-k-solarnimu-panelu-400w/#se-b400-recharge-title">Spočítat baterii a dobíjení →</a></div>
<div class="se-bdl-card"><strong>Mám dva panely 400 Wp</strong><p>Počet 24V modulů podle energie i trvalého proudu; konkrétní MPPT.</p><a href="/jakou-baterii-a-mppt-k-solarnim-panelum-800w/#se-800-bank-title">Spočítat bateriové moduly →</a></div>
<div class="se-bdl-card"><strong>Stavím kompletní sestavu</strong><p>Předvýběr čtyř sad podle denní energie, rezervy a souběžného výkonu.</p><a href="/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-kit-choice-title">Porovnat celé sestavy →</a></div>
</div>
<p style="font-size:.9em;margin:10px 0 0">Výsledky z Builderu se do těchto kalkulaček nepřenášejí automaticky. Zadejte stejné skutečné odběry a ověřte napětí, rozběh, BMS a limity regulátoru. Příklady nejsou potvrzením kompatibility.</p>
</div>
SE_LINKS;
 $offset=$m[0][0][1]+strlen($section)-strlen('</section>');
 return substr($html,0,$offset).$block.substr($html,$offset);
}
function solar_expert_builder_decision_links_v1_start(){
 if(is_admin()||!is_page('solarni-sestava-na-chatu')||is_feed()||is_preview()||is_robots()||is_trackback()||wp_doing_ajax()||(defined('REST_REQUEST')&&REST_REQUEST)||($_SERVER['REQUEST_METHOD']??'')!=='GET')return;
 // Outer buffer starts before the existing entry-points buffer at priority 98.
 ob_start('solar_expert_builder_decision_links_v1_render');
}
add_action('template_redirect','solar_expert_builder_decision_links_v1_start',97);
