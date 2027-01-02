#!/usr/bin/env python3
"""GitHub Actions -> Solar Expert WordPress REST: ONE guarded editorial write.

Source is an immutable, SHA256-checked HTML file from an exact GitHub commit.
Reviewable operations live in the DEFAULT (main) branch, independent from the
WordPress theme's dev branch. No theme deploy, WPVibe, SQL, or bulk publishing.
One POST attempt; on uncertainty never retry the write automatically.
"""
from __future__ import annotations

import argparse
import base64
import hashlib
from html.parser import HTMLParser
import json
import os
from pathlib import Path
import re
import sys
import time
from datetime import datetime, timedelta, timezone
from urllib import error, parse, request
import contextvars
import ipaddress
import socket
import ssl
from zoneinfo import ZoneInfo

ROOT = Path(__file__).resolve().parents[1]
CONTROL = ROOT / "ops/editorial-release.json"
BACKUP = ROOT / "artifacts/editorial-prewrite-private.json"
RECEIPT = ROOT / "artifacts/editorial-release-receipt.json"
NETWORK_PRIVATE = ROOT / "artifacts/editorial-network-private.jsonl"
SITE = "https://solar-expert.cz"
REPO = "Rastty/solar-expert-2"
KINDS = {"post_create", "post_update", "post_append"}
MAX_BODY = 90000
# Reviewed editorial policy: per-site maximum, not a bulk-write authorization.
NEW_POST_LIMIT = 5
SVJ_EON_URL = "https://www.eon.cz/domacnosti/usporne-technologie/fotovoltaika-pro-svj/"
SVJ_POST_ID = 377
SVJ_SLUG = "navratnost-fotovoltaicke-elektrarny-v-bytovem-dome"
SVJ_LEAD_ATTRS = {
    "href": SVJ_EON_URL, "data-se-lead-id": "eon-svj",
    "data-se-fallback": SVJ_EON_URL,
    "data-se-placement": "svj_payback_body",
    "rel": "sponsored nofollow noopener",
}


class Blocked(RuntimeError):
    """Source, identity, safety or transport gate blocked execution."""


def sha(data: str) -> str:
    return hashlib.sha256(data.encode("utf-8")).hexdigest()


def canonical(data: object) -> str:
    return json.dumps(data, ensure_ascii=False, sort_keys=True, separators=(",", ":"))


def receipt(state: str, **fields: object) -> None:
    RECEIPT.parent.mkdir(parents=True, exist_ok=True)
    safe = {"status": state, "at_utc": datetime.now(timezone.utc).isoformat(), **fields}
    RECEIPT.write_text(json.dumps(safe, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    if os.getenv("GITHUB_OUTPUT"):
        with open(os.environ["GITHUB_OUTPUT"], "a", encoding="utf-8") as out:
            out.write("status=" + state + "\n")
    print("SOLAR_EDITORIAL status=" + state + " operation=" + str(fields.get("operation_id", "none")))


def require(value: bool, problem: str) -> None:
    if not value:
        raise Blocked(problem)


def load_operation() -> tuple[dict, str] | None:
    control = json.loads(CONTROL.read_text(encoding="utf-8"))
    require(type(control) is dict and control.get("schema_version") == 1, "Invalid release control")
    if control.get("enabled") is False:
        return None
    require(control.get("enabled") is True and control.get("mode") == "one_editorial_post",
            "Release disabled or unsupported")
    rel = control.get("manifest")
    require(isinstance(rel, str) and
            re.fullmatch(r"ops/editorial-manifests/[a-z0-9-]{12,110}\.json", rel) is not None,
            "Manifest must be explicitly selected under ops/editorial-manifests")
    manifest = json.loads((ROOT / rel).read_text(encoding="utf-8"))
    validate_manifest(manifest)
    return manifest, sha(canonical(manifest))


HEATPUMP_NOISE_ID = 1011
HEATPUMP_NOISE_SLUG = "jsou-vzduchova-tepelna-cerpadla-hlucna"
HEATPUMP_NOISE_OLD_TITLE = "Jsou vzduchová tepelná čerpadla hlučná? (Skutečný příklad)"
HEATPUMP_NOISE_NEW_TITLE = "Jsou vzduchová tepelná čerpadla hlučná? Limity a výběr 2026"
HEATPUMP_NOISE_LEGAL_URL = "https://e-sbirka.gov.cz/sb/2011/272"


def heatpump_noise_scope(m: dict) -> bool:
    return (m.get("kind") == "post_update" and m.get("post_id") == HEATPUMP_NOISE_ID
            and m.get("slug") == HEATPUMP_NOISE_SLUG
            and m.get("category_slug") == "tepelna-cerpadla")


# Yearly price guide: one exact revision may also move the year in its title.
FVE_PRICE_ID = 1592
FVE_PRICE_SLUG = "kolik-stoji-fotovoltaika"
FVE_PRICE_OLD_TITLE = "Kolik stojí fotovoltaika v roce 2026: cena, baterie a NZÚ"
FVE_PRICE_NEW_TITLE = "Kolik stojí fotovoltaika v roce 2027: cena, baterie a NZÚ"
FVE_PRICE_OPERATION = "solar-fve-price-wp1592-20261231-v1"


def fve_price_scope(m: dict) -> bool:
    return (m.get("kind") == "post_update" and m.get("post_id") == FVE_PRICE_ID
            and m.get("slug") == FVE_PRICE_SLUG
            and m.get("category_slug") == "solarni-panely")


def title_scope(m: dict) -> bool:
    """Only these two exact existing posts may change their title."""
    return heatpump_noise_scope(m) or fve_price_scope(m)


AIR_AIR_ID = 1591
AIR_AIR_SLUG = "tepelne-cerpadlo-vzduch-vzduch"
AIR_AIR_TITLE = "Nejlepší tepelné čerpadlo vzduch–vzduch: jak vybrat v roce 2026"
AIR_AIR_FALLBACK = "https://www.eon.cz/domacnosti/usporne-technologie/tepelne-cerpadlo/"

def air_air_scope(m: dict) -> bool:
    return (m.get("kind") == "post_update" and m.get("post_id") == AIR_AIR_ID
            and m.get("slug") == AIR_AIR_SLUG
            and m.get("category_slug") == "tepelna-cerpadla")


def air_air_lead_counts(body: str) -> tuple[int, int]:
    class LeadCounter(HTMLParser):
        def __init__(self):
            super().__init__(convert_charrefs=True)
            self.exact = 0
            self.other = 0
        def handle_starttag(self, tag, attrs):
            if tag != "a":
                return
            a = dict(attrs)
            if (a.get("data-se-lead-id") == "eon-heat-pump" and
                    a.get("data-se-placement") == "air_air_to_air_water_decision" and
                    a.get("data-se-fallback") == AIR_AIR_FALLBACK and
                    a.get("href") == AIR_AIR_FALLBACK):
                self.exact += 1
            elif a.get("data-se-lead-id") or "sponsored" in (a.get("rel") or "").split():
                self.other += 1
    parser = LeadCounter()
    parser.feed(body)
    return parser.exact, parser.other


BALCONY_ID = 1213
BALCONY_SLUG = "solarni-panely-na-balkone-je-to-mozne"
BALCONY_TITLE = "Solární panely na balkóně: je to možné?"
BALCONY_IMAGE = SITE + "/wp-content/uploads/2023/07/solar-system-2939560_640.jpg"
BALCONY_MEDIA = 1150

def balcony_scope(m: dict) -> bool:
    return (m.get("kind") == "post_update" and m.get("post_id") == BALCONY_ID
            and m.get("slug") == BALCONY_SLUG and m.get("category_slug") == "solarni-panely")

def balcony_images(body: str) -> list:
    class Images(HTMLParser):
        def __init__(self):
            super().__init__(convert_charrefs=True)
            self.urls = []
        def handle_starttag(self, tag, attrs):
            if tag == "img":
                self.urls.append(dict(attrs).get("src"))
    parser = Images()
    parser.feed(body)
    return parser.urls

MONOBLOCK_ID=1593
MONOBLOCK_SLUG="tepelne-cerpadlo-monoblok"
MONOBLOCK_TITLE="Tepelné čerpadlo monoblok vs. split: co vybrat v roce 2026"
MONOBLOCK_SOURCE="9913125c32a3c53cd7ed60aa0e143a8a3bd734bfdded28926bbc4eaed620dca3"
MONOBLOCK_ORIGINAL="f6d18c0fbe010eb3852a4c532c6912846d0b3a93d01e473b06eeb2fc9f985ff3"

def monoblock_scope(m: dict) -> bool:
    return (m.get("kind")=="post_update" and m.get("post_id")==MONOBLOCK_ID and
            m.get("slug")==MONOBLOCK_SLUG and m.get("category_slug")=="tepelna-cerpadla")

def monoblock_leads(body: str) -> tuple[int,int]:
    class LeadCounter(HTMLParser):
        def __init__(self):
            super().__init__(convert_charrefs=True)
            self.exact=0;self.other=0
        def handle_starttag(self,tag,attrs):
            if tag!="a":return
            a=dict(attrs)
            if (a.get("data-se-lead-id")=="eon-heat-pump" and
                a.get("data-se-placement")=="monoblock_decision_guide" and
                a.get("data-se-fallback")==AIR_AIR_FALLBACK and a.get("href")==AIR_AIR_FALLBACK):
                self.exact+=1
            elif a.get("data-se-lead-id") or "sponsored" in (a.get("rel") or "").split():
                self.other+=1
    parser=LeadCounter();parser.feed(body)
    return parser.exact,parser.other

def validate_manifest(m: dict) -> None:
    require(type(m) is dict and m.get("schema_version") == 1, "Invalid manifest schema")
    require(m.get("authorization") == "owner_standing_editorial", "Not authorized for routine editorial")
    require(m.get("kind") in KINDS, "Only one post create/update/append is allowed")
    require(re.fullmatch(r"solar-[a-z0-9-]{12,110}", str(m.get("operation_id", ""))) is not None,
            "Operation identity must be unique and immutable")
    slug = m.get("slug")
    require(isinstance(slug, str) and re.fullmatch(r"[a-z0-9-]{10,150}", slug) is not None,
            "Invalid canonical post slug")
    require(m.get("expected_status") == "publish", "Only published editorial posts")
    # No general permission to publish heat-pump posts: only this reviewed
    # existing article can use the separate category and title/body update.
    if slug == MONOBLOCK_SLUG or m.get("post_id") == MONOBLOCK_ID:
        require(monoblock_scope(m),"Monoblock outside exact existing identity")
        require(m.get("title")==MONOBLOCK_TITLE and "expected_current_title" not in m
                and m.get("operation_id")=="solar-monoblock-existing-20261209-v1",
                "Only exact reviewed body-only monoblock revision authorized")
        require(m.get("expected_current_sha256")==MONOBLOCK_ORIGINAL and
                m.get("expected_modified_gmt")=="2026-10-07T12:05:46" and
                m.get("source_sha256")==MONOBLOCK_SOURCE,
                "Monoblock source or authenticated baseline drift")
    elif slug == BALCONY_SLUG or m.get("post_id") == BALCONY_ID:
        require(balcony_scope(m), "Balcony update outside exact existing identity")
        require(m.get("title") == BALCONY_TITLE and "expected_current_title" not in m
                and m.get("operation_id") == "solar-balcony-existing-20261209-v1",
                "Only reviewed body-only balcony update is authorized")
        require(m.get("expected_current_sha256") == "03ec42973e2df36d1e0e94b7c52059a163aaf94ea2168f3290c5ea96d740397f"
                and m.get("expected_modified_gmt") == "2024-12-23T05:52:10",
                "Balcony original baseline drift")
    elif slug == AIR_AIR_SLUG or m.get("post_id") == AIR_AIR_ID:
        require(air_air_scope(m), "Air-air update outside reviewed exact identity")
        require(m.get("title") == AIR_AIR_TITLE and "expected_current_title" not in m,
                "Air-air title must remain unchanged")
        require(m.get("operation_id") == "solar-air-air-existing-buyer-20261208-v1",
                "Only the reviewed air-air revision is authorized")
        require(m.get("expected_current_sha256") == "5500a320d0acf316f62c2f7937aff12be75f315b4dd70f6658635da87cbab048"
                and m.get("expected_modified_gmt") == "2026-10-07T11:20:08",
                "Air-air revision requires exact authenticated baseline")
    elif slug == HEATPUMP_NOISE_SLUG or m.get("post_id") == HEATPUMP_NOISE_ID or m.get("category_slug") == "tepelna-cerpadla":
        require(heatpump_noise_scope(m), "Heat-pump update outside reviewed exact identity")
        require(m.get("expected_current_title") == HEATPUMP_NOISE_OLD_TITLE
                and m.get("title") == HEATPUMP_NOISE_NEW_TITLE,
                "Heat-pump title outside reviewed scope")
    elif slug == FVE_PRICE_SLUG or m.get("post_id") == FVE_PRICE_ID:
        require(fve_price_scope(m), "FVE price guide outside reviewed exact identity")
        require(m.get("operation_id") == FVE_PRICE_OPERATION
                and m.get("expected_current_title") == FVE_PRICE_OLD_TITLE
                and m.get("title") == FVE_PRICE_NEW_TITLE,
                "FVE price title or revision outside reviewed scope")
    else:
        require(m.get("category_slug") == "solarni-panely", "Explicit existing site taxonomy required")
        require("expected_current_title" not in m, "Title rewrite not authorized for other updates")
    require(isinstance(m.get("title"), str) and 28 <= len(m["title"]) <= 150, "Invalid post title")
    require(isinstance(m.get("excerpt"), str) and 60 <= len(m["excerpt"]) <= 440, "Invalid excerpt")
    require(re.fullmatch(r"[0-9a-f]{40}", str(m.get("source_commit", ""))) is not None,
            "Source must refer to an immutable Git commit, not branch HEAD")
    folder = "content/editorial-append/" if m["kind"] == "post_append" else "content/rewrites/"
    require(m.get("source_file") == folder + slug + ".html",
            "Only a slug-matching Git managed editorial source is permitted")
    require(re.fullmatch(r"[0-9a-f]{64}", str(m.get("source_sha256", ""))) is not None,
            "Pinned source SHA256 required")
    require("posts" not in m and "batch" not in m and "queries" not in m,
            "No batch, SQL, raw WordPress data or destructive edits")
    if m["kind"] == "post_create":
        require(m.get("expect_absent") is True and not m.get("post_id"),
                "New post must be explicitly absent; never overwrite a collision")
    else:
        require(type(m.get("post_id")) is int and m["post_id"] > 1, "Exact existing post id required")
        require(re.fullmatch(r"[0-9a-f]{64}", str(m.get("expected_current_sha256", ""))) is not None,
                "Current raw WordPress body digest required")
        require(re.fullmatch(r"\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d",
                             str(m.get("expected_modified_gmt", ""))) is not None,
                "Current post modification time is mandatory")
    if m["kind"] == "post_append":
        target = m.get("link_target")
        if target == SVJ_EON_URL:
            # Narrow, reversible, sponsored business-lead exception. Existing
            # general-purpose append continues to require FIRST-PARTY links.
            require(m.get("post_id") == SVJ_POST_ID and m.get("slug") == SVJ_SLUG and
                    m.get("lead_id") == "eon-svj", "E.ON SVJ append identity mismatch")
        else:
            require(isinstance(target, str) and
                    re.fullmatch(r"/[a-z0-9-]{10,150}/", target) is not None and
                    "lead_id" not in m,
                    "Append target must be a single canonical on-site article")


class HtmlGuard(HTMLParser):
    DENY = {"script", "iframe", "form", "object", "embed", "video", "audio",
            "svg", "math", "input", "button", "style", "link", "meta"}
    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)
        self.h2 = 0
        self.internal = 0
        self.external = 0
        self.bad: list[str] = []
    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        if tag in self.DENY:
            self.bad.append("disallowed HTML element")
        if tag == "h2":
            self.h2 += 1
        for key, val in attrs:
            if key.startswith("on") or key in {"srcdoc", "formaction"}:
                self.bad.append("event handler or form attribute")
            if key == "style":
                self.bad.append("inline CSS can hide or manipulate content")
            if key not in {"href", "src"}:
                continue
            href = val or ""
            parsed = parse.urlsplit(href)
            # The single editorially reviewed 400Wp selector preset is safe.
            # Keep all other query-bearing URLs blocked, including tracking.
            reviewed_example = (tag == "a" and key == "href" and
                                href == "/vyber-baterii/?scenario=panel400")
            if href.startswith("/") and not href.startswith("//") and (not parsed.query or reviewed_example):
                self.internal += 1 if key == "href" else 0
            elif parsed.scheme == "https" and parsed.netloc and not parsed.username:
                if parsed.hostname == "solar-expert.cz":
                    self.internal += 1 if key == "href" else 0
                else:
                    self.external += 1 if key == "href" else 0
                if key == "src" and parsed.hostname != "solar-expert.cz":
                    self.bad.append("third-party embedded media not approved")
            else:
                self.bad.append("unsafe URL, non-HTTPS reference or tracking query")
            if "a_aid=" in href or "desturl=" in href or "/system/scripts/click.php" in href:
                self.bad.append("hardcoded merchant tracking/affiliate redirect")


def validate_html(body: str, slug: str) -> None:
    require(isinstance(body, str) and 3500 <= len(body) <= MAX_BODY,
            "Article must be editorially substantial and bounded")
    html = HtmlGuard()
    html.feed(body)
    require(not html.bad, "Article source contains disallowed embedded content or unsafe URLs")
    require(html.h2 >= 3 and html.internal >= 3 and html.external >= 1,
            "Require multiple useful sections, real internal buyer paths and source citation")
    if slug == HEATPUMP_NOISE_SLUG:
        # Topic-specific evidence, not a bypass of the shared HTML safety gate.
        require(all(term in body for term in (
            "LwA", "LpA", "chráněné venkovní", "50 dB(A)", "40 dB(A)",
            "Neexistuje univerzální pravidlo", "42 dB", "tepelnou ztrátu",
            "Odkaz je partnerský", HEATPUMP_NOISE_LEGAL_URL,
        )), "Heat-pump acoustic, legal or lead disclosure context missing")
        allowed = {HEATPUMP_NOISE_LEGAL_URL,
                   "/umisteni-tepelneho-cerpadla-od-hranice-pozemku-souseda/",
                   "/tepelna-cerpadla/", "/kolik-stoji-fotovoltaika-s-tepelnym-cerpadlem/",
                   "/cerpadla/"}
        class ScopedLinks(HTMLParser):
            def __init__(self):
                super().__init__(convert_charrefs=True)
                self.links = []
            def handle_starttag(self, tag, attrs):
                if tag == "a":
                    self.links.append(dict(attrs).get("href"))
        links = ScopedLinks()
        links.feed(body)
        require(len(links.links) == len(allowed) and set(links.links) == allowed,
                "Unreviewed or missing heat-pump link")
    elif slug == MONOBLOCK_SLUG:
        require(sha(body)==MONOBLOCK_SOURCE and monoblock_leads(body)==(1,0)
                and not balcony_images(body) and "proviz" in body.lower()
                and all(term in body for term in ("výpadku elektřiny","1. ledna 2027","SPF","8,5 roku","kvalifikovaném technikovi")),
                "Exact reviewed monoblock evidence or original lead changed")
    else:
        require("Voc" in body and "Isc" in body,
                "Electrical buyer claim requires actual voltage and current caveats")
    if slug == BALCONY_SLUG:
        require(balcony_images(body) == [BALCONY_IMAGE], "Preserve exact original inline balcony photo")
        require("/balkonova-fotovoltaika-800w-s-baterii/" not in body, "Revoked new balcony URL in body")
    if slug == AIR_AIR_SLUG:
        require(air_air_lead_counts(body) == (1, 0) and "proviz" in body.lower(),
                "Original conditional E.ON lead and disclosure must remain unique")
    require("<script" not in body.lower() and "<?php" not in body.lower(),
            "Executable code is forbidden in editorial WordPress content")


def validate_append_snippet(snippet: str, m: dict) -> None:
    """Only one short, immutable first-party contextual link, no existing body rewrite."""
    require(isinstance(snippet, str) and 110 <= len(snippet) <= 700,
            "Append is not a bounded contextual paragraph")
    trimmed = snippet.strip()
    require(trimmed.startswith('<p class="se-note">') and trimmed.endswith('</p>')
            and '<!' not in trimmed and '<?' not in trimmed,
            "Append must be a simple highlighted paragraph")
    require(set(re.findall(r"</?([a-z][a-z0-9-]*)(?:\s|>)", trimmed)) <= {"p", "strong", "a", "em"},
            "Only p/strong/a/em elements allowed")
    require(len(re.findall(r"<a\s+href=", trimmed)) == 1 and
            trimmed.count('href="' + m["link_target"] + '"') == 1,
            "Exactly one approved canonical destination required")
    guard = HtmlGuard()
    guard.feed(trimmed)
    if m.get("link_target") == SVJ_EON_URL:
        class ExactTagAttrs(HTMLParser):
            def __init__(self) -> None:
                super().__init__(convert_charrefs=True)
                self.tags: list[tuple[str, list[tuple[str, str | None]]]] = []
            def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
                self.tags.append((tag, attrs))
        tags = ExactTagAttrs()
        tags.feed(trimmed)
        require(len(tags.tags) >= 2 and
                tags.tags[0] == ("p", [("class", "se-note")]) and
                len([item for item in tags.tags if item[0] == "a"]) == 1 and
                all(
                    (tag == "p" and attrs == [("class", "se-note")]) or
                    (tag == "a" and len(attrs) == len(SVJ_LEAD_ATTRS) and
                     dict(attrs) == SVJ_LEAD_ATTRS) or
                    (tag in {"strong", "em"} and not attrs)
                    for tag, attrs in tags.tags
                ), "Unreviewed E.ON SVJ tag or affiliate placement")
        require(not guard.bad and guard.internal == 0 and guard.external == 1,
                "Only one verified external E.ON SVJ lead destination is allowed")
    else:
        require(not guard.bad and guard.internal == 1 and guard.external == 0,
                "Unsafe append link or embedded content")
        require(not re.search(r"\s(?:class|id|style|on[a-z]+|target|src|data-[a-z-]+)=", trimmed.replace('<p class="se-note">', ''), re.I),
                "Unreviewed append attributes")
    require("<script" not in trimmed.lower() and "<?php" not in trimmed.lower(),
            "Executable append is forbidden")


def append_candidate(original: str, snippet: str, m: dict) -> str:
    require(isinstance(original, str) and 300 <= len(original) <= MAX_BODY - len(snippet) - 3,
            "Existing post body outside safe append bounds")
    if snippet.strip() in original:
        return original
    require(m["link_target"] not in original,
            "Destination already present with different markup; do not duplicate")
    return original + ("\n" if original.endswith("\n") else "\n\n") + snippet.strip() + "\n"


class NoRedirects(request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        raise Blocked("Redirect not accepted from authenticated endpoint")


OPENER = request.build_opener(NoRedirects())


# Diagnostic context only, not a transport replacement. Never emits request
# URLs, headers, raw exception messages, response bodies, or credential data.
_WP_DIAG = contextvars.ContextVar("solar_wp_diagnostic", default=None)


def _numeric_ip(value):
    if not isinstance(value, str) or len(value) > 64:
        return None
    try:
        # Keep plain IP only, never hostnames or UNIX socket paths.
        return str(ipaddress.ip_address(value))
    except ValueError:
        return None


def _capture_connected_socket(trace, sock):
    # Only numeric remote IP and port plus the runner-local source port.
    # A configured proxy may be the peer; NAT may change the public source port.
    try:
        peer = sock.getpeername()
        local = sock.getsockname()
        ip = _numeric_ip(peer[0])
        peer_port = peer[1]
        local_port = local[1]
        if (ip is not None and type(peer_port) is int and 0 < peer_port <= 65535
                and type(local_port) is int and 0 < local_port <= 65535):
            trace["connected_peer_ip"] = ip
            trace["connected_peer_port"] = peer_port
            trace["local_port"] = local_port
    except Exception:
        # Keep any earlier observation when socket is closed or unavailable.
        pass


def _wp_audit(event, args):
    # CPython audit events observe transport, not proof of body delivery.
    # This hook is inert outside one exact wp() request attempt.
    if event not in {"socket.connect", "http.client.send"}:
        return
    trace = _WP_DIAG.get()
    if trace is None:
        return
    try:
        if event == "http.client.send":
            # Event also carries raw request data. NEVER read args[1] here.
            # At this point http.client has an actual socket (may be proxy),
            # even if sending subsequently fails. No content or headers logged.
            trace["send_attempt_observed"] = True
            _capture_connected_socket(trace, args[0].sock)
            return
        address = args[1]
        if not isinstance(address, tuple) or len(address) < 2:
            return
        ip = _numeric_ip(address[0])
        if ip and ip not in trace["attempted_peer_ips"] and len(trace["attempted_peer_ips"]) < 8:
            trace["attempted_peer_ips"].append(ip)
    except Exception:
        # Observability must not change socket behavior.
        pass


try:
    sys.addaudithook(_wp_audit)
except Exception:
    # On a runtime that disallows audit-hook registration, peer IP stays unknown.
    pass


def _capture_response_socket(trace, response):
    # Fallback observation after response; never override earlier valid values
    # with unknowns when CPython releases the underlying socket.
    try:
        _capture_connected_socket(trace, response.fp.raw._sock)
    except Exception:
        pass


def _network_reason(exc):
    reason = exc.reason if isinstance(exc, error.URLError) and not isinstance(exc, error.HTTPError) else exc
    # Allowlisted classification only: never call str(exc) / repr(reason),
    # which may contain URLs or request data.
    for cls, label in ((error.HTTPError, "http_error"),
                       (ssl.SSLCertVerificationError, "tls_certificate"),
                       (ssl.SSLError, "tls"),
                       (socket.gaierror, "dns"),
                       (TimeoutError, "timeout"),
                       (ConnectionRefusedError, "connection_refused"),
                       (ConnectionResetError, "connection_reset"),
                       (BrokenPipeError, "broken_pipe"),
                       (ConnectionAbortedError, "connection_aborted"),
                       (OSError, "os_error")):
        if isinstance(reason, cls):
            break
    else:
        label = "unknown"
    errno_value = getattr(reason, "errno", None)
    if type(errno_value) is not int or not -4096 <= errno_value <= 4096:
        errno_value = None
    return label, errno_value


def _wp_diag_emit(trace, method, family, attempt, outcome, exc=None):
    try:
        label, errno_value = (None, None) if exc is None else _network_reason(exc)
        safe = {
            "method": method, "family": family, "attempt": attempt + 1,
            "started_utc": trace["started_utc"],
            "finished_utc": datetime.now(timezone.utc).isoformat(),
            "elapsed_ms": max(0, round((time.monotonic() - trace["started_monotonic"]) * 1000)),
            "stage": trace["stage"], "outcome": outcome,
            "reason": label, "errno": errno_value,
            "attempted_peer_ips": trace["attempted_peer_ips"],
            "connected_peer_ip": trace["connected_peer_ip"],
            "connected_peer_port": trace["connected_peer_port"],
            "local_port": trace["local_port"],
            "send_attempt_observed": trace["send_attempt_observed"],
        }
        # This repository is public; do not expose observed IPs or ports in logs.
        # The existing protected publisher workflow encrypts the scoped trace
        # before uploading it. No plaintext paths are uploaded.
        if os.getenv("SOLAR_EDITORIAL_PRIVATE_TRACE") == "YES":
            try:
                NETWORK_PRIVATE.parent.mkdir(parents=True, exist_ok=True)
                if not NETWORK_PRIVATE.exists() or NETWORK_PRIVATE.stat().st_size < 32768:
                    fd = os.open(NETWORK_PRIVATE, os.O_APPEND | os.O_CREAT | os.O_WRONLY, 0o600)
                    with os.fdopen(fd, "a", encoding="utf-8") as out:
                        out.write(canonical(safe) + "\n")
            except Exception:
                pass
        for key in ("attempted_peer_ips", "connected_peer_ip", "connected_peer_port", "local_port"):
            safe.pop(key, None)
        print("SOLAR_EDITORIAL_NETWORK_DIAG " + canonical(safe))
    except Exception:
        # Diagnostic failure cannot prevent a legitimate result or induce retry.
        pass


def wp(method: str, route: str, *, query: dict | None = None,
       body: dict | None = None) -> object:
    username = os.getenv("SOLAR_WP_USER", "")
    password = os.getenv("SOLAR_WP_APP_PASSWORD", "")
    require(bool(username and password), "WordPress application credentials are not configured")
    require(method in {"GET", "POST"} and route.startswith("/wp/v2/"),
            "Only WordPress Core post/category REST methods are permitted")
    url = SITE + "/wp-json" + route
    if query:
        url += "?" + parse.urlencode(query)
    token = base64.b64encode((username + ":" + password).encode()).decode()
    headers = {"Accept": "application/json", "Authorization": "Basic " + token,
               "User-Agent": "SolarExpert-GitHub-EditorialPublisher/1"}
    payload = None
    if body is not None:
        require(method == "POST", "Body allowed only for exactly one WordPress mutation")
        payload = json.dumps(body, ensure_ascii=False).encode("utf-8")
        headers["Content-Type"] = "application/json; charset=utf-8"
    req = request.Request(url, data=payload, method=method, headers=headers)
    # A transient READ may be retried once, with the same scope and checks.
    # POST remains exactly one attempt, even on timeout or a gateway error.
    # Never log URLs, raw response/error bodies, credentials, or post bodies.
    family = route.split("/")[3] if len(route.split("/")) > 3 else "other"
    if family not in {"posts", "pages", "categories", "users"}:
        family = "other"
    for attempt in range(2 if method == "GET" else 1):
        trace = {"started_utc": datetime.now(timezone.utc).isoformat(),
                 "started_monotonic": time.monotonic(), "stage": "open",
                 "attempted_peer_ips": [], "connected_peer_ip": None,
                 "connected_peer_port": None, "local_port": None,
                 "send_attempt_observed": False}
        scope = _WP_DIAG.set(trace)
        try:
            with OPENER.open(req, timeout=20) as response:
                _capture_response_socket(trace, response)
                trace["stage"] = "read_response"
                require(response.status in (200, 201), "Unexpected WordPress HTTP response")
                result = json.loads(response.read(500_000).decode("utf-8"))
                _wp_diag_emit(trace, method, family, attempt, "response_received")
                return result
        except (error.HTTPError, error.URLError, TimeoutError) as exc:
            _wp_diag_emit(trace, method, family, attempt, "transport_blocked", exc)
            code = getattr(exc, "code", None)
            status = str(code) if isinstance(code, int) else "network"
            transient = status == "network" or code in {502, 503, 504}
            if method == "GET" and attempt == 0 and transient:
                print("SOLAR_EDITORIAL_GET_RETRY family=" + family + " status=" + status)
                time.sleep(1)
                continue
            print("SOLAR_EDITORIAL_TRANSPORT_BLOCKED method=" + method +
                  " family=" + family + " status=" + status)
            raise Blocked("WordPress REST " + method + " outcome/status " + status) from None
        finally:
            _WP_DIAG.reset(scope)


def github_source(m: dict) -> str:
    token = os.getenv("GITHUB_TOKEN", "")
    require(bool(token), "GitHub source-read token not configured")
    url = ("https://api.github.com/repos/" + REPO + "/contents/" +
           parse.quote(m["source_file"], safe="/") + "?ref=" + m["source_commit"])
    req = request.Request(url, headers={
        "Accept": "application/vnd.github+json",
        "Authorization": "Bearer " + token,
        "User-Agent": "SolarExpert-EditorialSource/1",
    })
    try:
        with OPENER.open(req, timeout=20) as response:
            require(response.status == 200, "GitHub source read failed")
            doc = json.loads(response.read(300_000).decode("utf-8"))
    except (error.HTTPError, error.URLError, TimeoutError) as exc:
        raise Blocked("Immutable GitHub source unavailable") from None
    require(doc.get("type") == "file" and doc.get("path") == m["source_file"] and
            doc.get("encoding") == "base64", "Untrusted GitHub source response")
    try:
        source = base64.b64decode(doc["content"], validate=False).decode("utf-8")
    except (ValueError, UnicodeDecodeError, KeyError):
        raise Blocked("Invalid GitHub source body") from None
    require(sha(source) == m["source_sha256"], "Source SHA256 changed; no WordPress write")
    if m["kind"] == "post_append":
        validate_append_snippet(source, m)
    else:
        validate_html(source, m["slug"])
    return source


def slug_posts(slug: str) -> list:
    rows = wp("GET", "/wp/v2/posts", query={
        "slug": slug, "context": "edit", "status": "any", "per_page": 100,
        "_fields": "id,slug,status,modified_gmt,link,content,categories",
    })
    require(type(rows) is list, "Cannot establish slug uniqueness")
    return rows


def post(post_id: int) -> dict:
    out = wp("GET", "/wp/v2/posts/" + str(post_id), query={
        "context": "edit",
        "_fields": "id,slug,status,modified_gmt,link,content,categories,title" + (",featured_media" if post_id in (BALCONY_ID,MONOBLOCK_ID) else ""),
    })
    require(type(out) is dict and out.get("id") == post_id,
            "WordPress post identity mismatch")
    return out


def raw(p: dict) -> str:
    content = p.get("content")
    require(type(content) is dict and isinstance(content.get("raw"), str),
            "WordPress authenticated raw post_content is not available")
    return content["raw"]


def raw_title(p: dict) -> str:
    title = p.get("title")
    require(type(title) is dict and isinstance(title.get("raw"), str),
            "WordPress authenticated raw title unavailable")
    return title["raw"]


def canonical_post(p: dict, m: dict, category_id: int) -> None:
    if m["kind"] != "post_create":
        require(p.get("id") == m["post_id"], "Existing post ID changed")
    require(p.get("slug") == m["slug"] and p.get("status") == "publish",
            "Unexpected published identity or status drift")
    parsed = parse.urlsplit(p.get("link", ""))
    require(parsed.scheme == "https" and parsed.netloc == "solar-expert.cz"
            and parsed.path.rstrip("/") == "/" + m["slug"] and
            not parsed.query and not parsed.fragment, "Post permalink is not exact canonical URL")
    require(category_id in (p.get("categories") or []), "Expected category is absent")
    if monoblock_scope(m):
        require(raw_title(p)==MONOBLOCK_TITLE and p.get("categories")==[4,1] and
                p.get("featured_media")==0 and monoblock_leads(raw(p))==(1,0)
                and not balcony_images(raw(p)), "Monoblock original identity or lead drift")
    if balcony_scope(m):
        require(raw_title(p) == BALCONY_TITLE and p.get("featured_media") == BALCONY_MEDIA
                and p.get("categories") == [2] and balcony_images(raw(p)) == [BALCONY_IMAGE],
                "Balcony original title, category or image identity changed")


def category_id(slug: str = "solarni-panely") -> int:
    require(slug in {"solarni-panely", "tepelna-cerpadla"}, "Unreviewed taxonomy")
    rows = wp("GET", "/wp/v2/categories", query={
        "slug": slug, "per_page": 10, "_fields": "id,slug",
    })
    require(type(rows) is list and len(rows) == 1 and rows[0].get("slug") == slug,
            "Site taxonomy not uniquely verified")
    result = rows[0]["id"]
    require(type(result) is int and result > 0, "Invalid WordPress category ID")
    return result


def parse_wp_gmt_utc(value: object) -> datetime:
    """WordPress's date_gmt is UTC even though its ISO field often omits Z.

    Never interpret date_gmt through the local machine timezone. Reject any
    malformed/null/offset-ambiguous evidence instead of opening a publish gate.
    """
    require(isinstance(value, str) and re.fullmatch(
        r"\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|\+00:00)?", value
    ) is not None, "WordPress date_gmt is missing or not an explicit UTC field")
    try:
        parsed = datetime.fromisoformat(value.replace("Z", "+00:00"))
    except ValueError:
        raise Blocked("WordPress date_gmt is not a real UTC date") from None
    return parsed.replace(tzinfo=timezone.utc) if parsed.tzinfo is None else parsed.astimezone(timezone.utc)


def parse_wp_local_date(value: object) -> datetime:
    """Read the date field ONLY to validate WordPress's local-date sorting.

    No local date is ever compared with UTC publication cutoff.
    """
    require(isinstance(value, str) and re.fullmatch(
        r"\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}", value
    ) is not None, "Missing or malformed WordPress local sort date")
    try:
        return datetime.fromisoformat(value)
    except ValueError:
        raise Blocked("WordPress local sort date is impossible") from None


def recent_posts_gate(*, now_utc: datetime | None = None) -> None:
    """Fail closed when either new-post quota is exhausted (rolling UTC 24h / Prague day).

    Do NOT use WP REST 'after': some WP versions interpret its timezone-less
    filter against post.date in the *site-local* timezone. Instead page the
    canonical published-post date sort and compare actual post.date_gmt in UTC.
    The 14h conservative local-date margin handles all normal UTC offsets,
    DST and backtracking near the boundary without trusting client clocks for
    WordPress local-date -> UTC conversion.
    """
    now = now_utc if now_utc is not None else datetime.now(timezone.utc)
    require(isinstance(now, datetime) and now.tzinfo is not None,
            "Publishing clock must be UTC-offset aware")
    now = now.astimezone(timezone.utc)
    cutoff = now - timedelta(hours=24)
    prague_midnight = now.astimezone(ZoneInfo("Europe/Prague")).replace(
        hour=0, minute=0, second=0, microsecond=0).astimezone(timezone.utc)
    # On a 25-hour Prague day the local-day bound can be earlier than 24h.
    earliest_cutoff = min(cutoff, prague_midnight)
    rolling_count = day_count = 0
    # WordPress sorts by local 'date', not by date_gmt. A local timestamp older
    # than UTC cutoff MINUS 14h cannot represent a newer UTC post for any
    # ordinary timezone (even with a DST shift); only then may paging stop.
    conservative_local_stop = earliest_cutoff.replace(tzinfo=None) - timedelta(hours=14)
    prev_local: datetime | None = None
    pages = 0
    for page in range(1, 31):
        pages += 1
        rows = wp("GET", "/wp/v2/posts", query={
            "context": "edit", "status": "publish",
            "orderby": "date", "order": "desc", "page": page,
            "per_page": 100, "_fields": "id,slug,status,date,date_gmt",
        })
        require(type(rows) is list and len(rows) <= 100,
                "Cannot prove last-24h post window: invalid or truncated REST page")
        for item in rows:
            require(type(item) is dict and type(item.get("id")) is int
                    and item["id"] > 0 and item.get("status") == "publish",
                    "Published WordPress post evidence is incomplete")
            local = parse_wp_local_date(item.get("date"))
            stamp = parse_wp_gmt_utc(item.get("date_gmt"))
            require(prev_local is None or local <= prev_local,
                    "WordPress published date sorting drifted across pages")
            prev_local = local
            require(stamp <= now, "Published WordPress post has a future UTC date; stop")
            if stamp >= cutoff:
                rolling_count += 1
            if stamp >= prague_midnight:
                day_count += 1
            require(rolling_count < NEW_POST_LIMIT,
                    "Rolling 24h UTC new-post quota exhausted; stop")
            require(day_count < NEW_POST_LIMIT,
                    "Europe/Prague calendar-day new-post quota exhausted; stop")
        if len(rows) < 100:
            return  # reached final complete page, including an empty site
        if prev_local is not None and prev_local < conservative_local_stop:
            return  # source-backed proof all subsequent local dates are older
    raise Blocked("Too many recent posts to safely prove the 24h publication window: stop")



def check_existing(m: dict, source: str, cat: int, *, for_update: bool) -> tuple[str, dict | None]:
    rows = slug_posts(m["slug"])
    require(len(rows) <= 1, "Duplicate post slug found; blocked")
    if for_update:
        require(len(rows) == 1 and rows[0].get("id") == m["post_id"],
                "Existing post ID/slug mismatch; blocked")
        current = post(m["post_id"])
        canonical_post(current, m, cat)
        current_body = raw(current)
        if air_air_scope(m):
            require(raw_title(current) == AIR_AIR_TITLE, "Air-air original title drift")
            require(air_air_lead_counts(current_body) == (1, 0), "Air-air original lead drift")
        if current_body == source:
            if title_scope(m):
                require(raw_title(current) == m["title"], "Existing new body but wrong title; no replay")
            return "already_live_verified", current
        if title_scope(m):
            require(raw_title(current) == m["expected_current_title"], "Original title drift")
        require(sha(current_body) == m["expected_current_sha256"] and
                current.get("modified_gmt") == m["expected_modified_gmt"],
                "Existing post changed since exact source evidence")
        return "needs_update", current
    # New post: if any slug collision has identical body and status, no POST.
    if rows:
        current = post(rows[0]["id"])
        canonical_post(current, m, cat)
        require(raw(current) == source,
                "Slug occupied by another body; do not edit or duplicate it")
        return "already_live_verified", current
    pages = wp("GET", "/wp/v2/pages", query={
        "slug": m["slug"], "context": "edit", "status": "any",
        "per_page": 10, "_fields": "id,slug",
    })
    require(type(pages) is list and len(pages) == 0,
            "WordPress page already uses requested canonical slug")
    recent_posts_gate()
    return "needs_create", None


def prepare(m: dict, manifest_sha: str) -> None:
    immutable_source = github_source(m)
    cat = category_id(m["category_slug"])
    if m["kind"] == "post_append":
        observed = post(m["post_id"])
        canonical_post(observed, m, cat)
        source = append_candidate(raw(observed), immutable_source, m)
    else:
        source = immutable_source
    state, current = check_existing(m, source, cat, for_update=(m["kind"] != "post_create"))
    if state == "already_live_verified":
        receipt(state, operation_id=m["operation_id"], post_id=current["id"],
                canonical_url=current["link"], authenticated_readback=True,
                writes=0, source_sha256=sha(source))
        return
    backup = {
        "schema_version": 1, "operation_id": m["operation_id"],
        "manifest_sha256": manifest_sha, "kind": m["kind"],
        "slug": m["slug"], "category_id": cat, "source_sha256": sha(source),
        "append_snippet": immutable_source if m["kind"] == "post_append" else None,
        "source_body": source, "prestate": state,
        "post_id": current["id"] if current else None,
        "original_modified_gmt": current.get("modified_gmt") if current else None,
        "original_sha256": sha(raw(current)) if current else None,
        "original_content": raw(current) if current else None,
        "original_title": raw_title(current) if current and title_scope(m) else None,
    }
    BACKUP.parent.mkdir(parents=True, exist_ok=True)
    BACKUP.write_text(json.dumps(backup, ensure_ascii=False) + "\n", encoding="utf-8")
    receipt("prepared", operation_id=m["operation_id"], writes=0,
            source_sha256=sha(source), prestate=state)


def verify_after(m: dict, expected_sha: str, cat: int, post_id: int) -> tuple[bool, dict]:
    last = {}
    for attempt in range(3):
        last = post(post_id)
        canonical_post(last, m, cat)
        if sha(raw(last)) == expected_sha and (not (title_scope(m) or air_air_scope(m)) or raw_title(last) == m["title"]):
            rows = slug_posts(m["slug"])
            require(len(rows) == 1 and rows[0].get("id") == post_id,
                    "Postwrite slug uniqueness not established")
            return True, last
        if attempt < 2:
            time.sleep(2)  # GET ONLY; never another POST
    return False, last


class VisibleText(HTMLParser):
    """Extract visible text, ignoring metadata/script/style used by the theme."""
    IGNORE = {"script", "style", "noscript", "svg", "template"}

    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)
        self.parts: list[str] = []
        self.ignored_depth = 0

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        if tag in self.IGNORE:
            self.ignored_depth += 1

    def handle_endtag(self, tag: str) -> None:
        if tag in self.IGNORE and self.ignored_depth:
            self.ignored_depth -= 1

    def handle_data(self, data: str) -> None:
        if not self.ignored_depth:
            self.parts.append(data)


def normalized_visible_text(fragment: str) -> str:
    parser = VisibleText()
    parser.feed(fragment)
    # WordPress/theming may add tags and whitespace without changing content.
    return " ".join(" ".join(parser.parts).split())


def revision_public_samples(source: str) -> tuple[str, ...]:
    """Ordered section fingerprints: an unchanged introduction cannot prove a revision."""
    sections = re.split(r"(?=<h2\b)", source, flags=re.I)
    samples = []
    for section in sections:
        visible = normalized_visible_text(section)
        words = visible.split()
        if len(visible) < 45:
            continue
        # Complete words, including each section heading and its first substantive text.
        sample = " ".join(words[:22])
        if len(sample) >= 45:
            samples.append(sample)
    last_words = normalized_visible_text(sections[-1]).split()
    tail = " ".join(last_words[-22:])
    if samples and len(last_words) >= 44 and len(tail) >= 45 and tail != samples[-1]:
        samples.append(tail)
    return tuple(samples)


def public_probe(url: str, sample: str | tuple[str, ...]) -> str:
    # Read-only, best-effort. Cache propagation may lag; do not reissue POST.
    try:
        revision = isinstance(sample, tuple)
        expected = tuple(" ".join(s.split()) for s in sample) if revision else (" ".join(sample.split()),)
        if not expected or any(len(s) < 45 for s in expected) or (revision and len(expected) < 3):
            return "public_pending"
        req = request.Request(url, headers={"User-Agent": "SolarExpert-PostReadback/1", "Cache-Control": "no-cache"})
        with OPENER.open(req, timeout=12) as response:
            page = response.read(1500001).decode("utf-8", errors="replace")
            if response.status != 200 or len(page.encode("utf-8")) > 1500000:
                return "public_pending"
        if revision:
            # Only the actual article, never menus, excerpts, JSON-LD or other page cards.
            articles = re.findall(r"<article\b[^>]*>.*?</article\s*>", page, flags=re.I | re.S)
            scoped = [a for a in articles if re.search(r'<article\b[^>]*\bclass=["\x27][^"\x27]*\bse-content\b', a, re.I)]
            if len(scoped) != 1:
                return "public_pending"
            page = scoped[0]
        visible = normalized_visible_text(page)
        cursor = 0
        for fragment in expected:
            found = visible.find(fragment, cursor)
            if found < 0:
                return "public_pending"
            cursor = found + len(fragment)
        return "public_content_seen"
    except Exception:
        return "public_unavailable"


def apply(m: dict, manifest_sha: str) -> None:
    require(os.getenv("SOLAR_EDITORIAL_LIVE") == "YES",
            "Only approved main-branch workflow may attempt live WordPress writes")
    require(BACKUP.is_file(), "No successfully uploaded private prewrite snapshot")
    b = json.loads(BACKUP.read_text(encoding="utf-8"))
    require(b.get("operation_id") == m["operation_id"] and
            b.get("manifest_sha256") == manifest_sha and
            b.get("kind") == m["kind"] and b.get("slug") == m["slug"],
            "Snapshot operation or manifest drift")
    source = b.get("source_body")
    require(isinstance(source, str) and sha(source) == b.get("source_sha256"),
            "Source body differs from archived snapshot")
    if m["kind"] == "post_append":
        snippet = b.get("append_snippet")
        require(isinstance(snippet, str) and sha(snippet) == m["source_sha256"],
                "Immutable append snippet differs from archived snapshot")
        validate_append_snippet(snippet, m)
        require(source == append_candidate(b.get("original_content"), snippet, m),
                "Append body is not the exact preserved original plus snippet")
    else:
        require(sha(source) == m["source_sha256"], "Immutable article source drift")
        validate_html(source, m["slug"])
    cat = category_id(m["category_slug"])
    require(cat == b.get("category_id"), "WordPress taxonomy ID changed between phases")
    state, current = check_existing(m, source, cat, for_update=(m["kind"] != "post_create"))
    if state == "already_live_verified":
        receipt(state, operation_id=m["operation_id"], writes=0,
                post_id=current["id"], canonical_url=current["link"],
                authenticated_readback=True)
        return
    require(state == b.get("prestate"),
            "Prewrite state drift since private snapshot")
    if m["kind"] != "post_create":
        require(current["id"] == b.get("post_id") and
                current.get("modified_gmt") == b.get("original_modified_gmt") and
                sha(raw(current)) == b.get("original_sha256"),
                "Content drift: do not overwrite concurrent editor")
        endpoint = "/wp/v2/posts/" + str(m["post_id"])
        post_body = {"content": source}
        if title_scope(m):
            require(raw_title(current) == b.get("original_title") == m["expected_current_title"],
                    "Title drift since snapshot")
            post_body["title"] = m["title"]
    else:
        require(current is None and b.get("post_id") is None,
                "New post appeared after preflight; no duplicate")
        endpoint = "/wp/v2/posts"
        post_body = {"title": m["title"], "slug": m["slug"], "status": "publish",
                     "content": source, "excerpt": m["excerpt"], "categories": [cat],
                     "comment_status": "closed", "ping_status": "closed"}
    # No atomic WP Core compare-and-swap. ONE POST per main run after fresh GET,
    # persistent artifact AND SHA guard. An ambiguous response is NEVER retried.
    try:
        result = wp("POST", endpoint, body=post_body)
    except Exception:
        receipt("outcome_unknown_do_not_retry", operation_id=m["operation_id"],
                writes_attempted=1, canonical_url=SITE + "/" + m["slug"] + "/")
        raise
    result_id = result.get("id") if type(result) is dict else None
    if type(result_id) is not int or result_id < 1:
        # The request may have mutated WordPress despite returning an incomplete
        # response; never claim zero writes or silently re-submit that POST.
        receipt("outcome_unknown_do_not_retry", operation_id=m["operation_id"],
                writes_attempted=1, canonical_url=SITE + "/" + m["slug"] + "/",
                reason="missing_post_id")
        raise Blocked("WordPress POST response lacked post ID; inspect the live slug before any action")
    try:
        ok, after = verify_after(m, sha(source), cat, result_id)
        if not ok:
            receipt("postwrite_mismatch_do_not_retry", operation_id=m["operation_id"],
                    post_id=result_id, writes_attempted=1)
            raise Blocked("Authenticated content differs after one WordPress POST")
        # Use unique sample of actual source text, not a fabricated browser check.
        if m["kind"] == "post_append":
            sample = normalized_visible_text(b["append_snippet"])[-90:]
        else:
            sample = revision_public_samples(source)
        public = public_probe(after["link"], sample) if sample else "public_unavailable"
        receipt("wp_verified", operation_id=m["operation_id"], post_id=result_id,
                canonical_url=after["link"], authenticated_readback=True,
                source_sha256=sha(source), writes=1, public_readback=public)
    except Exception as exc:
        if not RECEIPT.is_file() or json.loads(RECEIPT.read_text(encoding="utf-8")).get("status") != "postwrite_mismatch_do_not_retry":
            receipt("readback_inconclusive_do_not_retry", operation_id=m["operation_id"],
                    writes_attempted=1, post_id=result_id)
        raise Blocked("Postwrite verification failed: do not replay") from exc


def main() -> None:
    parser = argparse.ArgumentParser()
    group = parser.add_mutually_exclusive_group(required=True)
    group.add_argument("--prepare", action="store_true")
    group.add_argument("--apply", action="store_true")
    args = parser.parse_args()
    loaded = load_operation()
    if loaded is None:
        receipt("idle_disabled", writes=0)
        return
    m, digest = loaded
    if not os.getenv("SOLAR_WP_USER") or not os.getenv("SOLAR_WP_APP_PASSWORD"):
        receipt("configuration_missing", operation_id=m["operation_id"], writes=0)
        return
    if args.prepare:
        prepare(m, digest)
    else:
        apply(m, digest)


if __name__ == "__main__":
    try:
        main()
    except Exception as exc:
        try:
            current = json.loads(RECEIPT.read_text(encoding="utf-8")) if RECEIPT.exists() else {}
            if current.get("status") not in {
                "outcome_unknown_do_not_retry", "postwrite_mismatch_do_not_retry",
                "readback_inconclusive_do_not_retry"
            }:
                receipt("blocked_no_write", error_code=type(exc).__name__, writes=0)
        except Exception:
            pass
        print("SOLAR_EDITORIAL_BLOCKED " + type(exc).__name__, file=sys.stderr)
        sys.exit(2)
