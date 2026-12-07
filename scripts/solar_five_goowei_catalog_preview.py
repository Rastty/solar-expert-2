#!/usr/bin/env python3
"""Read-only authenticated 35-product preview. Never writes WordPress."""
import json,os
from copy import deepcopy
from datetime import datetime,timezone
from pathlib import Path
from scripts import solar_six_victron_expansion_release as old
from scripts import solar_charge_runtime_review as runtime
from scripts import solar_owner_snapshot_quote_release as r

ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'artifacts'
FIVE=ROOT/'ops/evidence/solar-five-goowei-reviewed-20261207.json'
CONFIG=ROOT/'ops/evidence/solar-five-goowei-expansion-20261207.json'
EVIDENCE=ROOT/'ops/evidence/solar-owner-feed-expansion-candidates-20261207.json'
CAPS={'E8278':(256,20,10),'E8279':(486.4,20,19),'E8280':(640,40,25),
      'E8281':(947.2,60,37.5),'E8287':(3200,120,120)}
CHARGERS={'E6722','E6723','E6725','E6726','E6920','E6921'}

def candidate(original):
    r.require(r.preview.identity(original)==old.NEW_HASH,'Exact live 30-product catalog drift')
    r.require(r.git_blob(FIVE)=='7c809e47138ede0cbc704f52a4d43ea546a93b5e' and
              r.git_blob(EVIDENCE)=='a54d1fe27bd2b351999dbb06491ca8a8837b9432','Reviewed evidence drift')
    cfg=json.loads(CONFIG.read_text())
    r.require(cfg['source_seed_blob']=='a17d3da92be9b308587957f289674f114c8040af' and
              cfg['source_live_runtime_blob']==runtime.NEW_BLOB and cfg['production_release_authorized'] is False,
              'Manifest source drift')
    age=(datetime.now(timezone.utc)-datetime.fromisoformat(cfg['observed_at_utc'])).total_seconds()
    r.require(0<=age<30*86400,'Original offer evidence expired')
    out=deepcopy(original)
    ids={p['id'] for p in out['products']}
    skus={p['sku'] for p in out['products']}
    urls={o['source_url'] for p in out['products'] for o in p.get('offers',[])}
    rows={x['sku']:x for x in json.loads(EVIDENCE.read_text())['products']}
    five=json.loads(FIVE.read_text())['products']
    r.require(len(five)==5 and {p['sku'] for p in five}==set(CAPS),'Unexpected battery cohort')
    for p in five:
        sku=p['sku'];row=rows[sku]
        r.require(p['id'] not in ids and sku not in skus and
                  (p['energy_wh'],p['max_discharge_a'],p['max_charge_a'])==CAPS[sku] and
                  p['charge_limit_required'] is True and p['parallel_max_units']==1 and
                  p['system_voltage_class']==12 and p['nominal_voltage_v']==12.8 and
                  p['chemistry']=='LiFePO4' and p['ean']==row['ean'],'Battery identity/technical drift')
        expected={(o['merchant'],o['source_url'],o['price_czk']) for o in row['offers'] if o['delivery_date']=='0'}
        actual={(o['merchant'],o['source_url'],o['price_czk']) for o in p['offers']
                if o['verified_at']=='2026-12-07' and o['availability']=='in_stock'}
        r.require(len(p['offers'])==len(expected)==len(actual)==2 and actual==expected and
                  all(o['source_url'] not in urls for o in p['offers']),'Exact offer drift')
        out['products'].append(p);ids.add(p['id']);skus.add(sku);urls.update(o['source_url'] for o in p['offers'])
    chargers=cfg['chargers']
    r.require(len(chargers)==6 and {x['sku'] for x in chargers}==CHARGERS,'Charger cohort drift')
    for patch in chargers:
        p=next(x for x in out['products'] if x['id']==patch['id'])
        r.require(set(patch)=={'id','sku','charger','charger_evidence_url','charger_verified_at'} and
                  p['sku']==patch['sku'] and p['type']=='inverter' and
                  patch['charger'] is False and patch['charger_verified_at']=='2026-12-07' and
                  patch['charger_evidence_url']=='https://www.victronenergy.com/media/pg/Inverter_VE.Direct_230V_-_HW15/en/installation.html','Charger evidence drift')
        for k in ('charger','charger_evidence_url','charger_verified_at'):
            r.require(k not in p,'Existing charger metadata changed')
            p[k]=patch[k]
    r.require(len(out['products'])==35 and len(ids)==35 and len(skus)==35,'Expanded catalog identity mismatch')
    return out

def preflight30(user,password,original):
    # Scoped adapter: original exact reader still enforces the historical 24
    # wrapper elsewhere. Only normalize the proven 30-count wrapper in this process.
    decode=r.decode_source
    def decode30(code):
        r.require(code.count(old.NEW_GUARD)==1 and old.OLD_GUARD not in code,'Unexpected current count guard')
        return decode(code.replace(old.NEW_GUARD,old.OLD_GUARD,1))
    r.decode_source=decode30
    try:return r.preflight(user,password,original)
    finally:r.decode_source=decode

def main():
    original=old.public_expanded()
    expanded=candidate(original)
    user=os.getenv('SOLAR_WP_USER','').strip();password=os.getenv('SOLAR_WP_APP_PASSWORD','').strip()
    preflight30(user,password,original)
    for path in ('/','/solarni-sestava-na-chatu/'):
        html=runtime.g.public(path)
        r.require(html.count(runtime.JS.strip())==1 and html.count(runtime.g.JS.strip())==1 and
                  html.index(runtime.JS.strip())<html.index(runtime.g.JS.strip()),'Verified live charge runtime no longer present')
    r.overlay.page_readback()
    r.require(old.public_expanded()==original,'Concurrent catalog change')
    OUT.mkdir(exist_ok=True)
    (OUT/'solar-five-goowei-catalog-preview.json').write_text(json.dumps(expanded,ensure_ascii=False,separators=(',',':'))+'\n')
    receipt={'status':'authenticated_preview_verified','old_hash':old.NEW_HASH,
             'new_hash':r.preview.identity(expanded),'existing_products':30,'added_products':5,
             'new_charger_fields':6,'new_offers':10,'put_attempts':r.PUT_ATTEMPTS,'wordpress_writes':0,
             'production_release_authorized':False}
    (OUT/'solar-five-goowei-preview-receipt.json').write_text(json.dumps(receipt,indent=2)+'\n')
    print('SOLAR_FIVE_GOOWEI_PREVIEW '+json.dumps(receipt))
if __name__=='__main__':main()
