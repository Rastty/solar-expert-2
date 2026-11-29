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
from urllib import error,request
from scripts.solar_gsc_direct_rest_preflight import NoRedirect
from scripts.solar_serp_boundary_release import inspect_head

ROOT=Path(__file__).resolve().parents[1]
SITE='https://solar-expert.cz'
API=SITE+'/wp-json'
SNIPPETS='/code-snippets/v1/snippets?context=edit&per_page=100'
PLUGINS='/wp/v2/plugins?context=edit&per_page=100'
CONTROL=ROOT/'ops/solar-offgrid-entry-points-release.json'
RECEIPT=ROOT/'artifacts/solar-offgrid-entry-points-release.json'
NAME='Solar Expert offgrid entry points v1'
DESC='Two scoped entry points to existing off-grid buying hub'
MODE='one_reversible_offgrid_entry_points'
SOURCE_BLOB='2cd6dab69b96d6477e0c043fe9311493b8fc5045'
SOURCE_PATH=ROOT/'content/snippets/offgrid-entry-points-v1.php'
PHP_CODE=SOURCE_PATH.read_text(encoding='utf-8')
BYTES=PHP_CODE.encode('utf-8')
BLOB=hashlib.sha1(('blob '+str(len(BYTES))+'\0').encode()+BYTES).hexdigest()
assert BLOB==SOURCE_BLOB,'Source file changed after review'
assert '<?php' not in PHP_CODE and 'add_action(' in PHP_CODE
MARKER='data-se-offgrid-entry-points-v1'
POST_ATTEMPTS=0
SNIPPET_ID=None

class Blocked(RuntimeError):pass

def require(ok,reason):
    if not ok:raise Blocked(reason)

def wp(method,path,user,password,body=None):
    global POST_ATTEMPTS
    get=(method=='GET' and body is None and
         (path in (SNIPPETS,PLUGINS) or
          (SNIPPET_ID is not None and path==f'/code-snippets/v1/snippets/{SNIPPET_ID}')))
    create=(method=='POST' and path=='/code-snippets/v1/snippets' and
            body=={'name':NAME,'code':PHP_CODE,'scope':'global',
                   'active':False,'desc':DESC})
    activate=(method=='POST' and body is None and SNIPPET_ID is not None and
              path==f'/code-snippets/v1/snippets/{SNIPPET_ID}/activate')
    require(get or create or activate,'Forbidden REST operation')
    require(bool(user and password),'Missing WordPress credentials')
    auth=base64.b64encode((user+':'+password).encode()).decode()
    req=request.Request(API+path,method=method,
        data=json.dumps(body,separators=(',',':')).encode() if body is not None else None,
        headers={'Accept':'application/json','Content-Type':'application/json',
                 'Authorization':'Basic '+auth,'User-Agent':'SolarOffgridEntryPoints-OneShot/1.0'})
    if method=='POST':POST_ATTEMPTS+=1
    try:
        with request.build_opener(NoRedirect()).open(req,timeout=30) as res:
            # Complete source inventory can legitimately exceed 750 KB after editorial releases.
            # Keep URL/status/content checks exact and bound only this read-only inventory.
            limit=2500000 if method=='GET' and path==SNIPPETS else 750000
            raw=res.read(limit+1)
            if method=='GET':
                label='snippet inventory' if path==SNIPPETS else ('plugin inventory' if path==PLUGINS else 'snippet readback')
                print(f'WordPress {label}: HTTP {res.status}, {len(raw)} bytes, max {limit}, exact URL={res.url==API+path}')
            require(res.url==API+path and res.status in (200,201,204),'Unexpected WordPress response identity')
            require(len(raw)<=limit,'Unexpected WordPress response exceeds bounded read limit')
            if res.status==204:return res.status,{}
            require('application/json' in res.headers.get('Content-Type','').lower(),
                    'WordPress REST response not JSON')
            return res.status,json.loads(raw)
    except error.HTTPError as exc:
        raise Blocked('WordPress REST HTTP '+str(exc.code)+'; no retry') from None
    except (error.URLError,OSError,ValueError,TimeoutError):
        raise Blocked('WordPress response ambiguous; no retry') from None

def public(path):
    require(path in ('/sady-pro-solarni-napajeni-kompletni-pruvodce/','/solarni-sestava-na-chatu/','/vyber-baterii/','/'), 'Forbidden public URL path')
    url=SITE+path+'?solar_offgrid_entry_points_probe=20261129'
    req=request.Request(url,method='GET',headers={
        'Accept':'text/html','Cache-Control':'no-store,no-cache',
        'User-Agent':'SolarOffgridEntryPoints-GETOnly/1.0'})
    try:
        with request.build_opener(NoRedirect()).open(req,timeout=25) as res:
            raw=res.read(1500001)
            require(res.status==200 and res.url==url and len(raw)<=1500000 and
                    'text/html' in res.headers.get('Content-Type','').lower(),
                    'Public article HTTP/identity changed')
            return raw.decode('utf-8','replace')
    except (error.HTTPError,error.URLError,OSError,TimeoutError):
        raise Blocked('Public article unavailable; no write') from None

def check_public(after):
    hub_path='/sady-pro-solarni-napajeni-kompletni-pruvodce/'
    builder_path='/solarni-sestava-na-chatu/'
    html=public('/')
    builder=public(builder_path)
    hub=public(hub_path)
    battery=public('/vyber-baterii/')
    for path,body in (('/',html),(builder_path,builder),(hub_path,hub)):
        head_match=re.search(r'<head(?:\s[^>]*)?>.*?</head\s*>',body,re.I|re.S)
        require(head_match is not None,'Public document head missing')
        head=inspect_head(head_match.group(0))
        require(head['canonicals']==[SITE+path] and len(head['titles'])==1 and
                not any('noindex' in str(x).lower() for x in head['robots']),
                'Public page canonical/indexability changed: '+path)
    marker='data-se-offgrid-entry-points-v1='
    anchor=r'<h2 class="se-title">Samostatné nástroje pro konkrétní rozhodnutí\.</h2>\s*<div class="se-tools">'
    require(len(re.findall(anchor,html))==1 and all(x in html for x in (
            'x-data="solarExpertBuilder()"','data-se-home-demo="builder-preview"',
            'data-se-home-scenarios','data-se-builder-custom-fast',
            'data-se-home-calculator-discovery-v1="battery-payback"','data-se-home-calculator-discovery-v1="heating-backup"','/vyber-baterii/','/mppt-kalkulacka/','/vyber-menice/','/quote-checker/')),
            'Public homepage existing Builder or tools anchor changed')
    require(all(x in builder for x in ('x-data="solarExpertBuilder()"','id="builder-offers"','se-builder-recovery-note','/vyber-baterii/?scenario=builder-chata')) and len(re.findall(r'<h2(?:\s[^>]*)?>\s*Co kalkulačka počítá\s*</h2>',builder))==1,'Public Builder or recovery/heading changed')
    require(hub.count('id="se-offgrid-buyer-hub-title"')==1 and hub.count('id="se-complete-kit-offers-title"')==1 and hub.count('data-se-ob-link=')==6 and 'data-se-monetized="true"' in hub,'Public buyer hub or kit offers missing')
    if after:
        grid=re.search(anchor+r'([\s\S]*?)</div>',html)
        require(grid is not None and html.count(marker)==1 and
                grid.group(1).count(marker+'"home"')==1 and
                'href="'+hub_path+'#se-offgrid-buyer-hub-title"' in grid.group(1),
                'Public new homepage card not in native tool grid')
        require(builder.count('data-se-offgrid-entry-points-v1="builder" aria-labelledby')==1 and builder.count('id="se-offgrid-entry-title"')==1 and
                'data-se-offgrid-entry-link="scenarios" href="'+hub_path+'#se-offgrid-buyer-hub-title"' in builder and
                'data-se-offgrid-entry-link="kits" href="'+hub_path+'#se-complete-kit-offers-title"' in builder and
                builder.index('id="se-offgrid-entry-title"')<builder.index('Co kalkulačka počítá'),
                'Public Builder buyer links missing')
        print('Three server-rendered buying paths verified; original Builder and six scenario links retained')
    else:
        require(marker not in html and marker not in builder,'Existing duplicate offgrid entry points')
    require(marker not in hub and marker not in battery,'Public entries leaked outside scope')

def readback(user,password,active):
    require(type(SNIPPET_ID) is int and SNIPPET_ID>0,'Snippet ID not established')
    status,row=wp('GET',f'/code-snippets/v1/snippets/{SNIPPET_ID}',user,password)
    if isinstance(row,dict) and isinstance(row.get('snippet'),dict):
        row=row['snippet']
    require(status==200 and isinstance(row,dict) and
            row.get('id')==SNIPPET_ID and row.get('name')==NAME and
            row.get('active') is active and row.get('scope')=='global' and
            str(row.get('code','')).strip()==PHP_CODE.strip(),
            'Snippet identity/source/active readback mismatch')

def preflight(user,password):
    status,plugins=wp('GET',PLUGINS,user,password)
    require(status==200 and isinstance(plugins,list) and len(plugins)<100 and
            sum(1 for p in plugins if isinstance(p,dict) and
                str(p.get('plugin','')).startswith('code-snippets/') and
                p.get('status')=='active')==1,
            'Code Snippets plugin not uniquely active')
    status,rows=wp('GET',SNIPPETS,user,password)
    require(status==200 and isinstance(rows,list) and len(rows)<100,
            'Code Snippets inventory unavailable')
    require(not any(isinstance(r,dict) and (
        r.get('name')==NAME or
        'solar_expert_offgrid_entry_points_v1' in str(r.get('code',''))
        ) for r in rows),'Existing offgrid entry points snippet or duplicate')
    check_public(False)

def receipt(status,**fields):
    RECEIPT.parent.mkdir(parents=True,exist_ok=True)
    data={'schema_version':1,'status':status,'snippet_id':SNIPPET_ID,
          'post_attempts':POST_ATTEMPTS,'theme_deployed':False,
          'native_post_writes':0,'catalog_writes':0,'affiliate_clicks':0,
          'synthetic_analytics_posts':0,**fields}
    RECEIPT.write_text(json.dumps(data,sort_keys=True,indent=2)+'\n',encoding='utf-8')
    print('SOLAR_OFFGRID_ENTRY_POINTS_RELEASE status='+status+
          ' posts='+str(POST_ATTEMPTS)+' wordpress_posts=0 theme=false')

def execute(user,password):
    global SNIPPET_ID
    control=json.loads(CONTROL.read_text(encoding='utf-8'))
    require(control=={'schema_version':1,'enabled':True,'revision':2,
                     'mode':MODE,'source_blob_sha1':SOURCE_BLOB},
            'One-shot offgrid entry points activation not armed')
    preflight(user,password)
    status,item=wp('POST','/code-snippets/v1/snippets',user,password,
        {'name':NAME,'code':PHP_CODE,'scope':'global','active':False,'desc':DESC})
    data=item.get('snippet',item) if isinstance(item,dict) else {}
    require(status in (200,201) and isinstance(data,dict) and
            type(data.get('id')) is int and data['id']>0,
            'Inactive create uncertain, never retry')
    SNIPPET_ID=data['id']
    readback(user,password,False)
    status,_=wp('POST',f'/code-snippets/v1/snippets/{SNIPPET_ID}/activate',
                user,password)
    require(status in (200,201,204),'Activation uncertain, never retry')
    readback(user,password,True)
    check_public(True)
    receipt('wp_verified',scoped_live_html_source=True,
            three_buying_paths_verified=True,existing_home_builder_retained=True,canonical_verified=True)

def main():
    try:execute(os.getenv('SOLAR_WP_USER','').strip(),
                os.getenv('SOLAR_WP_APP_PASSWORD','').strip())
    except (Blocked,OSError,ValueError,TypeError,KeyError) as exc:
        reason=str(exc)
        if not re.match(r'^(One-shot|Existing|Public|Unexpected|Code|Snippet|Forbidden|WordPress|Missing|Inactive|Activation)',reason):
            reason='unknown or ambiguous prerequisite'
        receipt('blocked_no_retry',reason=reason[:130])
        sys.exit(2)

if __name__=='__main__':main()
