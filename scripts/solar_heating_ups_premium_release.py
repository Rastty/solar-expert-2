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
CONTROL=ROOT/'ops/solar-heating-ups-premium-release.json'
RECEIPT=ROOT/'artifacts/solar-heating-ups-premium-release.json'
NAME='Solar Expert heating UPS offers v1'
DESC='Two heating UPS kits with conditional runtime model'
MODE='one_existing_heating_ups_premium_put'
SOURCE_BLOB='ce5bbb8ea658c3c1cf75ee27f2c5199f7a947d5d'
SOURCE_PATH=ROOT/'content/snippets/heating-ups-offers-v2-premium.php'
PHP_CODE=SOURCE_PATH.read_text(encoding='utf-8')
BYTES=PHP_CODE.encode('utf-8')
BLOB=hashlib.sha1(('blob '+str(len(BYTES))+'\0').encode()+BYTES).hexdigest()
assert BLOB==SOURCE_BLOB,'Source file changed after review'
assert '<?php' not in PHP_CODE and 'add_filter(' in PHP_CODE
MARKER='data-se-heating-ups-premium-v2'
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
                 'Authorization':'Basic '+auth,'User-Agent':'SolarHeatingUpsPremium-OneShot/1.0'})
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
        '/zalozni-zdroj-elektriny-pro-domacnost/',
        '/zalozni-zdroj-pro-obehove-cerpadlo/',
        '/'), 'Forbidden public URL path')
    url=SITE+path+'?solar_heating_ups_premium_probe=20261206'
    req=request.Request(url,method='GET',headers={
        'Accept':'text/html','Cache-Control':'no-store,no-cache',
        'User-Agent':'SolarHeatingUpsPremium-GETOnly/1.0'})
    try:
        with request.build_opener(NoRedirect()).open(req,timeout=25) as res:
            raw=res.read(1500001)
            require(res.status==200 and res.url==url and len(raw)<=1500000 and
                    'text/html' in res.headers.get('Content-Type','').lower(),
                    'Public article HTTP/identity changed')
            return raw.decode('utf-8','replace')
    except (error.HTTPError,error.URLError,OSError,TimeoutError):
        raise Blocked('Public article unavailable; no write') from None


OLD_CODE=(ROOT/'content/snippets/heating-ups-offers-v1.php').read_text(encoding='utf-8')
old_raw=OLD_CODE.encode()
assert hashlib.sha1(('blob '+str(len(old_raw))+'\0').encode()+old_raw).hexdigest()=='1539345b91bbad9981370fe7e84070948312e82e'
BASELINE=None
class Parse(HTMLParser):
    def __init__(self):
        super().__init__()
        self.links=[];self.text=[];self.skip=0
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='a' and a.get('data-se-placement')=='heating_ups_editorial_offers':self.links.append(a)
        if tag in ('style','script','nav','svg'):self.skip+=1
    def handle_endtag(self,tag):
        if tag in ('style','script','nav','svg'):self.skip=max(0,self.skip-1)
    def handle_data(self,data):
        if not self.skip:self.text.append(data)
def check_public(after):
    global BASELINE
    slug='/zalozni-zdroj-pro-obehove-cerpadlo/'
    html=public(slug)
    head=inspect_head(re.search(r'<head(?:\s[^>]*)?>.*?</head\s*>',html,re.I|re.S).group(0))
    require(head['canonicals']==[SITE+slug] and len(head['titles'])==1 and not any('noindex' in str(x).lower() for x in head['robots']),'Public canonical/indexability changed')
    body=re.search(r'<article\b[^>]*>.*?</article\s*>',html,re.I|re.S)
    require(body is not None,'Public article missing');body=body.group(0)
    require(body.count('data-se-heating-ups-offers-v1="1"')==1 and body.count('data-se-ups-runtime-calc-v1="1"')==1 and body.count('id="se-urc-title"')==1 and body.count('id="se-heating-ups-offer-title"')==1,'Public existing offer or calculator missing')
    marker='data-se-heating-ups-premium-v2="1"'
    require(body.count(marker)==(1 if after else 0),'Public revision marker mismatch')
    p=Parse();p.feed(body)
    words=len(re.findall(r'[^\W\d_]+',' '.join(p.text),re.U))
    old={'vselektro-ups-800e-55ah':'https://www.vselektro.eu/zalozni-zdroj-500w-sinus-zz22-plus-aku-55ah/','vselektro-ups-800e-120ah':'https://www.vselektro.eu/zalozni-zdroj-500w-sinuspro-800e-plus-aku-120ah/'}
    new={'vselektro-ups-1000e-100ah':'https://www.vselektro.eu/zalozni-zdroj-700w-sinuspro-1000e-plus-aku-100ah/','vselektro-ups-1000e-200ah':'https://www.vselektro.eu/zalozni-zdroj-700w-sinuspro-1000e-plus-aku-200ah/'}
    expect=new if after else old
    require(len(p.links)==2 and {a.get('data-se-deal-id') for a in p.links}==set(expect),'Public offer identity changed')
    for a in p.links:
        u=urlparse(a.get('href',''));q=parse_qs(u.query)
        require(u.scheme=='https' and u.netloc=='ehub.cz' and u.path=='/system/scripts/click.php' and q.get('desturl')==[expect[a['data-se-deal-id']]] and len(q.get('a_aid',[]))==1 and len(q.get('a_bid',[]))==1 and a.get('data-se-monetized')=='true' and 'sponsored' in a.get('rel','').split(),'Public affiliate destination mismatch')
    js=re.search(r'<script id="se-urc-script-v1">([\s\S]*?)</script>',html)
    require(js is not None and 'upsRuntime' in js.group(1),'Public calculator script absent')
    # Preserve the native article outside the two nested sections; compare exact calculator script separately.
    native=re.sub(r'<section\b[^>]*data-se-heating-ups-offers-v1="1"[^>]*>[\s\S]*?</section>\s*[\s\S]*?</section>','',body,count=1)
    signature=(head['titles'],head['canonicals'],js.group(1),tuple(re.findall(r'<h2\b[^>]*>(.*?)</h2\s*>',native,re.I|re.S)))
    if after:
        require(BASELINE==signature,'Public native headings, title or calculator source changed')
        require(words>=1800 and all(x in body for x in ('031016961','031016964','10,1 h','20,2 h','se-heating-recharge','se-heating-sensitivity','se-heating-commissioning')) and all(x not in body for x in ('032011302','032011206')),'Public premium content incomplete')
    else:BASELINE=signature
    require(all(marker not in public(path) for path in ('/','/zalozni-zdroj-elektriny-pro-domacnost/')),'Public revision scope mismatch')
    print('HEATING_UPS_PUBLIC words='+str(words)+' revised='+str(after)+' offers=2')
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
    hits=[r for r in rows if r['name']==NAME or 'function solar_expert_heating_ups_offers_v1(' in r['code']]
    require(len(hits)==1 and hits[0]['name']==NAME,'Existing unique snippet identity changed')
    SNIPPET_ID=hits[0]['id'];readback(user,password,OLD_CODE)
    print('Existing exact active snippet verified; paged inventory='+str(len(rows)))
def receipt(status,**kw):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':SNIPPET_ID,'put_attempts':PUT_ATTEMPTS,'new_snippets':0,'native_post_writes':0,'affiliate_clicks':0,**kw},indent=2)+'\n')
    print('SOLAR_HEATING_UPS_PREMIUM status='+status+' puts='+str(PUT_ATTEMPTS))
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
