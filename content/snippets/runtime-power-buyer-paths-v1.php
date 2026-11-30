/** Bridge energy-only battery runtime to existing power-specific candidate banks. */
function solar_expert_runtime_power_buyer_paths_v1($content) {
    if(is_admin()||!is_singular('post')||!in_the_loop()||!is_main_query()||!is_string($content)||strlen($content)>600000)return $content;
    $post=get_queried_object();
    if(!($post instanceof WP_Post)||(int)$post->ID!==1168||$post->post_name!=='jak-dlouho-vydrzi-baterie-fotovoltaika'||strpos($content,'data-se-runtime-power-buyer-v1')!==false)return $content;
    $pattern='~<h2\b[^>]*\bid="se-runtime-buy"[^>]*>.*?</h2>~s';
    if(preg_match_all($pattern,$content,$m,PREG_OFFSET_CAPTURE)!==1)return $content;
    $pos=$m[0][0][1]+strlen($m[0][0][0]);
    $block=<<<'SE_POWER'
<aside data-se-runtime-power-buyer-v1="1" aria-labelledby="se-runtime-power-title" style="box-sizing:border-box;min-width:0;margin:16px 0;padding:clamp(14px,3vw,22px);background:#eff8f5;border:1px solid #c9ddd9;border-radius:14px;color:#142e2b;line-height:1.55">
<style>[data-se-runtime-power-buyer-v1] *{box-sizing:border-box}[data-se-runtime-power-buyer-v1] .se-rpb-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px}[data-se-runtime-power-buyer-v1] .se-rpb-card{min-width:0;display:flex;flex-direction:column;gap:8px;padding:14px;background:#fff;border:1px solid #c9ddd9;border-radius:10px;overflow-wrap:anywhere}[data-se-runtime-power-buyer-v1] .se-rpb-card p{margin:0}[data-se-runtime-power-buyer-v1] .se-rpb-card a{display:inline-flex;align-items:center;min-height:44px;max-width:100%;margin-top:auto;padding:8px 12px;border-radius:8px;background:#205d53;color:#fff;text-decoration:none;font-weight:650}[data-se-runtime-power-buyer-v1] a:focus-visible{outline:3px solid #205d53;outline-offset:3px}</style>
<h3 id="se-runtime-power-title" style="margin:0 0 8px;color:#142e2b">Baterie pro měnič 2 nebo 3 kW: nestačí znát kapacitu</h3>
<p>Stejná 10kWh baterie může mít dost energie pro několik hodin, ale nemusí zvládnout okamžitý odběr. Pokud navrhujete ostrovní sestavu nebo samostatný měnič, vyberte průvodce podle skutečného požadovaného trvalého výkonu, nikoli pouze podle jmenovité kapacity v kWh.</p>
<div class="se-rpb-grid">
<div class="se-rpb-card"><strong>2 000 W trvale</strong><p style="font-size:1.3rem;font-weight:700;color:#205d53">3,6 h</p><p>Model 10 kWh, 80 % dostupné energie, 90 % účinnost. Při dolní mezi 20,8 V / 41,6 V vychází přibližně 107 A / 53 A na DC straně.</p><a href="/jakou-baterii-k-menici-2000w/#se-battery2000-buying-title">Porovnat baterie pro 2 kW →</a></div>
<div class="se-rpb-card"><strong>3 000 W trvale</strong><p style="font-size:1.3rem;font-weight:700;color:#205d53">2,4 h</p><p>Stejná modelová energie. Při dolní mezi 20,8 V / 41,6 V vychází přibližně 160 A / 80 A na DC straně. Proud, BMS a rozběh mohou být rozhodující.</p><a href="/jakou-baterii-k-menici-3000w/#se-battery3000-offers-title">Porovnat baterie pro 3 kW →</a></div>
</div>
<p style="margin:10px 0 0;font-size:.92em">Výpočet proudu P / (U × 0,90) je ilustrační pro uvedená napětí, nikoli doporučení provozní dolní meze ani potvrzení kompatibility. Výdrž neobsahuje další nezapočtené ztráty nebo stárnutí. Ověřte limity měniče, konkrétní BMS, výrobcem povolené uspořádání modulů, rozběh a ochrany; neměňte napěťovou třídu stávajícího systému. Pro domovní hybridní FVE vyžadujte kompatibilní úložiště podle výrobce střídače, ne samostatné moduly z těchto příkladů.</p>
</aside>
SE_POWER;
    return substr($content,0,$pos).$block.substr($content,$pos);
}
add_filter('the_content','solar_expert_runtime_power_buyer_paths_v1',23);
