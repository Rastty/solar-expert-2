#!/usr/bin/env python3
"""Read-only authenticated preview of six append-only inverter products."""
import json
from copy import deepcopy
from datetime import datetime,timezone
from pathlib import Path
import os
from scripts import solar_owner_snapshot_quote_release as r

ROOT=Path(__file__).resolve().parents[1]
MANIFEST=ROOT/'ops/evidence/solar-six-victron-catalog-expansion-20261207.json'
EVIDENCE=ROOT/'ops/evidence/solar-owner-feed-expansion-candidates-20261207.json'
OUT=ROOT/'artifacts/solar-six-victron-expansion-preview.json'
PHP=ROOT/'artifacts/solar-six-victron-expansion-preview.php'
OLD_HASH=r.NEW_HASH
EXPECTED={'E6722':(12,375,250,700),'E6723':(24,375,250,700),
          'E6725':(12,500,350,900),'E6726':(24,500,350,900),
          'E6920':(12,800,560,1500),'E6921':(24,800,560,1500)}

def candidate(original):
    r.require(r.preview.identity(original)==OLD_HASH,'Current live catalog hash drift')
    r.require(r.git_blob(MANIFEST)=='6dba5c20d688fd3e12fd42943c9eff49d4ff6c95' and
              r.git_blob(EVIDENCE)=='a54d1fe27bd2b351999dbb06491ca8a8837b9432','Reviewed source blob drift')
    manifest=json.loads(MANIFEST.read_text())
    evidence=json.loads(EVIDENCE.read_text())
    rows={x['sku']:x for x in evidence['products']}
    observed=datetime.fromisoformat(manifest['observed_at_utc'])
    age=(datetime.now(timezone.utc)-observed).total_seconds()
    r.require(0<=age<30*86400,'Archived offer evidence expired')
    additions=manifest['products']
    r.require(len(additions)==6 and {x['sku'] for x in additions}==set(EXPECTED),'New cohort drift')
    ids={p['id'] for p in original['products']}
    skus={p['sku'] for p in original['products']}
    urls={o['source_url'] for p in original['products'] for o in p.get('offers',[])}
    for p in additions:
        r.require(p['id'] not in ids and p['sku'] not in skus and
                  p['type']=='inverter' and p['waveform']=='pure_sine' and
                  p['continuous_w_reference_temperature_c']==40 and
                  (p['dc_voltage'],p['apparent_power_va'],p['continuous_w'],p['peak_w'])==EXPECTED[p['sku']],
                  'New product identity or conservative technical bound drift')
        ids.add(p['id']);skus.add(p['sku'])
        row=rows[p['sku']]
        r.require(p['ean']==row['ean'] and len(p['offers'])==1,'Exact EAN/offer identity drift')
        o=p['offers'][0]
        r.require(o['merchant']==p['merchant']=='battery-cz' and
                  o['availability']==p['availability']=='in_stock' and
                  o['price_czk']==p['price_czk']==p['price_czk_snapshot'] and
                  o['verified_at']==p['verified_at']==observed.date().isoformat() and
                  o['source_url']==p['source_url'] and o['source_url'] not in urls and
                  any(e['merchant']==o['merchant'] and e['source_url']==o['source_url'] and
                      e['price_czk']==o['price_czk'] and e['delivery_date']=='0' for e in row['offers']),
                  'Exact owner evidence mismatch')
        urls.add(o['source_url'])
    result=deepcopy(original)
    result['products'].extend(additions)
    r.require(len(result['products'])==30 and result['products'][:24]==original['products'] and
              {k:v for k,v in result.items() if k!='products'}==
              {k:v for k,v in original.items() if k!='products'},'Not an append-only expansion')
    return result

def main():
    original=r.public_catalog()
    expanded=candidate(original)
    old=r.preflight(os.environ.get('SOLAR_WP_USER',''),os.environ.get('SOLAR_WP_APP_PASSWORD',''),original)
    # Exact same public endpoint and JS bridge, only reviewed payload and exact count change.
    template=r.overlay.php_source((json.dumps(expanded,ensure_ascii=False,separators=(',',':'))+'\n').encode())
    guard="count($catalog['products']) !== 24"
    r.require(template.count(guard)==1,'Old exact count guard drift')
    new=template.replace(guard,"count($catalog['products']) !== 30",1)
    r.require(r.decode_source(new.replace("count($catalog['products']) !== 30",guard,1))==expanded,
              'New PHP payload or wrapper mismatch')
    r.overlay.page_readback()
    r.require(r.public_catalog()==original,'Concurrent live catalog mutation')
    r.readback(os.environ.get('SOLAR_WP_USER',''),os.environ.get('SOLAR_WP_APP_PASSWORD',''),old)
    OUT.parent.mkdir(exist_ok=True,parents=True)
    PHP.write_text('<?php\n'+new)
    OUT.write_text(json.dumps({'status':'authenticated_preview_verified','old_hash':OLD_HASH,
        'new_hash':r.preview.identity(expanded),'existing_products':24,'new_products':6,
        'new_total':30,'snippet_id':r.SNIPPET_ID,'put_attempts':r.PUT_ATTEMPTS,
        'merchant_requests':0,'affiliate_clicks':0,'production_release_authorized':False},indent=2)+'\n')
    print('SOLAR_SIX_INVERTER_PREVIEW verified products=30 puts=0 new_hash='+r.preview.identity(expanded))

if __name__=='__main__':
    main()
