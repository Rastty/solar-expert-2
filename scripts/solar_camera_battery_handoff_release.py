"""One exact in-place update of existing homepage entry-point snippet; reuse paginated CAS writer."""
import hashlib,json,os,re,sys
from pathlib import Path
from scripts import solar_builder_recovery_buying_release as w
from scripts.solar_serp_boundary_release import inspect_head
ROOT=Path(__file__).resolve().parents[1]
OLD=ROOT/'content/snippets/camera-autonomy-v1.php'
NEW=ROOT/'content/snippets/camera-autonomy-v2.php'
CONTROL=ROOT/'ops/solar-camera-battery-handoff-release.json'
RECEIPT=ROOT/'artifacts/camera-battery-handoff-release.json'
MODE='one_existing_camera_autonomy_put'
BLOB='0a739312f45a7c9963b37d63b9a56f2011cf417e'
def blob(p):
    b=p.read_bytes()
    return hashlib.sha1(('blob '+str(len(b))+'\0').encode()+b).hexdigest()
assert blob(OLD)=='5ce27e53ac2985df7020348decc08cf9c76e2834'
assert blob(NEW)==BLOB
w.NAME='Solar Expert camera autonomy v1'
w.DESC='Camera recording decision and multi-day energy reserve'
w.PHP_CODE=NEW.read_text()
OLD_CODE=OLD.read_text()
MARKER='data-se-camera-battery-handoff-v1="1"'
TARGET='/solarni-panel-pro-wifi-kameru-a-router-na-chate/'
COMPARE='/lifepo4-baterie-12v-100ah-srovnani/'
PRESET='/vyber-baterii/?scenario=camera24h'
TARGETS=(TARGET,COMPARE,'/vyber-baterii/','/','/solarni-sestava-na-chatu/')
from urllib import request
from html.parser import HTMLParser
class Markup(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.words=[];self.in_article=0;self.markers=[];self.links=[]
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='article':self.in_article+=1
        if self.in_article and a.get('data-se-camera-battery-handoff-v1')=='1':self.markers.append(tag)
        if self.in_article and tag=='a':self.links.append(a.get('href',''))
    def handle_endtag(self,tag):
        if tag=='article':self.in_article=max(0,self.in_article-1)
    def handle_data(self,data):
        if self.in_article:self.words+=data.split()
def public(path):
    w.require(path in TARGETS,'Forbidden public path')
    url=w.SITE+path+'?solar_camera_battery_handoff=20261208'
    req=request.Request(url,headers={'Accept':'text/html','Cache-Control':'no-cache','User-Agent':'SolarCameraBuyerHandoff/1.0'})
    with request.build_opener(w.NoRedirect()).open(req,timeout=25) as res:
        raw=res.read(1500001)
        w.require(res.status==200 and res.url==url and len(raw)<=1500000 and 'text/html' in res.headers.get('Content-Type','').lower(),'Public response identity changed')
    html=raw.decode('utf-8')
    h=inspect_head(re.search(r'<head(?:\s[^>]*)?>.*?</head\s*>',html,re.I|re.S).group(0))
    w.require(h['canonicals']==[w.SITE+path] and len(h['titles'])==1 and not any('noindex' in str(x).lower() for x in h['robots']),'Public canonical/indexability changed')
    return html
def check_public(after):
    html=public(TARGET)
    w.require(html.count('data-se-camera-autonomy-v1="1"')==1 and all(x in html for x in ('1,729 kWh','2,882 kWh','4,44 dne','Tapo C425 KIT','Tapo C615G KIT')),'Existing camera guide changed')
    p=Markup();p.feed(html)
    w.require(len(p.words)>=1800 and len(p.markers)==int(after),'Article content/marker mismatch')
    if after:
        w.require(PRESET in p.links and COMPARE+'#se-lfp100-offers-title' in p.links,'Buyer handoff links missing')
    else:
        w.require('Porovnat baterie pro vícedenní autonomii' in html and COMPARE+'#se-lfp100-offers-title' not in p.links,'Original buyer link changed or new path already exists')
    comp=public(COMPARE)
    w.require(comp.count('id="se-lfp100-offers-title"')==1 and 'data-se-monetized="true"' in comp,'Existing monetized comparison missing')
    for path in TARGETS[1:]:
        w.require(MARKER not in (comp if path==COMPARE else public(path)),'Scope leaked')
    print('CAMERA_BUYER_PUBLIC after='+str(after)+' words='+str(len(p.words)))

def preflight(user,password):
    check_public(False)
    st,plugins=w.wp('GET',w.PLUGINS,user,password)
    w.require(st==200 and isinstance(plugins,list) and len(plugins)<100 and sum(1 for p in plugins if isinstance(p,dict) and str(p.get('plugin','')).startswith('code-snippets/') and p.get('status')=='active')==1,'Plugin identity changed')
    rows=[];seen=set();meta=None
    for page in range(1,w.MAX_PAGES+1):
        st,items=w.wp('GET',w.SNIPPETS+str(page),user,password)
        w.require(st==200 and isinstance(items,list) and len(items)<=20,'Inventory pagination unavailable')
        if w.LAST_TOTAL is not None or w.LAST_PAGES is not None:
            w.require(isinstance(w.LAST_TOTAL,str) and w.LAST_TOTAL.isdigit() and isinstance(w.LAST_PAGES,str) and w.LAST_PAGES.isdigit(),'Malformed inventory metadata')
            total,pages=int(w.LAST_TOTAL),int(w.LAST_PAGES)
            w.require(pages==(total+19)//20 and pages<=w.MAX_PAGES,'Inventory bounds')
            if meta is None:meta=(total,pages)
            w.require(meta==(total,pages),'Inventory changed')
        elif meta is not None:raise w.Blocked('Metadata disappeared')
        for row in items:
            w.require(isinstance(row,dict) and type(row.get('id')) is int and row['id']>0 and row['id'] not in seen and isinstance(row.get('name'),str) and isinstance(row.get('code'),str),'Inventory row invalid')
            seen.add(row['id']);rows.append(row)
        if meta is not None:
            if page>=meta[1]:
                w.require(len(rows)==meta[0],'Inventory count mismatch');break
            w.require(len(items)==20,'Inventory ended early')
        elif len(items)<20:break
    else:raise w.Blocked('Inventory exceeded bounds')
    hits=[r for r in rows if r['name']==w.NAME or 'function solar_expert_camera_autonomy_v1(' in r['code']]
    w.require(len(hits)==1 and hits[0]['name']==w.NAME,'Existing unique snippet identity changed')
    w.SNIPPET_ID=hits[0]['id'];w.readback(user,password,OLD_CODE)
    print('Exact active source verified; inventory='+str(len(rows)))
def receipt(status):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':w.SNIPPET_ID,'put_attempts':w.PUT_ATTEMPTS,'new_snippets':0,'native_post_writes':0,'affiliate_clicks':0},indent=2)+'\n')
    print('CAMERA_BATTERY_HANDOFF status='+status+' puts='+str(w.PUT_ATTEMPTS))
def main():
    try:
        w.require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':True,'revision':1,'mode':MODE,'source_blob_sha1':BLOB},'Control disarmed or drift')
        user=os.getenv('SOLAR_WP_USER','').strip();password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
        preflight(user,password)
        st,_=w.wp('PUT',f'/code-snippets/v1/snippets/{w.SNIPPET_ID}',user,password,{'name':w.NAME,'code':w.PHP_CODE,'scope':'global','active':True,'desc':w.DESC})
        w.require(st in (200,204),'Ambiguous PUT')
        w.readback(user,password,w.PHP_CODE);check_public(True);receipt('wp_verified')
    except (w.Blocked,OSError,ValueError,TypeError,KeyError,AttributeError) as e:
        print('Blocked stage: '+(str(e)[:120] if isinstance(e,w.Blocked) else type(e).__name__))
        receipt('blocked_no_retry');sys.exit(2)
if __name__=='__main__':main()
