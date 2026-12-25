#!/usr/bin/env python3
"""Read-only authenticated WordPress snapshot for exact reviewed editorial CREATE scopes.

This is evidence for a human/guarded publisher, NEVER release authorization.
All remote requests are WordPress GET calls via editorial_release.wp. Do not
log user capabilities, auth values, post bodies, raw error messages or drafts.
"""
from __future__ import annotations

import json
import os
import sys
from datetime import datetime, timezone
from pathlib import Path

from scripts import editorial_release as e

SOURCE = e.ROOT / "ops/editorial-manifests/solar-starlink-mini-offgrid-20261109-v1.json"
OUTPUT = e.ROOT / "artifacts/solar-editorial-readiness-readonly.json"
TARGET = "starlink-mini-na-chate-solarni-panel-baterie-mppt"
CTEK_SOURCE = e.ROOT / "ops/editorial-manifests/solar-ctek-mxs5-winter-20261223-v1.json"
CTEK_TARGET = "ctek-mxs-5-0-recenze"
CTEK_OUTPUT = e.ROOT / "artifacts/solar-editorial-ctek-readonly.json"
CTEK_SHA = "c80e08db9af419d251fec2c63ca04137a0f295790b13cbbfa59f879a50562c9c"
CTEK_COMMIT = "4b87943978b6513d3541d8c385b6cfb848aba578"


def snapshot(*, ctek: bool = False) -> dict:
    source_path = CTEK_SOURCE if ctek else SOURCE
    target = CTEK_TARGET if ctek else TARGET
    result = {
        "schema_version": 1,
        "checked_at_utc": datetime.now(timezone.utc).isoformat(),
        "site": "solar-expert.cz",
        "purpose": ("ctek_mxs5_read_only_post_create_preflight" if ctek else "starlink_mini_read_only_post_create_preflight"),
        "status": "unknown_or_transport",
        "rolling_24h_posts_clear_at_snapshot": False,  # legacy key: combined quota gate
        "new_post_quota_clear_at_snapshot": False,
        "target_slug_absent_at_snapshot": False,
        "editor_capabilities_verified": False,
        "same_github_writer_concurrency": "solar-editorial-wp-single-writer",
        "other_wordpress_writers_absence_proven": False,
        "publish_authorized": False,
        "writes": 0,
    }
    if ctek:
        result.update(candidate_clear_at_snapshot=False, exact_post_matches_any_status=None,
                      exact_page_matches_any_status=None, related_ctek_posts_any_status=None,
                      related_ctek_pages_any_status=None, source_sha256_verified=False, safe_phase="source_validation")
    try:
        m = json.loads(source_path.read_text(encoding="utf-8"))
        e.validate_manifest(m)
        if m.get("slug") != target or m.get("kind") != "post_create":
            result["status"] = "blocked_manifest"
            return result
        if ctek:
            if m.get("source_commit") != CTEK_COMMIT or m.get("source_sha256") != CTEK_SHA:
                result["status"] = "blocked_manifest"
                return result
            body = (e.ROOT / m["source_file"]).read_text(encoding="utf-8")
            if e.sha(body) != CTEK_SHA:
                result["status"] = "blocked_manifest"
                return result
            e.validate_html(body, target)
            result["source_sha256_verified"] = True
    except (OSError, ValueError, TypeError, e.Blocked):
        result["status"] = "blocked_manifest"
        return result

    # Do not treat a public GET or a GitHub green CI run as proof of an
    # authenticated WP editor. Verify the actual limited publisher account.
    try:
        if ctek:
            result["safe_phase"] = "editor_identity"
        me = e.wp("GET", "/wp/v2/users/me",
                  query={"context": "edit", "_fields": "capabilities"})
        caps = me.get("capabilities", {}) if isinstance(me, dict) else {}
        if not isinstance(caps, dict) or not all(caps.get(key) is True for key in (
                "edit_posts", "edit_others_posts", "publish_posts")):
            result["status"] = "blocked_editor_capability"
            return result
        result["editor_capabilities_verified"] = True

        if ctek:
            result["safe_phase"] = "category"
        e.category_id()  # exact existing solarni-panely category; no write
        if ctek:
            result["safe_phase"] = "slug_posts"
        existing = e.slug_posts(target)
        if ctek:
            result["exact_post_matches_any_status"] = len(existing)
        if existing:
            result["status"] = "blocked_post_slug_occupied"
            return result
        result["target_slug_absent_at_snapshot"] = True

        if ctek:
            result["safe_phase"] = "slug_pages"
        pages = e.wp("GET", "/wp/v2/pages", query={
            "slug": target, "context": "edit", "status": "any",
            "per_page": 10, "_fields": "id,slug"
        })
        if not isinstance(pages, list):
            result["status"] = "unknown_or_transport"
            return result
        if ctek:
            result["exact_page_matches_any_status"] = len(pages)
        if pages:
            result["status"] = "blocked_page_slug_occupied"
            return result

        if ctek:
            # Exact CTEK search across all editor-visible statuses in both
            # entity types. Any result blocks; an empty first page proves no
            # matches. No private titles, slugs or response data are emitted.
            for kind in ("posts", "pages"):
                result["safe_phase"] = "related_ctek_" + kind
                matches = e.wp("GET", "/wp/v2/" + kind, query={
                    "search": "CTEK", "context": "edit", "status": "any",
                    "per_page": 100, "_fields": "id,slug",
                })
                if not isinstance(matches, list):
                    result["status"] = "unknown_or_transport"
                    return result
                result["related_ctek_" + kind + "_any_status"] = len(matches)
                if matches:
                    result["status"] = "blocked_related_ctek_" + kind
                    return result

        # Reuse the production publisher's exact rolling UTC / Prague-day quota and
        # complete pagination; never invent a second weaker time gate.
        if ctek:
            result["safe_phase"] = "rolling_24h"
        try:
            e.recent_posts_gate()
        except e.Blocked as exc:
            if str(exc) == "Rolling 24h UTC new-post quota exhausted; stop":
                result["status"] = "blocked_rolling_24h_post"
            elif str(exc) == "Europe/Prague calendar-day new-post quota exhausted; stop":
                result["status"] = "blocked_prague_day_quota"
            else:
                result["status"] = "unknown_or_transport"
            return result
        result["rolling_24h_posts_clear_at_snapshot"] = True
        result["new_post_quota_clear_at_snapshot"] = True
        result["status"] = "clear_read_only_snapshot"
        if ctek:
            result["candidate_clear_at_snapshot"] = True
            result["safe_phase"] = "complete"
    except (e.Blocked, OSError, ValueError, TypeError, KeyError):
        # Never reveal WP authenticated response bodies or URLs in CI logs.
        result["status"] = "unknown_or_transport"
    return result


def main(*, ctek: bool = False) -> int:
    result = snapshot(ctek=ctek)
    output = CTEK_OUTPUT if ctek else OUTPUT
    output.parent.mkdir(parents=True, exist_ok=True)
    output.write_text(json.dumps(result, sort_keys=True, indent=2) + "\n",
                      encoding="utf-8")
    print("SOLAR_EDITORIAL_READONLY status=" + result["status"] +
          " writes=0 publish_authorized=false")
    # A blocked or unknown snapshot is useful evidence, not a failed workflow;
    # no automatic POST or merge is connected to this result.
    return 0


if __name__ == "__main__":
    if sys.argv[1:] not in ([], ["--ctek"]):
        raise SystemExit("Unsupported read-only scope")
    raise SystemExit(main(ctek=sys.argv[1:] == ["--ctek"]))

