#!/usr/bin/env python3
"""Read-only review of a scoped composer update, preserving original Growatt guard."""
import os,json
from pathlib import Path
from scripts import solar_growatt_isc_guard_release as g
from scripts import solar_selector_actions_release as r
from scripts import solar_owner_snapshot_quote_release as evidence

ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'artifacts/solar-charge-runtime-review.json'
SRC=ROOT/'assets/js/bundle-composer-charge-reviewed.js'
OLD_BLOB='28068a55c52e71a0bb5f6064fbd23ec6b0d6491e'
NEW_BLOB='ca8ac01b70e6a018c0f4b6efe05f38a152e526db'
JS=SRC.read_text(encoding='utf-8')
r.require(evidence.git_blob(SRC)==NEW_BLOB and '</script' not in JS.lower() and
          'SOLAR_CHARGE_COMPOSER_REVIEWED' not in JS,'Exact reviewed source drift')
OLD_CODE=g.PHP_CODE
ANCHOR="    $js = <<<'SOLAR_GROWATT_PV_ISC_GUARD_V1'\n"
ADDITION="""    // Leave the original Growatt guard below intact, including on asset drift.
    $path = get_template_directory() . '/assets/js/bundle-composer.js';
    $raw = is_readable($path) && filesize($path) < 100000 ? file_get_contents($path) : false;
    if (is_string($raw) && sha1('blob ' . strlen($raw) . chr(0) . $raw) === '"""+OLD_BLOB+"""') {
        $charge = <<<'SOLAR_CHARGE_COMPOSER_REVIEWED'
"""+JS+"""
SOLAR_CHARGE_COMPOSER_REVIEWED;
        wp_add_inline_script('solar-expert-bundles', $charge, 'after');
    }
"""
r.require(OLD_CODE.count(ANCHOR)==1,'Old exact guard source drift')
NEW_CODE=OLD_CODE.replace(ANCHOR,ADDITION+ANCHOR,1)
r.require(NEW_CODE.replace(ADDITION,'',1)==OLD_CODE,'Non-additive guard change')

def public_old():
    g.check_public(True)
    for path in ('/','/solarni-sestava-na-chatu/'):
        html=g.public(path)
        r.require(html.count(g.JS.strip())==1 and 'batteryChargeCompatible(bank, inverter, controller, integrated)' not in html,
                  'Public old guard or charge source drift')

def main():
    public_old()
    # Read-only use of the established paginated snippet inventory and exact
    # readback implementation. No invocation of its write or activation path.
    r.NAME=g.NAME
    r.OLD_CODE=OLD_CODE
    r.check_public=lambda after: public_old()
    user=os.getenv('SOLAR_WP_USER','').strip()
    password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
    # The selector preflight identifies the exact name; its second marker
    # belongs to another snippet, so use the same bounded reader but scope
    # the candidate set to this existing Growatt function only.
    st,plugins=r.wp('GET',r.PLUGINS,user,password)
    r.require(st==200 and isinstance(plugins,list) and len(plugins)<100 and
              sum(1 for p in plugins if isinstance(p,dict) and str(p.get('plugin','')).startswith('code-snippets/') and p.get('status')=='active')==1,
              'Code Snippets plugin not uniquely active')
    rows=[];seen=set();total=pages=None
    for page in range(1,r.MAX_PAGES+1):
        st,items=r.wp('GET',r.SNIPPETS+str(page),user,password)
        r.require(st==200 and isinstance(items,list) and len(items)<=20,'Inventory unavailable')
        if r.LAST_TOTAL is not None or r.LAST_PAGES is not None:
            r.require(isinstance(r.LAST_TOTAL,str) and r.LAST_TOTAL.isdigit() and isinstance(r.LAST_PAGES,str) and r.LAST_PAGES.isdigit(),'Malformed inventory')
            t,p=int(r.LAST_TOTAL),int(r.LAST_PAGES)
            r.require(p==(t+19)//20 and p<=r.MAX_PAGES,'Inventory bounds')
            if total is None:total,pages=t,p
            r.require((t,p)==(total,pages),'Inventory changed')
        elif total is not None:raise r.Blocked('Inventory metadata disappeared')
        for row in items:
            r.require(isinstance(row,dict) and type(row.get('id')) is int and row['id']>0 and
                      isinstance(row.get('name'),str) and isinstance(row.get('code'),str) and row['id'] not in seen,'Invalid inventory row')
            seen.add(row['id']);rows.append(row)
        if pages is not None:
            if page>=pages:
                r.require(len(rows)==total,'Inventory count mismatch');break
            r.require(len(items)==20,'Inventory ended early')
        elif len(items)<20:break
    else:raise r.Blocked('Inventory exceeded bound')
    hits=[x for x in rows if x['name']==g.NAME or 'function solar_expert_legacy_growatt_isc_guard_v1_enqueue(' in x['code']]
    r.require(len(hits)==1 and hits[0]['name']==g.NAME,'Existing unique Growatt guard changed')
    r.require(not any('SOLAR_CHARGE_COMPOSER_REVIEWED' in x['code'] for x in rows),'Duplicate charge runtime')
    r.SNIPPET_ID=hits[0]['id']
    r.readback(user,password,OLD_CODE)
    public_old()
    OUT.parent.mkdir(parents=True,exist_ok=True)
    (OUT.parent/'solar-charge-runtime-candidate.php').write_text('<?php\n'+NEW_CODE)
    OUT.write_text(json.dumps({'status':'authenticated_preview_verified','snippet_id':r.SNIPPET_ID,
        'old_asset_blob':OLD_BLOB,'new_asset_blob':NEW_BLOB,'inventory_count':len(rows),
        'put_attempts':r.PUT_ATTEMPTS,'wordpress_writes':0,'production_release_authorized':False},indent=2)+'\n')
    print('SOLAR_CHARGE_RUNTIME_REVIEW authenticated_preview_verified puts=0')
if __name__=='__main__':main()
