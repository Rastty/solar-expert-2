#!/usr/bin/env python3
"""Read-only authenticated review of the four already-staged article intents.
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
    "solar-ctek-mxs5-winter-20261223-v1.json",
)

def normalize(value):
    return " ".join(re.sub(r"[^a-z0-9]+", " ", "".join(c for c in unicodedata.normalize("NFKD", unescape(value).lower()) if not unicodedata.combining(c))).split())

def intent_matches(text, index):
    text = normalize(text)
    if index == 0:
        return bool(re.search(r"\b(?:12|24|48)\s*v\b", text)) and bool(re.search(r"\b(?:napeti|ostrovni|system|sestav\w*)\b",text))
    if index == 1:
        return bool(re.search(r"\b(?:balkon\w*|lodz\w*)\b",text)) and bool(re.search(r"\b(?:fotovolta\w*|solar\w*|panel\w*|elektrarn\w*)\b",text))
    if index == 2:
        return bool(re.search(r"\b(?:lifepo4|lithi\w*)\b",text)) and bool(re.search(r"\b(?:agm|gel|olov\w*)\b",text))
    if index == 3:
        return bool(re.search(r"\bctek\b",text)) and (bool(re.search(r"\bmxs\s*5\b",text)) or bool(re.search(r"\bnabije\w*\b",text)))
    return False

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
            held=m.get("authorization")=="superseded_not_authorized" and m.get("review_status")=="superseded_do_not_publish"
            e.require(m.get("authorization")=="owner_standing_editorial" or (name==MANIFESTS[1] and held),"Unexpected manifest authorization")
            # This copy is used only for source/schema inspection. Never write it or pass to publisher.
            e.validate_manifest(dict(m,authorization="owner_standing_editorial") if held else m)
            e.require(m["kind"]=="post_create" and m["expect_absent"] is True,"Expected create manifest")
            source=(e.ROOT/m["source_file"]).read_text()
            e.require(e.sha(source)==m["source_sha256"],"Staged source drift")
            manifests.append(m)
        posts=inventory("posts")
        pages=inventory("pages")
        now=datetime.now(timezone.utc)
        stamps=sorted((e.parse_wp_gmt_utc(row["date_gmt"]) for row in posts), reverse=True)
        newest=stamps[0] if stamps else None
        rolling_count=sum(stamp>=now-timedelta(hours=24) for stamp in stamps)
        prague_today=now.astimezone(e.ZoneInfo("Europe/Prague")).date()
        day_count=sum(stamp.astimezone(e.ZoneInfo("Europe/Prague")).date()==prague_today for stamp in stamps)
        # Informational estimates only; the publisher gate below is authoritative.
        quota=e.NEW_POST_LIMIT
        earliest_rolling=(stamps[quota-1]+timedelta(hours=24,seconds=1)) if rolling_count>=quota else None
        report.update(status="reviewed",observed_at_utc=now.isoformat(),published_posts=len(posts),published_pages=len(pages),latest_post_utc=newest.isoformat() if newest else None,earliest_rolling_window_utc=earliest_rolling.isoformat() if earliest_rolling else None,rolling_window_open=rolling_count<quota,rolling_24h_published=rolling_count,prague_date=prague_today.isoformat(),prague_day_published=day_count,new_post_limit=quota,candidates=[])
        # Run the identical rolling / Prague-day quota check used by the guarded publisher.
        # The inventory date is informative; this explicit gate fails closed.
        report["publisher_rolling_gate"]="blocked"
        try:
            e.recent_posts_gate(now_utc=now)
            report["publisher_rolling_gate"]="clear"
        except e.Blocked:
            pass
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
            report["candidates"].append({"slug":slug,"authorization":m["authorization"],"exact_post_matches_any_status":len(collision),"exact_page_matches_any_status":len(page_collision),"related_public_title_count":len(related),"related_public_urls":related[:30],"related_truncated":len(related)>30,"candidate_clear_at_snapshot":m["authorization"]=="owner_standing_editorial" and report["publisher_rolling_gate"]=="clear" and len(collision)==0 and len(page_collision)==0 and not related})
        # Re-read two already-public balcony articles; raw bodies stay inside the runner.
        from scripts.editorial_discovery import get, Document
        report["existing_balcony"]=[]
        for post_id,slug in ((806,"instalace-malych-fotovoltaickych-systemu-na-balkony-je-popularni-v-nekolika-zemich"),(1213,"solarni-panely-na-balkone-je-to-mozne")):
            item=e.post(post_id)
            url=e.SITE+"/"+slug+"/"
            e.require(item.get("status")=="publish" and item.get("slug")==slug and item.get("link")==url,"Existing balcony identity drift")
            body=e.raw(item)
            media=e.wp("GET","/wp/v2/posts/"+str(post_id),query={"context":"edit","_fields":"id,featured_media,title,content"})
            e.require(media.get("id")==post_id and e.sha(e.raw(media))==e.sha(body),"Media baseline drift")
            rawdoc=Document()
            rawdoc.feed(body)
            row={"id":post_id,"url":url,"modified_gmt":item.get("modified_gmt"),"raw_sha256":e.sha(body),"raw_word_count":len(e.normalized_visible_text(body).split()),"raw_heading_count":len(re.findall(r"<h[23]\b",body,re.I)),"raw_link_count":len(rawdoc.links),"category_ids":item.get("categories"),"raw_inline_script":bool(re.search(r"<script\b",body,re.I))}
            row["featured_media"]=media.get("featured_media")
            row["raw_title"]=e.raw_title(media)
            row["raw_images"]=len(re.findall(r"<img\b",body,re.I))
            row["raw_media_blocks"]=len(re.findall(r"<!--\s*wp:(?:image|gallery|cover|media-text)|\[(?:gallery|caption|embed)\b",body,re.I))
            row["rendered_images"]=len(re.findall(r"<img\b",media.get("content",{}).get("rendered",""),re.I))
            row["raw_shortcodes"]=sorted(set(re.findall(r"\[([a-zA-Z][a-zA-Z0-9_-]{1,60})(?=\s|\])",body)))[:20]
            try:
                data,headers=get("/"+slug+"/")
                html=data.decode("utf-8","replace")
                doc=Document()
                doc.feed(html)
                row["canonical_exact"]=doc.canonicals==[url]
                row["noindex"]=any(re.search(r"\b(?:noindex|none)\b",v,re.I) for v in doc.robots+[headers.get("X-Robots-Tag","")])
                articles=re.findall(r'<article\b[^>]*>.*?</article\s*>',html,re.I|re.S)
                scoped=[a for a in articles if re.search(r'<article\b[^>]*\bclass=["\x27][^"\x27]*\bse-content\b',a,re.I)]
                if len(scoped)==1:
                    a=scoped[0]
                    row["public_article_words"]=len(e.normalized_visible_text(a).split())
                    # Only the already-public first-party article, never authenticated raw text.
                    # Full public text was inspected during the balcony reconciliation.
                    # Do not keep duplicating it in each queue artifact or log.
                    article_doc=Document()
                    article_doc.feed(a)
                    row["public_internal_links"]=sorted(u for u in article_doc.links if re.fullmatch(re.escape(e.SITE)+r"/[a-z0-9/-]+/?(?:#[a-zA-Z0-9_-]+)?",u))[:30]
                    row["public_image_count"]=len(re.findall(r"<img\b",a,re.I))
                    class PublicImages(e.HTMLParser):
                        def __init__(self):
                            super().__init__(convert_charrefs=True)
                            self.images=[]
                        def handle_starttag(self,tag,attrs):
                            if tag!="img":return
                            d=dict(attrs);src=d.get("src","")
                            if isinstance(src,str) and re.fullmatch(re.escape(e.SITE)+r"/wp-content/uploads/[a-zA-Z0-9%_./-]+",src):
                                self.images.append({"src":src,"class":d.get("class","")[:160]})
                    imgs=PublicImages();imgs.feed(a)
                    row["public_first_party_images"]=imgs.images[:10]
                    row["public_form_count"]=len(re.findall(r"<form\b",a,re.I))
                    row["public_lead_markers"]=len(re.findall(r'\bdata-se-lead-id=',a,re.I))
                    row["public_affiliate_markers"]=len(re.findall(r'\bdata-se-(?:affiliate|offer)[a-z-]*=',a,re.I))
                    row["runtime_markers"]=sorted(set(re.findall(r'\b(data-se-[a-z0-9-]+)="1"',a)))[:50]
                row["public_status"]="read"
            except Exception as exc:
                row["public_status"]="unavailable"
                row["public_error_type"]=type(exc).__name__
            report["existing_balcony"].append(row)
        report["note"]="Related title matches are review candidates, not a proof of duplicate or absence. Fresh existing publisher quota and exact authenticated checks remain mandatory."
    except Exception as exc:
        report={"status":"unavailable","error_type":type(exc).__name__,"wordpress_writes":0,"review_only":True}
    path=Path("artifacts/editorial-queue-review.json")
    path.parent.mkdir(parents=True,exist_ok=True)
    path.write_text(json.dumps(report,indent=2)+"\n")
    print("SOLAR_QUEUE_REVIEW "+json.dumps(report,separators=(",",":")))
    if report["status"]!="reviewed":raise SystemExit(2)

if __name__=="__main__":
    main()

