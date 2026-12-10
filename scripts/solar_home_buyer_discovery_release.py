"""One exact in-place update of existing homepage entry-point snippet; reuse paginated CAS writer."""
import hashlib,json,os,re,sys
from pathlib import Path
from scripts import solar_builder_recovery_buying_release as w
from scripts.solar_serp_boundary_release import inspect_head
ROOT=Path(__file__).resolve().parents[1]
OLD=ROOT/'content/snippets/offgrid-entry-points-v5.php'
NEW=ROOT/'content/snippets/offgrid-entry-points-v6.php'
CONTROL=ROOT/'ops/solar-home-buyer-discovery-release.json'
RECEIPT=ROOT/'artifacts/home-buyer-discovery-release.json'
MODE='one_existing_offgrid_entry_points_put'
BLOB='7919943fcd5c3a48261f5033193dcab9d846d749'
def blob(p):
    b=p.read_bytes()
    return hashlib.sha1(('blob '+str(len(b))+'\0').encode()+b).hexdigest()
assert blob(OLD)=='197321dedd1547a64257066332268d859cb6edab'
assert blob(NEW)==BLOB
w.NAME='Solar Expert offgrid entry points v1'
w.DESC='Two scoped entry points to existing off-grid buying hub'
w.PHP_CODE=NEW.read_text()
OLD_CODE=OLD.read_text()
MARKER='data-se-home-buyer-discovery-v1="1"'
NEW_TARGET='/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/'
OLD_TARGETS=('/zalozni-zdroj-elektriny-pro-domacnost/','/lifepo4-baterie-12v-100ah-srovnani/','/solarni-panel-pro-wifi-kameru-a-router-na-chate/')
TARGETS=(*OLD_TARGETS,NEW_TARGET)
BALCONY='/solarni-panely-na-balkone-je-to-mozne/'
LEGACY='/instalace-malych-fotovoltaickych-systemu-na-balkony-je-popularni-v-nekolika-zemich/'
VOLTAGE='/ostrovni-fotovoltaika-12v-24v-nebo-48v/'
PREVIOUS_CATEGORY_TARGETS=(*TARGETS,BALCONY)
CATEGORY_TARGETS=(*PREVIOUS_CATEGORY_TARGETS,VOLTAGE)
CATEGORY='/category/solarni-panely/'
OTHER_CATEGORY='/category/tepelna-cerpadla/'
CATEGORY_MARKER='data-se-offgrid-entry-points-v1="category"'
CATEGORY_ANCHOR=r'<h2 class="se-category-archive-title">\s*Další průvodci k solárním panelům\s*</h2>'
BASELINE=None
from urllib import request,error
def public(path):
    w.require(path in ('/','/solarni-sestava-na-chatu/',CATEGORY,OTHER_CATEGORY,LEGACY,*CATEGORY_TARGETS),'Forbidden public path')
    url=w.SITE+path+'?solar_home_buyer_discovery=20261209'
    req=request.Request(url,headers={'Accept':'text/html','Cache-Control':'no-cache','User-Agent':'SolarHomeBuyerDiscovery/1.0'})
    with request.build_opener(w.NoRedirect()).open(req,timeout=25) as res:
        raw=res.read(1500001)
        w.require(res.status==200 and res.url==url and len(raw)<=1500000 and 'text/html' in res.headers.get('Content-Type','').lower(),'Public response identity changed')
    html=raw.decode('utf-8')
    h=inspect_head(re.search(r'<head(?:\s[^>]*)?>.*?</head\s*>',html,re.I|re.S).group(0))
    w.require(h['canonicals']==[w.SITE+path] and len(h['titles'])==1 and not any('noindex' in str(x).lower() for x in h['robots']),'Public canonical/indexability changed')
    return html
def check_public(after):
    global BASELINE
    home=public('/')
    w.require(home.count('data-se-offgrid-entry-points-v1="home"')==1 and 'x-data="solarExpertBuilder()"' in home,'Original homepage entry or Builder missing')
    w.require(home.count(MARKER)==1,'Existing buyer card missing or duplicated')
    block=re.search(r'<section[^>]*'+re.escape(MARKER)+r'[^>]*>.*?</section>',home,re.S)
    w.require(block is not None,'Existing buyer card identity changed')
    w.require(tuple(re.findall(r'href="([^"]+)"',block.group(0)))==TARGETS,'Original four homepage links changed')
    builder=public('/solarni-sestava-na-chatu/')
    w.require(MARKER not in builder and 'data-se-offgrid-entry-points-v1="builder"' in builder and 'x-data="solarExpertBuilder()"' in builder,'Builder scope changed')
    for p in (OTHER_CATEGORY,LEGACY,*CATEGORY_TARGETS):
        html=public(p)
        w.require(MARKER not in html and CATEGORY_MARKER not in html,'Scope leaked')
    html=public(NEW_TARGET)
    w.require('se-station-comparison' in html and 'id="srovnani"' in html and 'id="nakup"' in html and '/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-complete-kit-offers-title' in html,'Portable station buyer route unavailable')
    balcony=public(BALCONY)
    w.require('se-balcony-guide' in balcony and 'id="navratnost"' in balcony and 'id="nakup"' in balcony,'Modern balcony guide missing')
    legacy=public(LEGACY)
    w.require('href="'+BALCONY+'"' in legacy or 'href="'+w.SITE+BALCONY+'"' in legacy,'Prior balcony bridge not public')
    voltage=public(VOLTAGE)
    w.require('se-voltage-guide' in voltage and 'id="proud"' in voltage and 'id="nakup"' in voltage,'New system voltage buyer guide unavailable')
    category=public(CATEGORY)
    w.require(len(re.findall(CATEGORY_ANCHOR,category))==1,'Exact category anchor missing or duplicated')
    w.require(category.count(CATEGORY_MARKER)==1,'Existing category marker missing or duplicated')
    block2=re.search(r'<section[^>]*'+re.escape(CATEGORY_MARKER)+r'[^>]*>.*?</section>',category,re.S)
    w.require(block2 is not None and tuple(re.findall(r'href="([^"]+)"',block2.group(0)))==(CATEGORY_TARGETS if after else PREVIOUS_CATEGORY_TARGETS),'Category exact links changed')
    for p in CATEGORY_TARGETS:
        w.require(sum(category.count(q+v+q) for q in ('"',"'") for v in (p,w.SITE+p))==(int(after) if p==VOLTAGE else 1),'Category target duplicate or absent')
    category=category[:block2.start()]+category[block2.end():]
    signature=tuple(re.findall(r'<a\b[^>]*href=["\x27]([^"\x27]+)["\x27]',category,re.I))
    if after:w.require(BASELINE==signature,'Original category links changed')
    else:BASELINE=signature
    w.require(CATEGORY_MARKER not in home and CATEGORY_MARKER not in builder,'Category scope leaked')
    print('HOME_BUYER_PUBLIC category_after='+str(after)+' targets='+str(6 if after else 5)+' home_preserved=True builder_preserved=True legacy_bridge_seen=True')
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
    hits=[r for r in rows if r['name']==w.NAME or 'function solar_expert_offgrid_entry_points_v1_render(' in r['code']]
    w.require(len(hits)==1 and hits[0]['name']==w.NAME,'Existing unique snippet identity changed')
    w.SNIPPET_ID=hits[0]['id'];w.readback(user,password,OLD_CODE)
    print('Exact active source verified; inventory='+str(len(rows)))
def receipt(status):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':w.SNIPPET_ID,'put_attempts':w.PUT_ATTEMPTS,'new_snippets':0,'native_post_writes':0,'affiliate_clicks':0},indent=2)+'\n')
    print('HOME_BUYER_DISCOVERY status='+status+' puts='+str(w.PUT_ATTEMPTS))
def main():
    try:
        w.require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':True,'revision':5,'mode':MODE,'source_blob_sha1':BLOB},'Control disarmed or drift')
        user=os.getenv('SOLAR_WP_USER','').strip();password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
        preflight(user,password)
        st,_=w.wp('PUT',f'/code-snippets/v1/snippets/{w.SNIPPET_ID}',user,password,{'name':w.NAME,'code':w.PHP_CODE,'scope':'global','active':True,'desc':w.DESC})
        w.require(st in (200,204),'Ambiguous PUT')
        w.readback(user,password,w.PHP_CODE);check_public(True);receipt('wp_verified')
    except (w.Blocked,OSError,ValueError,TypeError,KeyError,AttributeError) as e:
        print('Blocked stage: '+(str(e)[:120] if isinstance(e,w.Blocked) else type(e).__name__))
        receipt('blocked_no_retry');sys.exit(2)
if __name__=='__main__':main()
