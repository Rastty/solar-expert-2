#!/usr/bin/env python3
"""Exact post #1676 CTEK video and approved merchant cards, same existing one-shot transport; never replay."""
import json,os,sys,hashlib,time
from pathlib import Path
from urllib.parse import urlparse,parse_qs
from html.parser import HTMLParser
from scripts import solar_panel_dimensions_offers_release as w
from scripts import solar_selector_actions_release as r
from scripts import editorial_release as editorial

ROOT=Path(__file__).resolve().parents[1]
CONTROL=ROOT/'ops/solar-ctek1676-cta-release.json'
RECEIPT=ROOT/'artifacts/solar-ctek1676-cta-release.json'
BLOB='a1523ab7f728471cb9222301b9f4a4ee1587e7c9'
MODE='one_reversible_ctek_post1676_cta'
SRC=ROOT/'content/snippets/ctek1676-cta-v1.php'
w.NAME='Solar Expert CTEK post 1676 video and offers v1'
w.DESC='Exact CTEK published review: visible video CTA and two validated runtime partner routes'
w.PHP_CODE=SRC.read_text(encoding='utf-8')
raw=SRC.read_bytes()
w.require(hashlib.sha1(('blob '+str(len(raw))+'\0').encode()+raw).hexdigest()==BLOB,'Reviewed PHP source drift')
SLUG='/ctek-mxs-5-0-recenze/'
TARGETS={'battery-cz':'https://www.battery.cz/nabijecka-ctek-mxs-5-0--12v-0-8a-5a-s-teplotnim-cidlem/',
         'solar-import-cz':'https://www.solar-import.cz/nabijecky-2/ctek-nabijecka-mxs-5-0-12v-0-8a-5a-s-teplotnim-cidlem/'}
MARKER='data-se-ctek1676-cta-v1="1"'
VIDEO='https://www.youtube.com/watch?v=L1-H9rjhMbU'
BASELINE='c80e08db9af419d251fec2c63ca04137a0f295790b13cbbfa59f879a50562c9c'

class Links(HTMLParser):
    def __init__(self):
        super().__init__();self.cards=[];self.video=[];self.merchant=[]
    def handle_starttag(self,tag,attrs):
        if tag!='a':return
        a=dict(attrs)
        if a.get('data-se-placement')=='ctek1676_editorial_offers':self.cards.append(a)
        if a.get('href')==VIDEO:self.video.append(a)
        if a.get('href') in TARGETS.values():self.merchant.append(a)

def base_keys(base):
    u=urlparse(base);q=parse_qs(u.query)
    w.require(u.scheme=='https' and u.netloc=='ehub.cz' and u.path=='/system/scripts/click.php' and not u.fragment and not u.params and
        set(q)=={'a_aid','a_bid'} and all(len(v)==1 and w.re.fullmatch(r'[A-Za-z0-9_-]+',v[0]) for v in q.values()) and
        w.re.fullmatch(r'(?:a_aid=[A-Za-z0-9_-]+&a_bid=[A-Za-z0-9_-]+|a_bid=[A-Za-z0-9_-]+&a_aid=[A-Za-z0-9_-]+)',u.query),
        'Configured affiliate base identity unavailable')
    return q

def read_public_exact(url):
    allowed={w.SITE+SLUG:'article',w.SITE+'/?solar_panel_dimensions_offers_probe=20261129':'home_control',w.SITE+'/solarni-sestava-na-chatu/?solar_panel_dimensions_offers_probe=20261129':'other_control'}
    w.require(url in allowed,'Forbidden public article URL')
    family=allowed[url]
    req=w.request.Request(url,method='GET',headers={'Accept':'text/html','Cache-Control':'no-store,no-cache','User-Agent':'SolarCTEK1676-GETOnly/1.0'})
    for attempt in range(2):
        try:
            with w.request.build_opener(w.NoRedirect()).open(req,timeout=25) as res:
                data=res.read(1500001)
                w.require(res.status==200 and res.url==url and len(data)<=1500000 and 'text/html' in res.headers.get('Content-Type',''),'Public article identity mismatch')
                return data.decode('utf-8','replace')
        except w.error.HTTPError as exc:
            if attempt or exc.code not in (502,503,504):raise
            print('SOLAR_CTEK1676_PUBLIC_GET_RETRY family='+family+' status='+str(exc.code))
        except (w.error.URLError,TimeoutError,ConnectionError):
            if attempt:raise
            print('SOLAR_CTEK1676_PUBLIC_GET_RETRY family='+family+' status=network')
        time.sleep(0.5)
    raise w.Blocked('Public article GET retry exhausted')

def check_public(after):
    url=w.SITE+SLUG
    html=read_public_exact(url)
    head=w.re.search(r'<head(?:\s[^>]*)?>.*?</head\s*>',html,w.re.I|w.re.S)
    w.require(head is not None,'Missing public head')
    h=w.inspect_head(head.group(0))
    w.require(h['canonicals']==[url] and len(h['titles'])==1 and not any('noindex' in str(x).lower() for x in h['robots']),'Public canonical/indexability drift')
    w.require('se-ctek-guide' in html and 'id="nakup"' in html and html.count(MARKER)==int(after),'Public article/CTA mount mismatch')
    config=w.re.findall(r'(?:var )?SolarExpertConfig\s*=\s*(\{.*?\});',html,w.re.S)
    w.require(len(config)==1,'Public affiliate config unavailable')
    bases=json.loads(config[0]).get('affiliateBases',{})
    w.require(isinstance(bases,dict) and all(isinstance(bases.get(m),str) for m in TARGETS),'Configured merchant unavailable')
    approved={m:base_keys(bases[m]) for m in TARGETS}
    links=Links();links.feed(html)
    w.require(len(links.merchant)==2 and {a.get('href') for a in links.merchant}==set(TARGETS.values()),'Original merchant references drift')
    if after:
        w.require(len(links.video)==2 and sum('se-btn-primary' in a.get('class','').split() for a in links.video)==1,'Visible video CTA missing')
        w.require(len(links.cards)==2 and {a.get('data-se-merchant') for a in links.cards}==set(TARGETS),'Missing approved merchant routes')
        for a in links.cards:
            u=urlparse(a['href']);q=parse_qs(u.query);m=a['data-se-merchant']
            w.require(u.scheme=='https' and u.netloc=='ehub.cz' and u.path=='/system/scripts/click.php' and not u.params and not u.fragment and
                q=={**approved[m],'desturl':[TARGETS[m]]} and a.get('data-se-product-id')=='ctek-mxs-5-0' and
                a.get('data-se-monetized')=='true' and {'sponsored','nofollow','noopener'}<=set(a.get('rel','').split()),'Card mapping drift')
        w.require('Partnerské odkazy: při nákupu můžeme získat provizi' in html and html.index(MARKER)<html.index('aria-label="Obsah článku"'),'CTA position/disclosure drift')
    else:
        w.require(not links.cards and len(links.video)==1 and len(w.re.findall(r'<nav\b[^>]*aria-label="Obsah článku"[^>]*>',html))==1,'Existing source CTA anchor drift')
    for path in ('/','/solarni-sestava-na-chatu/'):
        w.require(MARKER not in read_public_exact(w.SITE+path+'?solar_panel_dimensions_offers_probe=20261129'),'Offers leaked outside article')

def post_identity():
    post=editorial.wp('GET','/wp/v2/posts/1676',query={'context':'edit','_fields':'id,slug,status,link,content,modified_gmt,title'})
    w.require(post['id']==1676 and post['slug']==SLUG.strip('/') and post['status']=='publish' and post['link']==w.SITE+SLUG and
      editorial.sha(editorial.raw(post))==BASELINE and post.get('modified_gmt')=='2026-12-23T12:29:40' and
      editorial.raw_title(post)=='CTEK MXS 5.0 recenze: zimní nabíjení 12V baterií','Authenticated article source drift')

def preflight(user,password):
    post_identity()
    st,plugins=r.wp('GET',r.PLUGINS,user,password)
    w.require(st==200 and isinstance(plugins,list) and len(plugins)<100 and
        sum(1 for p in plugins if isinstance(p,dict) and str(p.get('plugin','')).startswith('code-snippets/') and p.get('status')=='active')==1,'Code Snippets plugin not uniquely active')
    seen=set();total=pages=None
    for page in range(1,r.MAX_PAGES+1):
        st,items=r.wp('GET',r.SNIPPETS+str(page),user,password)
        w.require(st==200 and isinstance(items,list) and len(items)<=20,'Inventory unavailable')
        if r.LAST_TOTAL is not None or r.LAST_PAGES is not None:
            w.require(isinstance(r.LAST_TOTAL,str) and r.LAST_TOTAL.isdigit() and isinstance(r.LAST_PAGES,str) and r.LAST_PAGES.isdigit(),'Malformed inventory')
            t,p=int(r.LAST_TOTAL),int(r.LAST_PAGES)
            w.require(p==(t+19)//20 and p<=r.MAX_PAGES,'Inventory bounds')
            if total is None:total,pages=t,p
            w.require((t,p)==(total,pages),'Inventory changed')
        elif total is not None:raise w.Blocked('Inventory metadata disappeared')
        for row in items:
            w.require(isinstance(row,dict) and type(row.get('id')) is int and row['id']>0 and isinstance(row.get('name'),str) and isinstance(row.get('code'),str) and row['id'] not in seen,'Invalid inventory row')
            seen.add(row['id'])
            w.require(row['name']!=w.NAME and 'function solar_expert_ctek1676_cta_v1(' not in row['code'],'Existing offer snippet or duplicate')
        if pages is not None:
            if page>=pages:
                w.require(len(seen)==total,'Inventory count mismatch');break
            w.require(len(items)==20,'Inventory ended early')
        elif len(items)<20:break
    else:raise w.Blocked('Inventory exceeded bound')
    check_public(False)
    print('CTEK1676 unique exact article, paged inventory='+str(len(seen)))

def receipt(status,**details):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'post_id':1676,'canonical_url':w.SITE+SLUG,'snippet_id':w.SNIPPET_ID,
      'post_attempts':w.POST_ATTEMPTS,'native_post_writes':0,'catalog_writes':0,'affiliate_clicks':0,**details},indent=2)+'\n')
    print('SOLAR_CTEK1676_OFFERS_RELEASE status='+status+' posts='+str(w.POST_ATTEMPTS))

def execute(apply):
    w.require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':apply,'revision':2,'mode':MODE,'source_blob_sha1':BLOB},'Exact release control drift')
    user=os.getenv('SOLAR_WP_USER','').strip();password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
    preflight(user,password)
    if not apply:
        receipt('authenticated_preview_verified');return
    st,item=w.wp('POST','/code-snippets/v1/snippets',user,password,{'name':w.NAME,'code':w.PHP_CODE,'scope':'global','active':False,'desc':w.DESC})
    data=item.get('snippet',item) if isinstance(item,dict) else {}
    w.require(st in (200,201) and type(data.get('id')) is int and data['id']>0,'Inactive create uncertain; never retry')
    w.SNIPPET_ID=data['id']
    w.readback(user,password,False)
    st,_=w.wp('POST',f'/code-snippets/v1/snippets/{w.SNIPPET_ID}/activate',user,password)
    w.require(st in (200,201,204),'Activation uncertain; never retry')
    w.readback(user,password,True)
    check_public(True)
    post_identity()
    receipt('wp_verified',approved_routes_verified=True,original_post_preserved=True)

if __name__=='__main__':
    try:
        w.require(sys.argv[1:] in (['--review'],['--apply']),'Unknown invocation')
        execute(sys.argv[1:]==['--apply'])
    except (w.Blocked,r.Blocked,editorial.Blocked,OSError,ValueError,TypeError,KeyError) as e:
        receipt('blocked_no_retry',reason=str(e)[:150] if isinstance(e,(w.Blocked,r.Blocked,editorial.Blocked)) else type(e).__name__)
        sys.exit(2)
