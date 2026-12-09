#!/usr/bin/env python3
"""Solar Expert's four revenue-critical 24V quotes: authorized XML feed evidence.

Uses previously established GitHub secret names BATTERY_CZ_FEED_URL and
SOLAR_IMPORT_FEED_URL; never prints URLs, query tokens or feed bodies.
Never visits eHub click endpoints, merchant checkout links, WordPress writes,
GitHub mutations or updates quote verified_at automatically.

Only same-merchant exact product path PLUS source-model tokens PLUS a live
gross CZK price PLUS explicit stock state qualifies for dated evidence.
An explicit contradictory EAN/GTIN or manufacturer MPN rejects that candidate,
even if its merchant path and display name match.
Missing, incomplete, blocked, ambiguous and changed data never renew dates.
"""
from __future__ import annotations

from datetime import datetime, timezone, timedelta
from decimal import Decimal, InvalidOperation
import hashlib
import json
import os
from pathlib import Path
import re
import sys
from urllib.parse import urlsplit
from urllib.request import Request, build_opener, HTTPRedirectHandler
from urllib.error import HTTPError, URLError
from xml.etree import ElementTree as ET

SITE="https://solar-expert.cz"
REST=SITE+"/wp-json/solar-quote-overlay/v2/catalog"
EXPANDED_REST=REST+"-charge-safe"
OUT=Path("artifacts/solar-24v-authorized-feed-evidence.json")
MAX_FEED=25_000_000
MAX_REST=650_000
FEEDS={
    "battery-cz":("BATTERY_CZ_FEED_URL","www.battery.cz"),
    "solar-import-cz":("SOLAR_IMPORT_FEED_URL","www.solar-import.cz"),
}
TARGETS=(
    ("battery-goowei-24-100","E8286","battery-cz",("goowei","cnlfp100-25.6"),1),
    ("inverter-victron-24-1200","E7540","battery-cz",("victron","1200","24v"),1),
    ("mppt-victron-100-30","E7358","battery-cz",("victron","smartsolar","100/30"),1),
    ("panel-victron-190","E8934","solar-import-cz",("victron","190w"),4),
)

# Explicit reviewed catalog model identities; no automatic onboarding from feed names.
CATALOG_MODELS={
    "battery-goowei-12-100":("E8282",("goowei","cnlfp100-12.8")),
    "battery-goowei-12-200":("E8284",("goowei","cnlfp200-12.8")),
    "battery-goowei-24-50":("E8285",("goowei","cnlfp50-25.6")),
    "battery-goowei-24-100":("E8286",("goowei","cnlfp100-25.6")),
    "battery-pylontech-us5000":("E8221",("pylontech","us5000")),
    "battery-seplos-pusung-48":("E7884",("seplos","pusung-s")),
    "battery-seplos-polo-w-48":("E8190",("seplos","polo-w")),
    "panel-victron-190":("E8934",("victron","190w")),
    "mppt-victron-100-20":("E7357",("victron","smartsolar","100/20")),
    "mppt-victron-100-30":("E7358",("victron","smartsolar","100/30")),
    "mppt-victron-100-50":("E7359",("victron","smartsolar","100/50")),
    "mppt-victron-150-35":("E7783",("victron","smartsolar","150/35")),
    "mppt-victron-150-70":("E7785",("victron","smartsolar","150/70","ve.can")),
    "mppt-victron-250-100":("E7786",("victron","smartsolar","250/100","ve.can")),
    "inverter-victron-24-1200":("E7540",("victron","1200","24v")),
    "inverter-victron-48-1200":("E8930",("victron","1200","48v")),
    "inverter-kosun-48-3000":("E8203",("kosun","dc48v","3000w","kos3000-48")),
    "inverter-growatt-48-3500":("E8053",("growatt","spf","3500es","48v")),
    "inverter-growatt-48-6000":("E8667",("growatt","spf","6000","es","plus","48v")),
    "inverter-kosun-12-1000":("E8689",("kosun","12v","1000w")),
    "inverter-rogerele-rep1000-12":("E7927",("rogerele","rep1000-12")),
    "inverter-rogerele-rep1500-24":("E7934",("rogerele","rep1500-24")),
    "inverter-rogerele-rep2000-24":("E7935",("rogerele","rep2000-24")),
}
# Explicitly reviewed live catalog expansion #671: exact SKU, name
# tokens and existing merchant paths remain mandatory for new quotes.
LEGACY_IDS=frozenset(CATALOG_MODELS)|{"panel-dah-555"}
NEW_MODELS={
    "inverter-victron-12-375":("E6722",("victron","ph12/375")),
    "inverter-victron-24-375":("E6723",("victron","375va","24v","pin241371200")),
    "inverter-victron-12-500":("E6725",("victron","ph12/500")),
    "inverter-victron-24-500":("E6726",("victron","ph24/500")),
    "inverter-victron-12-800":("E6920",("victron","ph12/800")),
    "inverter-victron-24-800":("E6921",("victron","ph24/800")),
}
CATALOG_MODELS.update(NEW_MODELS)
LIVE_IDS=LEGACY_IDS|frozenset(NEW_MODELS)
BATTERY_MODELS={
    "battery-goowei-12-20":("E8278",("goowei","cnlfp20-12.8")),
    "battery-goowei-12-38":("E8279",("goowei","cnlfp38-12.8")),
    "battery-goowei-12-50":("E8280",("goowei","cnlfp50-12.8")),
    "battery-goowei-12-75":("E8281",("goowei","cnlfp75-12.8")),
    "battery-goowei-12-250":("E8287",("goowei","cnlfp250-12.8")),
}
CATALOG_MODELS.update(BATTERY_MODELS)
EXPANDED_IDS=LIVE_IDS|frozenset(BATTERY_MODELS)

def checked_catalog(data):
    require(isinstance(data,dict) and isinstance(data.get("products"),list),
            "live_rest_catalog_cohort_changed")
    products=data["products"]
    require(all(isinstance(p,dict) and isinstance(p.get("id"),str) for p in products),
            "live_rest_catalog_cohort_changed")
    rows={p["id"]:p for p in products}
    require(len(rows)==len(products) and frozenset(rows) in (LEGACY_IDS,LIVE_IDS,EXPANDED_IDS),
            "live_rest_catalog_cohort_changed")
    expected={LEGACY_IDS:45,LIVE_IDS:51,EXPANDED_IDS:61}[frozenset(rows)]
    require(len(catalog_targets(rows))==expected,"catalog_offer_cohort_changed")
    for pid in NEW_MODELS.keys() & rows.keys():
        offers=rows[pid].get("offers",[])
        require(len(offers)==1 and offers[0].get("merchant")=="battery-cz",
                "unreviewed_new_catalog_merchant")
    for pid in BATTERY_MODELS.keys() & rows.keys():
        offers=rows[pid].get("offers",[])
        require(len(offers)==2 and {o.get("merchant") for o in offers}==set(FEEDS) and
                rows[pid].get("charge_limit_required") is True and rows[pid].get("parallel_max_units")==1,
                "unreviewed_expanded_battery")
    return rows

CATALOG_OUT=Path("artifacts/solar-authorized-catalog-feed-evidence.json")

def catalog_targets(catalog):
    targets=[]
    pilot={(p,m):(sku,tokens,qty) for p,sku,m,tokens,qty in TARGETS}
    for pid,product in sorted(catalog.items()):
        merchants=[o.get("merchant") for o in product.get("offers",[]) if o.get("merchant") in FEEDS]
        if not merchants:continue
        require(pid in CATALOG_MODELS and len(merchants)==len(set(merchants)),
                "unreviewed_or_duplicate_catalog_identity")
        sku,tokens=CATALOG_MODELS[pid]
        require(product.get("sku")==sku,"live_rest_model_identity_changed")
        for merchant in merchants:
            selected=pilot.get((pid,merchant),(sku,tokens,1))
            targets.append((pid,selected[0],merchant,selected[1],selected[2]))
    require(set(pilot).issubset({(p,m) for p,_,m,_,_ in targets}) and 4<=len(targets)<=61,
            "catalog_offer_cohort_changed")
    return tuple(targets)

class Blocked(RuntimeError): pass
class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs): return None

def require(ok,why):
    if not ok:raise Blocked(why)

def secure_url(raw,host):
    require(isinstance(raw,str) and 12<len(raw)<1024,"invalid_url_secret")
    try:u=urlsplit(raw)
    except ValueError:raise Blocked("invalid_url_secret") from None
    require(u.scheme=="https" and u.hostname in (host,host.removeprefix("www.")) and
            u.username is None and u.password is None and u.port is None and
            len(u.path)>5 and not u.fragment,
            "url_not_authorized_merchant")
    return raw

def read_source(url,accept,limit):
    req=Request(url,method="GET",headers={
        "Accept":accept,"Cache-Control":"no-cache",
        "Accept-Encoding":"identity","User-Agent":"SolarExpert-AuthorizedFeed-Evidence/1.0"})
    try:
        with build_opener(NoRedirect()).open(req,timeout=35) as r:
            require(r.status==200 and r.url==url,"source_not_exact_200")
            data=r.read(limit+1)
            require(0<len(data)<=limit,"source_size_unbounded")
            return data
    except HTTPError as exc:
        # Never include exception text, URLs, response headers or redirect targets.
        code=exc.code
        raise Blocked(f"source_http_{code}" if type(code) is int and 300<=code<=599 else "source_http_error") from None
    except (URLError,TimeoutError,OSError):
        raise Blocked("source_network_error") from None

def load_rest():
    data=json.loads(read_source(REST,"application/json",MAX_REST))
    return checked_catalog(data)

def load_expanded():
    # Normal scheduled monitoring must not silently fall back to the legacy
    # catalog: an unavailable expanded route is a visible operational block.
    data=json.loads(read_source(EXPANDED_REST,"application/json",MAX_REST))
    rows=checked_catalog(data)
    require(frozenset(rows)==EXPANDED_IDS,"expanded_rest_catalog_cohort_changed")
    return data,rows

def local(tag):
    return str(tag).split("}")[-1].split(":")[-1].upper()

def item_field(node,*names):
    wanted={x.upper() for x in names}
    for child in node:
        if local(child.tag) in wanted and child.text:
            return child.text.strip()
    return None

def model_name_qualified(name,tokens):
    # Normalize only typography; retain model digits, slash and units.
    def normalize(value):
        value=re.sub(r"\s+"," ",str(value or "").lower()).strip()
        value=re.sub(r"\s*/\s*","/",value)
        value=re.sub(r"(?<=\d)\s+(?=[vw]\b)","",value)
        return value
    norm=normalize(name)
    return all(re.search(r"(?<![a-z0-9])"+re.escape(normalize(token))+r"(?![0-9])",norm) for token in tokens)

def money(raw):
    if not isinstance(raw,str):return None
    text=raw.strip().replace("\xa0"," ")
    text=re.sub(r"\s+CZK$","",text,flags=re.I)
    if re.fullmatch(r"\d{1,6},\d{1,2}",text):
        text=text.replace(",",".")
    if not re.fullmatch(r"\d{1,6}(?:\.\d{1,2})?",text):
        return None
    try:n=Decimal(text)
    except InvalidOperation:return None
    return int(n) if n>0 and n<250000 and n==n.to_integral() else None

def stock(item):
    raw=item_field(item,"AVAILABILITY")
    if raw:
        state=raw.strip().lower().replace("_"," ")
        if state in ("in stock","instock","skladem"):return "in_stock"
        if state in ("out of stock","outofstock","není skladem"):return "out_of_stock"
        return None
    # Heureka XML feed semantics: DELIVERY_DATE=0 means immediately in stock.
    delivery=item_field(item,"DELIVERY_DATE")
    if delivery=="0":return "in_stock"
    if delivery and re.fullmatch(r"\d{1,2}",delivery):
        return "on_request"
    return None

def canonical_path(url,expected_host):
    try:
        u=urlsplit(url)
        if (u.scheme!="https" or
            u.hostname not in (expected_host,expected_host.removeprefix("www.")) or
            u.username or u.password or u.port or not u.path):
            return None
        return u.path.rstrip("/")
    except (TypeError,ValueError):
        return None

def explicit_identifier_conflict(item,product):
    """Reject explicit contradictory identifiers; absent identifiers are not proof.
    Heureka ITEM_ID and PRODUCTNO can be seller-local, not manufacturer MPN.
    """
    for expected_key,tags in (("ean",{"EAN","GTIN","GTIN13"}),
                              ("manufacturer_part_number",{"MPN","MANUFACTURER_PART_NUMBER"})):
        expected=product.get(expected_key)
        if not isinstance(expected,str) or not expected.strip():continue
        supplied=[child.text.strip() for child in item
                  if local(child.tag) in tags and child.text and child.text.strip()]
        if any(value.upper()!=expected.strip().upper() for value in supplied):
            return True
    return False

def parse_exact_feed(feed_bytes,products,merchant,host,targets=TARGETS):
    require(len(feed_bytes)<=MAX_FEED,"feed_oversize")
    require(b"<!DOCTYPE" not in feed_bytes.upper() and
            b"<!ENTITY" not in feed_bytes.upper(),"unsafe_xml_doctype_or_entity")
    try:root=ET.fromstring(feed_bytes)
    except ET.ParseError:raise Blocked("invalid_authorized_xml_feed") from None
    items=[item for item in root.iter()
           if local(item.tag) in ("SHOPITEM","ITEM")]
    require(0<len(items)<200000,"unexpected_feed_item_count")
    evidence={}
    for pid,sku,seller,tokens,qty in targets:
        if seller!=merchant:continue
        product=products.get(pid)
        require(product and product.get("sku")==sku,
                "live_rest_model_identity_changed")
        offers=product.get("offers") or []
        selected=[o for o in offers if o.get("merchant")==seller]
        require(len(selected)==1,"catalog_seller_row_not_unique")
        quoted=selected[0]
        target_path=canonical_path(quoted.get("source_url"),host)
        require(target_path is not None,"catalog_source_path_untrusted")
        matches=[]
        path_count=model_count=sku_count=conflict_count=0
        for item in items:
            link=item_field(item,"URL","LINK")
            name=item_field(item,"PRODUCTNAME","PRODUCT","TITLE")
            path_match=canonical_path(link,host)==target_path
            model_match=model_name_qualified(name,tokens)
            path_count+=int(path_match)
            model_count+=int(model_match)
            sku_count+=int(item_field(item,"ITEM_ID","PRODUCTNO","MPN")==sku)
            if not (path_match and model_match):continue
            if explicit_identifier_conflict(item,product):
                conflict_count+=1
                continue
            price=money(item_field(item,"PRICE_VAT","PRICE"))
            # The generic PRICE field is ambiguous VAT treatment; only
            # Heureka PRICE_VAT and Google price with explicit CZK are valid.
            gross=item_field(item,"PRICE_VAT")
            google=item_field(item,"PRICE")
            if gross is None and google is not None:
                if not re.search(r"\bCZK$",google.strip(),re.I):price=None
            availability=stock(item)
            matches.append((price,availability))
        diagnostic={"exact_path_count":path_count,"model_token_count":model_count,"catalog_sku_field_count":sku_count,"combined_match_count":len(matches)}
        if conflict_count:
            diagnostic['explicit_identifier_conflict_count']=conflict_count
            evidence[pid]={'status':'explicit_identifier_conflict','price_czk':None,
                'availability':None,'matching':diagnostic}
            continue
        if len(matches)!=1:
            evidence[pid]={"status":"not_unique_exact_sku_url" if matches else
                "exact_model_and_path_not_found","price_czk":None,
                "availability":None,"matching":diagnostic}
            continue
        price,availability=matches[0]
        evidence[pid]={"status":"verified_feed_quote" if price and availability else
            "incomplete_feed_price_or_stock",
            "price_czk":price if price and availability else None,
            "availability":availability if price and availability else None,"matching":diagnostic}
    return len(items),evidence

def capture(environ=os.environ, now=None, full_catalog=False, catalog=None):
    now=now or datetime.now(timezone.utc)
    catalog=load_rest() if catalog is None else catalog
    targets=catalog_targets(catalog) if full_catalog else TARGETS
    rows=[]
    merchant_summaries={}
    for merchant,(secret_key,host) in FEEDS.items():
        secret=environ.get(secret_key,"")
        if not secret:
            merchant_summaries[merchant]={"status":"feed_secret_missing"}
            for pid,sku,m,_,qty in targets:
                if m==merchant:
                    rows.append({"id":pid,"merchant":m,"sku":sku,"qty":qty,
                        "status":"not_configured","observed_at_utc":None})
            continue
        try:
            url=secure_url(secret,host)
            data=read_source(url,"application/xml,text/xml",MAX_FEED)
            item_count,found=parse_exact_feed(data,catalog,merchant,host,targets)
            merchant_summaries[merchant]={"status":"parsed","items":item_count,
                "content_sha256":hashlib.sha256(data).hexdigest()}
            for pid,sku,m,_,qty in targets:
                if m!=merchant:continue
                product=catalog[pid]
                quote=next(o for o in product["offers"] if o["merchant"]==m)
                q=found[pid]
                same=(q["status"]=="verified_feed_quote" and
                    q["price_czk"]==int(quote.get("price_czk") or 0) and
                    q["availability"]==quote.get("availability"))
                rows.append({"id":pid,"sku":sku,"merchant":m,"qty":qty,
                  "status":("same_quote" if same else "quote_changed")
                    if q["status"]=="verified_feed_quote" else q["status"],
                  "catalog_price_czk":quote.get("price_czk"),
                  "catalog_availability":quote.get("availability"),
                  "catalog_verified_at":quote.get("verified_at"),
                  "observed_price_czk":q["price_czk"],
                  "observed_availability":q["availability"],
                  "matching":q["matching"],
                  "observed_at_utc":now.isoformat() if q["status"]=="verified_feed_quote" else None})
        except (Blocked,ValueError,TypeError,KeyError) as exc:
            # Never print feed URLs or token-bearing exceptions.
            reason=str(exc)
            if reason not in ("invalid_url_secret","url_not_authorized_merchant",
                "source_unavailable_or_redirected","source_network_error","source_http_error","source_not_exact_200",
                "source_size_unbounded","feed_oversize",
                "unsafe_xml_doctype_or_entity","invalid_authorized_xml_feed",
                "unexpected_feed_item_count","live_rest_model_identity_changed",
                "catalog_seller_row_not_unique","catalog_source_path_untrusted") and not re.fullmatch(r"source_http_[345]\d{2}",reason):
                reason="unverified_feed_condition"
            merchant_summaries[merchant]={"status":reason}
            for pid,sku,m,_,qty in targets:
                if m==merchant:rows.append({"id":pid,"sku":sku,"merchant":m,
                    "qty":qty,"status":"feed_unverified","observed_at_utc":None})
    rows.sort(key=lambda row:row["id"])
    require(len(rows)==len(targets),"incomplete_offer_accounting")
    verified=sum(row["status"] in ("same_quote","quote_changed") for row in rows)
    return {
      "schema_version":1,"mode":"authorized_existing_catalog_offer_evidence" if full_catalog else "authorized_2_merchant_xml_feed_quote_evidence",
      "observed_run_at_utc":now.isoformat(),
      "merchant_sources":merchant_summaries,"rows":rows,
      "selected_sku_count":len(targets),"verified":verified,
      "changed":sum(r["status"]=="quote_changed" for r in rows),
      "unknown":len(targets)-verified,
      "wordpress_writes":0,"affiliate_network_gets":0,
      "affiliate_clicks":0,"automatic_date_refresh":False,
      "configured_secret_values_logged":False
    }

def pilot_report(full):
    keys={(p,m) for p,_,m,_,_ in TARGETS}
    rows=[r for r in full["rows"] if (r["id"],r["merchant"]) in keys]
    require(len(rows)==4,"incomplete_four_product_accounting")
    verified=sum(r["status"] in ("same_quote","quote_changed") for r in rows)
    return {**full,"mode":"authorized_2_merchant_xml_feed_quote_evidence",
            "rows":rows,"selected_sku_count":4,"verified":verified,
            "changed":sum(r["status"]=="quote_changed" for r in rows),"unknown":4-verified}

def runtime_age_report(data, now=None):
    """Report actual consumer-route date evidence only, not current merchant truth."""
    now=now or datetime.now(timezone.utc)
    require(now.tzinfo is not None,"naive_runtime_observation")
    rows=checked_catalog(data)
    require(frozenset(rows)==EXPANDED_IDS,"expanded_rest_catalog_cohort_changed")
    bundles=data.get("bundle_deals")
    require(isinstance(bundles,list),"runtime_bundle_cohort_missing")
    counts={k:0 for k in ("fresh","expiring_soon","stale","unknown","future_dated")}
    groups={}
    seen=set()
    record_offers={}
    for kind,records in (("product",list(rows.values())),("bundle",bundles)):
        for p in records:
            require(isinstance(p,dict) and isinstance(p.get("id"),str),"runtime_record_identity")
            offers=p.get("offers")
            if not offers and p.get("availability") in ("discontinued","unavailable"):continue
            require(isinstance(offers,list) and len(offers)>0,"runtime_offer_rows_missing")
            for o in offers:
                require(isinstance(o,dict) and o.get("merchant") in (*FEEDS,"vselektro-eu"),"runtime_merchant_identity")
                key=(kind,p["id"],o["merchant"])
                require(key not in seen,"runtime_duplicate_offer")
                seen.add(key)
                group=groups.setdefault(kind+"_"+o["merchant"],{k:0 for k in counts})
                date=o.get("verified_at")
                state="unknown"
                age=None
                valid_date=None
                stale_from=None
                if type(o.get("price_czk")) in (int,float) and o["price_czk"]>0 and isinstance(date,str) and re.fullmatch(r"\d{4}-\d{2}-\d{2}",date):
                    try:
                        parsed=datetime.strptime(date,"%Y-%m-%d").date()
                        age=(now.astimezone(timezone.utc).date()-parsed).days
                        valid_date=parsed.isoformat()
                        stale_from=(parsed+timedelta(days=31)).isoformat()
                        state="future_dated" if age<0 else "stale" if age>30 else "expiring_soon" if age>=24 else "fresh"
                    except (ValueError,OverflowError):
                        age=None; valid_date=None; stale_from=None
                stored=o.get("availability")
                stored=stored if stored in ("in_stock","on_request","out_of_stock","discontinued","unavailable") else "unknown"
                counts[state]+=1
                group[state]+=1
                record_offers.setdefault((kind,p["id"]),[]).append({
                    "kind":kind,"id":p["id"],"merchant":o["merchant"],"state":state,
                    "verified_at":valid_date,"age_days":age,"stale_from_utc_date":stale_from,
                    "stored_availability":stored})
    age_current={"fresh","expiring_soon"}
    coverage={"records_with_offers":len(record_offers),"records_without_age_current_offer":0,
              "records_with_only_expiring_soon_offers":0,"records_with_age_current_offer":0}
    queue=[]
    for records in record_offers.values():
        current=sum(x["state"] in age_current for x in records)
        fresh=sum(x["state"]=="fresh" for x in records)
        coverage["records_with_age_current_offer"]+=int(current>0)
        coverage["records_without_age_current_offer"]+=int(current==0)
        coverage["records_with_only_expiring_soon_offers"]+=int(current>0 and fresh==0)
        for row in records:
            state=row["state"]
            if state=="fresh":
                continue
            if current==0:
                priority=0
                reason="no_age_current_offer_for_record"
            elif state=="expiring_soon" and fresh==0:
                priority=1
                reason="only_expiring_age_current_offers"
            elif state not in age_current:
                priority=2
                reason="another_age_current_offer_exists"
            else:
                priority=3
                reason="fresh_alternative_exists"
            queue.append({**row,"priority":priority,"reason":reason,
                          "other_age_current_offer_count":current-int(state in age_current)})
    # Keep the existing date-only queue intact; a dated on-request offer is not
    # interchangeable with a stored in-stock quote. Neither proves real stock.
    commercial_counts={"age_current_stored_in_stock":0,"age_current_not_stored_in_stock":0,
                       "no_age_current_offer":0}
    commercial_rows=[]
    for records in record_offers.values():
        dated=[x for x in records if x["state"] in age_current]
        stock=[x for x in dated if x["stored_availability"]=="in_stock"]
        state="age_current_stored_in_stock" if stock else "age_current_not_stored_in_stock" if dated else "no_age_current_offer"
        commercial_counts[state]+=1
        if not stock:
            commercial_rows.append({"kind":records[0]["kind"],"id":records[0]["id"],
                "state":state,"offers":[{"merchant":x["merchant"],"date_state":x["state"],
                "stored_availability":x["stored_availability"]} for x in records]})
    commercial_rows.sort(key=lambda x:(x["state"],x["kind"],x["id"]))
    queue.sort(key=lambda x:(x["priority"],x["stale_from_utc_date"] or "",x["kind"],x["id"],x["merchant"]))
    return {"schema_version":1,"status":"observed_runtime_dates","route":EXPANDED_REST,
        "observed_at_utc":now.astimezone(timezone.utc).isoformat(),
        "catalog_product_count":len(rows),"bundle_count":len(bundles),
        "authorized_feed_product_offer_count":len(catalog_targets(rows)),
        "offer_count":len(seen),"counts":counts,"by_kind_merchant":groups,
        "record_age_coverage":coverage,"renewal_queue":queue,
        "stored_commercial_coverage":{"counts":commercial_counts,"records_needing_review":commercial_rows,
            "semantics":"age-current plus stored in_stock only; not live stock, compatibility, affiliate eligibility or quote release"},
        "renewal_queue_semantics":"prioritize records without age-current alternatives; no actual quote, stock, sales or release authority",
        "catalog_sha256":hashlib.sha256(json.dumps(data,ensure_ascii=False,sort_keys=True,separators=(",",":")).encode()).hexdigest(),
        "semantics":"stored offer evidence age only; not verified current retailer price or stock",
        "legacy_theme_health_comparable":False,"merchant_access_status":"held",
        "merchant_requests":0,"wordpress_writes":0,"affiliate_clicks":0,
        "automatic_date_refresh":False,"release_authorized":False}

def commercial_outcome_snapshot(health):
    """Allowlisted aggregate counts only, never raw event rows or unknown-as-zero."""
    board=health.get("outcome_scoreboard") if isinstance(health,dict) else None
    require(isinstance(board,dict),"outcome_scoreboard_unavailable")
    keys=("tool_exposures","tool_activations","builder_completes","selector_engagements",
          "quote_checker_completes","offer_exposures","affiliate_clicks","bundle_deal_exposures",
          "bundle_deal_clicks","lead_clicks","configured_affiliate_route_clicks",
          "direct_source_route_clicks","unknown_route_type_clicks","tool_referral_clicks")
    def count(value):
        return value if type(value) is int and value>=0 else None
    windows={}
    for days in (7,28):
        raw=board.get("days_"+str(days))
        require(isinstance(raw,dict),"outcome_window_unavailable")
        result={key:count(raw.get(key)) for key in keys}
        by_tool=raw.get("by_tool")
        builder=by_tool.get("builder") if isinstance(by_tool,dict) else None
        result["builder"]={key:count(builder.get(key)) if isinstance(builder,dict) else None
                           for key in ("exposures","activations")}
        steps=raw.get("builder_steps")
        result["builder_steps"]={key:count(steps.get(key)) if isinstance(steps,dict) else None
                                 for key in ("step_2","step_3","result")}
        windows[str(days)]=result
    tracking=health.get("funnel_tracking")
    measurement=board.get("activation_measurement")
    return {"status":"observed_aggregate_counts",
        "v2_viewport_measurement":tracking=="first_party_v2" and measurement=="viewport_exposure_v2_from_0_11_79",
        "windows":windows,"semantics":"rolling overlapping event counts, not unique visitors, orders or commissions; no causal uplift claim"}

def capture_runtime_age():
    path=Path("artifacts/solar-runtime-catalog-age.json")
    path.parent.mkdir(parents=True,exist_ok=True)
    try:
        data,_=load_expanded()
        report=runtime_age_report(data)
        try:
            health=json.loads(read_source(SITE+"/wp-json/solar-expert/v1/health","application/json",MAX_REST))
            report["first_party_outcome"]=commercial_outcome_snapshot(health)
        except (Blocked,ValueError,TypeError,KeyError,OSError) as exc:
            report["first_party_outcome"]={"status":"unavailable","error_type":type(exc).__name__}
    except (Blocked,ValueError,TypeError,KeyError,OSError) as exc:
        report={"schema_version":1,"status":"blocked_no_runtime_evidence","route":EXPANDED_REST,
            "reason":str(exc) if isinstance(exc,Blocked) else type(exc).__name__,
            "merchant_requests":0,"wordpress_writes":0,"affiliate_clicks":0,
            "automatic_date_refresh":False,"release_authorized":False}
    path.write_text(json.dumps(report,ensure_ascii=False,sort_keys=True,indent=2)+"\n")
    print("SOLAR_RUNTIME_CATALOG_AGE "+json.dumps(report,sort_keys=True,separators=(",",":")))
    return report["status"]=="observed_runtime_dates"

def manual_snapshot_triage(data, feeds, now=None):
    """Offline candidate evidence only. A file read is NOT a dated retailer quote."""
    now=now or datetime.now(timezone.utc)
    age=runtime_age_report(data,now)
    products=checked_catalog(data)
    targets=catalog_targets(products)
    queue=age["renewal_queue"]
    keys={(q["id"],q["merchant"]) for q in queue if q["kind"]=="product"}
    require(set(feeds)==set(FEEDS),"manual_snapshot_sources_missing")
    summaries={}
    found={}
    for merchant,(_,host) in FEEDS.items():
        blob=feeds[merchant]
        require(isinstance(blob,bytes) and 0<len(blob)<=MAX_FEED,"manual_snapshot_size")
        selected=tuple(t for t in targets if t[2]==merchant and (t[0],merchant) in keys)
        count,evidence=parse_exact_feed(blob,products,merchant,host,selected)
        summaries[merchant]={"items":count,"sha256":hashlib.sha256(blob).hexdigest(),
                             "merchant_export_generated_at":None}
        found.update({(pid,merchant):q for pid,q in evidence.items()})
    result=[]
    for q in queue:
        key=(q["id"],q["merchant"])
        evidence=found.get(key) if q["kind"]=="product" else None
        row={**q,"snapshot_price_czk":None,"snapshot_availability":None,
             "observed_at_utc":None}
        if evidence is None:
            row["snapshot_status"]="bundle_requires_separate_evidence" if q["kind"]=="bundle" else "merchant_not_in_snapshot_sources"
        elif evidence["status"]=="verified_feed_quote":
            row.update(snapshot_status="exact_archived_candidate",
                       snapshot_price_czk=evidence["price_czk"],
                       snapshot_availability=evidence["availability"])
        else:
            row["snapshot_status"]=evidence["status"]
        if evidence is not None:
            row["matching"]=evidence["matching"]
        result.append(row)
    return {"schema_version":1,"mode":"offline_owner_snapshot_priority_triage",
            "analysis_at_utc":now.astimezone(timezone.utc).isoformat(),
            "catalog_snapshot_sha256":age["catalog_sha256"],
            "catalog_snapshot_is_live_verified":False,
            "sources":summaries,"rows":result,
            "priority_zero_count":sum(q["priority"]==0 for q in result),
            "priority_zero_exact_archived_candidates":sum(q["priority"]==0 and q["snapshot_status"]=="exact_archived_candidate" for q in result),
            "exact_archived_candidates":sum(q["snapshot_status"]=="exact_archived_candidate" for q in result),
            "semantics":"undated local files; matches are candidates only, not current prices or stock",
            "merchant_requests":0,"wordpress_writes":0,"affiliate_clicks":0,
            "automatic_date_refresh":False,"release_authorized":False}

def bounded_local_file(path,limit):
    with Path(path).open("rb") as stream:
        blob=stream.read(limit+1)
    require(0<len(blob)<=limit,"manual_snapshot_size")
    return blob

def run_manual_snapshot(paths):
    require(len(paths)==3,"manual_snapshot_requires_three_files")
    data=json.loads(bounded_local_file(paths[0],MAX_REST))
    feeds={merchant:bounded_local_file(path,MAX_FEED)
           for merchant,path in zip(FEEDS,paths[1:])}
    report=manual_snapshot_triage(data,feeds)
    print(json.dumps(report,ensure_ascii=False,sort_keys=True,indent=2))

def main():
    if sys.argv[1:2]==["--manual-snapshot"]:
        try:
            run_manual_snapshot(sys.argv[2:])
        except (Blocked,ValueError,TypeError,KeyError,OSError):
            print("SOLAR_MANUAL_SNAPSHOT status=blocked_no_write",file=sys.stderr)
            sys.exit(2)
        return
    if sys.argv[1:]==["--runtime-age"]:
        sys.exit(0 if capture_runtime_age() else 2)
    try:
        # Preserve the historical exact legacy renewal-preview contract.
        # Ordinary evidence uses the actual expanded consumer route.
        if sys.argv[1:]==["--preview-renewal"]:
            original=json.loads(read_source(REST,"application/json",MAX_REST))
            rows=checked_catalog(original)
            require(frozenset(rows) in (LEGACY_IDS,LIVE_IDS),"legacy_preview_cohort_changed")
            route="legacy"
        else:
            original,rows=load_expanded()
            route="charge_safe"
        full=capture(full_catalog=True,catalog=rows)
        full["catalog_route"]=route
        full["catalog_product_count"]=len(rows)
        report=pilot_report(full)
        CATALOG_OUT.parent.mkdir(parents=True,exist_ok=True)
        CATALOG_OUT.write_text(json.dumps(full,ensure_ascii=False,sort_keys=True,indent=2)+"\n",encoding="utf-8")
        print("SOLAR_CATALOG_FEED_EVIDENCE offers="+str(full["selected_sku_count"])+
              " verified="+str(full["verified"])+" changed="+str(full["changed"])+
              " unknown="+str(full["unknown"])+" writes=0")

    except (Blocked,KeyError,ValueError,TypeError):
        report={"schema_version":1,"status":"blocked_no_write",
            "wordpress_writes":0,"affiliate_clicks":0,
            "automatic_date_refresh":False}
    OUT.parent.mkdir(parents=True,exist_ok=True)
    OUT.write_text(json.dumps(report,ensure_ascii=False,sort_keys=True,
                              indent=2)+"\n",encoding="utf-8")
    print("SOLAR_AUTHORIZED_FEED_EVIDENCE status="+
      report.get("status","captured")+" verified="+str(report.get("verified",0))+
      "/4 changed="+str(report.get("changed",0))+
      " unknown="+str(report.get("unknown",4))+
      " writes=0 affiliate_clicks=0")
    for merchant,row in report.get("merchant_sources",{}).items():
        print("SOLAR_FEED merchant="+merchant+" status="+row.get("status","unknown")+
            " items="+str(row.get("items","unknown")))
    for row in report.get("rows",[]):
        print("SOLAR_FEED_SKU id="+row["id"]+" status="+row["status"]+
            " observed_price="+str(row.get("observed_price_czk","unknown"))+
            " matching="+json.dumps(row.get("matching",{}),sort_keys=True,separators=(",",":")))
    if report.get("status")=="blocked_no_write":sys.exit(2)
    if sys.argv[1:]==["--preview-renewal"]:
        # Import late: normal scheduled evidence remains independent of dated preview.
        from scripts import solar_verified_quote_renewal_preview as preview
        try:
            preview.write_preview(original,full)
        except (preview.Blocked,Blocked,ValueError,TypeError,KeyError,OSError) as exc:
            print("SOLAR_QUOTE_RENEWAL_PREVIEW status=blocked_no_write reason="+
                  (str(exc) if isinstance(exc,preview.Blocked) else type(exc).__name__))
            sys.exit(2)
    elif sys.argv[1:]:
        sys.exit(2)

if __name__=="__main__":main()
