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
CONTROL=ROOT/'ops/solar-heatpump-source-choice-release.json'
RECEIPT=ROOT/'artifacts/solar-heatpump-source-choice-release.json'
NAME='Solar Expert heat pump source choice v1'
DESC='Four heat pump source choices and groundwater worked example'
MODE='one_reversible_heatpump_source_choice'
SOURCE_BLOB='8adf8b9764fa3e13e62418f8fc809ab113b693c7'
SOURCE_PATH=ROOT/'content/snippets/heatpump-source-choice-v1.php'
PHP_CODE=SOURCE_PATH.read_text(encoding='utf-8')
BYTES=PHP_CODE.encode('utf-8')
BLOB=hashlib.sha1(('blob '+str(len(BYTES))+'\0').encode()+BYTES).hexdigest()
assert BLOB==SOURCE_BLOB,'Source file changed after review'
assert '<?php' not in PHP_CODE and 'add_filter(' in PHP_CODE
MARKER='data-se-hp-source-choice-v1'
POST_ATTEMPTS=0
SNIPPET_ID=None

class Blocked(RuntimeError):pass

def require(ok,reason):
    if not ok:raise Blocked(reason)

def wp(method,path,user,password,body=None):
    global POST_ATTEMPTS,LAST_TOTAL,LAST_PAGES,LAST_REQUEST
    get=(method=='GET' and body is None and
         (path==PLUGINS or path in tuple(SNIPPETS+str(n) for n in range(1,MAX_PAGES+1)) or
          (SNIPPET_ID is not None and path==f'/code-snippets/v1/snippets/{SNIPPET_ID}')))
    create=(method=='POST' and path=='/code-snippets/v1/snippets' and
            body=={'name':NAME,'code':PHP_CODE,'scope':'global',
                   'active':False,'desc':DESC})
    activate=(method=='POST' and body is None and SNIPPET_ID is not None and
              path==f'/code-snippets/v1/snippets/{SNIPPET_ID}/activate')
    require(get or create or activate,'Forbidden REST operation')
    require(bool(user and password),'Missing WordPress credentials')
    auth=base64.b64encode((user+':'+password).encode()).decode()
    req=request.Request(API+path,method=method,
        data=json.dumps(body,separators=(',',':')).encode() if body is not None else None,
        headers={'Accept':'application/json','Content-Type':'application/json',
                 'Authorization':'Basic '+auth,'User-Agent':'SolarHeatpumpSourceChoice-OneShot/1.0'})
    delay=1.5-(time.monotonic()-LAST_REQUEST)
    if delay>0:time.sleep(delay)
    LAST_REQUEST=time.monotonic()
    if method=='POST':POST_ATTEMPTS+=1
    try:
        with request.build_opener(NoRedirect()).open(req,timeout=30) as res:
            raw=res.read(750001)
            require(res.url==API+path and res.status in (200,201,204),'Unexpected WordPress response URL or status')
            require(len(raw)<=750000,'Unexpected WordPress response exceeds 750000 bytes')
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
        '/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/',
        '/sady-pro-solarni-napajeni-kompletni-pruvodce/',
        '/vrt-pro-tepelne-cerpadlo/',
        '/tepelne-cerpadlo-vzduch-vzduch/',
        '/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/',
        '/prumerna-spotreba-tepelneho-cerpadla/',
        '/solarni-sestava-na-chatu/',
        '/'), 'Forbidden public URL path')
    url=SITE+path+'?solar_heatpump_source_choice_probe=20261130'
    req=request.Request(url,method='GET',headers={
        'Accept':'text/html','Cache-Control':'no-store,no-cache',
        'User-Agent':'SolarHeatpumpSourceChoice-GETOnly/1.0'})
    try:
        with request.build_opener(NoRedirect()).open(req,timeout=25) as res:
            raw=res.read(1500001)
            require(res.status==200 and res.url==url and len(raw)<=1500000 and
                    'text/html' in res.headers.get('Content-Type','').lower(),
                    'Public article HTTP/identity changed')
            return raw.decode('utf-8','replace')
    except (error.HTTPError,error.URLError,OSError,TimeoutError):
        raise Blocked('Public article unavailable; no write') from None

BASELINE_ARTICLE=None

def check_public(after):
    global BASELINE_ARTICLE
    slug='/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/'
    html=public(slug)
    outer_head=re.search(r'<head(?:\s[^>]*)?>.*?</head\s*>',html,re.I|re.S)
    require(outer_head is not None,'Public document head missing')
    head=inspect_head(outer_head.group(0))
    require(head['canonicals']==[SITE+slug] and len(head['titles'])==1 and not any('noindex' in str(x).lower() for x in head['robots']),'Public canonical/indexability changed')
    marker='data-se-hp-source-choice-v1="1"'
    require(html.count(marker)==(1 if after else 0),'Public heat pump marker mismatch')
    article=re.search(r'<article\b[^>]*>.*?</article\s*>',html,re.I|re.S)
    require(article is not None,'Public original article missing')
    body=article.group(0)
    h1=re.search(r'<h1\b[^>]*>(.*?)</h1\s*>',body,re.I|re.S)
    require(h1 is not None and re.search(r'tepeln.*vzduch',h1.group(1),re.I),'Public heat pump article identity mismatch')
    require('Nejdřív tepelná ztráta, potom výkon čerpadla' in body and 'data-se-heatpump-intro-offer="v1"' in body,'Public anchor or existing lead missing')
    if after:
        require(all(x in body for x in ('se-hp-source-choice-title','1,72 m³/h','2,58 m³/h','1,29 m³/h','3,33','/vrt-pro-tepelne-cerpadlo/#se-borehole-price-title','/tepelne-cerpadlo-vzduch-vzduch/','/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/#se-hp-buyer-hub-title','/prumerna-spotreba-tepelneho-cerpadla/','S11010')),'Public source comparison and buyer paths missing')
        body,n=re.subn(r'<section\s+data-se-hp-source-choice-v1="1"[^>]*>.*?</section\s*>','',body,flags=re.I|re.S)
        require(n==1,'Public comparison section identity mismatch')
    headings=tuple(re.findall(r'<h[1-3]\b[^>]*>(.*?)</h[1-3]\s*>',body,re.I|re.S))
    require(len(headings)>=3 and re.search(r'<h2\b[^>]*>',body,re.I) is not None,'Public original guide incomplete')
    links=tuple(re.findall(r'<a\b[^>]*\bhref=["\x27]([^"\x27]+)["\x27]',body,re.I))
    signature=(headings,links)
    if after:
        require(BASELINE_ARTICLE==signature,'Public original headings or links changed')
    else:
        BASELINE_ARTICLE=signature
        print('Existing heat pump article verified: '+str(len(headings))+' headings, '+str(len(links))+' links')
    for target,anchor in (('/vrt-pro-tepelne-cerpadlo/','se-borehole-price-title'),('/nejlepsi-tepelna-cerpadla-se-zdrojem-vzduchu/','se-hp-buyer-hub-title'),('/tepelne-cerpadlo-vzduch-vzduch/',None),('/prumerna-spotreba-tepelneho-cerpadla/',None),('/',None)):
        dest=public(target)
        require(marker not in dest and (anchor is None or 'id="'+anchor+'"' in dest),'Public destination or scope mismatch')

def readback(user,password,active):
    require(type(SNIPPET_ID) is int and SNIPPET_ID>0,'Snippet ID not established')
    status,row=wp('GET',f'/code-snippets/v1/snippets/{SNIPPET_ID}',user,password)
    if isinstance(row,dict) and isinstance(row.get('snippet'),dict):
        row=row['snippet']
    require(status==200 and isinstance(row,dict) and
            row.get('id')==SNIPPET_ID and row.get('name')==NAME and
            row.get('active') is active and row.get('scope')=='global' and
            str(row.get('code','')).strip()==PHP_CODE.strip(),
            'Snippet identity/source/active readback mismatch')

def preflight(user,password):
    status,plugins=wp('GET',PLUGINS,user,password)
    require(status==200 and isinstance(plugins,list) and len(plugins)<100 and
            sum(1 for p in plugins if isinstance(p,dict) and
                str(p.get('plugin','')).startswith('code-snippets/') and
                p.get('status')=='active')==1,
            'Code Snippets plugin not uniquely active')
    rows=[]
    seen=set()
    expected_total=None
    expected_pages=None
    for page in range(1,MAX_PAGES+1):
        status,items=wp('GET',SNIPPETS+str(page),user,password)
        require(status==200 and isinstance(items,list) and len(items)<=20,'Code Snippets pagination unavailable')
        if LAST_TOTAL is not None or LAST_PAGES is not None:
            require(isinstance(LAST_TOTAL,str) and LAST_TOTAL.isdigit() and isinstance(LAST_PAGES,str) and LAST_PAGES.isdigit(),'Code Snippets pagination metadata malformed')
            total,pages=int(LAST_TOTAL),int(LAST_PAGES)
            require(pages==((total+19)//20) and pages<=MAX_PAGES,'Code Snippets pagination metadata out of bounds')
            if expected_total is None:
                expected_total,expected_pages=total,pages
            require((total,pages)==(expected_total,expected_pages),'Code Snippets inventory changed during scan')
        elif expected_total is not None:
            raise Blocked('Code Snippets pagination metadata disappeared')
        for row in items:
            require(isinstance(row,dict) and type(row.get('id')) is int and row['id']>0 and isinstance(row.get('name'),str) and isinstance(row.get('code'),str),'Code Snippets inventory row incomplete')
            require(row['id'] not in seen,'Code Snippets pagination repeated an ID')
            seen.add(row['id'])
            rows.append(row)
        if expected_pages is not None:
            if page>=expected_pages:
                require(len(rows)==expected_total,'Code Snippets inventory count mismatch')
                break
            require(len(items)==20,'Code Snippets inventory ended early')
        elif len(items)<20:
            break
    else:
        raise Blocked('Code Snippets inventory exceeded bounded pagination')
    print('Complete paged inventory: '+str(len(rows))+' distinct snippets; no credentials or code logged')
    require(not any(isinstance(r,dict) and (
        r.get('name')==NAME or
        'solar_expert_heatpump_source_choice_v1' in str(r.get('code',''))
        ) for r in rows),'Existing heat pump source choice snippet or duplicate')
    check_public(False)

def receipt(status,**fields):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    data={'schema_version':1,'status':status,'snippet_id':SNIPPET_ID,
          'post_attempts':POST_ATTEMPTS,'theme_deployed':False,
          'native_post_writes':0,'catalog_writes':0,'affiliate_clicks':0,
          'synthetic_analytics_posts':0,**fields}
    RECEIPT.write_text(json.dumps(data,sort_keys=True,indent=2)+'\n',encoding='utf-8')
    print('SOLAR_HEATPUMP_SOURCE_CHOICE_RELEASE status='+status+
          ' posts='+str(POST_ATTEMPTS)+' wordpress_posts=0 theme=false')

def execute(user,password):
    global SNIPPET_ID
    control=json.loads(CONTROL.read_text(encoding='utf-8'))
    require(control=={'schema_version':1,'enabled':True,'revision':1,
                     'mode':MODE,'source_blob_sha1':SOURCE_BLOB},
            'One-shot heat pump source choice activation not armed')
    preflight(user,password)
    status,item=wp('POST','/code-snippets/v1/snippets',user,password,
        {'name':NAME,'code':PHP_CODE,'scope':'global','active':False,'desc':DESC})
    data=item.get('snippet',item) if isinstance(item,dict) else {}
    require(status in (200,201) and isinstance(data,dict) and
            type(data.get('id')) is int and data['id']>0,
            'Inactive create uncertain, never retry')
    SNIPPET_ID=data['id']
    readback(user,password,False)
    status,_=wp('POST',f'/code-snippets/v1/snippets/{SNIPPET_ID}/activate',
                user,password)
    require(status in (200,201,204),'Activation uncertain, never retry')
    readback(user,password,True)
    check_public(True)
    receipt('wp_verified',scoped_live_html_source=True,
            source_choice_examples_verified=True,existing_guide_preserved=True,canonical_verified=True)

def main():
    try:execute(os.getenv('SOLAR_WP_USER','').strip(),
                os.getenv('SOLAR_WP_APP_PASSWORD','').strip())
    except (Blocked,OSError,ValueError,TypeError,KeyError) as exc:
        reason=str(exc)
        if not re.match(r'^(One-shot|Existing|Public|Unexpected|Code|Snippet|Forbidden|WordPress|Missing|Inactive|Activation)',reason):
            reason='unknown or ambiguous prerequisite'
        receipt('blocked_no_retry',reason=reason[:130])
        sys.exit(2)

if __name__=='__main__':main()
