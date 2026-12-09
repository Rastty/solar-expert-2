#!/usr/bin/env python3
"""Authenticated GET-only CAS fingerprints for existing commercial buyer posts.

No raw WordPress body, credentials, error messages, drafts or user information
ever enter logs or public GitHub artifacts. These point-in-time fingerprints do
not authorize a subsequent editorial write or a theme release.
"""
from __future__ import annotations

import json
import re
import sys
from html.parser import HTMLParser
from urllib.parse import urlsplit
from datetime import datetime, timezone

from scripts import editorial_release as publisher


TARGETS = (
    (341, "jak-zapojit-solarni-panely"),
    (1612, "jak-vybrat-mppt-regulator-pro-400w-panel"),
    (1613, "solarni-sestava-na-chatu-pro-lednici"),
    (1615, "jakou-baterii-k-solarnimu-panelu-400w"),
    (1618, "solarni-panel-na-karavan-200w"),
    (1626, "solarni-panel-pro-wifi-kameru-a-router-na-chate"),
    (1632, "jakou-baterii-a-mppt-k-solarnim-panelum-800w"),
    (1639, "solarni-panel-pro-zahradni-cerpadlo-a-jezirko"),
    (1641, "solarni-cerpadlo-do-studny-bez-elektriny"),
)
# GSC 2026-10-22..11-18: this legacy buyer-intent page had 125
# impressions and no clicks. Discover its exact WordPress post ID first;
# never guess an ID or write based on the public/cached page.
DISCOVERY_SLUGS = (
    "navratnost-fotovoltaicke-elektrarny-v-bytovem-dome",
    "jsou-vzduchova-tepelna-cerpadla-hlucna",
)
OUTPUT = publisher.ROOT / "artifacts/solar-editorial-target-fingerprints-readonly.json"

# Only canonical first-party routes, never raw hrefs or personally identifying URLs.
BUYER_ROUTES = {
    "complete_kit_builder": "/solarni-sestava-na-chatu/",
    "offgrid_quote_checker": "/quote-checker/",
}


class BuyerRouteCounter(HTMLParser):
    """Count only genuine first-party anchor destinations in raw WordPress HTML."""
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.counts = {key: 0 for key in BUYER_ROUTES}

    def handle_starttag(self, tag, attrs):
        if tag.lower() != "a":
            return
        href = next((v for k, v in attrs if k.lower() == "href"), None)
        if not isinstance(href, str):
            return
        uri = urlsplit(href)
        allowed = (href.startswith("/") and not href.startswith("//") and
                   not uri.netloc and not uri.scheme) or (
                   uri.scheme == "https" and uri.hostname == "solar-expert.cz" and
                   not uri.username and uri.port is None
                   )
        if not allowed:
            return
        for key, route in BUYER_ROUTES.items():
            if uri.path == route:
                self.counts[key] += 1


def buyer_route_counts(raw_html: str) -> dict:
    parser = BuyerRouteCounter()
    parser.feed(raw_html)
    return parser.counts


def inspect() -> dict:
    snapshot = {
        "schema_version": 1,
        "observed_at_utc": datetime.now(timezone.utc).isoformat(),
        "site": "solar-expert.cz",
        "purpose": "existing_buyer_post_and_gsc_selected_legacy_opportunity_cas_get_only",
        "publish_authorized": False,
        "theme_deploy_authorized": False,
        "writes": 0,
        "posts": [],
    }
    try:
        category = publisher.category_id()
    except (publisher.Blocked, OSError, ValueError, TypeError, KeyError):
        category = None

    # One known existing heat-pump article is NOT in 'solarni-panely'.
    # Discover its exact WordPress taxonomy by allowed slug; never weaken
    # identity/category checks of the nine solar buyer posts or the SVJ post.
    heat_pump_category = None
    try:
        categories = publisher.wp("GET", "/wp/v2/categories", query={
            "slug": "tepelna-cerpadla", "per_page": 10, "_fields": "id,slug",
        })
        if (isinstance(categories, list) and len(categories) == 1 and
                isinstance(categories[0], dict) and
                categories[0].get("slug") == "tepelna-cerpadla" and
                type(categories[0].get("id")) is int and categories[0]["id"] > 0):
            heat_pump_category = categories[0]["id"]
    except (publisher.Blocked, OSError, ValueError, TypeError, KeyError):
        pass

    targets = list(TARGETS)
    for slug in DISCOVERY_SLUGS:
        post_id = None
        if category is not None:
            try:
                rows = publisher.slug_posts(slug)
                publisher.require(isinstance(rows, list) and len(rows) == 1,
                                  "Ambiguous or missing GSC opportunity slug")
                discovered = rows[0]
                publisher.require(isinstance(discovered, dict) and
                                  type(discovered.get("id")) is int and discovered["id"] > 0 and
                                  discovered.get("slug") == slug,
                                  "Discovered WordPress identity is invalid")
                post_id = discovered["id"]
            except (publisher.Blocked, OSError, ValueError, TypeError, KeyError):
                pass
        targets.append((post_id, slug))

    for post_id, slug in targets:
        expected_category = (heat_pump_category if slug ==
                             "jsou-vzduchova-tepelna-cerpadla-hlucna" else category)
        row = {
            "post_id": post_id,
            "slug": slug,
            "status": "unknown_or_unavailable",
            "current_source_sha256": None,
            "modified_gmt": None,
            "buyer_route_counts": None,
        }
        if expected_category is None or type(post_id) is not int:
            snapshot["posts"].append(row)
            continue
        try:
            post = publisher.post(post_id)
            publisher.require(isinstance(post, dict), "Invalid post GET response")
            publisher.require(post.get("id") == post_id and post.get("slug") == slug,
                              "Post identity changed")
            publisher.require(post.get("status") == "publish", "Post not published")
            publisher.require(expected_category in post.get("categories", []),
                              "Category changed")
            publisher.require(post.get("link") == publisher.SITE + "/" + slug + "/",
                              "Canonical link changed")
            rows = publisher.slug_posts(slug)
            publisher.require(isinstance(rows, list) and len(rows) == 1
                              and rows[0].get("id") == post_id,
                              "Ambiguous post slug")
            modified = post.get("modified_gmt")
            publisher.require(isinstance(modified, str) and re.fullmatch(
                r"\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}", modified
            ) is not None, "Invalid modified time")
            publisher.parse_wp_gmt_utc(modified)
            raw_html = publisher.raw(post)
            publisher.require(bool(raw_html.strip()), "Empty WordPress body")
            row["current_source_sha256"] = publisher.sha(raw_html)
            row["modified_gmt"] = modified
            row["buyer_route_counts"] = buyer_route_counts(raw_html)
            row["status"] = "verified_current_published_post"
        except (publisher.Blocked, OSError, ValueError, TypeError, KeyError):
            # Public-safe status only. Fail closed and hide authenticated errors.
            pass
        snapshot["posts"].append(row)
    return snapshot


DENSITY_OUTPUT = publisher.ROOT / "artifacts/solar-density-existing-body-readonly.json"

def inspect_density() -> dict:
    """One exact legacy post, no raw content or outbound destination in output."""
    slug = "fotovoltaika-vykon-na-m2"
    result = {"schema_version": 1, "post_id": 702, "slug": slug,
              "observed_at_utc": datetime.now(timezone.utc).isoformat(),
              "status": "unknown_or_unavailable", "writes": 0,
              "publish_authorized": False, "theme_deploy_authorized": False}
    try:
        cat = publisher.category_id()
        current = publisher.post(702)
        publisher.canonical_post(current, {"kind": "post_update", "post_id": 702, "slug": slug}, cat)
        rows = publisher.slug_posts(slug)
        publisher.require(len(rows) == 1 and rows[0].get("id") == 702, "Ambiguous slug")
        modified = current.get("modified_gmt")
        publisher.parse_wp_gmt_utc(modified)
        body = publisher.raw(current)
        publisher.require(bool(body.strip()), "Empty current source")
        class RawLeadCounter(HTMLParser):
            def __init__(self):
                super().__init__(convert_charrefs=True)
                self.eon_solar = 0
                self.other_sponsored = 0
            def handle_starttag(self, tag, attrs):
                if tag != "a": return
                a = dict(attrs)
                if a.get("data-se-lead-id") == "eon-solar":
                    self.eon_solar += 1
                elif a.get("data-se-lead-id") or "sponsored" in (a.get("rel") or "").split():
                    self.other_sponsored += 1
        parser = RawLeadCounter()
        parser.feed(body)
        result.update(status="verified_current_published_post",
                      current_source_sha256=publisher.sha(body), modified_gmt=modified,
                      title=publisher.raw_title(current),
                      raw_eon_solar_links=parser.eon_solar,
                      raw_other_sponsored_links=parser.other_sponsored,
                      buyer_route_counts=buyer_route_counts(body))
    except (publisher.Blocked, OSError, ValueError, TypeError, KeyError):
        pass
    return result

def density_main() -> int:
    result = inspect_density()
    DENSITY_OUTPUT.parent.mkdir(parents=True, exist_ok=True)
    DENSITY_OUTPUT.write_text(json.dumps(result, ensure_ascii=False, sort_keys=True, indent=2)+"\n", encoding="utf-8")
    print("SOLAR_DENSITY_CAS "+json.dumps(result, ensure_ascii=False, sort_keys=True))
    return 0 if result["status"] == "verified_current_published_post" else 2

AIR_AIR_OUTPUT = publisher.ROOT / "artifacts/solar-air-air-existing-body-readonly.json"

def inspect_air_air() -> dict:
    """Discover one exact published heat-pump article, read body fingerprint only."""
    slug = "tepelne-cerpadlo-vzduch-vzduch"
    result = {"schema_version": 1, "slug": slug,
              "observed_at_utc": datetime.now(timezone.utc).isoformat(),
              "status": "unknown_or_unavailable", "writes": 0,
              "publish_authorized": False, "theme_deploy_authorized": False}
    try:
        cat = publisher.category_id("tepelna-cerpadla")
        rows = publisher.slug_posts(slug)
        publisher.require(len(rows) == 1 and rows[0].get("slug") == slug and
                          type(rows[0].get("id")) is int and rows[0]["id"] > 0,
                          "Ambiguous or missing air-air article")
        post_id = rows[0]["id"]
        current = publisher.post(post_id)
        publisher.canonical_post(current, {"kind": "post_update", "post_id": post_id, "slug": slug}, cat)
        modified = current.get("modified_gmt")
        publisher.parse_wp_gmt_utc(modified)
        body = publisher.raw(current)
        publisher.require(bool(body.strip()), "Empty current source")
        class AirLeadCounter(HTMLParser):
            def __init__(self):
                super().__init__(convert_charrefs=True)
                self.exact = 0
                self.other = 0
            def handle_starttag(self, tag, attrs):
                if tag != "a":
                    return
                a = dict(attrs)
                fallback = "https://www.eon.cz/domacnosti/usporne-technologie/tepelne-cerpadlo/"
                if (a.get("data-se-lead-id") == "eon-heat-pump" and
                        a.get("data-se-placement") == "air_air_to_air_water_decision" and
                        a.get("data-se-fallback") == fallback and a.get("href") == fallback):
                    self.exact += 1
                elif a.get("data-se-lead-id") or "sponsored" in (a.get("rel") or "").split():
                    self.other += 1
        parser = AirLeadCounter()
        parser.feed(body)
        result.update(status="verified_current_published_post", post_id=post_id,
                      current_source_sha256=publisher.sha(body), modified_gmt=modified,
                      title=publisher.raw_title(current),
                      raw_exact_conditional_heatpump_leads=parser.exact,
                      raw_other_sponsored_links=parser.other,
                      buyer_route_counts=buyer_route_counts(body))
    except (publisher.Blocked, OSError, ValueError, TypeError, KeyError, AttributeError):
        pass
    return result

def air_air_main() -> int:
    result = inspect_air_air()
    AIR_AIR_OUTPUT.parent.mkdir(parents=True, exist_ok=True)
    AIR_AIR_OUTPUT.write_text(json.dumps(result, ensure_ascii=False, sort_keys=True, indent=2)+"\n", encoding="utf-8")
    print("SOLAR_AIR_AIR_CAS "+json.dumps(result, ensure_ascii=False, sort_keys=True))
    return 0 if result["status"] == "verified_current_published_post" else 2


MONOBLOCK_OUTPUT = publisher.ROOT / "artifacts/solar-monoblock-existing-body-readonly.json"

def inspect_monoblock() -> dict:
    slug = "tepelne-cerpadlo-monoblok"
    post_id = 1593
    result = {"schema_version": 1, "slug": slug, "post_id": post_id,
              "observed_at_utc": datetime.now(timezone.utc).isoformat(),
              "status": "unknown_or_unavailable", "writes": 0,
              "publish_authorized": False, "theme_deploy_authorized": False}
    try:
        cat = publisher.category_id("tepelna-cerpadla")
        rows = publisher.slug_posts(slug)
        publisher.require(len(rows) == 1 and rows[0].get("id") == post_id, "Ambiguous post")
        p = publisher.post(post_id)
        publisher.canonical_post(p, {"kind":"post_update","post_id":post_id,"slug":slug},cat)
        publisher.require(cat == 4 and p.get("categories")==[4,1], "Original taxonomy drift")
        publisher.require(publisher.raw_title(p)=="Tepelné čerpadlo monoblok vs. split: co vybrat v roce 2026","Original title drift")
        publisher.parse_wp_gmt_utc(p.get("modified_gmt"))
        body=publisher.raw(p)
        media=publisher.wp("GET","/wp/v2/posts/"+str(post_id),query={"context":"edit","_fields":"id,featured_media,content"})
        publisher.require(media.get("id")==post_id and publisher.sha(publisher.raw(media))==publisher.sha(body),"Original media read drift")
        class Counts(HTMLParser):
            def __init__(self):
                super().__init__(convert_charrefs=True)
                self.exact=0;self.other=0;self.images=0;self.forms=0
            def handle_starttag(self,tag,attrs):
                a=dict(attrs)
                if tag=="img": self.images+=1
                if tag=="form": self.forms+=1
                if tag!="a":return
                fallback="https://www.eon.cz/domacnosti/usporne-technologie/tepelne-cerpadlo/"
                if a.get("data-se-lead-id")=="eon-heat-pump" and a.get("data-se-placement")=="monoblock_decision_guide" and a.get("data-se-fallback")==fallback and a.get("href")==fallback:
                    self.exact+=1
                elif a.get("data-se-lead-id") or "sponsored" in (a.get("rel") or "").split():
                    self.other+=1
        parser=Counts();parser.feed(body)
        result.update(status="verified_current_published_post",title=publisher.raw_title(p),
            modified_gmt=p["modified_gmt"],current_source_sha256=publisher.sha(body),
            categories=p["categories"],featured_media=media.get("featured_media"),
            raw_exact_lead=parser.exact,raw_other_sponsored=parser.other,
            raw_images=parser.images,raw_forms=parser.forms,
            raw_media_blocks=len(re.findall(r"<!--\s*wp:(?:image|gallery|cover|media-text)|\[(?:gallery|caption|embed)\b",body,re.I)),
            raw_word_count=len(publisher.normalized_visible_text(body).split()))
    except (publisher.Blocked,OSError,ValueError,TypeError,KeyError,AttributeError):
        pass
    return result

def monoblock_main() -> int:
    result=inspect_monoblock()
    MONOBLOCK_OUTPUT.parent.mkdir(parents=True,exist_ok=True)
    MONOBLOCK_OUTPUT.write_text(json.dumps(result,ensure_ascii=False,sort_keys=True,indent=2)+"\n")
    print("SOLAR_MONOBLOCK_CAS "+json.dumps(result,ensure_ascii=False,sort_keys=True))
    return 0 if result["status"]=="verified_current_published_post" else 2

def main() -> int:
    result = inspect()
    OUTPUT.parent.mkdir(parents=True, exist_ok=True)
    OUTPUT.write_text(json.dumps(result, ensure_ascii=False, sort_keys=True, indent=2)
                      + "\n", encoding="utf-8")
    for row in result["posts"]:
        print("SOLAR_BUYER_FINGERPRINT post_id=" + str(row["post_id"]) +
              " status=" + row["status"] +
              " sha256=" + (row["current_source_sha256"] or "unverified") +
              " modified_gmt=" + (row["modified_gmt"] or "unverified") +
              " buyer_routes=" + json.dumps(row["buyer_route_counts"], sort_keys=True, separators=(",", ":")) +
              " writes=0")
    return 0


if __name__ == "__main__":
    raise SystemExit(density_main() if sys.argv[1:] == ["--density-only"] else air_air_main() if sys.argv[1:] == ["--air-air-only"] else monoblock_main() if sys.argv[1:] == ["--monoblock-only"] else main() if not sys.argv[1:] else 2)
