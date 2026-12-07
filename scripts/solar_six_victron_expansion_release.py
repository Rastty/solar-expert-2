#!/usr/bin/env python3
"""Separately gated one-PUT expansion of reviewed active catalog."""
import json
import os
import sys
from pathlib import Path
from scripts import solar_owner_snapshot_quote_release as r
from scripts import solar_six_victron_expansion_preview as p

ROOT=Path(__file__).resolve().parents[1]
CONTROL=ROOT/'ops/solar-six-victron-expansion-release.json'
RECEIPT=ROOT/'artifacts/solar-six-victron-expansion-release.json'
NEW_HASH='b34db1956f8548c3c050b3975c973c2ca5f777333d061b85b73790c8dc54e903'
MODE='one_existing_quote_rest_6_inverter_append'
OLD_GUARD="count($catalog['products']) !== 24"
NEW_GUARD="count($catalog['products']) !== 30"

def make_source(expanded):
    source=r.overlay.php_source((json.dumps(expanded,ensure_ascii=False,separators=(',',':'))+'\n').encode())
    r.require(source.count(OLD_GUARD)==1,'Old exact count guard drift')
    new=source.replace(OLD_GUARD,NEW_GUARD,1)
    r.require(new.count(NEW_GUARD)==1 and r.decode_source(new.replace(NEW_GUARD,OLD_GUARD,1))==expanded,
              'New PHP payload or wrapper mismatch')
    return new

def public_expanded():
    result=json.loads(r.feed.read_source(r.feed.REST,'application/json',r.feed.MAX_REST))
    r.require(isinstance(result,dict) and isinstance(result.get('products'),list) and
              len(result['products'])==30 and r.preview.identity(result)==NEW_HASH,
              'Expanded public catalog readback mismatch')
    return result

def receipt(status,**details):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':r.SNIPPET_ID,
        'put_attempts':r.PUT_ATTEMPTS,'new_snippets':0,'wordpress_post_writes':0,
        'affiliate_clicks':0,'merchant_requests':0,'old_hash':p.OLD_HASH,
        'new_hash':NEW_HASH,**details},indent=2)+'\n')
    print('SOLAR_SIX_INVERTER_RELEASE status='+status+' puts='+str(r.PUT_ATTEMPTS))

def execute(apply):
    r.require(r.PUT_ATTEMPTS==0,'No replay')
    r.require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':apply,'revision':1,'mode':MODE},
              'Control not in exact expected state')
    user,password=os.environ.get('SOLAR_WP_USER',''),os.environ.get('SOLAR_WP_APP_PASSWORD','')
    original=r.public_catalog()
    expanded=p.candidate(original)
    r.require(r.preview.identity(expanded)==NEW_HASH,'Reviewed exact expansion hash drift')
    old=r.preflight(user,password,original)
    r.NEW_CODE=make_source(expanded)
    r.overlay.page_readback()
    r.require(r.public_catalog()==original,'Concurrent live catalog mutation')
    r.readback(user,password,old)
    if not apply:
        receipt('authenticated_preview_verified',existing_products=24,added_products=6)
        return
    r.ARMED=True
    st,_=r.wp('PUT',f'/code-snippets/v1/snippets/{r.SNIPPET_ID}',user,password,
            {'name':r.NAME,'code':r.NEW_CODE,'scope':'global','active':True,'desc':r.DESC})
    r.require(st in (200,201,204),'Ambiguous PUT result')
    r.readback(user,password,r.NEW_CODE)
    r.require(public_expanded()==expanded,'Expanded public payload differs')
    r.overlay.page_readback()
    receipt('wp_verified',existing_products=24,added_products=6,total_products=30)

if __name__=='__main__':
    try:
        r.require(sys.argv[1:] in (['--review'],['--apply']),'Unknown invocation')
        execute(sys.argv[1:]==['--apply'])
    except (r.Blocked,r.overlay.Blocked,r.preview.Blocked,r.feed.Blocked,ValueError,TypeError,KeyError,OSError) as exc:
        receipt('blocked_no_retry',reason=str(exc) if isinstance(exc,r.Blocked) else type(exc).__name__)
        sys.exit(2)
