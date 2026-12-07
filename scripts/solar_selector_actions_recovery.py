#!/usr/bin/env python3
"""Separate zero-attempt recovery for the reviewed selector UX release."""
import json
import os
import sys
from pathlib import Path
from scripts import solar_selector_actions_release as r

ROOT=Path(__file__).resolve().parents[1]
CONTROL=ROOT/'ops/solar-selector-actions-recovery-20261207.json'
RECEIPT=ROOT/'artifacts/solar-selector-actions-recovery-20261207.json'
MODE='one_existing_selector_actions_recovery_put'
PRIOR_RUN=47796332176
PRIOR_RECEIPT=16049676391

def receipt(status,**details):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':r.SNIPPET_ID,
        'put_attempts':r.PUT_ATTEMPTS,'prior_run':PRIOR_RUN,
        'prior_receipt':PRIOR_RECEIPT,'prior_put_attempts':0,
        'new_snippets':0,'native_post_writes':0,'affiliate_clicks':0,**details},indent=2)+'\n')
    print('SELECTOR_ACTIONS_RECOVERY status='+status+' puts='+str(r.PUT_ATTEMPTS))

def execute(apply):
    r.require(r.PUT_ATTEMPTS==0,'No replay')
    r.require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':apply,
        'revision':2,'mode':MODE,'source_blob_sha1':r.SOURCE_BLOB},
        'Recovery control drift')
    user=os.getenv('SOLAR_WP_USER','').strip()
    password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
    r.preflight(user,password)
    r.check_public(False)
    r.readback(user,password,r.OLD_CODE)
    if not apply:
        receipt('authenticated_preview_verified')
        return
    st,_=r.wp('PUT',f'/code-snippets/v1/snippets/{r.SNIPPET_ID}',user,password,
         {'name':r.NAME,'code':r.PHP_CODE,'scope':'global','active':True,'desc':r.DESC})
    r.require(st in (200,204),'Unexpected PUT result; no retry')
    r.readback(user,password,r.PHP_CODE)
    r.check_public(True)
    receipt('wp_verified',public_source_verified=True,browser_pending=True)

if __name__=='__main__':
    try:
        r.require(sys.argv[1:] in (['--review'],['--apply']),'Unknown invocation')
        execute(sys.argv[1:]==['--apply'])
    except (r.Blocked,OSError,ValueError,TypeError,KeyError,AttributeError) as e:
        receipt('blocked_no_retry',reason=str(e)[:150] if isinstance(e,r.Blocked) else type(e).__name__)
        sys.exit(2)
