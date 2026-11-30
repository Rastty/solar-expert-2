#!/usr/bin/env python3
"""Repair exact activated snippet 106; no new snippet, no replay of failed activation."""
import base64, hashlib, json, os, re, sys, time
from urllib import request,error
from pathlib import Path
from scripts import solar_builder_kit_handoff_release as prior
from scripts.solar_gsc_direct_rest_preflight import NoRedirect
ROOT=Path(__file__).resolve().parents[1]
CONTROL=ROOT/'ops/solar-builder-kit-handoff-repair.json'
RECEIPT=ROOT/'artifacts/solar-builder-kit-handoff-repair.json'
SOURCE=ROOT/'content/snippets/builder-kit-handoff-v2.php'
CODE=SOURCE.read_text(encoding='utf-8')
BLOB='764d5c2b7cc333251987c27f4dde3518ddf6450c'
raw=CODE.encode()
assert hashlib.sha1(('blob '+str(len(raw))+'\0').encode()+raw).hexdigest()==BLOB
assert CODE==prior.PHP_CODE.replace('[data-se-builder-decision-links-v1="1"] a[href="','[data-se-builder-decision-links-v1] a[href="')
assert 'data-se-builder-decision-links-v1=' not in CODE
ID=106
PATH=f'/code-snippets/v1/snippets/{ID}'
PAYLOAD={'name':prior.NAME,'desc':prior.DESC,'code':CODE,'scope':'global','active':True}
PUTS=0
MODE='one_exact_handoff_marker_collision_repair'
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
    for slug in (prior.TARGET,prior.KIT):
        html=prior.public(slug)
        prior.check_head(html,slug)
        require(html.count(marker)==1,'Public handoff script missing')
        block=re.search(r'<script '+re.escape(marker)+r'[^>]*>.*?</script>',html,re.S)
        require(block is not None,'Public handoff script missing')
        if after:
            require('data-se-builder-decision-links-v1=' not in block.group(0) and '[data-se-builder-decision-links-v1] a[href=' in block.group(0),'Public fixed script selector missing')
        else:
            require('[data-se-builder-decision-links-v1="1"] a[href=' in block.group(0),'Public original collision evidence missing')
        html=html[:block.start()]+html[block.end():]
        if slug==prior.TARGET:
            require(all(x in html for x in ('x-data="solarExpertBuilder()"','id="builder-offers"','se-builder-recovery-note','id="se-offgrid-entry-title"')),'Public native Builder or original buyer section missing')
            card='<div data-se-builder-decision-links-v1="1"'
            require(html.count(card)==(1 if after else 0),'Public decision cards not in expected state')
            if after:
                require(all(x in html for x in ('id="se-builder-decision-title"','href="/jakou-baterii-k-solarnimu-panelu-400w/#se-b400-recharge-title"','href="/jakou-baterii-a-mppt-k-solarnim-panelum-800w/#se-800-bank-title"','href="'+prior.KIT+'#se-kit-choice-title"')),'Public restored calculator shortcuts missing')
        else:
            require(all(x in html for x in ('id="se-kit-choice-title"','id="se-kit-choice-js-v1"','id="se-complete-kit-offers-title"')),'Public kit calculator missing')
            require(len(re.findall(r'data-se-placement="complete_kit_editorial_offers"',html))==4,'Public four kit offers missing')
    print('Public '+('restored three cards and fixed two-page handoff' if after else 'original collision confirmed, native Builder retained'))
def receipt(status,reason=None):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    data={'status':status,'snippet_id':ID,'put_attempts':PUTS,'new_snippets':0,'native_post_writes':0,'theme_deployed':False,'browser_interaction_verified':False}
    if reason:data['reason']=reason
    RECEIPT.write_text(json.dumps(data,indent=2)+'\n')
    print('SOLAR_BUILDER_KIT_HANDOFF_REPAIR status='+status+' put_attempts='+str(PUTS)+' new_snippets=0'+(' reason='+reason if reason else ''))
def main():
    try:
        require(json.loads(CONTROL.read_text())=={'schema_version':1,'enabled':True,'revision':1,'mode':MODE,'source_blob_sha1':BLOB},'Exact repair control not armed')
        user=os.getenv('SOLAR_WP_USER','').strip();password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
        check_row(user,password,prior.PHP_CODE)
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
