#!/usr/bin/env python3
"""One existing snippet update, with exact reviewed source and original Growatt guard."""
import json,os,sys
from pathlib import Path
from scripts import solar_charge_runtime_review as p
from scripts import solar_owner_snapshot_quote_release as w

ROOT=Path(__file__).resolve().parents[1]
CONTROL=ROOT/'ops/solar-charge-runtime-release.json'
RECEIPT=ROOT/'artifacts/solar-charge-runtime-release.json'
MODE='one_existing_growatt_guard_charge_runtime_put'

def receipt(status,**details):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':w.SNIPPET_ID,
        'put_attempts':w.PUT_ATTEMPTS,'old_asset_blob':p.OLD_BLOB,'new_asset_blob':p.NEW_BLOB,
        'new_snippets':0,'native_post_writes':0,'catalog_writes':0,'affiliate_clicks':0,**details},indent=2)+'\n')
    print('SOLAR_CHARGE_RUNTIME_RELEASE status='+status+' puts='+str(w.PUT_ATTEMPTS))

def execute(apply):
    w.require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':apply,'revision':1,
        'mode':MODE,'source_blob_sha1':p.NEW_BLOB},'Exact control drift')
    w.require(w.PUT_ATTEMPTS==0,'No replay')
    p.main()
    user=os.getenv('SOLAR_WP_USER','').strip()
    password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
    w.SNIPPET_ID=p.r.SNIPPET_ID
    w.NAME=p.g.NAME
    w.DESC=p.g.DESC
    w.NEW_CODE=p.NEW_CODE
    w.readback(user,password,p.OLD_CODE)
    if not apply:
        receipt('authenticated_preview_verified')
        return
    w.ARMED=True
    st,_=w.wp('PUT',f'/code-snippets/v1/snippets/{w.SNIPPET_ID}',user,password,
             {'name':w.NAME,'code':w.NEW_CODE,'scope':'global','active':True,'desc':w.DESC})
    w.require(st in (200,201,204),'Ambiguous PUT result')
    w.readback(user,password,w.NEW_CODE)
    p.g.check_public(True)
    for path in ('/','/solarni-sestava-na-chatu/'):
        html=p.g.public(path)
        w.require(html.count(p.JS.strip())==1 and html.count(p.g.JS.strip())==1 and
                  html.index(p.JS.strip())<html.index(p.g.JS.strip()),
                  'Public exact runtime source or ordering mismatch')
    w.require(p.JS.strip() not in p.g.public('/vyber-baterii/'),'Unexpected selector scope')
    receipt('wp_verified',public_source_verified=True,browser_pending=True)

if __name__=='__main__':
    try:
        w.require(sys.argv[1:] in (['--review'],['--apply']),'Unknown invocation')
        execute(sys.argv[1:]==['--apply'])
    except (w.Blocked,p.r.Blocked,p.g.Blocked,OSError,ValueError,TypeError,KeyError) as e:
        receipt('blocked_no_retry',reason=str(e)[:150] if isinstance(e,(w.Blocked,p.r.Blocked,p.g.Blocked)) else type(e).__name__)
        sys.exit(2)
