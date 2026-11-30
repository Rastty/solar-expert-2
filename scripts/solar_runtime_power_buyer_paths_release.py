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
CONTROL=ROOT/'ops/solar-runtime-power-buyer-paths-release.json'
RECEIPT=ROOT/'artifacts/solar-runtime-power-buyer-paths-release.json'
NAME='Solar Expert runtime power buyer paths v1'
DESC='Two contextual routes to existing power-specific battery offers'
MODE='one_reversible_runtime_power_buyer_paths'
SOURCE_BLOB='63be388401af5aafb87a681ebcc0add7d18d8d3c'
SOURCE_PATH=ROOT/'content/snippets/runtime-power-buyer-paths-v1.php'
PHP_CODE=SOURCE_PATH.read_text(encoding='utf-8')
BYTES=PHP_CODE.encode('utf-8')
BLOB=hashlib.sha1(('blob '+str(len(BYTES))+'\0').encode()+BYTES).hexdigest()
assert BLOB==SOURCE_BLOB,'Source file changed after review'
assert '<?php' not in PHP_CODE and 'add_filter(' in PHP_CODE
MARKER='data-se-runtime-power-buyer-v1'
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
                 'Authorization':'Basic '+auth,'User-Agent':'SolarRuntimePowerBuyerPaths-OneShot/1.0'})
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
        '/jakou-baterii-k-menici-2000w/',
        '/jakou-baterii-k-menici-3000w/',
        '/jak-dlouho-vydrzi-baterie-fotovoltaika/',
        '/sady-pro-solarni-napajeni-kompletni-pruvodce/',
        '/solarni-sestava-na-chatu/',
        '/'), 'Forbidden public URL path')
    url=SITE+path+'?solar_runtime_power_buyer_paths_probe=20261130'
    req=request.Request(url,method='GET',headers={
        'Accept':'text/html','Cache-Control':'no-store,no-cache',
        'User-Agent':'SolarRuntimePowerBuyerPaths-GETOnly/1.0'})
    try:
        with request.build_opener(NoRedirect()).open(req,timeout=25) as res:
            raw=res.read(1500001)
            require(res.status==200 and res.url==url and len(raw)<=1500000 and
                    'text/html' in res.headers.get('Content-Type','').lower(),
                    'Public article HTTP/identity changed')
            return raw.decode('utf-8','replace')
    except (error.HTTPError,error.URLError,OSError,TimeoutError):
        raise Blocked('Public article unavailable; no write') from None

TARGET='/jak-dlouho-vydrzi-baterie-fotovoltaika/'
OFFERS={
    '/jakou-baterii-k-menici-2000w/':('se-battery2000-buying-title','battery2000_editorial_buying',{
        'epever-24v-100ah':'https://www.vselektro.eu/lifepo4-baterie-24v-100ah-epever-lfp2-56kwh25-6v-p65l2ev50/',
        'epever-51v-100ah':'https://www.vselektro.eu/lifepo4-pack-51-2v-100ah-epever-lfp5-12kwh51-2v/',
        'inverter-carspa-p2000u-24':'https://www.vselektro.eu/menic-napeti-carspa-p2000-24v-230v-2000w-sinus-usb/' }),
    '/jakou-baterii-k-menici-3000w/':('se-battery3000-offers-title','battery3000_editorial_banks',{
        'epever-24v-100ah':'https://www.vselektro.eu/lifepo4-baterie-24v-100ah-epever-lfp2-56kwh25-6v-p65l2ev50/',
        'epever-51v-100ah':'https://www.vselektro.eu/lifepo4-pack-51-2v-100ah-epever-lfp5-12kwh51-2v/'})
}
BASELINE_ARTICLE=None

class OfferParser(HTMLParser):
    def __init__(self,placement):
        super().__init__()
        self.placement=placement
        self.links=[]
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='a' and a.get('data-se-placement')==self.placement:
            self.links.append(a)

def check_head(html,slug):
    outer_head=re.search(r'<head(?:\s[^>]*)?>.*?</head\s*>',html,re.I|re.S)
    require(outer_head is not None,'Public document head missing')
    head=inspect_head(outer_head.group(0))
    require(head['canonicals']==[SITE+slug] and len(head['titles'])==1 and not any('noindex' in str(x).lower() for x in head['robots']),'Public canonical/indexability changed')

def check_public(after):
    global BASELINE_ARTICLE
    marker='data-se-runtime-power-buyer-v1="1"'
    for slug,(anchor,placement,expected) in OFFERS.items():
        html=public(slug)
        check_head(html,slug)
        require(html.count('id="'+anchor+'"')==1 and marker not in html,'Public existing offer destination missing')
        parser=OfferParser(placement)
        parser.feed(html)
        require(len(parser.links)==len(expected) and {a.get('data-se-product-id') for a in parser.links}==set(expected),'Public existing offer identity changed')
        for a in parser.links:
            u=urlparse(a.get('href','')); q=parse_qs(u.query)
            require(u.scheme=='https' and u.netloc=='ehub.cz' and u.path=='/system/scripts/click.php' and q.get('desturl')==[expected[a['data-se-product-id']]] and len(q.get('a_aid',[]))==1 and len(q.get('a_bid',[]))==1 and a.get('data-se-monetized')=='true','Public existing affiliate destination mismatch')
    html=public(TARGET)
    check_head(html,TARGET)
    require(html.count(marker)==(1 if after else 0),'Public decision path marker mismatch')
    article=re.search(r'<article\b[^>]*>.*?</article\s*>',html,re.I|re.S)
    require(article is not None,'Public original article missing')
    body=article.group(0)
    require(body.count('id="se-runtime-buy"')==1,'Existing buyer section anchor missing')
    if after:
        block=re.search(r'<aside\s+data-se-runtime-power-buyer-v1="1"[^>]*>.*?</aside\s*>',body,re.I|re.S)
        require(block is not None,'Public decision card missing')
        require(all('href="'+slug+'#'+row[0]+'"' in block.group(0) for slug,row in OFFERS.items()),'Public decision destination missing')
        require(all(x in block.group(0) for x in ('3,6 h','2,4 h','107 A / 53 A','160 A / 80 A')),'Public decision examples missing')
        body=body[:block.start()]+body[block.end():]
    headings=tuple(re.findall(r'<h[1-3]\b[^>]*>(.*?)</h[1-3]\s*>',body,re.I|re.S))
    links=tuple(re.findall(r'<a\b[^>]*\bhref=["\x27]([^"\x27]+)["\x27]',body,re.I))
    require(len(headings)>=3 and len(links)>=3,'Public original guide incomplete')
    signature=(headings,links)
    if after:
        require(BASELINE_ARTICLE==signature,'Public original headings or links changed')
    else:
        BASELINE_ARTICLE=signature
    require(all(marker not in public(x) for x in ('/','/solarni-sestava-na-chatu/','/sady-pro-solarni-napajeni-kompletni-pruvodce/')),'Public decision paths leaked outside scope')
    print(('Two contextual buyer paths and five unchanged eHub destinations verified' if after else 'Three canonical source pages and existing eHub destinations verified')+' without affiliate navigation')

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
        'solar_expert_runtime_power_buyer_paths_v1' in str(r.get('code',''))
        ) for r in rows),'Existing runtime power buyer paths snippet or duplicate')
    check_public(False)

def receipt(status,**fields):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    data={'schema_version':1,'status':status,'snippet_id':SNIPPET_ID,
          'post_attempts':POST_ATTEMPTS,'theme_deployed':False,
          'native_post_writes':0,'catalog_writes':0,'affiliate_clicks':0,
          'synthetic_analytics_posts':0,**fields}
    RECEIPT.write_text(json.dumps(data,sort_keys=True,indent=2)+'\n',encoding='utf-8')
    print('SOLAR_RUNTIME_POWER_BUYER_PATHS_RELEASE status='+status+
          ' posts='+str(POST_ATTEMPTS)+' wordpress_posts=0 theme=false')

def execute(user,password):
    global SNIPPET_ID
    control=json.loads(CONTROL.read_text(encoding='utf-8'))
    require(control=={'schema_version':1,'enabled':True,'revision':1,
                     'mode':MODE,'source_blob_sha1':SOURCE_BLOB},
            'One-shot runtime power buyer paths activation not armed')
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
            two_buyer_paths_verified=True,existing_guide_preserved=True,canonical_verified=True)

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
