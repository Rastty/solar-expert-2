"""Offline publisher guarantees. NEVER uses live WordPress or GitHub in tests."""
import json
import os
import shutil
import subprocess
from datetime import datetime, timedelta, timezone
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch

from scripts import editorial_release as e


def article():
    lead = (
        "<p>Jak zvolit správný 12V LiFePO4 systém? "
        "Změřte denní odběr, napětí Voc a proud Isc panelů. "
        "Neexistuje univerzálně bezpečné doporučení.</p>\n"
    )
    return (
        lead * 40
        + "<h2>Technické ověření</h2><p>Voc za mrazu a Vmp za horka. "
        "Proud Isc paralelních stringů se sčítá.</p>"
        + "<p><a href='/vyber-baterii/'>Baterie</a> "
        "<a href='/mppt-kalkulacka/'>MPPT</a> "
        "<a href='/vyber-menice/'>Měnič</a></p>"
        + "<h2>Výpočet autonomie</h2><p>Výsledek je modelový.</p>"
        + "<h2>Primární zdroje</h2><p><a "
        "href='https://www.victronenergy.com/media/pg/'>Manuál výrobce</a></p>"
    )


SLUG = "solarni-panel-na-karavan-200w"
APPEND_TARGET = "/jakou-baterii-a-mppt-k-solarnim-panelum-800w/"
APPEND = (
    '<p class="se-note"><strong>Rozšiřujete ostrovní sestavu?</strong> '
    'Přečtěte si <a href="' + APPEND_TARGET + '">výběr baterie a MPPT pro 800 Wp</a>. '
    'Kapacitu baterie spočítejte podle spotřeby a při návrhu ověřte také Voc a Isc.</p>'
)


def manifest(source, *, kind="post_create"):
    m = {
        "schema_version": 1,
        "authorization": "owner_standing_editorial",
        "kind": kind,
        "operation_id": "solar-karavan-original-guide-20261107-v1",
        "slug": SLUG,
        "expected_status": "publish",
        "category_slug": "solarni-panely",
        "title": "Solární panel na karavan 200 W: baterie a MPPT bezpečně",
        "excerpt": "Co kontrolovat u solárního panelu kolem 200 W na karavanu, u LiFePO4 baterie, MPPT a skutečných parametrů panelu.",
        "source_commit": "a" * 40,
        "source_file": "content/rewrites/" + SLUG + ".html",
        "source_sha256": e.sha(source),
    }
    if kind == "post_create":
        m["expect_absent"] = True
    else:
        m.update(post_id=1618, expected_current_sha256=e.sha("OLD_BODY"),
                 expected_modified_gmt="2026-11-07T12:00:00")
    return m


def existing(content, *, id=1618):
    return {
        "id": id,
        "slug": SLUG,
        "status": "publish",
        "modified_gmt": "2026-11-07T12:00:00",
        "link": e.SITE + "/" + SLUG + "/",
        "categories": [2],
        "content": {"raw": content},
    }


class FakeWordPress:
    def __init__(self, *, existing_post=None, fail_write=False, recently_published=False,
                 missing_post_id=False, recent_pages=None):
        self.record = existing_post
        self.fail_write = fail_write
        self.recently_published = recently_published
        self.missing_post_id = missing_post_id
        self.recent_pages = recent_pages
        self.recent_get_pages = []
        self.posts = 0
        self.reads = 0

    def __call__(self, method, route, *, query=None, body=None):
        if method == "GET":
            self.reads += 1
            if route == "/wp/v2/categories":
                return [{"id": 2, "slug": "solarni-panely"}]
            if route == "/wp/v2/posts" and query and query.get("slug"):
                return [self.record] if self.record else []
            if route == "/wp/v2/pages":
                return []
            if route == "/wp/v2/posts" and query and query.get("orderby") == "date":
                assert query.get("order") == "desc"
                assert query.get("status") == "publish"
                assert query.get("per_page") == 100
                assert query.get("context") == "edit"
                assert "after" not in query and "after_gmt" not in query
                page = query["page"]
                self.recent_get_pages.append(page)
                if self.recent_pages is not None:
                    return self.recent_pages.get(page, [])
                if self.recently_published:
                    recent = (datetime.now(timezone.utc) - timedelta(hours=1)).strftime("%Y-%m-%dT%H:%M:%S")
                    return [{"id": 9 + i, "date": recent,
                             "date_gmt": recent, "status": "publish"} for i in range(5)]
                return []
            if route.startswith("/wp/v2/posts/"):
                if self.record is None:
                    raise e.Blocked("post missing")
                return dict(self.record)
            raise AssertionError("Unexpected GET " + route)
        self.posts += 1
        if self.fail_write:
            raise e.Blocked("WP POST network unknown")
        assert route in ("/wp/v2/posts", "/wp/v2/posts/1618")
        if route == "/wp/v2/posts":
            self.record = existing(body["content"])
        else:
            assert self.record is not None
            self.record = {**self.record, "content": {"raw": body["content"]},
                           "modified_gmt": "2026-11-07T12:03:00"}
        return {} if self.missing_post_id else dict(self.record)


class PublisherTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.backup = Path(self.tmp.name) / "prewrite.json"
        self.report = Path(self.tmp.name) / "receipt.json"
        self.patches = [
            patch.object(e, "BACKUP", self.backup),
            patch.object(e, "RECEIPT", self.report),
        ]
        for item in self.patches:
            item.start()
            self.addCleanup(item.stop)
        self.html = article()
        self.m = manifest(self.html)

    def test_disabled_control_no_credentials_and_no_write(self):
        # Test explicit disabled behavior in an isolated fixture. The PR branch
        # intentionally stages enabled=True without authorizing a PR-time write.
        control = Path(self.tmp.name) / "editorial-release.json"
        control.write_text(json.dumps({
            "schema_version": 1, "mode": "one_editorial_post",
            "enabled": False, "manifest": "",
        }), encoding="utf-8")
        with patch.object(e, "CONTROL", control), patch.object(
            e, "wp", side_effect=AssertionError("no WP request permitted")
        ):
            self.assertIsNone(e.load_operation())

    def test_exact_slug_source_commit_and_standing_scope_required(self):
        e.validate_manifest(self.m)
        for key, value in [
            ("source_commit", "dev"), ("source_file", "../../evil.html"),
            ("source_sha256", "0" * 63), ("authorization", "automatic_unreviewed"),
            ("category_slug", "other"), ("expected_status", "draft"),
            ("operation_id", "solar-short"),
        ]:
            bad = {**self.m, key: value}
            with self.subTest(key=key), self.assertRaises(e.Blocked):
                e.validate_manifest(bad)
        bad = {**self.m, "batch": ["post1", "post2"]}
        with self.assertRaises(e.Blocked):
            e.validate_manifest(bad)

    def test_editorial_source_is_substantial_with_safe_buyer_navigation(self):
        e.validate_html(self.html, SLUG)
        e.validate_html(self.html + '<p><a href="/vyber-baterii/?scenario=panel400">400Wp preset</a></p>', SLUG)
        for danger in [
            "<script>alert(1)</script>",
            '<a href="javascript:alert(1)">call</a>',
            '<a href="https://ehub.cz/system/scripts/click.php?a_aid=x">track</a>',
            '<iframe src="https://other.site/x"></iframe>',
            '<img src="https://untrusted.site/image.jpg">',
            '<a href="//evil.com/a">protocol relative</a>',
            '<a href="/vyber-baterii/?scenario=panel400&merchant=x">unreviewed tracking parameters</a>',
            '<a href="/mppt-kalkulacka/?scenario=panel400">unreviewed target</a>',
            '<span onclick="send()">event handler</span>',
        ]:
            with self.subTest(danger=danger), self.assertRaises(e.Blocked):
                e.validate_html(self.html + danger, SLUG)
        with self.assertRaises(e.Blocked):
            e.validate_html("<p>thin</p>", SLUG)

    def test_new_post_requires_a_private_backup_before_exactly_one_write(self):
        wp = FakeWordPress()
        d = e.sha(e.canonical(self.m))
        with patch.object(e, "github_source", return_value=self.html), patch.object(e, "wp", new=wp):
            e.prepare(self.m, d)
            self.assertEqual(wp.posts, 0)
            self.assertTrue(self.backup.is_file())
            snapshot = json.loads(self.backup.read_text())
            self.assertEqual(snapshot["source_sha256"], e.sha(self.html))
            self.assertEqual(snapshot["prestate"], "needs_create")
            with patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}), patch.object(e, "public_probe", return_value="public_pending"):
                e.apply(self.m, d)
            self.assertEqual(wp.posts, 1)
            self.assertEqual(json.loads(self.report.read_text())["status"], "wp_verified")
            self.assertEqual(wp.record["content"]["raw"], self.html)
            self.assertEqual(wp.record["status"], "publish")
            self.assertEqual(wp.record["categories"], [2])
            # Repeated workflow runs are not a license for another post.
            with patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}):
                e.apply(self.m, d)
            self.assertEqual(wp.posts, 1)
            self.assertEqual(json.loads(self.report.read_text())["status"], "already_live_verified")

    def test_slug_collision_different_content_is_never_overwritten(self):
        wp = FakeWordPress(existing_post=existing("unrelated post body"))
        with patch.object(e, "github_source", return_value=self.html), patch.object(e, "wp", new=wp):
            with self.assertRaises(e.Blocked):
                e.prepare(self.m, e.sha(e.canonical(self.m)))
        self.assertEqual(wp.posts, 0)
        self.assertFalse(self.backup.exists())

    def test_five_recent_new_posts_reject_sixth_create(self):
        wp = FakeWordPress(recently_published=True)
        with patch.object(e, "github_source", return_value=self.html), patch.object(e, "wp", new=wp):
            with self.assertRaises(e.Blocked):
                e.prepare(self.m, e.sha(e.canonical(self.m)))
        self.assertFalse(self.backup.exists())
        self.assertEqual(wp.posts, 0)


    @staticmethod
    def wp_row(identifier, date_gmt, site_local_date):
        return {"id": identifier, "date_gmt": date_gmt, "date": site_local_date,
                "status": "publish"}

    def test_cet_24h_utc_boundary_does_not_use_local_after_filter(self):
        now = datetime(2026, 11, 7, 17, 0, tzinfo=timezone.utc)
        recent = self.wp_row(99, "2026-11-06T17:30:00", "2026-11-06T18:30:00")
        wp = FakeWordPress(recent_pages={1: [dict(recent, id=100 + i) for i in range(5)]})
        with patch.object(e, "wp", new=wp), self.assertRaises(e.Blocked):
            e.recent_posts_gate(now_utc=now)
        self.assertEqual(wp.recent_get_pages, [1])
        old = self.wp_row(99, "2026-11-06T16:30:00", "2026-11-06T17:30:00")
        wp = FakeWordPress(recent_pages={1: [old]})
        with patch.object(e, "wp", new=wp):
            e.recent_posts_gate(now_utc=now)
        self.assertEqual(wp.recent_get_pages, [1])

    def test_cest_24h_utc_boundary_does_not_miss_earlier_local_day(self):
        now = datetime(2026, 7, 11, 12, 0, tzinfo=timezone.utc)
        recent = self.wp_row(88, "2026-07-10T12:30:00", "2026-07-10T14:30:00")
        wp = FakeWordPress(recent_pages={1: [dict(recent, id=100 + i) for i in range(5)]})
        with patch.object(e, "wp", new=wp), self.assertRaises(e.Blocked):
            e.recent_posts_gate(now_utc=now)
        old = self.wp_row(88, "2026-07-10T11:30:00", "2026-07-10T13:30:00")
        with patch.object(e, "wp", new=FakeWordPress(recent_pages={1: [old]})):
            e.recent_posts_gate(now_utc=now)

    def test_autumn_dst_backshift_does_not_open_sixth_publication_slot(self):
        # Prague jumps from +02:00 to +01:00 on 2026-10-25.
        # The comparisons must depend ONLY on UTC date_gmt.
        now = datetime(2026, 10, 25, 1, 30, tzinfo=timezone.utc)
        recent = self.wp_row(77, "2026-10-24T01:45:00", "2026-10-24T03:45:00")
        with patch.object(e, "wp", new=FakeWordPress(recent_pages={1: [dict(recent, id=100 + i) for i in range(5)]})), self.assertRaises(e.Blocked):
            e.recent_posts_gate(now_utc=now)
        old = self.wp_row(77, "2026-10-24T01:00:00", "2026-10-24T03:00:00")
        with patch.object(e, "wp", new=FakeWordPress(recent_pages={1: [old]})):
            e.recent_posts_gate(now_utc=now)

    def test_paginates_over_100_posts_without_trusting_first_page(self):
        # 120 posts published 25-50 hours ago. The first page is FULL,
        # but its last local date is still inside the conservative UTC
        # ordering margin. The gate must read page 2 (not assume 100 is all).
        now = datetime(2026, 11, 7, 17, 0, tzinfo=timezone.utc)
        one = [self.wp_row(i + 1, "2026-11-06T16:00:00",
                           "2026-11-06T17:00:00") for i in range(100)]
        two = [self.wp_row(i + 101, "2026-11-05T09:00:00",
                           "2026-11-05T10:00:00") for i in range(20)]
        wp = FakeWordPress(recent_pages={1: one, 2: two})
        with patch.object(e, "wp", new=wp):
            e.recent_posts_gate(now_utc=now)
        self.assertEqual(wp.recent_get_pages, [1, 2])

    def test_more_than_100_recent_posts_blocks_publication(self):
        now = datetime(2026, 11, 7, 17, 0, tzinfo=timezone.utc)
        recent = [self.wp_row(i+1, "2026-11-07T12:00:00",
                              "2026-11-07T13:00:00") for i in range(100)]
        older = [self.wp_row(101, "2026-11-06T10:00:00",
                             "2026-11-06T11:00:00")]
        wp = FakeWordPress(recent_pages={1: recent, 2: older})
        with patch.object(e, "wp", new=wp), self.assertRaises(e.Blocked):
            e.recent_posts_gate(now_utc=now)
        self.assertEqual(wp.recent_get_pages, [1])

    def test_invalid_gmt_absent_gmt_and_unsorted_pages_fail_closed(self):
        now = datetime(2026, 11, 7, 17, 0, tzinfo=timezone.utc)
        for invalid in (None, "", "2026-11-31T01:00:00", "2026-11-06T10:00:00+02:00"):
            with self.subTest(gmt=invalid):
                wp = FakeWordPress(recent_pages={
                    1: [self.wp_row(4, invalid, "2026-11-06T11:00:00")]
                })
                with patch.object(e, "wp", new=wp), self.assertRaises(e.Blocked):
                    e.recent_posts_gate(now_utc=now)
        wrong = [self.wp_row(1, "2026-11-06T09:00:00", "2026-11-06T11:00:00"),
                 self.wp_row(2, "2026-11-06T08:00:00", "2026-11-06T13:00:00")]
        with patch.object(e, "wp", new=FakeWordPress(recent_pages={1: wrong})), self.assertRaises(e.Blocked):
            e.recent_posts_gate(now_utc=now)

    def test_truncated_rest_page_or_nonterminating_pagination_is_blocked(self):
        now = datetime(2026, 11, 7, 17, 0, tzinfo=timezone.utc)
        too_many = [self.wp_row(i+1, "2026-11-06T16:00:00",
                                "2026-11-06T17:00:00") for i in range(101)]
        with patch.object(e, "wp", new=FakeWordPress(recent_pages={1: too_many})), self.assertRaises(e.Blocked):
            e.recent_posts_gate(now_utc=now)
        full = too_many[:100]
        wp = FakeWordPress(recent_pages={i: full for i in range(1, 31)})
        with patch.object(e, "wp", new=wp), self.assertRaises(e.Blocked):
            e.recent_posts_gate(now_utc=now)
        self.assertEqual(wp.recent_get_pages[-1], 30)

    def test_four_recent_posts_allow_only_one_more(self):
        now = datetime(2026, 12, 20, 12, 0, tzinfo=timezone.utc)
        rows = [self.wp_row(i + 1, "2026-12-20T11:00:00",
                            "2026-12-20T12:00:00") for i in range(5)]
        with patch.object(e, "wp", new=FakeWordPress(recent_pages={1: rows[:4]})):
            e.recent_posts_gate(now_utc=now)
        with patch.object(e, "wp", new=FakeWordPress(recent_pages={1: rows})), self.assertRaises(e.Blocked):
            e.recent_posts_gate(now_utc=now)

    def test_prague_25h_day_blocks_when_rolling_window_has_only_four(self):
        now = datetime(2026, 10, 25, 22, 30, tzinfo=timezone.utc)
        rows = [self.wp_row(i + 1, "2026-10-25T18:00:00",
                            "2026-10-25T19:00:00") for i in range(4)]
        early = self.wp_row(5, "2026-10-24T22:15:00", "2026-10-25T00:15:00")
        with patch.object(e, "wp", new=FakeWordPress(recent_pages={1: rows})):
            e.recent_posts_gate(now_utc=now)
        with patch.object(e, "wp", new=FakeWordPress(recent_pages={1: rows + [early]})), self.assertRaisesRegex(e.Blocked, "calendar-day"):
            e.recent_posts_gate(now_utc=now)

    def test_rolling_limit_straddles_prague_midnight(self):
        now = datetime(2026, 12, 20, 0, 10, tzinfo=timezone.utc)
        rows = [self.wp_row(i + 1, "2026-12-19T20:00:00",
                            "2026-12-19T21:00:00") for i in range(5)]
        with patch.object(e, "wp", new=FakeWordPress(recent_pages={1: rows})), self.assertRaisesRegex(e.Blocked, "Rolling"):
            e.recent_posts_gate(now_utc=now)

    def test_future_date_blocks_even_when_quota_is_not_full(self):
        now = datetime(2026, 12, 20, 10, 0, tzinfo=timezone.utc)
        row = self.wp_row(1, "2026-12-20T10:01:00", "2026-12-20T11:01:00")
        with patch.object(e, "wp", new=FakeWordPress(recent_pages={1: [row]})), self.assertRaisesRegex(e.Blocked, "future UTC"):
            e.recent_posts_gate(now_utc=now)

    def test_existing_post_requires_exact_hash_and_modified_before_an_edit(self):
        m = manifest(self.html, kind="post_update")
        wp = FakeWordPress(existing_post=existing("OLD_BODY"))
        with patch.object(e, "github_source", return_value=self.html), patch.object(e, "wp", new=wp):
            e.prepare(m, e.sha(e.canonical(m)))
            self.assertEqual(wp.posts, 0)
            wp.record["content"]["raw"] = "OTHER_EDITOR_CHANGED"
            with patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}), self.assertRaises(e.Blocked):
                e.apply(m, e.sha(e.canonical(m)))
        self.assertEqual(wp.posts, 0, "Never overwrite a live editor after original-content drift")

    def test_exact_existing_post_update_is_one_post_and_repeat_is_zero(self):
        m = manifest(self.html, kind="post_update")
        wp = FakeWordPress(existing_post=existing("OLD_BODY"))
        d = e.sha(e.canonical(m))
        with patch.object(e, "github_source", return_value=self.html), patch.object(e, "wp", new=wp):
            e.prepare(m, d)
            with patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}), patch.object(e, "public_probe", return_value="public_pending"):
                e.apply(m, d)
                e.apply(m, d)
        self.assertEqual(wp.posts, 1)
        self.assertEqual(e.sha(wp.record["content"]["raw"]), m["source_sha256"])

    def append_manifest(self, original):
        m = manifest(APPEND, kind="post_append")
        m["source_file"] = "content/editorial-append/" + SLUG + ".html"
        m["link_target"] = APPEND_TARGET
        m["expected_current_sha256"] = e.sha(original)
        return m

    def test_bounded_append_preserves_all_existing_body_and_writes_once(self):
        original = article() + "\n  "
        m = self.append_manifest(original)
        d = e.sha(e.canonical(m))
        wp = FakeWordPress(existing_post=existing(original))
        with patch.object(e, "github_source", return_value=APPEND), patch.object(e, "wp", new=wp):
            e.validate_manifest(m)
            e.validate_append_snippet(APPEND, m)
            e.prepare(m, d)
            self.assertEqual(wp.posts, 0)
            with patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}), \
                 patch.object(e, "public_probe", return_value="public_content_seen"):
                e.apply(m, d)
                e.apply(m, d)
        self.assertEqual(wp.posts, 1)
        self.assertTrue(wp.record["content"]["raw"].startswith(original))
        self.assertEqual(wp.record["content"]["raw"].count(APPEND_TARGET), 1)
        self.assertEqual(json.loads(self.report.read_text())["status"], "already_live_verified")

    def test_append_rejects_drift_and_unreviewed_links(self):
        original = article()
        m = self.append_manifest(original)
        d = e.sha(e.canonical(m))
        for bad in [
            APPEND.replace(APPEND_TARGET, "/mppt-kalkulacka/"),
            APPEND.replace("</p>", '<script>evil()</script></p>'),
            APPEND.replace('class="se-note"', 'class="se-note" onclick="evil()"'),
            APPEND.replace("</p>", '<a href="https://ehub.cz/?a_aid=x">buy</a></p>'),
        ]:
            with self.subTest(bad=bad[:35]), self.assertRaises(e.Blocked):
                e.validate_append_snippet(bad, m)
        wp = FakeWordPress(existing_post=existing(original))
        with patch.object(e, "github_source", return_value=APPEND), patch.object(e, "wp", new=wp):
            e.prepare(m, d)
            wp.record["content"]["raw"] = original + "<p>Editor made a change.</p>"
            with patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}), self.assertRaises(e.Blocked):
                e.apply(m, d)
        self.assertEqual(wp.posts, 0)

    def test_append_wont_duplicate_existing_destination_or_wrong_fingerprint(self):
        original = article()
        m = self.append_manifest(original)
        already_linked = original + '<p><a href="' + APPEND_TARGET + '">Already linked</a></p>'
        wp = FakeWordPress(existing_post=existing(already_linked))
        with patch.object(e, "github_source", return_value=APPEND), patch.object(e, "wp", new=wp), \
             self.assertRaises(e.Blocked):
            e.prepare(m, e.sha(e.canonical(m)))
        self.assertEqual(wp.posts, 0)

    def test_ambiguous_post_response_must_never_be_retried(self):
        wp = FakeWordPress(fail_write=True)
        d = e.sha(e.canonical(self.m))
        with patch.object(e, "github_source", return_value=self.html), patch.object(e, "wp", new=wp):
            e.prepare(self.m, d)
            with patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}), self.assertRaises(e.Blocked):
                e.apply(self.m, d)
        self.assertEqual(wp.posts, 1)
        self.assertEqual(json.loads(self.report.read_text())["status"], "outcome_unknown_do_not_retry")


    def test_post_without_response_id_is_uncertain_even_if_wordpress_wrote(self):
        wp = FakeWordPress(missing_post_id=True)
        d = e.sha(e.canonical(self.m))
        with patch.object(e, "github_source", return_value=self.html), patch.object(e, "wp", new=wp):
            e.prepare(self.m, d)
            with patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}), self.assertRaises(e.Blocked):
                e.apply(self.m, d)
        self.assertEqual(wp.posts, 1, "Server made exactly one WordPress write")
        self.assertIsNotNone(wp.record, "The actual server-side content may have been published")
        receipt = json.loads(self.report.read_text())
        self.assertEqual(receipt["status"], "outcome_unknown_do_not_retry")
        self.assertEqual(receipt["writes_attempted"], 1)
        self.assertEqual(receipt["reason"], "missing_post_id")

    def test_public_readback_accepts_wordpress_html_wrapper_and_entities(self):
        sample = "Wi-Fi router a IP kamera na chatě potřebují napájení i během zimních dnů."
        class Response:
            status = 200
            def __enter__(self):
                return self
            def __exit__(self, *args):
                return False
            def read(self, limit):
                return ('<html><head><title>Solar Expert</title><script>var x=1;</script>'
                        '</head><body><main><p>Wi-Fi <strong>router</strong> a IP kamera na chatě '
                        'potřebují napájení i během zimních&nbsp;dnů.</p></main></body></html>'
                        ).encode('utf-8')
        class Opener:
            def open(self, req, timeout):
                self.assertion = (req.full_url, timeout)
                return Response()
        with patch.object(e, "OPENER", Opener()):
            self.assertEqual(e.public_probe(e.SITE + "/sample/", sample),
                             "public_content_seen")

    def test_public_readback_does_not_accept_script_only_or_unrelated_article(self):
        sample = "Wi-Fi router a IP kamera na chatě potřebují napájení i během zimních dnů."
        class Response:
            status = 200
            def __enter__(self):
                return self
            def __exit__(self, *args):
                return False
            def read(self, limit):
                return ('<html><script>const hidden = "' + sample +
                        '";</script><main><h1>Zcela jiný článek bez odpovědi</h1>'
                        '</main></html>').encode('utf-8')
        class Opener:
            def open(self, req, timeout):
                return Response()
        with patch.object(e, "OPENER", Opener()):
            self.assertEqual(e.public_probe(e.SITE + "/sample/", sample), "public_pending")
        self.assertEqual(e.public_probe(e.SITE + "/sample/", "příliš krátké"), "public_pending")


    def test_revision_public_proof_rejects_stale_intro_and_wrong_scope(self):
        intro = "<p>Stejný úvod zůstává na webu také po aktualizaci článku a sám nic nedokazuje.</p>"
        sections = [
            "<h2>Nová tabulka výkonu</h2><p>První nový výpočet výkonu závisí na zatížení a skutečném provozu zařízení.</p>",
            "<h2>Nové porovnání nákladů</h2><p>Druhý výpočet rozlišuje spotřebu elektřiny a skutečné náklady domácnosti.</p>",
            "<h2>Nová kontrola nabídky</h2><p>Poslední část ověřuje přesný model zařízení a rozsah dodávky před objednávkou.</p>",
        ]
        source = intro + "".join(sections)
        samples = e.revision_public_samples(source)
        self.assertGreaterEqual(len(samples), 3)
        class Response:
            status = 200
            def __init__(self, body):
                self.body = body
            def __enter__(self):
                return self
            def __exit__(self, *args):
                return False
            def read(self, limit):
                return self.body.encode("utf-8")
        def wrap(body):
            return '<article class="se-content">' + body + '</article>'
        for html, expected in (
            (wrap(source), "public_content_seen"),
            (wrap(intro), "public_pending"),
            (wrap(intro) + "<aside>" + source + "</aside>", "public_pending"),
            (wrap(intro + "".join(reversed(sections))), "public_pending"),
            (wrap(source) + wrap(source), "public_pending"),
        ):
            with self.subTest(expected=expected), patch.object(e.OPENER, "open", return_value=Response(html)) as get:
                self.assertEqual(e.public_probe(e.SITE + "/sample/", samples), expected)
                self.assertEqual(get.call_args.args[0].get_method(), "GET")

    def test_postwrite_public_probe_is_get_only_and_remains_best_effort(self):
        wp = FakeWordPress()
        d = e.sha(e.canonical(self.m))
        with patch.object(e, "github_source", return_value=self.html), patch.object(e, "wp", new=wp):
            e.prepare(self.m, d)
            with patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}), patch.object(
                e, "public_probe", return_value="public_unavailable"
            ) as probe:
                e.apply(self.m, d)
            self.assertEqual(probe.call_count, 1)
            self.assertEqual(wp.posts, 1)
            receipt = json.loads(self.report.read_text())
            self.assertEqual(receipt["status"], "wp_verified")
            self.assertEqual(receipt["public_readback"], "public_unavailable")
            self.assertTrue(receipt["authenticated_readback"])

    def test_workflow_secret_scope_and_artifact_order(self):
        source = (e.ROOT / ".github/workflows/solar-editorial-publisher.yml").read_text()
        self.assertIn("branches: [main]", source)
        self.assertIn("cancel-in-progress: false", source)
        self.assertIn("persist-credentials: false", source)
        self.assertIn("github.event_name == 'push'", source)
        self.assertIn("github.run_attempt == 1", source)
        self.assertIn("steps.activation.outputs.armed == 'true'", source)
        self.assertIn("git diff --name-only", source)
        self.assertIn("ops/editorial-release.json", source)
        self.assertIn("fetch-depth: 0", source)
        self.assertIn("steps.prepare.outputs.status == 'prepared'", source)
        self.assertIn("retention-days: 30", source)
        encrypt = source.index("name: Encrypt PREWRITE snapshot")
        upload = source.index("name: Archive ENCRYPTED PREWRITE WordPress snapshot")
        write = source.index("name: ONE guarded WordPress REST write")
        self.assertLess(encrypt, upload)
        self.assertLess(upload, write)
        self.assertIn("openssl enc -aes-256-cbc -salt -pbkdf2 -iter 200000 -md sha256", source)
        self.assertIn("-pass env:SOLAR_WP_APP_PASSWORD", source)
        self.assertIn("path: artifacts/editorial-prewrite-private.enc", source[upload:write])
        self.assertNotIn("path: artifacts/editorial-prewrite-private.json", source[upload:write])
        self.assertIn("if-no-files-found: error", source[upload:write])
        self.assertNotIn("wpvibe", source.lower())
        # Avoid secrets on checkout, offline tests or job-wide environment.
        self.assertGreater(source.index("SOLAR_WP_APP_PASSWORD"), source.index("name: Exact Git source"))


    def test_public_repository_artifact_encryption_roundtrip(self):
        if not shutil.which("openssl"):
            self.skipTest("OpenSSL CLI is required on the Github Actions Ubuntu runner")
        original = b'{"original_content":"PRIVATE_OLD_WP_BODY_DO_NOT_EXPOSE","source_body":"PUBLIC_ARTICLE"}'
        original_file = Path(self.tmp.name) / "prewrite-private.json"
        encrypted_file = Path(self.tmp.name) / "prewrite-private.enc"
        recovered_file = Path(self.tmp.name) / "recovered.json"
        original_file.write_bytes(original)
        key_environment = {**os.environ, "SOLAR_WP_APP_PASSWORD": "fake-test-password-only"}
        options = ["-aes-256-cbc", "-salt", "-pbkdf2", "-iter", "200000",
                   "-md", "sha256"]
        subprocess.run(["openssl", "enc", *options, "-in", str(original_file),
                        "-out", str(encrypted_file), "-pass", "env:SOLAR_WP_APP_PASSWORD"],
                       check=True, env=key_environment, capture_output=True)
        ciphertext = encrypted_file.read_bytes()
        self.assertTrue(ciphertext.startswith(b"Salted__"))
        self.assertNotIn(b"PRIVATE_OLD_WP_BODY_DO_NOT_EXPOSE", ciphertext)
        self.assertNotIn(b"PUBLIC_ARTICLE", ciphertext)
        subprocess.run(["openssl", "enc", "-d", *options,
                        "-in", str(encrypted_file), "-out", str(recovered_file),
                        "-pass", "env:SOLAR_WP_APP_PASSWORD"],
                       check=True, env=key_environment, capture_output=True)
        self.assertEqual(recovered_file.read_bytes(), original)



class HeatpumpNoiseUpdateTests(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1]
        self.m = json.loads((root / "ops/editorial-manifests/solar-heatpump-noise-20261127-v1.json").read_text(encoding="utf-8"))
        self.html = (root / "content/rewrites/jsou-vzduchova-tepelna-cerpadla-hlucna.html").read_text(encoding="utf-8")

    def test_exact_category_title_and_immutable_body(self):
        e.validate_manifest(self.m)
        e.validate_html(self.html, self.m["slug"])
        self.assertEqual(e.sha(self.html), self.m["source_sha256"])
        for key, value in (("post_id", 1012), ("slug", "jiny-tepelny-clanek"),
                           ("category_slug", "solarni-panely"), ("kind", "post_create"),
                           ("kind", "post_append"), ("title", "Unreviewed replacement title"),
                           ("expected_current_title", "Other title")):
            with self.subTest(key=key, value=value), self.assertRaises(e.Blocked):
                e.validate_manifest({**self.m, key: value})
        for bad in (self.html.replace("LwA", "neznámé"),
                    self.html.replace("https://e-sbirka.gov.cz/sb/2011/272", "https://example.org/rule"),
                    self.html + '<a href="https://example.org/offer">other</a>',
                    self.html + '<script>alert(1)</script>'):
            with self.assertRaises(e.Blocked):
                e.validate_html(bad, self.m["slug"])
        with self.assertRaises(e.Blocked):
            e.validate_html(self.html, SLUG)

    def test_category_lookup_and_one_existing_title_body_update_with_no_replay(self):
        old = "old live content"
        m = {**self.m, "expected_current_sha256": e.sha(old)}
        record = {"id": 1011, "slug": m["slug"], "status": "publish",
                  "modified_gmt": m["expected_modified_gmt"],
                  "link": e.SITE + "/" + m["slug"] + "/", "categories": [71],
                  "content": {"raw": old}, "title": {"raw": m["expected_current_title"]}}
        writes = []
        def wp(method, route, *, query=None, body=None):
            if method == "GET":
                if route == "/wp/v2/categories":
                    self.assertEqual(query["slug"], "tepelna-cerpadla")
                    return [{"id": 71, "slug": "tepelna-cerpadla"}]
                if route == "/wp/v2/posts":
                    self.assertEqual(query["slug"], m["slug"])
                    return [record.copy()]
                self.assertEqual(route, "/wp/v2/posts/1011")
                return record.copy()
            self.assertEqual(route, "/wp/v2/posts/1011")
            self.assertEqual(set(body), {"title", "content"})
            writes.append(body)
            record.update(content={"raw": body["content"]}, title={"raw": body["title"]},
                          modified_gmt="2026-11-27T15:00:00")
            return record.copy()
        d = e.sha(e.canonical(m))
        with tempfile.TemporaryDirectory() as temp, patch.object(e, "BACKUP", Path(temp)/"backup.json"), \
             patch.object(e, "RECEIPT", Path(temp)/"receipt.json"), patch.object(e, "wp", new=wp), \
             patch.object(e, "github_source", return_value=self.html), \
             patch.object(e, "public_probe", return_value="public_content_seen"), \
             patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}):
            e.prepare(m, d)
            self.assertEqual(writes, [])
            self.assertEqual(json.loads(e.BACKUP.read_text())["original_title"], m["expected_current_title"])
            record["title"] = {"raw": "Concurrent title edit"}
            with self.assertRaises(e.Blocked):
                e.apply(m, d)
            self.assertEqual(writes, [])
            record["title"] = {"raw": m["expected_current_title"]}
            e.apply(m, d)
            e.apply(m, d)
            self.assertEqual(len(writes), 1)
            self.assertEqual(record["title"]["raw"], m["title"])
            self.assertEqual(record["content"]["raw"], self.html)
            self.assertEqual(record["categories"], [71])
            self.assertEqual(json.loads(e.RECEIPT.read_text())["status"], "already_live_verified")



class FvePriceScopeTests(unittest.TestCase):
    def setUp(self):
        self.html = article()
        self.m = manifest(self.html, kind="post_update")
        self.m.update(post_id=1592, slug=e.FVE_PRICE_SLUG, category_slug="solarni-panely",
                      title=e.FVE_PRICE_NEW_TITLE, expected_current_title=e.FVE_PRICE_OLD_TITLE,
                      source_file="content/rewrites/" + e.FVE_PRICE_SLUG + ".html",
                      operation_id=e.FVE_PRICE_OPERATION,
                      expected_modified_gmt="2026-11-27T20:03:57")

    def test_only_exact_reviewed_title_revision(self):
        e.validate_manifest(self.m)
        for key, value in (("post_id", 1593), ("slug", "jiny-solarni-clanek"),
                           ("category_slug", "tepelna-cerpadla"), ("kind", "post_create"),
                           ("kind", "post_append"), ("title", "Unreviewed replacement title"),
                           ("expected_current_title", "Other title"),
                           ("operation_id", "solar-fve-price-other-revision-20261231")):
            with self.subTest(key=key, value=value), self.assertRaises(e.Blocked):
                e.validate_manifest({**self.m, key: value})
        with self.assertRaises(e.Blocked):
            e.validate_manifest({k: v for k, v in self.m.items() if k != "expected_current_title"})

    def test_one_title_body_update_blocks_title_drift_and_never_replays(self):
        old = "old live content"
        m = {**self.m, "expected_current_sha256": e.sha(old)}
        record = {"id": 1592, "slug": m["slug"], "status": "publish",
                  "modified_gmt": m["expected_modified_gmt"],
                  "link": e.SITE + "/" + m["slug"] + "/", "categories": [2],
                  "content": {"raw": old}, "title": {"raw": e.FVE_PRICE_OLD_TITLE}}
        writes = []
        def wp(method, route, *, query=None, body=None):
            if method == "GET":
                if route == "/wp/v2/categories":
                    return [{"id": 2, "slug": "solarni-panely"}]
                if route == "/wp/v2/posts":
                    return [record.copy()]
                self.assertEqual(route, "/wp/v2/posts/1592")
                return record.copy()
            self.assertEqual((method, route), ("POST", "/wp/v2/posts/1592"))
            self.assertEqual(set(body), {"title", "content"})
            writes.append(body)
            record.update(content={"raw": body["content"]}, title={"raw": body["title"]},
                          modified_gmt="2027-01-01T08:00:00")
            return record.copy()
        d = e.sha(e.canonical(m))
        with tempfile.TemporaryDirectory() as temp, \
             patch.object(e, "BACKUP", Path(temp)/"backup.json"), \
             patch.object(e, "RECEIPT", Path(temp)/"receipt.json"), \
             patch.object(e, "wp", new=wp), \
             patch.object(e, "github_source", return_value=self.html), \
             patch.object(e, "public_probe", return_value="public_content_seen"), \
             patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}):
            e.prepare(m, d)
            record["title"] = {"raw": "Concurrent title edit"}
            with self.assertRaises(e.Blocked):
                e.apply(m, d)
            self.assertEqual(writes, [])
            record["title"] = {"raw": e.FVE_PRICE_OLD_TITLE}
            e.apply(m, d)
            e.apply(m, d)
            self.assertEqual(len(writes), 1)
            self.assertEqual(record["title"]["raw"], e.FVE_PRICE_NEW_TITLE)
            self.assertEqual(record["content"]["raw"], self.html)
            self.assertEqual(json.loads(e.RECEIPT.read_text())["status"], "already_live_verified")


class AirAirScopeTests(unittest.TestCase):
    def setUp(self):
        self.lead = ('<p>Partnerský odkaz může přinést provizi.</p>'
                     '<a data-se-lead-id="eon-heat-pump" data-se-placement="air_air_to_air_water_decision" '
                     'data-se-fallback="' + e.AIR_AIR_FALLBACK + '" href="' + e.AIR_AIR_FALLBACK + '">Nabídka vzduch–voda</a>')
        self.html = article() + self.lead
        self.m = manifest(self.html, kind="post_update")
        self.m.update(post_id=1591, slug=e.AIR_AIR_SLUG, category_slug="tepelna-cerpadla",
                      title=e.AIR_AIR_TITLE, source_file="content/rewrites/" + e.AIR_AIR_SLUG + ".html",
                      operation_id="solar-air-air-existing-buyer-20261208-v1",
                      expected_current_sha256="5500a320d0acf316f62c2f7937aff12be75f315b4dd70f6658635da87cbab048",
                      expected_modified_gmt="2026-10-07T11:20:08")

    def test_exact_identity_baseline_title_and_lead_only(self):
        e.validate_manifest(self.m)
        e.validate_html(self.html, e.AIR_AIR_SLUG)
        for key, value in (("post_id", 1592), ("slug", "jiny-tepelny-clanek"),
                           ("category_slug", "solarni-panely"), ("kind", "post_create"),
                           ("kind", "post_append"), ("title", "Unapproved replacement title"),
                           ("expected_current_title", e.AIR_AIR_TITLE),
                           ("expected_modified_gmt", "2026-10-08T11:20:08"),
                           ("expected_current_sha256", "0" * 64),
                           ("operation_id", "solar-air-air-other-revision-20261208")):
            with self.subTest(key=key), self.assertRaises(e.Blocked):
                e.validate_manifest({**self.m, key: value})
        for body in (article(), self.html + self.lead,
                     self.html.replace("air_air_to_air_water_decision", "other"),
                     self.html.replace(e.AIR_AIR_FALLBACK, "https://example.org/"),
                     self.html + '<a data-se-lead-id="other" href="https://example.org/">Other</a>'):
            with self.assertRaises(e.Blocked):
                e.validate_html(body, e.AIR_AIR_SLUG)

    def test_body_only_and_no_replay_with_title_and_lead_guard(self):
        old = "<p>Existing content</p>" + self.lead
        # Synthetic baseline in direct prepare/apply calls; manifest validation
        # independently checks the exact real baseline above.
        m = {**self.m, "expected_current_sha256": e.sha(old)}
        record = {"id": 1591, "slug": m["slug"], "status": "publish",
                  "modified_gmt": m["expected_modified_gmt"],
                  "link": e.SITE + "/" + m["slug"] + "/", "categories": [71],
                  "content": {"raw": old}, "title": {"raw": e.AIR_AIR_TITLE}}
        writes = []
        def wp(method, route, *, query=None, body=None):
            if method == "GET":
                if route == "/wp/v2/categories":
                    self.assertEqual(query["slug"], "tepelna-cerpadla")
                    return [{"id": 71, "slug": "tepelna-cerpadla"}]
                if route == "/wp/v2/posts":
                    self.assertEqual(query["slug"], m["slug"])
                    return [record.copy()]
                self.assertEqual(route, "/wp/v2/posts/1591")
                return record.copy()
            self.assertEqual(method, "POST")
            self.assertEqual(route, "/wp/v2/posts/1591")
            self.assertEqual(set(body), {"content"})
            writes.append(body)
            record.update(content={"raw": body["content"]}, modified_gmt="2026-12-08T15:15:00")
            return record.copy()
        digest = e.sha(e.canonical(m))
        with tempfile.TemporaryDirectory() as temp, \
             patch.object(e, "BACKUP", Path(temp)/"backup.json"), \
             patch.object(e, "RECEIPT", Path(temp)/"receipt.json"), \
             patch.object(e, "github_source", return_value=self.html), \
             patch.object(e, "wp", side_effect=wp), \
             patch.object(e, "public_probe", return_value="public_content_seen"), \
             patch.dict(os.environ, {"SOLAR_EDITORIAL_LIVE": "YES"}):
            e.prepare(m, digest)
            record["title"] = {"raw": "Concurrent title"}
            with self.assertRaises(e.Blocked):
                e.apply(m, digest)
            self.assertEqual(writes, [])
            record["title"] = {"raw": e.AIR_AIR_TITLE}
            e.apply(m, digest)
            self.assertEqual(len(writes), 1)
            self.assertEqual(record["title"]["raw"], e.AIR_AIR_TITLE)
            e.apply(m, digest)
            self.assertEqual(len(writes), 1)
            self.assertEqual(json.loads(e.RECEIPT.read_text())["status"], "already_live_verified")


class ExactMonoblockRevision(unittest.TestCase):
    def test_exact_manifest_source_and_original_identity(self):
        m=json.loads((e.ROOT/"ops/editorial-manifests/solar-monoblock-existing-20261209-v1.json").read_text())
        body=(e.ROOT/m["source_file"]).read_text()
        e.validate_manifest(m)
        e.validate_html(body,m["slug"])
        for bad in (dict(m,post_id=1594),dict(m,category_slug="solarni-panely"),
                    dict(m,source_sha256="b"*64),dict(m,title="Different original title")):
            with self.assertRaises(e.Blocked):e.validate_manifest(bad)
        with self.assertRaises(e.Blocked):e.validate_html(body+"<p>Changed.</p>",m["slug"])
        p={"id":1593,"slug":m["slug"],"status":"publish","link":e.SITE+"/"+m["slug"]+"/",
           "categories":[4,1],"featured_media":0,"title":{"raw":e.MONOBLOCK_TITLE},
           "content":{"raw":body}}
        e.canonical_post(p,m,4)
        for bad in (dict(p,featured_media=1),dict(p,categories=[4]),
                    dict(p,title={"raw":"Other"}),dict(p,content={"raw":body.replace("monoblock_decision_guide","other")})):
            with self.assertRaises(e.Blocked):e.canonical_post(bad,m,4)

class ReadTransportRetry(unittest.TestCase):
    class Response:
        status = 200
        def __enter__(self):
            return self
        def __exit__(self, *args):
            pass
        def read(self, size):
            return b"[]"

    def test_transient_get_retry_once(self):
        with patch.dict(os.environ, {"SOLAR_WP_USER": "fake", "SOLAR_WP_APP_PASSWORD": "fake"}), \
             patch.object(e.OPENER, "open", side_effect=[TimeoutError(), self.Response()]) as call, \
             patch.object(e.time, "sleep"):
            self.assertEqual(e.wp("GET", "/wp/v2/posts", query={"slug":"sample"}), [])
            self.assertEqual(call.call_count, 2)

    def test_post_timeout_never_retries(self):
        with patch.dict(os.environ, {"SOLAR_WP_USER": "fake", "SOLAR_WP_APP_PASSWORD": "fake"}), \
             patch.object(e.OPENER, "open", side_effect=TimeoutError()) as call, \
             patch.object(e.time, "sleep") as sleep, self.assertRaises(e.Blocked):
            e.wp("POST", "/wp/v2/posts", body={"title":"fake"})
        self.assertEqual(call.call_count, 1)
        sleep.assert_not_called()

    def test_auth_failure_and_second_timeout_fail_closed(self):
        from urllib.error import HTTPError
        with patch.dict(os.environ, {"SOLAR_WP_USER": "fake", "SOLAR_WP_APP_PASSWORD": "fake"}):
            with patch.object(e.OPENER, "open", side_effect=HTTPError("https://example.invalid",403,"Forbidden",{},None)) as call, \
                 patch.object(e.time, "sleep"), self.assertRaises(e.Blocked):
                e.wp("GET", "/wp/v2/posts")
            self.assertEqual(call.call_count, 1)
            with patch.object(e.OPENER, "open", side_effect=TimeoutError()) as call, \
                 patch.object(e.time, "sleep"), self.assertRaises(e.Blocked):
                e.wp("GET", "/wp/v2/posts")
            self.assertEqual(call.call_count, 2)



class PrivateNetworkDiagnosticTests(unittest.TestCase):
    def trace(self):
        import time
        return {"started_utc": "2026-12-29T10:00:00+00:00",
                "started_monotonic": time.monotonic(), "stage": "open",
                "attempted_peer_ips": ["192.0.2.17"], "connected_peer_ip": "192.0.2.17",
                "connected_peer_port": 443, "local_port": 54321,
                "send_attempt_observed": True}

    def test_public_log_redacts_private_socket_values_and_raw_exception(self):
        from contextlib import redirect_stdout
        import io
        import urllib.error
        out = io.StringIO()
        with tempfile.TemporaryDirectory() as t, patch.object(e, "NETWORK_PRIVATE", Path(t)/"private.jsonl"), patch.dict(os.environ, {"SOLAR_EDITORIAL_PRIVATE_TRACE":"YES"}), redirect_stdout(out):
            e._wp_diag_emit(self.trace(),"POST","posts",0,"transport_blocked",urllib.error.URLError(TimeoutError("TOKEN_DO_NOT_PRINT")))
            record = json.loads(e.NETWORK_PRIVATE.read_text())
            self.assertEqual(record["connected_peer_ip"], "192.0.2.17")
            self.assertEqual(record["connected_peer_port"],443)
            self.assertEqual(record["local_port"],54321)
            self.assertEqual(record["reason"],"timeout")
            self.assertNotIn("TOKEN_DO_NOT_PRINT",e.NETWORK_PRIVATE.read_text())
            self.assertEqual(e.NETWORK_PRIVATE.stat().st_mode & 0o777, 0o600)
        public = out.getvalue()
        self.assertIn('"send_attempt_observed":true',public)
        self.assertIn('"reason":"timeout"',public)
        for value in ("192.0.2.17", "54321", "connected_peer_port", "local_port", "TOKEN_DO_NOT_PRINT"):
            self.assertNotIn(value,public)

    def test_no_private_trace_outside_explicit_protected_scope(self):
        from contextlib import redirect_stdout
        import io
        with tempfile.TemporaryDirectory() as t, patch.object(e, "NETWORK_PRIVATE", Path(t)/"private.jsonl"), patch.dict(os.environ, {"SOLAR_EDITORIAL_PRIVATE_TRACE":"NO"}), redirect_stdout(io.StringIO()):
            e._wp_diag_emit(self.trace(),"POST","posts",0,"response_received")
            self.assertFalse(e.NETWORK_PRIVATE.exists())

    def test_attempted_socket_diagnostic_is_inert_outside_scope(self):
        e._wp_audit("socket.connect",(object(),("192.0.2.9",443)))
        self.assertIsNone(e._WP_DIAG.get())
        trace=self.trace()
        class FakeSocket:
            def getpeername(self): return ("192.0.2.19",443)
            def getsockname(self): return ("192.0.2.20",54322)
        class FakeConnection:
            sock=FakeSocket()
        scope=e._WP_DIAG.set(trace)
        try:
            e._wp_audit("http.client.send",(FakeConnection(),object()))
            self.assertEqual(trace["connected_peer_ip"],"192.0.2.19")
            self.assertEqual(trace["local_port"],54322)
            self.assertTrue(trace["send_attempt_observed"])
        finally:
            e._WP_DIAG.reset(scope)

    def test_private_diagnostic_workflow_archives_encrypted_only(self):
        source=(e.ROOT/".github/workflows/solar-editorial-publisher.yml").read_text()
        self.assertEqual(source.count('SOLAR_EDITORIAL_PRIVATE_TRACE: "YES"'),2)
        enc=source.index("name: Encrypt optional network diagnostic")
        upload=source.index("name: Archive encrypted network diagnostic only")
        self.assertLess(source.index("name: ONE guarded WordPress REST write"),enc)
        self.assertLess(enc,upload)
        self.assertIn("steps.network_diag.outputs.ready == 'true'",source[upload:])
        self.assertIn("path: artifacts/editorial-network-private.enc",source[upload:])
        self.assertNotIn("path: artifacts/editorial-network-private.jsonl",source)
        self.assertIn("-pass env:SOLAR_WP_APP_PASSWORD",source[enc:upload])


if __name__ == "__main__":
    unittest.main()
