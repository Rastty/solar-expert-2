#!/usr/bin/env python3
"""Read-only public discovery proof, separate from the irreversible WP receipt.
No IndexNow submission, GSC mutation, merchant requests, or credential use.
"""
from __future__ import annotations
import json
import re
import sys
from pathlib import Path
from urllib import request, parse
from xml.etree import ElementTree as ET
from html.parser import HTMLParser
from datetime import datetime, timezone

SITE = "https://solar-expert.cz"
RECENT = (
    "zalozni-zdroj-elektriny-pro-domacnost",
    "lifepo4-baterie-12v-100ah-srovnani",
    "ecoflow-delta-3-plus-vs-anker-solix-c1000-gen-2",
    "solarni-panel-pro-wifi-kameru-a-router-na-chate",
)
MAX_BYTES = 2_500_000
NS = "{http://www.sitemaps.org/schemas/sitemap/0.9}"

class NoRedirect(request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None

OPENER = request.build_opener(NoRedirect())

def get(path):
    if not isinstance(path, str) or not path.startswith("/") or path.startswith("//") or "?" in path or "#" in path:
        raise ValueError("invalid first-party path")
    url = SITE + path
    req = request.Request(url, method="GET", headers={"User-Agent":"SolarExpert-DiscoveryReadback/1.0", "Cache-Control":"no-cache"})
    with OPENER.open(req, timeout=15) as res:
        data = res.read(MAX_BYTES + 1)
        if res.status != 200 or res.url != url or len(data) > MAX_BYTES:
            raise ValueError("public response identity or size invalid")
        return data, res.headers

def sitemap(data, tag):
    if b"<!DOCTYPE" in data.upper() or b"<!ENTITY" in data.upper():
        raise ValueError("untrusted XML declaration")
    root = ET.fromstring(data)
    expected = NS + ("sitemapindex" if tag == "sitemap" else "urlset")
    if root.tag != expected:
        raise ValueError("unexpected sitemap root")
    return [x.findtext(NS + "loc") for x in root.findall(NS + tag)]

class Document(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.links = set()
        self.canonicals = []
        self.robots = []
    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "a" and a.get("href"):
            self.links.add(parse.urljoin(SITE + "/", a["href"]))
        if tag == "link" and "canonical" in (a.get("rel") or "").lower().split():
            self.canonicals.append(a.get("href"))
        if tag == "meta" and (a.get("name") or "").lower() in ("robots", "googlebot", "bingbot", "seznambot"):
            self.robots.append(a.get("content") or "")

def document(path):
    data, headers = get(path)
    doc = Document()
    doc.feed(data.decode("utf-8", "replace"))
    doc.robots.append(headers.get("X-Robots-Tag", ""))
    return doc

def run(slugs):
    if not 1 <= len(slugs) <= 5 or len(set(slugs)) != len(slugs) or not all(re.fullmatch(r"[a-z0-9-]{8,100}", s) for s in slugs):
        raise ValueError("invalid target scope")
    result = {"observed_at_utc":datetime.now(timezone.utc).isoformat(),"status":"checked","urls":[],"indexnow":{},"wordpress_writes":0,"indexnow_submissions":0}
    try:
        index = sitemap(get("/sitemap_index.xml")[0], "sitemap")
        post_maps = [u for u in index if isinstance(u,str) and re.fullmatch(re.escape(SITE)+r"/post-sitemap(?:[2-9]|[1-9][0-9])?\.xml",u)]
        if not 1 <= len(post_maps) <= 12 or len(set(post_maps)) != len(post_maps):
            raise ValueError("unexpected post sitemap scope")
        counts = {}
        for u in post_maps:
            for loc in sitemap(get(u[len(SITE):])[0], "url"):
                counts[loc] = counts.get(loc,0)+1
        result["post_sitemap_count"] = len(post_maps)
        result["sitemap_status"] = "read"
    except Exception as e:
        counts = None
        result["sitemap_status"] = "unavailable"
        result["sitemap_error_type"] = type(e).__name__
    for path, key in [("/", "home"),("/category/solarni-panely/","category")]:
        try:
            d = document(path)
            result[key+"_status"] = "read"
            result[key+"_links"] = [s for s in slugs if SITE+"/"+s+"/" in d.links]
        except Exception as e:
            result[key+"_status"] = "unavailable"
            result[key+"_links"] = None
    for slug in slugs:
        url = SITE + "/" + slug + "/"
        row = {"slug":slug,"sitemap_count":counts.get(url,0) if counts is not None else None}
        try:
            d = document("/"+slug+"/")
            row.update(http=200,canonical_exact=d.canonicals==[url],noindex=any(re.search(r"\b(?:noindex|none)\b", v, re.I) for v in d.robots))
        except Exception as e:
            row.update(http=None,canonical_exact=None,noindex=None,error_type=type(e).__name__)
        row["home_link"] = slug in result["home_links"] if result["home_links"] is not None else None
        row["category_link"] = slug in result["category_links"] if result["category_links"] is not None else None
        result["urls"].append(row)
    try:
        health = json.loads(get("/wp-json/solar-expert/v1/health")[0])
        idx = health.get("indexnow")
        if not isinstance(idx,dict):
            raise ValueError("missing IndexNow status")
        # Never output the key, key location, credentials or arbitrary error text.
        for key in ("effective_provider","pending_count","last_success_utc","last_http_code","last_submitted_count","bootstrap_done"):
            value = idx.get(key)
            if key == "effective_provider":
                value = value if value in ("yoast_premium","solar_expert_fallback") else None
            elif key == "last_success_utc":
                value = value if isinstance(value,str) and re.fullmatch(r"[0-9T:+.Z-]{10,40}",value) else None
            elif key == "bootstrap_done":
                value = value if type(value) is bool else None
            else:
                value = value if type(value) is int else None
            result["indexnow"][key] = value
        result["indexnow"]["state"] = "read"
    except Exception as e:
        result["indexnow"] = {"state":"unavailable","error_type":type(e).__name__}
    result["status"] = "discovery_verified" if all(r["http"]==200 and r["canonical_exact"] is True and r["noindex"] is False and r["sitemap_count"]==1 for r in result["urls"]) else "discovery_attention"
    result["note"] = "Sitemap and public eligibility are not proof of search indexing. IndexNow status is site-wide, not per-URL delivery."
    return result

def main():
    if sys.argv[1:] == ["--recent"]:
        slugs = list(RECENT)
    elif sys.argv[1:] == ["--receipt"]:
        receipt = json.loads(Path("artifacts/editorial-release-receipt.json").read_text())
        if receipt.get("status") != "wp_verified" or receipt.get("writes") != 1:
            print("SOLAR_DISCOVERY skipped_no_verified_new_write")
            return
        url = receipt.get("canonical_url","")
        m = re.fullmatch(re.escape(SITE)+r"/([a-z0-9-]{8,100})/", url)
        if not m:
            raise ValueError("receipt canonical outside allowed scope")
        slugs = [m.group(1)]
    else:
        raise ValueError("use --recent or --receipt")
    report = run(slugs)
    path = Path("artifacts/editorial-discovery.json")
    path.parent.mkdir(parents=True,exist_ok=True)
    path.write_text(json.dumps(report,indent=2)+"\n")
    print("SOLAR_DISCOVERY "+json.dumps(report,separators=(",",":")))

if __name__ == "__main__":
    main()
