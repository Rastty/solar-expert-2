#!/usr/bin/env python3
"""Owner-supplied snapshot renewal: archived exact same-day merchant evidence, no merchant requests."""
from copy import deepcopy
from hashlib import sha256
import base64
import gzip
import json
import os
from pathlib import Path
import re
import sys
import time
from urllib import error,request
from datetime import datetime,timezone
from scripts.solar_gsc_direct_rest_preflight import NoRedirect
from scripts import solar_quote_rest_overlay_release as overlay
from scripts import solar_verified_quote_renewal_preview as preview
from tools import solar_24v_authorized_feed_evidence as feed

ROOT=Path(__file__).resolve().parents[1]
API=overlay.REST
NAME=overlay.NAME
DESC=overlay.DESCRIPTION
SNIPPETS='/code-snippets/v1/snippets?context=edit&per_page=20&page='
PLUGINS='/wp/v2/plugins?context=edit&per_page=100'
MAX_PAGES=20
LAST_TOTAL=None
LAST_PAGES=None
LAST_REQUEST=0.0
SNIPPET_ID=None
PUT_ATTEMPTS=0
ARMED=False
NEW_CODE=None
CONTROL=ROOT/'ops/solar-owner-snapshot-quote-release.json'
RECEIPT=ROOT/'artifacts/solar-owner-snapshot-quote-release.json'
OLD_HASH='410dc0a7cd90c0bffb7a0e1f59666c5304fc49853e9390ee5c1d628871030162'
NEW_HASH='2fc3675bef1aca11f6029aa439e7ec27b482b3ba3275bcc06829fe8d14c4d8cf'
MODE='one_existing_quote_rest_owner_snapshot_put'

class Blocked(RuntimeError):pass
def require(ok,reason):
    if not ok:raise Blocked(reason)

def decode_source(code):
    # Compare every non-payload PHP byte with the reviewed existing template.
    pattern=r"gzdecode\(base64_decode\('([A-Za-z0-9+/=]+)', true\)\)"
    matches=list(re.finditer(pattern,code))
    require(len(matches)==1 and len(matches[0][1])<100000,'Unexpected existing PHP payload')
    raw=gzip.decompress(base64.b64decode(matches[0][1],validate=True))
    require(0<len(raw)<200000,'Unexpected payload size')
    template=overlay.php_source(raw).strip()
    require(re.sub(pattern,'PAYLOAD',code.strip())==re.sub(pattern,'PAYLOAD',template),
            'Existing PHP wrapper drift')
    return json.loads(raw)

def wp(method,path,user,password,body=None):
    global PUT_ATTEMPTS,LAST_TOTAL,LAST_PAGES,LAST_REQUEST
    get=(method=='GET' and body is None and
         (path==PLUGINS or path in tuple(SNIPPETS+str(n) for n in range(1,MAX_PAGES+1)) or
          (SNIPPET_ID is not None and path==f'/code-snippets/v1/snippets/{SNIPPET_ID}')))
    put=(method=='PUT' and SNIPPET_ID is not None and path==f'/code-snippets/v1/snippets/{SNIPPET_ID}' and PUT_ATTEMPTS==0 and body=={'name':NAME,'code':NEW_CODE,'scope':'global','active':True,'desc':DESC} and ARMED)
    require(get or put,'Forbidden REST operation')
    require(bool(user and password),'Missing WordPress credentials')
    auth=base64.b64encode((user+':'+password).encode()).decode()
    req=request.Request(API+path,method=method,
        data=json.dumps(body,separators=(',',':')).encode() if body is not None else None,
        headers={'Accept':'application/json','Content-Type':'application/json',
                 'Authorization':'Basic '+auth,'User-Agent':'SolarSelectorActions-OneShot/1.0'})
    delay=1.5-(time.monotonic()-LAST_REQUEST)
    if delay>0:time.sleep(delay)
    LAST_REQUEST=time.monotonic()
    if method=='PUT':PUT_ATTEMPTS+=1
    try:
        with request.build_opener(NoRedirect()).open(req,timeout=30) as res:
            limit=2500000 if method=='GET' and path.startswith(SNIPPETS) else 750000
            raw=res.read(limit+1)
            require(res.url==API+path and res.status in (200,201,204),'Unexpected WordPress response URL or status')
            require(len(raw)<=limit,'Unexpected WordPress response exceeds bounded byte limit')
            LAST_TOTAL=res.headers.get('X-WP-Total')
            LAST_PAGES=res.headers.get('X-WP-TotalPages')
            if method=='GET' and path.startswith(SNIPPETS):
                print('Inventory page '+path.rsplit('=',1)[1]+' response bytes='+str(len(raw)))
            if res.status==204:return res.status,{}
            require('application/json' in res.headers.get('Content-Type','').lower(),
                    'WordPress REST response not JSON')
            return res.status,json.loads(raw)
    except error.HTTPError as exc:
        raise Blocked('WordPress REST HTTP '+str(exc.code)+'; no retry') from None
    except (error.URLError,OSError,ValueError,TimeoutError):
        raise Blocked('WordPress response ambiguous; no retry') from None

def readback(user,password,code):
    st,row=wp('GET',f'/code-snippets/v1/snippets/{SNIPPET_ID}',user,password)
    if isinstance(row,dict) and isinstance(row.get('snippet'),dict):row=row['snippet']
    require(st==200 and isinstance(row,dict) and row.get('id')==SNIPPET_ID and row.get('name')==NAME and row.get('scope')=='global' and row.get('active') is True and str(row.get('code','')).strip()==code.strip(),'Existing exact active snippet source drift')
def preflight(user,password,original):
    global SNIPPET_ID
    st,plugins=wp('GET',PLUGINS,user,password)
    require(st==200 and isinstance(plugins,list) and len(plugins)<100 and sum(1 for p in plugins if isinstance(p,dict) and str(p.get('plugin','')).startswith('code-snippets/') and p.get('status')=='active')==1,'Code Snippets plugin not uniquely active')
    rows=[];seen=set();expected_total=None;expected_pages=None
    for page in range(1,MAX_PAGES+1):
        st,items=wp('GET',SNIPPETS+str(page),user,password)
        require(st==200 and isinstance(items,list) and len(items)<=20,'Code Snippets pagination unavailable')
        if LAST_TOTAL is not None or LAST_PAGES is not None:
            require(isinstance(LAST_TOTAL,str) and LAST_TOTAL.isdigit() and isinstance(LAST_PAGES,str) and LAST_PAGES.isdigit(),'Code Snippets metadata malformed')
            total,pages=int(LAST_TOTAL),int(LAST_PAGES)
            require(pages==(total+19)//20 and pages<=MAX_PAGES,'Code Snippets metadata out of bounds')
            if expected_total is None:expected_total,expected_pages=total,pages
            require((total,pages)==(expected_total,expected_pages),'Code Snippets inventory changed')
        elif expected_total is not None:raise Blocked('Code Snippets metadata disappeared')
        for row in items:
            require(isinstance(row,dict) and type(row.get('id')) is int and row['id']>0 and isinstance(row.get('name'),str) and isinstance(row.get('code'),str) and row['id'] not in seen,'Code Snippets inventory row invalid')
            seen.add(row['id']);rows.append(row)
        if expected_pages is not None:
            if page>=expected_pages:
                require(len(rows)==expected_total,'Code Snippets inventory count mismatch');break
            require(len(items)==20,'Code Snippets inventory ended early')
        elif len(items)<20:break
    else:raise Blocked('Code Snippets inventory exceeded bound')
    hits=[r for r in rows if r['name']==NAME or 'function solar_expert_quote_rest_overlay_v2_catalog(' in r['code']]
    require(len(hits)==1 and hits[0]['name']==NAME,'Existing unique snippet identity changed')
    SNIPPET_ID=hits[0]['id']
    existing=hits[0]['code'].strip()
    require(decode_source(existing)==original,'Authenticated old PHP payload differs from reviewed public catalog')
    readback(user,password,existing)
    print('Existing exact active snippet verified; paged inventory='+str(len(rows)))
    return existing

def public_catalog():
    # Use the same first-party exact GET contract as the successful feed preview.
    try:
        data=json.loads(feed.read_source(feed.REST,"application/json",feed.MAX_REST))
    except feed.Blocked as exc:
        # read_source emits fixed status codes only, never URL/headers/body.
        raise Blocked("Public catalog "+str(exc)) from None
    require(isinstance(data,dict) and isinstance(data.get("products"),list)
            and len(data["products"])==24,"Public catalog cohort drift")
    return data

OBSERVED_AT='2026-12-07T11:14:28.145272+00:00'
OBSERVED_DATE='2026-12-07'
EVIDENCE_RUN=47808051076
EVIDENCE_ARTIFACT=16053348392
EVIDENCE_SHA='a96616242fbdcbd874a7141436a0e842749dc6192bfa81c114a001fbf5eb6121'
SNAPSHOT=ROOT/'ops/evidence/solar-owner-feed-snapshot-20261207.json'
SOURCE_HASHES={'battery-cz':'0df31f1af84d079f66d9bb51ec3bab46d50783bf6e21390993313343c20f7e89',
               'solar-import-cz':'51bf38dc2dde6b30b351a00465471ee4984a447e9d6f834651883278c893b28c'}

def git_blob(path):
    raw=path.read_bytes()
    from hashlib import sha1
    return sha1(('blob '+str(len(raw))+'\0').encode()+raw).hexdigest()

def prepare():
    # The owner files were independently parsed offline. Both complete file
    # hashes exactly equal the earlier successful authorized online capture.
    # This is the archived observation, NOT a new merchant GET or a new date.
    now=datetime.now(timezone.utc)
    require(now.date().isoformat()==OBSERVED_DATE and
            now>=datetime.fromisoformat(OBSERVED_AT),'Archived observation outside same-day release window')
    require(git_blob(SNAPSHOT)=='57e95b9a3cf13f46e1299ba02598057d59ef8edc' and
            git_blob(preview.MANIFEST)=='f9678b722381ea85bba56578437263297bec47da','Reviewed source blobs changed')
    snapshot=json.loads(SNAPSHOT.read_text())
    manifest=json.loads(preview.MANIFEST.read_text())
    require(snapshot['source']=='owner_uploaded_heureka_xml' and
            snapshot['received_date']==OBSERVED_DATE and
            snapshot['prior_online_evidence_run']==EVIDENCE_RUN and
            snapshot['production_release_authorized'] is False and
            {s['merchant']:s['sha256'] for s in snapshot['sources']}==SOURCE_HASHES,
            'Owner snapshot identity changed')
    observed={(r['id'],r['merchant']):r for r in snapshot['rows']
              if r['classification']=='corroborates_prior_reviewed_live_offer'}
    pins=manifest['rows']
    require(len(observed)==len(pins)==17 and
            len({(p['id'],p['merchant']) for p in pins})==17,
            'Reviewed 17-offer cohort changed')
    original=public_catalog()
    require(preview.identity(original)==OLD_HASH,'Old reviewed public catalog hash drift')
    candidate=deepcopy(original)
    products={p['id']:p for p in candidate['products']}
    primary=stock=price=0
    for p in pins:
        r=observed[(p['id'],p['merchant'])]
        require(all(r[k]==p[k] for k in ('sku','source_url')) and
                r['price_czk']==p['price'] and r['availability']==p['availability'] and
                r['delivery_date'].isdigit() and
                ('in_stock' if r['delivery_date']=='0' else 'on_request')==r['availability'],
                'Owner observation mismatch')
        item=products[p['id']]
        matches=[o for o in item['offers'] if o['merchant']==p['merchant']]
        require(item['sku']==p['sku'] and len(matches)==1,'Product/merchant identity drift')
        o=matches[0]
        require(o['source_url']==p['source_url'] and o['price_czk']==p['old_price'] and
                o['availability']==p['old_availability'] and o['verified_at']==p['old_verified_at'],
                'Old quote compare-and-swap mismatch')
        updated={'price_czk':p['price'],'availability':p['availability'],'verified_at':OBSERVED_DATE}
        if item['merchant']==p['merchant']:
            require(item['source_url']==o['source_url'] and all(item.get(k)==o[k] for k in updated),
                    'Primary record drift')
            item.update(updated)
            primary+=1
        o.update(updated)
        price+=int(p['price']!=p['old_price'])
        stock+=int(p['availability']!=p['old_availability'])
    require((primary,stock,price)==(6,1,0) and preview.identity(candidate)==NEW_HASH,
            'Reviewed exact new catalog hash or delta drift')
    print('OWNER_SNAPSHOT evidence_run='+str(EVIDENCE_RUN)+' observed_at='+OBSERVED_AT+' renewed=17 merchant_requests=0')
    return original,candidate

def receipt(status,**details):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':SNIPPET_ID,
        'put_attempts':PUT_ATTEMPTS,'new_snippets':0,'wordpress_post_writes':0,
        'affiliate_clicks':0,'merchant_requests':0,'evidence_run':EVIDENCE_RUN,'observed_at_utc':OBSERVED_AT,'evidence_artifact_sha256':EVIDENCE_SHA,**details},indent=2)+'\n')
    print('SOLAR_QUOTE_RENEWAL_RELEASE status='+status+' puts='+str(PUT_ATTEMPTS))

def execute(user,password,apply=False):
    global ARMED,NEW_CODE
    require(PUT_ATTEMPTS==0,'No replay')
    require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':apply,'revision':1,'mode':MODE},
            'Control not in exact expected state')
    original,candidate=prepare()
    print('QUOTE_STAGE authenticated_inventory')
    old_code=preflight(user,password,original)
    NEW_CODE=overlay.php_source((json.dumps(candidate,ensure_ascii=False,separators=(',',':'))+'\n').encode())
    require(decode_source(NEW_CODE)==candidate,'Generated PHP payload mismatch')
    # Fresh exact source readback immediately before authorization. No changed
    # technical parameters, URLs or bundle records can pass the pinned hashes.
    require(public_catalog()==original,'Concurrent catalog mutation')
    readback(user,password,old_code)
    print('QUOTE_STAGE buyer_bridge')
    overlay.page_readback()
    require(public_catalog()==original,'Concurrent catalog mutation before activation')
    readback(user,password,old_code)
    if not apply:
        receipt('authenticated_preview_verified',old_hash=OLD_HASH,new_hash=NEW_HASH,renewed_offers=17)
        return
    ARMED=True
    st,_=wp('PUT',f'/code-snippets/v1/snippets/{SNIPPET_ID}',user,password,
            {'name':NAME,'code':NEW_CODE,'scope':'global','active':True,'desc':DESC})
    require(st in (200,201,204),'Ambiguous PUT result')
    readback(user,password,NEW_CODE)
    require(public_catalog()==candidate,'Public catalog exact readback mismatch')
    overlay.page_readback()
    receipt('wp_verified',old_hash=OLD_HASH,new_hash=NEW_HASH,renewed_offers=17,
            availability_changes=1,price_changes=0)

if __name__=='__main__':
    try:
        require(sys.argv[1:] in (['--review'],['--apply']),'Unknown invocation')
        execute(os.environ.get('SOLAR_WP_USER',''),os.environ.get('SOLAR_WP_APP_PASSWORD',''),sys.argv[1:]==['--apply'])
    except (Blocked,overlay.Blocked,preview.Blocked,feed.Blocked,ValueError,TypeError,KeyError,OSError) as exc:
        receipt('blocked_no_retry',reason=str(exc) if isinstance(exc,(Blocked,preview.Blocked,overlay.Blocked,feed.Blocked)) else type(exc).__name__)
        sys.exit(2)
