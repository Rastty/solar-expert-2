#!/usr/bin/env python3
"""Extend exact active snippet 106 to three destinations; no duplicate snippet."""
import base64, hashlib, json, os, re, sys, time
from urllib import request,error
from pathlib import Path
from scripts import solar_builder_kit_handoff_release as prior
from scripts.solar_gsc_direct_rest_preflight import NoRedirect
ROOT=Path(__file__).resolve().parents[1]
CONTROL=ROOT/'ops/solar-builder-battery-handoff.json'
RECEIPT=ROOT/'artifacts/solar-builder-battery-handoff.json'
SOURCE=ROOT/'content/snippets/builder-kit-handoff-v3.php'
CODE=SOURCE.read_text(encoding='utf-8')
BLOB='659bd7998acc13aac44f13fafbd0c09f9927a962'
raw=CODE.encode()
assert hashlib.sha1(('blob '+str(len(raw))+'\0').encode()+raw).hexdigest()==BLOB
OLD=(ROOT/'content/snippets/builder-kit-handoff-v2.php').read_text(encoding='utf-8')
assert hashlib.sha1(('blob '+str(len(OLD.encode()))+'\0').encode()+OLD.encode()).hexdigest()=='764d5c2b7cc333251987c27f4dde3518ddf6450c'
assert 'data-se-builder-decision-links-v1=' not in CODE
ID=106
PATH=f'/code-snippets/v1/snippets/{ID}'
PAYLOAD={'name':prior.NAME,'desc':prior.DESC,'code':CODE,'scope':'global','active':True}
PUTS=0
MODE='one_exact_builder_battery_handoff'
def require(ok,why):
    if not ok:raise RuntimeError(why)
def rest(method,user,password):
    global PUTS
    require(method in ('GET','PUT') and user and password,'Missing credentials or invalid method')
    auth=base64.b64encode((user+':'+password).encode()).decode()
    req=request.Request(prior.API+PATH,method=method,data=json.dumps(PAYLOAD).encode() if method=='PUT' else None,headers={'Accept':'application/json','Content-Type':'application/json','Authorization':'Basic '+auth,'User-Agent':'SolarBuilderHandoffRepair-OnePUT/1.0'})
    if method=='PUT':PUTS+=1
    time.sleep(1.5)
    try:
        with request.build_opener(NoRedirect()).open(req,timeout=30) as res:
            data=res.read(750001)
            require(res.url==prior.API+PATH and res.status in (200,201,204) and len(data)<=750000,'Unexpected REST response')
            if res.status==204:return {}
            require('application/json' in res.headers.get('Content-Type','').lower(),'Unexpected REST content type')
            return json.loads(data)
    except (error.HTTPError,error.URLError,OSError,TimeoutError,ValueError):
        raise RuntimeError('REST response uncertain; never retry') from None
def check_row(user,password,code):
    row=rest('GET',user,password)
    if isinstance(row,dict):row=row.get('snippet',row)
    require(isinstance(row,dict) and row.get('id')==ID and row.get('name')==prior.NAME and row.get('active') is True and row.get('scope')=='global' and str(row.get('code','')).strip()==code.strip(),'Existing exact active snippet identity/source mismatch')
def check_public(after):
    marker='id="se-builder-kit-handoff-js-v1"'
    paths={
      prior.TARGET:('id="builder-offers"','id="se-builder-decision-title"'),
      prior.KIT:('id="se-kit-choice-title"','id="se-kit-choice-js-v1"','id="se-complete-kit-offers-title"'),
      '/jakou-baterii-k-solarnimu-panelu-400w/':('id="se-b400-recharge-title"','id="se-b400-recharge-js-v1"','id="se-battery400-offer-title"'),
      '/jakou-baterii-a-mppt-k-solarnim-panelum-800w/':('id="se-800-bank-title"','id="se-800-bank-js-v1"','id="se-800wp-offer-title"')
    }
    for slug,required in paths.items():
        html=prior.public(slug)
        prior.check_head(html,slug)
        has=after or slug in (prior.TARGET,prior.KIT)
        require(html.count(marker)==int(has),'Public handoff scope mismatch: '+slug)
        if has:
            block=re.search(r'<script '+re.escape(marker)+r'[^>]*>.*?</script>',html,re.S)
            require(block is not None,'Public handoff script missing')
            code=CODE if after else OLD
            exact=re.search(r'<script '+re.escape(marker)+r'[^>]*>.*?</script>',code,re.S)
            require(exact is not None and block.group(0)==exact.group(0),'Public exact script mismatch')
            html=html[:block.start()]+html[block.end():]
        require(all(x in html for x in required),'Public calculator or buying section missing: '+slug)
        if slug==prior.TARGET:
            require(html.count('<div data-se-builder-decision-links-v1="1"')==1 and all('href="'+p+'#'+paths[p][0].split('"')[1]+'"' in html for p in paths if p!=prior.TARGET),'Public three decision cards missing')
        elif slug==prior.KIT:
            require(len(re.findall(r'data-se-placement="complete_kit_editorial_offers"',html))==4,'Public four kit offers missing')
        else:
            require('data-se-monetized="true"' in html,'Public battery offers missing')
    require(marker not in prior.public('/'),'Public handoff leaked to homepage')
    print('Public '+('four pages with exact upgraded handoff and original buyer cards' if after else 'repaired baseline and three existing calculator destinations'))
def receipt(status,reason=None):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    data={'status':status,'snippet_id':ID,'put_attempts':PUTS,'new_snippets':0,'native_post_writes':0,'theme_deployed':False,'browser_interaction_verified':False}
    if reason:data['reason']=reason
    RECEIPT.write_text(json.dumps(data,indent=2)+'\n')
    print('SOLAR_BUILDER_BATTERY_HANDOFF status='+status+' put_attempts='+str(PUTS)+' new_snippets=0'+(' reason='+reason if reason else ''))
def main():
    try:
        require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':True,'revision':1,'mode':MODE,'source_blob_sha1':BLOB},'Exact repair control not armed')
        user=os.getenv('SOLAR_WP_USER','').strip();password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
        check_row(user,password,OLD)
        check_public(False)
        rest('PUT',user,password)
        check_row(user,password,CODE)
        check_public(True)
        receipt('wp_verified')
    except (RuntimeError,OSError,ValueError,TypeError,KeyError) as exc:
        reason=str(exc)
        if not re.match(r'^(Public|Existing|REST|Unexpected|Missing|Exact)',reason):reason='Unknown prerequisite'
        receipt('blocked_no_retry',reason[:160]);sys.exit(2)
if __name__=='__main__':main()
