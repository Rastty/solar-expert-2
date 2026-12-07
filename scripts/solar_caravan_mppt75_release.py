#!/usr/bin/env python3
"""Exact existing caravan snippet update; no new snippet or native post write."""
import hashlib,json,os,sys
from pathlib import Path
from html.parser import HTMLParser
from urllib.parse import urlparse,parse_qs
from scripts import solar_selector_actions_release as w
from scripts import solar_caravan_panel_decision_release as old
from scripts import editorial_release as editorial

ROOT=Path(__file__).resolve().parents[1]
CONTROL=ROOT/'ops/solar-caravan-mppt75-release.json'
RECEIPT=ROOT/'artifacts/solar-caravan-mppt75-release.json'
MODE='one_existing_caravan_mpp75_put'
BLOB='0a82aa0838436f91e97ec783206b54ee2280da6b'
SRC=ROOT/'content/snippets/caravan-panel-decision-v2-mppt75.php'
raw=SRC.read_bytes()
w.require(hashlib.sha1(('blob '+str(len(raw))+'\0').encode()+raw).hexdigest()==BLOB,'Reviewed PHP drift')
w.NAME=old.NAME
w.DESC=old.DESC
w.OLD_CODE=old.PHP_CODE
w.PHP_CODE=raw.decode('utf-8')
MARKER='data-se-caravan-mppt75-offer-v1="1"'
SLUG='/solarni-panel-na-karavan-200w/'
TARGET='https://www.vselektro.eu/solarni-regulator-victron-energy-mppt-smartsolar-75v-15a/'

class Links(HTMLParser):
    def __init__(self):
        super().__init__();self.cards=[];self.direct=[];self.cross=0
    def handle_starttag(self,tag,attrs):
        if tag!='a':return
        a=dict(attrs);u=urlparse(a.get('href',''))
        if a.get('data-se-placement')=='caravan_mppt75_editorial':self.cards.append(a)
        if u.hostname in ('vselektro.eu','www.vselektro.eu') and u.path==urlparse(TARGET).path:self.direct.append(a)
        if u.path=='/lifepo4-baterie-12v-100ah-srovnani/':self.cross+=1

def identity():
    post=editorial.wp('GET','/wp/v2/posts/1618',query={'context':'edit','_fields':'id,slug,status,link,content'})
    w.require(post['id']==1618 and post['slug']==SLUG.strip('/') and post['status']=='publish' and post['link']==w.SITE+SLUG,'Authenticated article identity drift')
    content=editorial.raw(post)
    w.require(content.count('Jak velkou 12V baterii ke karavanovému panelu?')==1,'Exact article anchor drift')
    return hashlib.sha256(content.encode()).hexdigest()

def public(after):
    old.check_public(True)
    html=old.public(SLUG)
    w.require(html.count(MARKER)==int(after),'Public new section marker mismatch')
    links=Links();links.feed(html)
    if after:
        w.require(len(links.cards)==1 and not links.direct and links.cross>=1,'Missing configured purchase or internal guide route')
        a=links.cards[0];u=urlparse(a['href']);q=parse_qs(u.query)
        w.require(u.scheme=='https' and u.hostname=='ehub.cz' and u.path=='/system/scripts/click.php' and
            q.get('desturl')==[TARGET] and len(q.get('a_aid',[]))==len(q.get('a_bid',[]))==1 and
            a.get('data-se-monetized')=='true' and 'sponsored' in a.get('rel','').split(),'Exact affiliate card drift')
        w.require('Aktuální cenu a sklad tohoto modelu nemáme potvrzené.' in html and 'se-caravan-mppt75-click-v1' in html,'Missing uncertainty disclosure or trusted-click handler')
    else:w.require(not links.cards,'Offer already exists')
    for path in ('/','/solarni-sestava-na-chatu/'):
        w.require(MARKER not in old.public(path),'Offer leaked outside article')

def preflight(user,password):
    public(False)
    st,plugins=w.wp('GET',w.PLUGINS,user,password)
    w.require(st==200 and isinstance(plugins,list) and len(plugins)<100 and
      sum(1 for p in plugins if isinstance(p,dict) and str(p.get('plugin','')).startswith('code-snippets/') and p.get('status')=='active')==1,'Code Snippets plugin not uniquely active')
    rows=[];seen=set();total=pages=None
    for page in range(1,w.MAX_PAGES+1):
        st,items=w.wp('GET',w.SNIPPETS+str(page),user,password)
        w.require(st==200 and isinstance(items,list) and len(items)<=20,'Inventory unavailable')
        if w.LAST_TOTAL is not None or w.LAST_PAGES is not None:
            w.require(isinstance(w.LAST_TOTAL,str) and w.LAST_TOTAL.isdigit() and isinstance(w.LAST_PAGES,str) and w.LAST_PAGES.isdigit(),'Malformed inventory')
            t,p=int(w.LAST_TOTAL),int(w.LAST_PAGES)
            w.require(p==(t+19)//20 and p<=w.MAX_PAGES,'Inventory bounds')
            if total is None:total,pages=t,p
            w.require((t,p)==(total,pages),'Inventory changed')
        elif total is not None:raise w.Blocked('Inventory metadata disappeared')
        for row in items:
            w.require(isinstance(row,dict) and type(row.get('id')) is int and row['id']>0 and isinstance(row.get('name'),str) and isinstance(row.get('code'),str) and row['id'] not in seen,'Invalid inventory row')
            seen.add(row['id']);rows.append(row)
        if pages is not None:
            if page>=pages:
                w.require(len(rows)==total,'Inventory count mismatch');break
            w.require(len(items)==20,'Inventory ended early')
        elif len(items)<20:break
    else:raise w.Blocked('Inventory exceeded bound')
    hits=[r for r in rows if r['name']==w.NAME or 'function solar_expert_caravan_panel_decision_v1(' in r['code']]
    w.require(len(hits)==1 and hits[0]['name']==w.NAME,'Existing unique caravan snippet drift')
    w.require(not any(MARKER in r['code'] for r in rows),'Duplicate new offer marker')
    w.SNIPPET_ID=hits[0]['id'];w.readback(user,password,w.OLD_CODE)
    public(False)
    print('CARAVAN existing exact active snippet verified; paged inventory='+str(len(rows)))

def receipt(status,**details):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':w.SNIPPET_ID,'post_id':1618,'put_attempts':w.PUT_ATTEMPTS,'new_snippets':0,'native_post_writes':0,'catalog_writes':0,'affiliate_clicks':0,**details},indent=2)+'\n')
    print('SOLAR_CARAVAN_MPPT75_RELEASE status='+status+' puts='+str(w.PUT_ATTEMPTS))

def execute(apply):
    w.require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':apply,'revision':1,'mode':MODE,'source_blob_sha1':BLOB},'Exact release control drift')
    user=os.getenv('SOLAR_WP_USER','').strip();password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
    digest=identity();preflight(user,password);w.require(identity()==digest,'Concurrent post drift')
    if not apply:receipt('authenticated_preview_verified');return
    st,_=w.wp('PUT',f'/code-snippets/v1/snippets/{w.SNIPPET_ID}',user,password,{'name':w.NAME,'code':w.PHP_CODE,'scope':'global','active':True,'desc':w.DESC})
    w.require(st in (200,204),'Ambiguous PUT result')
    w.readback(user,password,w.PHP_CODE);public(True)
    w.require(identity()==digest,'Native article changed')
    receipt('wp_verified',public_route_verified=True,original_post_preserved=True)

if __name__=='__main__':
    try:
        w.require(sys.argv[1:] in (['--review'],['--apply']),'Unknown invocation')
        execute(sys.argv[1:]==['--apply'])
    except (w.Blocked,old.Blocked,editorial.Blocked,OSError,ValueError,TypeError,KeyError) as e:
        receipt('blocked_no_retry',reason=str(e)[:150] if isinstance(e,(w.Blocked,old.Blocked,editorial.Blocked)) else type(e).__name__)
        sys.exit(2)
