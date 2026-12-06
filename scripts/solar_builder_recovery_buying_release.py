#!/usr/bin/env python3
"""Source-locked reversible one-article improvement. No post, title or lead mutation."""
from __future__ import annotations
import base64
import hashlib
import json
import os
from pathlib import Path
import re
import sys
import time
from urllib import error,request
from urllib.parse import urlparse,parse_qs
from html.parser import HTMLParser
from scripts.solar_gsc_direct_rest_preflight import NoRedirect
from scripts.solar_serp_boundary_release import inspect_head

ROOT=Path(__file__).resolve().parents[1]
SITE='https://solar-expert.cz'
API=SITE+'/wp-json'
SNIPPETS='/code-snippets/v1/snippets?context=edit&per_page=20&page='
MAX_PAGES=20
LAST_TOTAL=None
LAST_PAGES=None
LAST_REQUEST=0.0
PLUGINS='/wp/v2/plugins?context=edit&per_page=100'
CONTROL=ROOT/'ops/solar-builder-recovery-buying-release.json'
RECEIPT=ROOT/'artifacts/solar-builder-recovery-buying-release.json'
NAME='Solar Expert Builder no-complete-bundle buyer recovery v1'
DESC='Exact one-page dynamic safe alternative; never replace technical recommendation'
MODE='one_existing_builder_recovery_buying_put'
SOURCE_BLOB='037efa3caab0a29ce2871ba802c2a6b6f6963ef2'
SOURCE_PATH=ROOT/'assets/js/builder-recovery-buying-v2.js'
BYTES=SOURCE_PATH.read_bytes()
JS=BYTES.decode('utf-8')
BLOB=hashlib.sha1(('blob '+str(len(BYTES))+'\0').encode()+BYTES).hexdigest()
assert BLOB==SOURCE_BLOB, f'Source file changed after review: expected={SOURCE_BLOB} actual={BLOB} bytes={len(BYTES)}'
from scripts import solar_builder_cottage_handoff_release as prior
OLD_CODE=prior.CODE
OLD_JS=OLD_CODE.split("<<<'SOLAR_SAFE_BUYER_RECOVERY'\n",1)[1].split("\nSOLAR_SAFE_BUYER_RECOVERY;",1)[0]
assert OLD_CODE.count(OLD_JS)==1 and 'nemáme aktuálně skladem' in OLD_JS
PHP_CODE=OLD_CODE.replace(OLD_JS,JS.rstrip('\n'))
MARKER='data-se-builder-recovery-buying-v2'
PUT_ATTEMPTS=0
SNIPPET_ID=None

class Blocked(RuntimeError):pass

def require(ok,reason):
    if not ok:raise Blocked(reason)

def wp(method,path,user,password,body=None):
    global PUT_ATTEMPTS,LAST_TOTAL,LAST_PAGES,LAST_REQUEST
    get=(method=='GET' and body is None and
         (path==PLUGINS or path in tuple(SNIPPETS+str(n) for n in range(1,MAX_PAGES+1)) or
          (SNIPPET_ID is not None and path==f'/code-snippets/v1/snippets/{SNIPPET_ID}')))
    put=(method=='PUT' and SNIPPET_ID is not None and path==f'/code-snippets/v1/snippets/{SNIPPET_ID}' and PUT_ATTEMPTS==0 and body=={'name':NAME,'code':PHP_CODE,'scope':'global','active':True,'desc':DESC})
    require(get or put,'Forbidden REST operation')
    require(bool(user and password),'Missing WordPress credentials')
    auth=base64.b64encode((user+':'+password).encode()).decode()
    req=request.Request(API+path,method=method,
        data=json.dumps(body,separators=(',',':')).encode() if body is not None else None,
        headers={'Accept':'application/json','Content-Type':'application/json',
                 'Authorization':'Basic '+auth,'User-Agent':'SolarBuilderRecoveryBuying-OneShot/1.0'})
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

def public(path):
    require(path in (
        '/solarni-sestava-na-chatu/',
        '/vyber-baterii/',
        '/sady-pro-solarni-napajeni-kompletni-pruvodce/',
        '/'), 'Forbidden public URL path')
    url=SITE+path+'?solar_builder_next_step_probe=20261206'
    req=request.Request(url,method='GET',headers={
        'Accept':'text/html','Cache-Control':'no-store,no-cache',
        'User-Agent':'SolarBuilderRecoveryBuying-GETOnly/1.0'})
    try:
        with request.build_opener(NoRedirect()).open(req,timeout=25) as res:
            raw=res.read(1500001)
            require(res.status==200 and res.url==url and len(raw)<=1500000 and
                    'text/html' in res.headers.get('Content-Type','').lower(),
                    'Public article HTTP/identity changed')
            return raw.decode('utf-8','replace')
    except (error.HTTPError,error.URLError,OSError,TimeoutError):
        raise Blocked('Public article unavailable; no write') from None



def check_public(after):
    for path in ('/','/solarni-sestava-na-chatu/'):
        html=public(path)
        head=inspect_head(re.search(r'<head(?:\s[^>]*)?>.*?</head\s*>',html,re.I|re.S).group(0))
        require(head['canonicals']==[SITE+path] and len(head['titles'])==1 and not any('noindex' in str(x).lower() for x in head['robots']),'Public canonical/indexability changed')
        require('x-data="solarExpertBuilder()"' in html and 'data-se-builder-next-step-v2' in html,'Existing Builder and next action missing')
        require((JS if after else OLD_JS).strip() in html,'Public exact recovery inline source mismatch')
        require((MARKER in html)==after,'Public recovery buying marker mismatch')
    battery=public('/vyber-baterii/')
    require(MARKER not in battery and 'data-se-builder-cottage-model' in battery,'Existing battery preset changed or scope leaked')
    kit=public('/sady-pro-solarni-napajeni-kompletni-pruvodce/')
    require(MARKER not in kit and 'id="se-kit-choice-title"' in kit and 'data-se-small-kit-buyer-v1' in kit,'Existing kit comparison missing')
    print('BUILDER_RECOVERY_BUYING_PUBLIC corrected='+str(after))
def readback(user,password,code):
    st,row=wp('GET',f'/code-snippets/v1/snippets/{SNIPPET_ID}',user,password)
    if isinstance(row,dict) and isinstance(row.get('snippet'),dict):row=row['snippet']
    require(st==200 and isinstance(row,dict) and row.get('id')==SNIPPET_ID and row.get('name')==NAME and row.get('scope')=='global' and row.get('active') is True and str(row.get('code','')).strip()==code.strip(),'Existing exact active snippet source drift')
def preflight(user,password):
    global SNIPPET_ID
    check_public(False)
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
    hits=[r for r in rows if r['name']==NAME or 'function solar_expert_builder_recovery_v1_enqueue(' in r['code']]
    require(len(hits)==1 and hits[0]['name']==NAME,'Existing unique snippet identity changed')
    SNIPPET_ID=hits[0]['id'];readback(user,password,OLD_CODE)
    print('Existing exact active snippet verified; paged inventory='+str(len(rows)))
def receipt(status,**kw):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':SNIPPET_ID,'put_attempts':PUT_ATTEMPTS,'new_snippets':0,'native_post_writes':0,'affiliate_clicks':0,**kw},indent=2)+'\n')
    print('SOLAR_BUILDER_RECOVERY_BUYING status='+status+' puts='+str(PUT_ATTEMPTS))
def execute(user,password):
    require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':True,'revision':1,'mode':MODE,'source_blob_sha1':SOURCE_BLOB},'One-shot control disarmed or drift')
    preflight(user,password)
    st,_=wp('PUT',f'/code-snippets/v1/snippets/{SNIPPET_ID}',user,password,{'name':NAME,'code':PHP_CODE,'scope':'global','active':True,'desc':DESC})
    require(st in (200,204),'Unexpected PUT result; no retry')
    readback(user,password,PHP_CODE);check_public(True)
    receipt('wp_verified',public_source_verified=True,browser_pending=True)
def main():
    try:execute(os.getenv('SOLAR_WP_USER','').strip(),os.getenv('SOLAR_WP_APP_PASSWORD','').strip())
    except (Blocked,OSError,ValueError,TypeError,KeyError,AttributeError) as e:
        receipt('blocked_no_retry',reason=str(e)[:150]);sys.exit(2)
if __name__=='__main__':main()
