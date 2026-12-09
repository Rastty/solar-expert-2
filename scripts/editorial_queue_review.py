#!/usr/bin/env python3
"""Read-only authenticated review of the three already-staged article intents.
Public titles/slugs only in report; private title/slug/body never emitted.
No automatic activation, no POST, no assertion of semantic uniqueness.
"""
from __future__ import annotations
from datetime import datetime, timezone, timedelta
from html import unescape
import json
from pathlib import Path
import re
import unicodedata
from scripts import editorial_release as e

MANIFESTS = (
    "solar-system-voltage-20261209-v1.json",
    "solar-balcony-800wp-20261209-v1.json",
    "solar-chemistry-retrofit-20261209-v1.json",
)

def normalize(value):
    return " ".join(re.sub(r"[^a-z0-9]+", " ", "".join(c for c in unicodedata.normalize("NFKD", unescape(value).lower()) if not unicodedata.combining(c))).split())

def intent_matches(text, index):
    text = normalize(text)
    if index == 0:
        return bool(re.search(r"\b(?:12|24|48)\s*v\b", text)) and bool(re.search(r"\b(?:napeti|ostrovni|system|sestav\w*)\b",text))
    if index == 1:
        return bool(re.search(r"\b(?:balkon\w*|lodz\w*)\b",text)) and bool(re.search(r"\b(?:fotovolta\w*|solar\w*|panel\w*|elektrarn\w*)\b",text))
    return bool(re.search(r"\b(?:lifepo4|lithi\w*)\b",text)) and bool(re.search(r"\b(?:agm|gel|olov\w*)\b",text))

def inventory(kind):
    rows = []
    ids = set()
    for page in range(1,21):
        chunk = e.wp("GET","/wp/v2/"+kind,query={
            "context":"edit","status":"publish","orderby":"id","order":"asc","page":page,
            "per_page":100,"_fields":"id,slug,status,link,title,date_gmt",
        })
        e.require(type(chunk) is list and len(chunk)<=100,"Invalid inventory page")
        for row in chunk:
            e.require(type(row) is dict and type(row.get("id")) is int and row["id"]>0 and row["id"] not in ids and (not rows or row["id"]>rows[-1]["id"]) and row.get("status")=="publish","Invalid or changing inventory identity")
            e.require(isinstance(row.get("slug"),str) and isinstance(row.get("title",{}).get("raw"),str),"Missing inventory title")
            ids.add(row["id"])
            rows.append(row)
        if len(chunk)<100:return rows
    raise e.Blocked("Inventory page bound reached")

def main():
    report={"status":"unavailable","wordpress_writes":0,"review_only":True}
    try:
        # Validate all immutable manifests and source hashes locally before the network.
        manifests=[]
        for name in MANIFESTS:
            m=json.loads((e.ROOT/"ops/editorial-manifests"/name).read_text())
            e.validate_manifest(m)
            e.require(m["kind"]=="post_create" and m["expect_absent"] is True,"Expected create manifest")
            source=(e.ROOT/m["source_file"]).read_text()
            e.require(e.sha(source)==m["source_sha256"],"Staged source drift")
            manifests.append(m)
        posts=inventory("posts")
        pages=inventory("pages")
        now=datetime.now(timezone.utc)
        newest=max((e.parse_wp_gmt_utc(row["date_gmt"]) for row in posts),default=None)
        report.update(status="reviewed",observed_at_utc=now.isoformat(),published_posts=len(posts),published_pages=len(pages),latest_post_utc=newest.isoformat() if newest else None,earliest_rolling_window_utc=(newest+timedelta(hours=24,seconds=1)).isoformat() if newest else None,rolling_window_open=newest is None or now-newest>timedelta(hours=24),candidates=[])
        for i,m in enumerate(manifests):
            slug=m["slug"]
            collision=e.slug_posts(slug)
            page_collision=e.wp("GET","/wp/v2/pages",query={"slug":slug,"context":"edit","status":"any","per_page":10,"_fields":"id,slug"})
            e.require(type(collision) is list and type(page_collision) is list,"Unverified slug check")
            related=[]
            for row in posts+pages:
                if intent_matches(row["title"]["raw"]+" "+row["slug"],i):
                    # Only emit exact public URL; never raw body or private draft details.
                    if re.fullmatch(re.escape(e.SITE)+r"/[a-z0-9-]+/",row.get("link","")):
                        related.append({"url":row["link"],"id":row["id"]})
            report["candidates"].append({"slug":slug,"exact_post_matches_any_status":len(collision),"exact_page_matches_any_status":len(page_collision),"related_public_title_count":len(related),"related_public_urls":related[:30],"related_truncated":len(related)>30})
        report["note"]="Related title matches are review candidates, not a proof of duplicate or absence. Fresh existing publisher rolling window and exact authenticated checks remain mandatory."
    except Exception as exc:
        report={"status":"unavailable","error_type":type(exc).__name__,"wordpress_writes":0,"review_only":True}
    path=Path("artifacts/editorial-queue-review.json")
    path.parent.mkdir(parents=True,exist_ok=True)
    path.write_text(json.dumps(report,indent=2)+"\n")
    print("SOLAR_QUEUE_REVIEW "+json.dumps(report,separators=(",",":")))
    if report["status"]!="reviewed":raise SystemExit(2)

if __name__=="__main__":
    main()
