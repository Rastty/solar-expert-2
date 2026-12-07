#!/usr/bin/env python3
"""One existing catalog snippet PUT. Keep legacy route exact, add guarded 35-product route."""
import json,os,sys
from pathlib import Path
from scripts import solar_five_goowei_failclosed_preview as p
from scripts import solar_owner_snapshot_quote_release as r

ROOT=Path(__file__).resolve().parents[1]
CONTROL=ROOT/'ops/solar-five-goowei-catalog-release.json'
RECEIPT=ROOT/'artifacts/solar-five-goowei-catalog-release.json'
MODE='one_existing_quote_rest_guarded_35_catalog_put'

def receipt(status,**details):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':r.SNIPPET_ID,
      'put_attempts':r.PUT_ATTEMPTS,'old_hash':p.p.old.NEW_HASH,'expanded_hash':p.NEW_HASH,
      'new_snippets':0,'native_post_writes':0,'merchant_requests':0,'affiliate_clicks':0,**details},indent=2)+'\n')
    print('SOLAR_FIVE_GOOWEI_RELEASE status='+status+' puts='+str(r.PUT_ATTEMPTS))

def absent():
    try:r.feed.read_source(p.FULL_URL,'application/json',r.feed.MAX_REST)
    except r.feed.Blocked as e:
        r.require(str(e)=='source_http_404','Expanded route absence not proven')
        return
    raise r.Blocked('Expanded route already exists; no write')

def execute(apply):
    r.require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':apply,'revision':1,
      'mode':MODE,'expanded_hash':p.NEW_HASH},'Exact release control drift')
    r.require(r.PUT_ATTEMPTS==0,'No replay')
    absent()
    original,expanded,old,source=p.preview()
    user=os.getenv('SOLAR_WP_USER','').strip();password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
    r.require(r.SNIPPET_ID==9,'Existing catalog snippet identity changed')
    r.readback(user,password,old)
    absent()
    if not apply:
        receipt('authenticated_preview_verified',legacy_products=30,expanded_products=35);return
    r.NEW_CODE=source;r.ARMED=True
    st,_=r.wp('PUT',f'/code-snippets/v1/snippets/{r.SNIPPET_ID}',user,password,
      {'name':r.NAME,'code':source,'scope':'global','active':True,'desc':r.DESC})
    r.require(st in (200,204),'Ambiguous PUT result')
    r.readback(user,password,source)
    r.require(p.p.old.public_expanded()==original,'Legacy 30-product route changed')
    full=json.loads(r.feed.read_source(p.FULL_URL,'application/json',r.feed.MAX_REST))
    r.require(full==expanded and r.preview.identity(full)==p.NEW_HASH,'Expanded exact public catalog mismatch')
    r.overlay.page_readback()
    for path in ('/','/solarni-sestava-na-chatu/'):
        html=p.runtime.g.public(path)
        r.require(html.count(p.runtime.JS.strip())==1 and html.count(p.runtime.g.JS.strip())==1 and
            html.count('/catalog-charge-safe')==1 and html.index(p.runtime.g.JS.strip())<html.index('/catalog-charge-safe'),
            'Live runtime or safe route order drift')
    receipt('wp_verified',legacy_products=30,expanded_products=35,browser_pending=True)

if __name__=='__main__':
    try:
        r.require(sys.argv[1:] in (['--review'],['--apply']),'Unknown invocation')
        execute(sys.argv[1:]==['--apply'])
    except (r.Blocked,r.overlay.Blocked,r.preview.Blocked,r.feed.Blocked,p.runtime.g.Blocked,ValueError,TypeError,KeyError,OSError) as e:
        receipt('blocked_no_retry',reason=str(e)[:150] if isinstance(e,r.Blocked) else type(e).__name__)
        sys.exit(2)
