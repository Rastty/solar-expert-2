#!/usr/bin/env python3
"""Exact post #1665 purchase cards, one inactive create and one activation, never replay."""
import json,os,sys,hashlib
from pathlib import Path
from urllib.parse import urlparse,parse_qs
from html.parser import HTMLParser
from scripts import solar_panel_dimensions_offers_release as w
from scripts import solar_selector_actions_release as r
from scripts import editorial_release as editorial

ROOT=Path(__file__).resolve().parents[1]
CONTROL=ROOT/'ops/solar-lfp100-offers-release.json'
RECEIPT=ROOT/'artifacts/solar-lfp100-offers-release.json'
BLOB='2915148030e02cc09c26ee8836647868dff1a593'
MODE='one_reversible_lfp100_post1665_offers'
SRC=ROOT/'content/snippets/lfp100-offers-v3-live.php'
w.NAME='Solar Expert LiFePO4 100Ah post 1665 offers v3'
w.DESC='Exact published LiFePO4 comparison: two configured offers and approved merchant anchor'
w.PHP_CODE=SRC.read_text(encoding='utf-8')
raw=SRC.read_bytes()
w.require(hashlib.sha1(('blob '+str(len(raw))+'\0').encode()+raw).hexdigest()==BLOB,'Reviewed PHP source drift')
SLUG='/lifepo4-baterie-12v-100ah-srovnani/'
TARGETS={'epever-12v-100ah':'https://www.vselektro.eu/lifepo4-baterie-12v-100ah-epever-lfp1-28kwh12-8v-p65l2ev50/',
         'sunstone-slpo12-100n':'https://www.vselektro.eu/lifepo4-baterie-12v-100ah-sunstone-power-slpo12-100n/'}
MARKER='data-se-lfp100-offers-v1="1"'

class Links(HTMLParser):
    def __init__(self):
        super().__init__();self.cards=[];self.merchant=[];self.tracked=[]
    def handle_starttag(self,tag,attrs):
        if tag!='a':return
        a=dict(attrs);u=urlparse(a.get('href',''));q=parse_qs(u.query)
        if a.get('data-se-placement')=='lfp100_editorial_offers':self.cards.append(a)
        if u.hostname in ('vselektro.eu','www.vselektro.eu'):self.merchant.append(a)
        if u.hostname=='ehub.cz' and q.get('desturl',[None])[0] in TARGETS.values():self.tracked.append(a)

def check_public(after):
    # Reuse the exact bounded public reader; canonical/noindex separately checked.
    url=w.SITE+SLUG
    req=w.request.Request(url,method='GET',headers={'Accept':'text/html','Cache-Control':'no-cache','User-Agent':'SolarLFP100Offers-GETOnly/1.0'})
    with w.request.build_opener(w.NoRedirect()).open(req,timeout=25) as res:
        data=res.read(1500001)
        w.require(res.status==200 and res.url==url and len(data)<=1500000 and 'text/html' in res.headers.get('Content-Type',''),'Public article identity mismatch')
        html=data.decode('utf-8','replace')
    head=w.re.search(r'<head(?:\s[^>]*)?>.*?</head\s*>',html,w.re.I|w.re.S)
    w.require(head is not None,'Missing public head')
    h=w.inspect_head(head.group(0))
    w.require(h['canonicals']==[url] and len(h['titles'])==1 and not any('noindex' in str(x).lower() for x in h['robots']),'Public canonical/indexability drift')
    w.require('se-lfp100-guide' in html and 'id="nakup"' in html and html.count(MARKER)==int(after),'Public article/offer mount mismatch')
    links=Links();links.feed(html)
    if after:
        w.require(len(links.cards)==2 and len(links.tracked)>=3 and not links.merchant and {a.get('data-se-product-id') for a in links.cards}==set(TARGETS),'Missing approved merchant routes')
        for a in links.cards:
            u=urlparse(a['href']);q=parse_qs(u.query)
            w.require(u.scheme=='https' and u.hostname=='ehub.cz' and u.path=='/system/scripts/click.php' and
                q.get('desturl')==[TARGETS[a['data-se-product-id']]] and len(q.get('a_aid',[]))==len(q.get('a_bid',[]))==1 and
                a.get('data-se-monetized')=='true' and 'sponsored' in a.get('rel','').split(),'Card mapping drift')
        w.require('Aktuální sklad ani ceny nemáme potvrzené' in html,'Missing uncertainty disclosure')
    else:
        w.require(not links.cards and any(a.get('href')==TARGETS['sunstone-slpo12-100n'] for a in links.merchant),'Old merchant anchor changed')
    for path in ('/','/solarni-sestava-na-chatu/'):
        w.require(MARKER not in w.public(path),'Offers leaked outside article')

def post_identity():
    post=editorial.wp('GET','/wp/v2/posts/1665',query={'context':'edit','_fields':'id,slug,status,link,content'})
    w.require(post['id']==1665 and post['slug']==SLUG.strip('/') and post['status']=='publish' and post['link']==w.SITE+SLUG and
      editorial.sha(editorial.raw(post))=='17bcefb530a7901448a8958ef7523f233e8c19f182993e7778c5386cb36025ff','Authenticated article source drift')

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
            w.require(row['name']!=w.NAME and 'function solar_expert_lfp100_offers_v1(' not in row['code'],'Existing offer snippet or duplicate')
        if pages is not None:
            if page>=pages:
                w.require(len(seen)==total,'Inventory count mismatch');break
            w.require(len(items)==20,'Inventory ended early')
        elif len(items)<20:break
    else:raise w.Blocked('Inventory exceeded bound')
    check_public(False)
    print('LFP100 unique exact article, paged inventory='+str(len(seen)))

def receipt(status,**details):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'post_id':1665,'canonical_url':w.SITE+SLUG,'snippet_id':w.SNIPPET_ID,
      'post_attempts':w.POST_ATTEMPTS,'native_post_writes':0,'catalog_writes':0,'affiliate_clicks':0,**details},indent=2)+'\n')
    print('SOLAR_LFP100_OFFERS_RELEASE status='+status+' posts='+str(w.POST_ATTEMPTS))

def execute(apply):
    w.require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':apply,'revision':1,'mode':MODE,'source_blob_sha1':BLOB},'Exact release control drift')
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
