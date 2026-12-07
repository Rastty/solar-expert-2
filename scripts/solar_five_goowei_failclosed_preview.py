#!/usr/bin/env python3
"""35-product route, with the original 30-product route retained for legacy clients."""
import json,os,sys
from pathlib import Path
from scripts import solar_five_goowei_catalog_preview as p
from scripts import solar_owner_snapshot_quote_release as r
from scripts import solar_charge_runtime_review as runtime

ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'artifacts'
NEW_HASH='4da550adc83b5f48c779000b8407a5a9e0bfbbacef42a1c9b6d5236239314309'
FULL_URL='https://solar-expert.cz/wp-json/solar-quote-overlay/v2/catalog-charge-safe'
FULL_PATH='/wp-json/solar-quote-overlay/v2/catalog-charge-safe'
ENQUEUE="""function solar_expert_quote_charge_safe_v1_enqueue() {
    if (is_admin() || !wp_script_is('solar-expert-affiliate', 'enqueued')) return;
    $full = wp_json_encode(home_url('/wp-json/solar-quote-overlay/v2/catalog-charge-safe'));
    if (wp_script_is('solar-expert-bundles', 'enqueued')) {
        // Old cached pages and missing composer protection keep the original
        // 30-product URL; never feed current-limited batteries to old logic.
        $js = 'if (window.SolarExpertConfig && window.SolarExpertBundleComposer && window.SolarExpertBundleComposer.__seGrowattPVGuardV1 === true && typeof window.SolarExpertBundleComposer.batteryChargeCompatible === "function") { window.SolarExpertConfig["catalogUrl"] = ' . $full . '; }';
        wp_add_inline_script('solar-expert-bundles', $js, 'after');
    } elseif (wp_script_is('solar-expert-selectors', 'enqueued')) {
        $js = 'if (window.SolarExpertConfig) { window.SolarExpertConfig["catalogUrl"] = ' . $full . '; }';
        wp_add_inline_script('solar-expert-affiliate', $js, 'after');
    }
}
add_action('wp_enqueue_scripts','solar_expert_quote_charge_safe_v1_enqueue',100001);
"""

def make_source(original_code,expanded):
    raw=(json.dumps(expanded,ensure_ascii=False,separators=(',',':'))+'\n').encode()
    full=r.overlay.php_source(raw)
    anchor='function solar_expert_quote_rest_overlay_v2_enqueue()'
    r.require(full.count(anchor)==1,'Reviewed wrapper changed')
    route=full.split(anchor,1)[0].replace('solar_expert_quote_rest_overlay_v2_catalog','solar_expert_quote_charge_safe_v1_catalog').replace("'/catalog'","'/catalog-charge-safe'").replace(p.old.OLD_GUARD,"count($catalog['products']) !== 35")
    r.require(route.count("'/catalog-charge-safe'")==1 and route.count("count($catalog['products']) !== 35")==1,
              'Expanded route identity changed')
    source=original_code.strip()+'\n\n'+route+ENQUEUE
    r.require(source.startswith(original_code.strip()+'\n\n'),'Original route must remain exact')
    return source

def preview():
    original=p.old.public_expanded()
    expanded=p.candidate(original)
    r.require(r.preview.identity(expanded)==NEW_HASH,'Exact reviewed expanded hash drift')
    user=os.getenv('SOLAR_WP_USER','').strip();password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
    old=p.preflight30(user,password,original)
    for path in ('/','/solarni-sestava-na-chatu/'):
        html=runtime.g.public(path)
        r.require(html.count(runtime.JS.strip())==1 and html.count(runtime.g.JS.strip())==1 and
                  html.index(runtime.JS.strip())<html.index(runtime.g.JS.strip()),'Live charge runtime unavailable')
    r.overlay.page_readback()
    r.require(p.old.public_expanded()==original,'Concurrent catalog change')
    source=make_source(old,expanded)
    OUT.mkdir(exist_ok=True)
    (OUT/'solar-five-goowei-catalog-preview.json').write_text(json.dumps(expanded,ensure_ascii=False,separators=(',',':'))+'\n')
    (OUT/'solar-five-goowei-failclosed-candidate.php').write_text('<?php\n'+source)
    receipt={'status':'authenticated_preview_verified','legacy_products':30,'expanded_products':35,'old_hash':p.old.NEW_HASH,
             'new_hash':NEW_HASH,'snippet_id':r.SNIPPET_ID,'put_attempts':r.PUT_ATTEMPTS,'wordpress_writes':0,
             'default_route_preserved':True,'production_release_authorized':False}
    (OUT/'solar-five-goowei-failclosed-receipt.json').write_text(json.dumps(receipt,indent=2)+'\n')
    print('SOLAR_FIVE_GOOWEI_FAILCLOSED '+json.dumps(receipt))
    return original,expanded,old,source

if __name__=='__main__':preview()
