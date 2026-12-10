#!/usr/bin/env python3
"""One exact existing CTR snippet update; only one additional metadata row."""
import hashlib,json,os,re,sys
from pathlib import Path
from urllib import error,request
from scripts import solar_builder_recovery_buying_release as w
from scripts.solar_gsc_direct_rest_preflight import NoRedirect
from scripts.solar_serp_boundary_release import inspect_head
ROOT=Path(__file__).resolve().parents[1]
SITE=w.SITE
CONTROL=ROOT/'ops/solar-ctr-meta-three-pages-release.json'
RECEIPT=ROOT/'artifacts/solar-ctr-meta-three-pages-release.json'
NAME='Solar Expert CTR meta three pages v1'
DESC='Three GSC-observed article descriptions; preserve title and content'
MODE='one_reversible_ctr_meta_three_pages'
SOURCE_BLOB='e1a386da89f1502e46398538ae26317efab9cd20'
OLD_PATH=ROOT/'content/snippets/ctr-meta-three-pages-v1.php'
SOURCE_PATH=ROOT/'content/snippets/ctr-meta-four-pages-v2.php'
def blob(p):
    b=p.read_bytes()
    return hashlib.sha1(('blob '+str(len(b))+'\0').encode()+b).hexdigest()
assert blob(OLD_PATH)=='075183bebc3a5df6e5c1883af48480297e16320a'
assert blob(SOURCE_PATH)==SOURCE_BLOB
OLD_CODE=OLD_PATH.read_text()
PHP_CODE=SOURCE_PATH.read_text()
w.NAME=NAME
w.DESC=DESC
w.PHP_CODE=PHP_CODE
require=w.require
Blocked=w.Blocked
NEW_TARGET='/jak-funguje-tepelne-cerpadlo/'
OLD_DESCRIPTION='Výparník, kompresor, kondenzátor a expanzní ventil. Jak tepelné čerpadlo přesouvá teplo, proč funguje i v zimě a co znamená COP.'
TARGETS={
 '/navratnost-fotovoltaicke-elektrarny-v-bytovem-dome/':('Spočítejte návratnost fotovoltaiky pro SVJ: vlastní investice, roční výroba, sdílení elektřiny a tři scénáře využití. Zjistěte i dopad na rozpočet domu.',('id="se-svj-payback-title"','data-se-lead-id="eon-svj"')),
 '/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/':('Porovnejte ceny tepelného čerpadla vzduch–voda s montáží, roční spotřebu a výkon v mrazu. Co prověřit v nabídce pro radiátory i podlahovku?',('id="se-airwater-price-title"','data-se-heatpump-intro-offer="v1"','id="se-hp-source-choice-title"')),
 '/kolik-se-usetri-s-fotovoltaikou/':('Kolik Kč ročně ušetří fotovoltaika? Porovnejte tři modely využití výroby 5 000 kWh, výkup přebytků a návratnost po odečtení provozních nákladů.',('Model úspory: kolik z výroby skutečně využijete?','11 000 Kč','15 000 Kč','19 000 Kč'))
}
TARGETS[NEW_TARGET]=('Jak tepelné čerpadlo získává teplo i v mrazu? Princip ve 4 krocích, příklad COP 4, odmrazování a vliv teploty topné vody. Co ověřit před nákupem.',('Princip ve 4 krocích','COP není perpetuum mobile','Co se děje při odmrazování','/tepelne-cerpadlo-vzduch-voda-jak-funguje-a-kolik-stoji/'))
BASELINE={}
def public(path):
    require(path in (*TARGETS,'/','/solarni-sestava-na-chatu/'),'Forbidden public URL path')
    url=SITE+path+'?solar_ctr_meta_three_pages_probe=20261210'
    req=request.Request(url,method='GET',headers={'Accept':'text/html','Cache-Control':'no-store,no-cache','User-Agent':'SolarCtrMetaThreePages-GETOnly/1.0'})
    try:
        with request.build_opener(NoRedirect()).open(req,timeout=25) as res:
            raw=res.read(1500001)
            require(res.status==200 and res.url==url and len(raw)<=1500000 and 'text/html' in res.headers.get('Content-Type','').lower(),'Public HTML identity changed')
            return raw.decode('utf-8','replace')
    except (error.HTTPError,error.URLError,OSError,TimeoutError):
        raise w.Blocked('Public HTML unavailable; no write') from None
def check_public(after):
    for slug in (*TARGETS,'/','/solarni-sestava-na-chatu/'):
        html=public(slug)
        outer=re.search(r'<head(?:\s[^>]*)?>.*?</head\s*>',html,re.I|re.S)
        require(outer is not None,'Public document head missing')
        head=inspect_head(outer.group(0))
        require(head['canonicals']==[SITE+slug] and len(head['titles'])==1 and not any('noindex' in str(x).lower() for x in head['robots']),'Public canonical/indexability changed')
        if slug in TARGETS:
            desc,required=TARGETS[slug]
            article=re.search(r'<article\b[^>]*>.*?</article\s*>',html,re.I|re.S)
            require(article is not None and all(x in article.group(0) for x in required),'Public promised article features missing: '+slug)
            require(len(head['descriptions'])==1,'Expected single description')
            sig=(head['titles'],head['canonicals'],head['robots'],tuple(re.findall(r'<h[1-3]\b[^>]*>(.*?)</h[1-3]\s*>',article.group(0),re.I|re.S)),tuple(re.findall(r'<a\b[^>]*\bhref=["\x27]([^"\x27]+)["\x27]',article.group(0),re.I)))
            if slug==NEW_TARGET:
                sig=(*sig,hashlib.sha256(article.group(0).encode()).hexdigest())
            require(head['descriptions']==[OLD_DESCRIPTION if slug==NEW_TARGET and not after else desc],'Existing or proposed description mismatch: '+slug)
            if after:
                require(BASELINE[slug]==sig,'Public original title, headings or links changed')
            else:
                BASELINE[slug]=sig
                print('Baseline '+slug+' title='+str(head['titles'])+' description='+str(head['descriptions']))
        else:
            require(not any(d in head['descriptions'] for d,_ in TARGETS.values()),'Public description leaked outside scope')
            if after:require(BASELINE[slug]==head,'Public control page head changed')
            else:BASELINE[slug]=head
    print('Public fourth exact meta description; previous three, titles, articles, offers and control pages preserved' if after else 'Public four target articles and control pages verified')


def preflight(user,password):
    check_public(False)
    status,plugins=w.wp('GET',w.PLUGINS,user,password)
    require(status==200 and isinstance(plugins,list) and len(plugins)<100 and
            sum(1 for p in plugins if isinstance(p,dict) and
                str(p.get('plugin','')).startswith('code-snippets/') and
                p.get('status')=='active')==1,
            'Code Snippets plugin not uniquely active')
    require(sum(1 for p in plugins if isinstance(p,dict) and str(p.get('plugin','')).startswith('wordpress-seo/') and p.get('status')=='active')==1,'Yoast SEO not uniquely active')
    rows=[]
    seen=set()
    expected_total=None
    expected_pages=None
    for page in range(1,w.MAX_PAGES+1):
        status,items=w.wp('GET',w.SNIPPETS+str(page),user,password)
        require(status==200 and isinstance(items,list) and len(items)<=20,'Code Snippets pagination unavailable')
        if w.LAST_TOTAL is not None or w.LAST_PAGES is not None:
            require(isinstance(w.LAST_TOTAL,str) and w.LAST_TOTAL.isdigit() and isinstance(w.LAST_PAGES,str) and w.LAST_PAGES.isdigit(),'Code Snippets pagination metadata malformed')
            total,pages=int(w.LAST_TOTAL),int(w.LAST_PAGES)
            require(pages==((total+19)//20) and pages<=w.MAX_PAGES,'Code Snippets pagination metadata out of bounds')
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
    hits=[r for r in rows if r.get('name')==NAME or 'solar_expert_ctr_meta_three_pages_v1' in r.get('code','')]
    require(len(hits)==1 and hits[0]['name']==NAME,'Existing unique CTR snippet identity changed')
    w.SNIPPET_ID=hits[0]['id'];w.readback(user,password,OLD_CODE)
    print('Exact active source verified; inventory='+str(len(rows)))


def receipt(status):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    RECEIPT.write_text(json.dumps({'status':status,'snippet_id':w.SNIPPET_ID,'put_attempts':w.PUT_ATTEMPTS,'new_snippets':0,'native_post_writes':0,'affiliate_clicks':0},indent=2)+'\n')
    print('SOLAR_CTR_META_FOUR_PAGES_RELEASE status='+status+' puts='+str(w.PUT_ATTEMPTS))
def main():
    try:
        require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':True,'revision':2,'mode':MODE,'source_blob_sha1':SOURCE_BLOB},'Control disarmed or drift')
        user=os.getenv('SOLAR_WP_USER','').strip();password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
        preflight(user,password)
        st,_=w.wp('PUT',f'/code-snippets/v1/snippets/{w.SNIPPET_ID}',user,password,{'name':NAME,'code':PHP_CODE,'scope':'global','active':True,'desc':DESC})
        require(st in (200,204),'Ambiguous PUT')
        w.readback(user,password,PHP_CODE);check_public(True);receipt('wp_verified')
    except (w.Blocked,OSError,ValueError,TypeError,KeyError,AttributeError) as e:
        print('Blocked stage: '+(str(e)[:120] if isinstance(e,w.Blocked) else type(e).__name__))
        receipt('blocked_no_retry');sys.exit(2)
if __name__=='__main__':main()
