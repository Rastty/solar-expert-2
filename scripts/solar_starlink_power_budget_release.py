"""One exact in-place update of existing Starlink power-budget snippet; reuse paginated CAS writer."""
import hashlib,json,os,re,sys
from pathlib import Path
from scripts import solar_builder_recovery_buying_release as w
from scripts.solar_serp_boundary_release import inspect_head
ROOT=Path(__file__).resolve().parents[1]
OLD=ROOT/'content/snippets/starlink-power-budget-v2.php'
NEW=ROOT/'content/snippets/starlink-power-budget-v3.php'
CONTROL=ROOT/'ops/solar-starlink-power-budget-release.json'
RECEIPT=ROOT/'artifacts/solar-starlink-power-budget-release.json'
MODE='one_existing_starlink_power_budget_put'
BLOB='897a6ab0e4eef7a724f0915b4678c71b4395ea0b'
def blob(p):
    b=p.read_bytes()
    return hashlib.sha1(('blob '+str(len(b))+'\0').encode()+b).hexdigest()
assert blob(OLD)=='7a012be60cd995de9d57e199ba71017e826e3167'
assert blob(NEW)==BLOB
w.NAME='Solar Expert Starlink power budget v1'
w.DESC='Starlink Mini portable power and solar recovery buyer comparison'
w.PHP_CODE=NEW.read_text()
OLD_CODE=OLD.read_text()
MARKER='data-se-starlink-power-budget-v1="1"'
NEW_MARKER='data-se-starlink-station-comparison="1"'
SLUG='/starlink-mini-na-chate-solarni-panel-baterie-mppt/'
NEW_TARGET='/ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2/'
from urllib import request,error
def public(path):
    w.require(path in ('/', '/solarni-sestava-na-chatu/', SLUG, NEW_TARGET),'Forbidden public path')
    url=w.SITE+path+'?solar_starlink_power_budget=20261209'
    req=request.Request(url,headers={'Accept':'text/html','Cache-Control':'no-cache','User-Agent':'SolarStarlinkPowerBudget/2.0'})
    with request.build_opener(w.NoRedirect()).open(req,timeout=25) as res:
        raw=res.read(1500001)
        w.require(res.status==200 and res.url==url and len(raw)<=1500000 and 'text/html' in res.headers.get('Content-Type','').lower(),'Public response identity changed')
    html=raw.decode('utf-8')
    h=inspect_head(re.search(r'<head(?:\s[^>]*)?>.*?</head\s*>',html,re.I|re.S).group(0))
    w.require(h['canonicals']==[w.SITE+path] and len(h['titles'])==1 and not any('noindex' in str(x).lower() for x in h['robots']),'Public canonical/indexability changed')
    return html
def check_public(after):
    html=public(SLUG)
    w.require(html.count(MARKER)==1,'Original comparison missing or duplicate')
    block=re.search(r'<section[^>]*'+re.escape(MARKER)+r'[^>]*>.*?</section>',html,re.S)
    w.require(block is not None,'Existing comparison scope missing')
    body=block.group(0)
    w.require(all(x in body for x in ('99,9 Wh','512 Wh','1 056 Wh','2,7 h','13,7 h','28,2 h','1 656 Wh','23 dní','972 Wh/den','1,7 dne','20 V / 5 A','11–50 V','220 W','/jakou-baterii-k-solarnimu-panelu-400w/#se-battery400-offer-title','/jakou-baterii-a-mppt-k-solarnim-panelum-800w/#se-800wp-offer-title','/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-complete-kit-offers-title')),'Original models or buyer links changed')
    w.require(all(x in html for x in ('/vyber-baterii/','/mppt-kalkulacka/','starlink.com/support/')),'Original source or selector links missing')
    w.require(body.count(NEW_MARKER)==1 and (body.count('href="'+NEW_TARGET+'"')+body.count('href="'+w.SITE+NEW_TARGET+'"'))==1,'New comparison link missing or duplicate')
    w.require(html.count('data-se-starlink-native-table="1"')==(3 if after else 0),'Native table wrapper count mismatch')
    native_heads=re.findall(r'<table(?:\s[^>]*)?>\s*<thead(?:\s[^>]*)?>\s*<tr(?:\s[^>]*)?>\s*<th(?:\s[^>]*)?>\s*(Modelový průměr|Příkon při provozu 24/7|FV pole)\s*</th>.*?</table>',html,re.S)
    w.require(sorted(native_heads)==sorted(('Modelový průměr','Příkon při provozu 24/7','FV pole')),'Exact native table HTML anchors changed')
    for path in ('/','/solarni-sestava-na-chatu/',NEW_TARGET):
        target=public(path)
        w.require(MARKER not in target and NEW_MARKER not in target and 'data-se-starlink-native-table' not in target,'Scope leaked')
        if path==NEW_TARGET:
            w.require('se-station-comparison' in target and 'id="srovnani"' in target and 'id="nakup"' in target and '/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-complete-kit-offers-title' in target,'Target buyer route unavailable')
    print('STARLINK_STATION_PUBLIC after='+str(after))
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
    hits=[r for r in rows if r['name']==w.NAME or 'function solar_expert_starlink_power_budget_v1(' in r['code']]
    w.require(len(hits)==1 and hits[0]['name']==w.NAME,'Existing unique snippet identity changed')
    w.SNIPPET_ID=hits[0]['id'];w.readback(user,password,OLD_CODE)
    print('Exact active source verified; inventory='+str(len(rows)))
def receipt(status):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':w.SNIPPET_ID,'put_attempts':w.PUT_ATTEMPTS,'new_snippets':0,'native_post_writes':0,'affiliate_clicks':0},indent=2)+'\n')
    print('STARLINK_STATION_COMPARISON status='+status+' puts='+str(w.PUT_ATTEMPTS))
def main():
    try:
        w.require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':True,'revision':3,'mode':MODE,'source_blob_sha1':BLOB},'Control disarmed or drift')
        user=os.getenv('SOLAR_WP_USER','').strip();password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
        preflight(user,password)
        st,_=w.wp('PUT',f'/code-snippets/v1/snippets/{w.SNIPPET_ID}',user,password,{'name':w.NAME,'code':w.PHP_CODE,'scope':'global','active':True,'desc':w.DESC})
        w.require(st in (200,204),'Ambiguous PUT')
        w.readback(user,password,w.PHP_CODE);check_public(True);receipt('wp_verified')
    except (w.Blocked,OSError,ValueError,TypeError,KeyError,AttributeError) as e:
        print('Blocked stage: '+(str(e)[:120] if isinstance(e,w.Blocked) else type(e).__name__))
        receipt('blocked_no_retry');sys.exit(2)
if __name__=='__main__':main()
