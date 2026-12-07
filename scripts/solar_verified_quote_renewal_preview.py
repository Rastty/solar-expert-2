#!/usr/bin/env python3
"""Read-only, exact-source preview of 17 authorized merchant quote renewals.
No production writes. A later source-locked release must separately authorize
the exact old/new payload hashes and verify the active snippet before one PUT.
"""
from copy import deepcopy
from datetime import datetime, timezone
from hashlib import sha256
import json
from pathlib import Path
import sys

from tools import solar_24v_authorized_feed_evidence as feed
from scripts import solar_quote_rest_overlay_release as overlay

ROOT=Path(__file__).resolve().parents[1]
MANIFEST=ROOT/"ops/solar-verified-quote-renewal-20261207.json"
ARTIFACT=ROOT/"artifacts/solar-verified-quote-renewal-preview.json"
PHP=ROOT/"artifacts/solar-verified-quote-renewal-preview.php"

class Blocked(RuntimeError): pass

def require(ok,reason):
    if not ok: raise Blocked(reason)

def canonical(value):
    return json.dumps(value,ensure_ascii=False,sort_keys=True,separators=(",",":")).encode()

def identity(value):
    return sha256(canonical(value)).hexdigest()

def quote_key(row):
    return row["id"],row["merchant"]

def plan(original,evidence,manifest,now):
    day=now.astimezone(timezone.utc).date().isoformat()
    require(manifest["schema_version"]==1 and manifest["observed_date"]==day
            and manifest["evidence_run"]==47804772191,"reviewed evidence date or identity drift")
    require(len(original["products"])==24 and len({p["id"] for p in original["products"]})==24,
            "public product cohort drift")
    require(evidence["mode"]=="authorized_existing_catalog_offer_evidence"
            and evidence["selected_sku_count"]==45 and len(evidence["rows"])==45
            and len({quote_key(r) for r in evidence["rows"]})==45
            and evidence["wordpress_writes"]==evidence["affiliate_clicks"]==0
            and evidence["affiliate_network_gets"]==0
            and evidence["automatic_date_refresh"] is False
            and all(evidence["merchant_sources"][m]["status"]=="parsed" for m in feed.FEEDS),
            "fresh merchant evidence incomplete")
    observed=datetime.fromisoformat(evidence["observed_run_at_utc"])
    require(observed.tzinfo is not None and 0<=(now-observed).total_seconds()<=900,
            "fresh run outside reviewed window")
    rows={quote_key(r):r for r in evidence["rows"]}
    pins=manifest["rows"]
    require(len(pins)==17 and len({quote_key(r) for r in pins})==17,
            "reviewed 17-offer cohort drift")
    candidate=deepcopy(original)
    products={p["id"]:p for p in candidate["products"]}
    applied=[]
    changed_stock=changed_price=primary=0
    for pin in pins:
        p=products[pin["id"]]
        matches=[o for o in p["offers"] if o.get("merchant")==pin["merchant"]]
        require(p["sku"]==pin["sku"] and len(matches)==1,"reviewed product or seller drift")
        o=matches[0]
        require(o["source_url"]==pin["source_url"]
                and o["price_czk"]==pin["old_price"]
                and o["availability"]==pin["old_availability"]
                and o["verified_at"]==pin["old_verified_at"],"old offer compare-and-swap mismatch")
        e=rows[quote_key(pin)]
        require(e["sku"]==pin["sku"] and e["status"] in ("same_quote","quote_changed")
                and e["catalog_price_czk"]==pin["old_price"]
                and e["catalog_availability"]==pin["old_availability"]
                and e["catalog_verified_at"]==pin["old_verified_at"]
                and e["observed_price_czk"]==pin["price"]
                and e["observed_availability"]==pin["availability"]
                and e["observed_at_utc"]==evidence["observed_run_at_utc"]
                and e["matching"]["exact_path_count"]==1
                and e["matching"]["combined_match_count"]==1,
                "reviewed offer no longer supported by exact fresh source")
        new={"price_czk":pin["price"],"availability":pin["availability"],"verified_at":day}
        if p.get("merchant")==pin["merchant"]:
            require(all(p.get(k)==o[k] for k in new)
                    and p.get("source_url")==o["source_url"],"primary offer identity drift")
            p.update(new)
            primary+=1
        o.update(new)
        changed_price+=int(pin["old_price"]!=pin["price"])
        changed_stock+=int(pin["old_availability"]!=pin["availability"])
        applied.append({"id":pin["id"],"merchant":pin["merchant"],"price_czk":pin["price"],
                        "availability":pin["availability"],"verified_at":day})
    require(changed_stock==1 and changed_price==0,"reviewed quote delta drift")
    # Independent recursive restoration of just authorized fields; no other field
    # (including top-level catalog date, bundle prices and electrical specs) may differ.
    restored=deepcopy(candidate)
    byid={p["id"]:p for p in restored["products"]}
    for pin in pins:
        p=byid[pin["id"]]
        o=next(o for o in p["offers"] if o["merchant"]==pin["merchant"])
        prior={"price_czk":pin["old_price"],"availability":pin["old_availability"],
               "verified_at":pin["old_verified_at"]}
        o.update(prior)
        if p["merchant"]==pin["merchant"]:p.update(prior)
    require(restored==original and candidate!=original,"unapproved catalog mutation")
    return candidate,{"schema_version":1,"status":"preview_verified","observed_date":day,
                      "old_catalog_sha256":identity(original),"new_catalog_sha256":identity(candidate),
                      "renewed_offers":len(applied),"primary_records":primary,
                      "availability_changes":changed_stock,"price_changes":changed_price,
                      "unmodified_offers":45-len(applied),"wordpress_writes":0,"affiliate_clicks":0,
                      "release_authorized":False,"rows":applied}

def read_and_plan():
    manifest=json.loads(MANIFEST.read_text())
    original=json.loads(feed.read_source(feed.REST,"application/json",feed.MAX_REST))
    require(isinstance(original.get("products"),list) and len(original["products"])==24,
            "public product cohort drift")
    snapshot={p["id"]:p for p in original["products"]}
    evidence=feed.capture(full_catalog=True,catalog=snapshot)
    candidate,summary=plan(original,evidence,manifest,datetime.now(timezone.utc))
    # Reuse the production overlay source format (no new REST endpoint or PHP behavior).
    payload=(json.dumps(candidate,ensure_ascii=False,separators=(",",":"))+"\n").encode()
    source=overlay.php_source(payload)
    ARTIFACT.parent.mkdir(parents=True,exist_ok=True)
    ARTIFACT.write_text(json.dumps(summary,ensure_ascii=False,indent=2)+"\n")
    PHP.write_text("<?php\n"+source)
    print("SOLAR_QUOTE_RENEWAL_PREVIEW status=preview_verified renewed=17 stock_changes=1 price_changes=0 writes=0")
    return summary

if __name__=="__main__":
    try: read_and_plan()
    except (Blocked,feed.Blocked,overlay.Blocked,ValueError,TypeError,KeyError,OSError) as exc:
        # Only fixed local errors may be printed; never print transport or feed details.
        print("SOLAR_QUOTE_RENEWAL_PREVIEW status=blocked_no_write reason="+
              (str(exc) if isinstance(exc,Blocked) else type(exc).__name__))
        sys.exit(2)
