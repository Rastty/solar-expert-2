import unittest
from unittest.mock import patch
from datetime import datetime, timezone

from tools import solar_24v_authorized_feed_evidence as m

def xml_item(sku,name,url,price,delivery="0"):
    return (f"<SHOPITEM><ITEM_ID>{sku}</ITEM_ID><PRODUCTNAME>{name}</PRODUCTNAME>"
        f"<URL>{url}</URL><PRICE_VAT>{price}</PRICE_VAT>"
        f"<DELIVERY_DATE>{delivery}</DELIVERY_DATE></SHOPITEM>")

def catalog():
    d={}
    for pid,sku,merchant,tokens,qty in m.TARGETS:
        host=m.FEEDS[merchant][1]
        price={"E8286":14690,"E7540":7431,"E7358":2984,"E8934":2251}[sku]
        d[pid]={"id":pid,"sku":sku,"offers":[{"merchant":merchant,
            "source_url":f"https://{host}/safe-product-{sku}/",
            "price_czk":price,"availability":"in_stock",
            "verified_at":"2026-11-07"}]}
    return d

class FeedEvidence(unittest.TestCase):
    def test_allowlist_and_protected_query_secret(self):
        self.assertEqual(
          m.secure_url("https://www.battery.cz/heureka/export/products.xml?hash=secret",
                       "www.battery.cz"),
          "https://www.battery.cz/heureka/export/products.xml?hash=secret")
        for url in ["http://www.battery.cz/feed.xml",
                    "https://ehub.cz/system/scripts/click.php?a_aid=secret",
                    "https://other.example.org/feed.xml",
                    "https://user:pass@www.battery.cz/feed.xml",
                    "https://www.battery.cz:443/feed.xml"]:
            with self.assertRaises(m.Blocked):
                m.secure_url(url,"www.battery.cz")

    def test_exact_source_path_model_gross_vat_and_stock_required(self):
        body=("<SHOP>"+xml_item("E8286",
            "GOOWEI ENERGY baterie CNLFP100-25.6 100Ah",
            "https://www.battery.cz/safe-product-E8286/","14690")+
            xml_item("E7540","Victron Phoenix VE.Direct 1200VA 24V",
            "https://www.battery.cz/safe-product-E7540/","7431")+
            xml_item("E7358","Victron SmartSolar MPPT 100/30",
            "https://www.battery.cz/safe-product-E7358/","2984")+"</SHOP>").encode()
        count,found=m.parse_exact_feed(body,catalog(),"battery-cz","www.battery.cz")
        self.assertEqual(count,3)
        self.assertEqual(len(found),3)
        self.assertTrue(all(v["status"]=="verified_feed_quote" for v in found.values()))
        self.assertEqual(found["mppt-victron-100-30"]["price_czk"],2984)
        bad=body.replace(b"safe-product-E7358",b"safe-product-other")
        _,found=m.parse_exact_feed(bad,catalog(),"battery-cz","www.battery.cz")
        self.assertEqual(found["mppt-victron-100-30"]["status"],
                         "exact_model_and_path_not_found")

    def test_no_inflated_price_or_unknown_stock_claim(self):
        self.assertEqual(m.money("2 984"),None)
        self.assertEqual(m.money("2,984.00"),None)
        self.assertEqual(m.money("2984.00 CZK"),2984)
        self.assertEqual(m.money("2984,00"),2984)
        self.assertEqual(m.money("0"),None)
        import xml.etree.ElementTree as ET
        self.assertEqual(m.stock(ET.fromstring("<x><DELIVERY_DATE>0</DELIVERY_DATE></x>")),
            "in_stock")
        self.assertEqual(m.stock(ET.fromstring("<x><DELIVERY_DATE>7</DELIVERY_DATE></x>")),
            "on_request")
        self.assertIsNone(m.stock(ET.fromstring("<x></x>")))
        with self.assertRaises(m.Blocked):
            m.parse_exact_feed(b"<!DOCTYPE x [<!ENTITY a 'evil'>]><SHOP></SHOP>",
                catalog(),"battery-cz","www.battery.cz")

    def test_google_rss_namespace_item_with_explicit_czk_and_stock(self):
        xml=('<?xml version="1.0"?><rss xmlns:g="http://base.google.com/ns/1.0">'
        '<channel><item>'
        '<g:title>Victron Energy Solární panel 190W/12V, monokrystalický</g:title>'
        '<g:link>https://www.solar-import.cz/safe-product-E8934/</g:link>'
        '<g:price>2251.00 CZK</g:price>'
        '<g:availability>in stock</g:availability>'
        '</item></channel></rss>').encode()
        count,found=m.parse_exact_feed(xml,catalog(),"solar-import-cz","www.solar-import.cz")
        self.assertEqual(count,1)
        self.assertEqual(found["panel-victron-190"]["status"],"verified_feed_quote")
        self.assertEqual(found["panel-victron-190"]["price_czk"],2251)

    def test_capture_uses_only_exact_two_authorized_feed_urls_and_no_writes(self):
        battery=("<?xml version='1.0'?><SHOP>"+
            xml_item("E8286","GOOWEI ENERGY CNLFP100-25.6 100Ah",
                "https://www.battery.cz/safe-product-E8286/","14690")+
            xml_item("E7540","Victron VE.Direct 1200VA 24V",
                "https://www.battery.cz/safe-product-E7540/","7431")+
            xml_item("E7358","Victron SmartSolar MPPT 100/30",
                "https://www.battery.cz/safe-product-E7358/","2984")+"</SHOP>").encode()
        solar=("<?xml version='1.0'?><SHOP>"+
            xml_item("E8934","Victron panel 190W/12V",
                "https://www.solar-import.cz/safe-product-E8934/","2251")+"</SHOP>").encode()
        observed=[]
        def data(url,accept,limit):
            observed.append(url)
            return battery if "battery.cz" in url else solar
        env={"BATTERY_CZ_FEED_URL":"https://www.battery.cz/export.xml?hash=hide",
             "SOLAR_IMPORT_FEED_URL":"https://www.solar-import.cz/export.xml?hash=hide"}
        with patch.object(m,"load_rest",return_value=catalog()),patch.object(
            m,"read_source",side_effect=data):
            report=m.capture(env,datetime(2026,11,21,12,0,tzinfo=timezone.utc))
        self.assertEqual(report["verified"],4)
        self.assertEqual(report["changed"],0)
        self.assertEqual(report["unknown"],0)
        self.assertEqual(report["wordpress_writes"],0)
        self.assertEqual(report["affiliate_network_gets"],0)
        self.assertEqual(len(observed),2)
        self.assertNotIn("hash=hide",str(report))
        self.assertTrue(all(row["status"]=="same_quote" for row in report["rows"]))
        self.assertTrue(all(row["observed_at_utc"] for row in report["rows"]))

    def test_missing_secrets_yields_unknown_not_new_verification(self):
        with patch.object(m,"load_rest",return_value=catalog()):
            report=m.capture({},datetime(2026,11,21,12,0,tzinfo=timezone.utc))
        self.assertEqual(report["verified"],0)
        self.assertEqual(report["unknown"],4)
        self.assertEqual(report["merchant_sources"]["battery-cz"]["status"],
            "feed_secret_missing")
        self.assertTrue(all(row["observed_at_utc"] is None for row in report["rows"]))

    def test_http_diagnostic_never_exposes_secret(self):
        from urllib.error import HTTPError, URLError
        url="https://www.battery.cz/export.xml?hash=fixture-private"
        for code in (302,403,404,429,503):
            with patch.object(m,"build_opener") as opener:
                opener.return_value.open.side_effect=HTTPError(url,code,url,{},None)
                with self.assertRaises(m.Blocked) as exc:
                    m.read_source(url,"application/xml",100)
                self.assertEqual(str(exc.exception),f"source_http_{code}")
        with patch.object(m,"build_opener") as opener:
            opener.return_value.open.side_effect=URLError(url)
            with self.assertRaises(m.Blocked) as exc:
                m.read_source(url,"application/xml",100)
            self.assertEqual(str(exc.exception),"source_network_error")
        env={"BATTERY_CZ_FEED_URL":url,
             "SOLAR_IMPORT_FEED_URL":"https://www.solar-import.cz/export.xml?hash=fixture-private"}
        with patch.object(m,"load_rest",return_value=catalog()),patch.object(
            m,"read_source",side_effect=m.Blocked("source_http_302")):
            report=m.capture(env)
        self.assertEqual(report["merchant_sources"]["battery-cz"]["status"],"source_http_302")
        self.assertEqual(report["verified"],0)
        self.assertNotIn("fixture-private",str(report))

    def test_typography_normalization_preserves_exact_model_and_path(self):
        self.assertTrue(m.model_name_qualified("Victron SmartSolar MPPT 100 / 30",("victron","smartsolar","100/30")))
        self.assertTrue(m.model_name_qualified("Victron panel 190 W / 12 V",("victron","190w")))
        self.assertFalse(m.model_name_qualified("Victron panel 1190 W",("victron","190w")))
        self.assertFalse(m.model_name_qualified("Victron SmartSolar MPPT 100/300",("victron","smartsolar","100/30")))
        body=("<SHOP>"+xml_item("E8934","Victron panel 190 W",
             "https://www.solar-import.cz/wrong-path/","2251")+"</SHOP>").encode()
        _,found=m.parse_exact_feed(body,catalog(),"solar-import-cz","www.solar-import.cz")
        row=found["panel-victron-190"]
        self.assertEqual(row["status"],"exact_model_and_path_not_found")
        self.assertEqual(row["matching"],{"exact_path_count":0,"model_token_count":1,
            "catalog_sku_field_count":1,"combined_match_count":0})
        self.assertIsNone(row["price_czk"])
        self.assertNotIn("wrong-path",str(row))

    def test_full_catalog_cohort_and_pilot_projection(self):
        c=catalog()
        c["battery-goowei-12-100"]={"id":"battery-goowei-12-100","sku":"E8282",
             "offers":[{"merchant":"battery-cz","source_url":"https://www.battery.cz/safe-extra/",
                        "price_czk":8650,"availability":"in_stock","verified_at":"2026-11-07"}]}
        body=("<SHOP>"+xml_item("E8282","GOOWEI CNLFP100-12.8",
             "https://www.battery.cz/safe-extra/","8650")+"</SHOP>").encode()
        solar=("<SHOP>"+xml_item("E8934","Victron panel 190 W",
             "https://www.solar-import.cz/safe-product-E8934/","2251")+"</SHOP>").encode()
        env={"BATTERY_CZ_FEED_URL":"https://www.battery.cz/export.xml?hash=fixture",
             "SOLAR_IMPORT_FEED_URL":"https://www.solar-import.cz/export.xml?hash=fixture"}
        with patch.object(m,"load_rest",return_value=c),patch.object(
                m,"read_source",side_effect=[body,solar]) as reader:
            full=m.capture(env,full_catalog=True)
        self.assertEqual(reader.call_count,2)
        self.assertEqual(full["selected_sku_count"],5)
        self.assertEqual(full["verified"],2)
        self.assertEqual(full["unknown"],3)
        self.assertEqual(full["wordpress_writes"],0)
        self.assertEqual(m.pilot_report(full)["verified"],1)
        self.assertEqual(m.pilot_report(full)["selected_sku_count"],4)
        self.assertNotIn("hash=fixture",str(full))
        c["battery-goowei-12-100"]["sku"]="wrong"
        with self.assertRaises(m.Blocked):
            m.catalog_targets(c)


    def test_exact_live_expansion_cohort(self):
        rows=[]
        pilot={pid:merchant for pid,_,merchant,_,_ in m.TARGETS}
        for pid,(sku,tokens) in m.CATALOG_MODELS.items():
            if pid in m.BATTERY_MODELS:continue
            merchants=["battery-cz"] if pid in m.NEW_MODELS or pid=="inverter-rogerele-rep1500-24" else ["battery-cz","solar-import-cz"]
            rows.append({"id":pid,"sku":sku,"offers":[{"merchant":merchant}
                                                       for merchant in merchants]})
        rows.append({"id":"panel-dah-555","offers":[]})
        self.assertEqual(len(rows),30)
        current=m.checked_catalog({"products":rows})
        self.assertEqual(len(m.catalog_targets(current)),51)
        self.assertEqual(len(m.checked_catalog({"products":[r for r in rows if r["id"] not in m.NEW_MODELS]})),24)
        with self.assertRaises(m.Blocked):
            m.checked_catalog({"products":rows[:-1]})
        with self.assertRaises(m.Blocked):
            m.checked_catalog({"products":rows+[rows[0]]})
        with self.assertRaises(m.Blocked):
            m.checked_catalog({"products":[{**r,"sku":"wrong"} if r["id"]=="inverter-victron-12-375" else r for r in rows]})
        with self.assertRaises(m.Blocked):
            m.checked_catalog({"products":[{**r,"offers":[{"merchant":"solar-import-cz"}]} if r["id"]=="inverter-victron-12-375" else r for r in rows]})
        self.assertTrue(m.model_name_qualified("Victron Energy 12V/230V 300W ph12/375",m.NEW_MODELS["inverter-victron-12-375"][1]))
        self.assertFalse(m.model_name_qualified("Victron Energy 24V/230V 300W ph24/375",m.NEW_MODELS["inverter-victron-12-375"][1]))


    def test_expanded_catalog_requires_all_five_and_ten_offers(self):
        rows=[]
        for pid,(sku,tokens) in m.CATALOG_MODELS.items():
            merchants=["battery-cz"] if pid in m.NEW_MODELS or pid=="inverter-rogerele-rep1500-24" else ["battery-cz","solar-import-cz"]
            row={"id":pid,"sku":sku,"offers":[{"merchant":merchant} for merchant in merchants]}
            if pid in m.BATTERY_MODELS:row.update(charge_limit_required=True,parallel_max_units=1)
            rows.append(row)
        rows.append({"id":"panel-dah-555","offers":[]})
        self.assertEqual(len(rows),35)
        current=m.checked_catalog({"products":rows})
        self.assertEqual(len(m.catalog_targets(current)),61)
        import json
        with patch.object(m,"read_source",return_value=json.dumps({"products":rows}).encode()) as reader:
            _,expanded=m.load_expanded()
            self.assertEqual(len(expanded),35)
            reader.assert_called_once_with(m.EXPANDED_REST,"application/json",m.MAX_REST)
        legacy=[r for r in rows if r["id"] not in m.BATTERY_MODELS]
        with patch.object(m,"read_source",return_value=json.dumps({"products":legacy}).encode()):
            with self.assertRaises(m.Blocked):m.load_expanded()
        with self.assertRaises(m.Blocked):
            m.checked_catalog({"products":[{**r,"parallel_max_units":2} if r["id"] in m.BATTERY_MODELS else r for r in rows]})
        with self.assertRaises(m.Blocked):
            m.checked_catalog({"products":[{**r,"offers":[{"merchant":"battery-cz"},{"merchant":"battery-cz"}]} if r["id"]=="battery-goowei-12-20" else r for r in rows]})
        self.assertTrue(m.model_name_qualified("GOOWEI ENERGY CNLFP250-12.8 250 Ah",m.BATTERY_MODELS["battery-goowei-12-250"][1]))
        self.assertFalse(m.model_name_qualified("GOOWEI ENERGY CNLFP250-25.6 250 Ah",m.BATTERY_MODELS["battery-goowei-12-250"][1]))
        self.assertFalse(m.model_name_qualified("GOOWEI ENERGY CNLFP200-12.8",m.BATTERY_MODELS["battery-goowei-12-20"][1]))


    def test_explicit_identifier_conflicts_never_refresh_a_quote(self):
        pid="inverter-victron-12-375"
        sku,tokens=m.CATALOG_MODELS[pid]
        source="https://www.battery.cz/example-375/"
        products={pid:{"id":pid,"sku":sku,"ean":"8719076045366",
            "manufacturer_part_number":"PIN121371200","offers":[{"merchant":"battery-cz","source_url":source}]}}
        targets=((pid,sku,"battery-cz",tokens,1),)
        base=xml_item(sku,"Victron Energy 12V/230V 300W ph12/375",source,"2623")
        def row(fields):
            return base.replace("</SHOPITEM>",fields+"</SHOPITEM>")
        for fields,expected in [
            ("","verified_feed_quote"),
            ("<EAN>8719076045366</EAN><MPN>PIN121371200</MPN>","verified_feed_quote"),
            ("<EAN>8719076045367</EAN>","explicit_identifier_conflict"),
            ("<MPN>PIN121371210</MPN>","explicit_identifier_conflict"),
            ("<EAN>8719076045366</EAN><GTIN>8719076045367</GTIN>","explicit_identifier_conflict"),
            ("<PRODUCTNO>seller-local</PRODUCTNO>","verified_feed_quote"),
        ]:
            with self.subTest(fields=fields):
                _,found=m.parse_exact_feed(("<SHOP>"+row(fields)+"</SHOP>").encode(),
                    products,"battery-cz","www.battery.cz",targets)
                result=found[pid]
                self.assertEqual(result["status"],expected)
                if expected=="explicit_identifier_conflict":
                    self.assertIsNone(result["price_czk"])
                    self.assertIsNone(result["availability"])
                    self.assertEqual(result["matching"]["explicit_identifier_conflict_count"],1)
        # One apparently correct record cannot hide a contradictory same-path revision.
        _,found=m.parse_exact_feed(("<SHOP>"+row("<EAN>8719076045366</EAN>")+
            row("<MPN>PIN121371210</MPN>")+"</SHOP>").encode(),products,
            "battery-cz","www.battery.cz",targets)
        self.assertEqual(found[pid]["status"],"explicit_identifier_conflict")
        self.assertIsNone(found[pid]["price_czk"])

    def test_runtime_age_measures_exact_live_cohort_without_fallback_dates(self):
        rows=[]
        for pid,(sku,tokens) in m.CATALOG_MODELS.items():
            merchants=["battery-cz"] if pid in m.NEW_MODELS or pid=="inverter-rogerele-rep1500-24" else ["battery-cz","solar-import-cz"]
            row={"id":pid,"sku":sku,"verified_at":"2026-12-08",
                 "offers":[{"merchant":merchant,"price_czk":100,"verified_at":"2026-11-07"} for merchant in merchants]}
            if pid in m.BATTERY_MODELS:row.update(charge_limit_required=True,parallel_max_units=1)
            rows.append(row)
        rows.append({"id":"panel-dah-555","availability":"discontinued"})
        rows[0]["offers"][0]["verified_at"]="2026-12-09"
        rows[1]["offers"][0].pop("verified_at")
        rows[2]["offers"][0]["verified_at"]="2026-11-14"
        rows[3]["offers"][0]["verified_at"]="2026-12-07"
        data={"products":rows,"bundle_deals":[{"id":"fixture","offers":[{"merchant":"battery-cz","price_czk":100,"verified_at":"2026-11-08"}]}]}
        now=datetime(2026,12,8,12,tzinfo=timezone.utc)
        with patch.object(m,"read_source") as reader:
            report=m.runtime_age_report(data,now)
            reader.assert_not_called()
        self.assertEqual(report["catalog_product_count"],35)
        self.assertEqual(report["authorized_feed_product_offer_count"],61)
        self.assertEqual(report["offer_count"],62)
        self.assertEqual(report["counts"],{"fresh":1,"expiring_soon":2,"stale":57,"unknown":1,"future_dated":1})
        queue=report["renewal_queue"]
        self.assertEqual(len(queue),61)
        self.assertEqual(len({(q["kind"],q["id"],q["merchant"]) for q in queue}),61)
        self.assertEqual(queue[0]["priority"],0)
        self.assertEqual([q["priority"] for q in queue],sorted(q["priority"] for q in queue))
        self.assertTrue(all(q["state"]!="fresh" for q in queue))
        self.assertTrue(all(q["other_age_current_offer_count"]==0 for q in queue if q["priority"]==0))
        self.assertEqual(report["record_age_coverage"]["records_with_offers"],35)
        self.assertEqual(report["record_age_coverage"]["records_with_age_current_offer"],3)
        self.assertEqual(report["record_age_coverage"]["records_without_age_current_offer"],32)
        self.assertEqual(report["record_age_coverage"]["records_with_only_expiring_soon_offers"],2)
        fixture=next(q for q in queue if q["id"]=="fixture")
        self.assertEqual(fixture["priority"],1)
        self.assertEqual(fixture["stale_from_utc_date"],"2026-12-09")
        unknown=next(q for q in queue if q["state"]=="unknown")
        self.assertIsNone(unknown["verified_at"])
        self.assertIsNone(unknown["age_days"])
        self.assertIsNone(unknown["stale_from_utc_date"])
        self.assertFalse(report["legacy_theme_health_comparable"])
        self.assertEqual(report["merchant_requests"],0)
        self.assertFalse(report["automatic_date_refresh"])
        self.assertNotIn("source_url",str(report))
        with self.assertRaises(m.Blocked):m.runtime_age_report({"products":rows[:-1],"bundle_deals":[]},now)
        data["bundle_deals"][0]["offers"]*=2
        with self.assertRaises(m.Blocked):m.runtime_age_report(data,now)

    def test_exact_kosun_dc48v_model(self):
        pid="inverter-kosun-48-3000"
        sku,tokens=m.CATALOG_MODELS[pid]
        source="https://www.battery.cz/kosun-menic-napeti-s-nabijeckou-dc48v-ac230v--3000w/"
        products={pid:{"id":pid,"sku":sku,"offers":[{"merchant":"battery-cz","source_url":source}]}}
        name="Kosun Měnič napětí výkon 3000W čistý sinus UPS DC48V/AC230V USB černo-zelený KOS3000-48"
        targets=((pid,sku,"battery-cz",tokens,1),)
        for label,expected in [(name,"verified_feed_quote"),(name.replace("DC48V","DC24V"),"exact_model_and_path_not_found"),(name.replace("KOS3000-48","KOS3000-24"),"exact_model_and_path_not_found")]:
            body=("<SHOP>"+xml_item(sku,label,source,"7990")+"</SHOP>").encode()
            _,found=m.parse_exact_feed(body,products,"battery-cz","www.battery.cz",targets)
            self.assertEqual(found[pid]["status"],expected)

    def test_manual_snapshot_triage_is_offline_and_never_renews_dates(self):
        rows=[]
        for pid,(sku,tokens) in m.CATALOG_MODELS.items():
            merchants=["battery-cz"] if pid in m.NEW_MODELS or pid=="inverter-rogerele-rep1500-24" else ["battery-cz","solar-import-cz"]
            row={"id":pid,"sku":sku,"offers":[{"merchant":seller,
                 "source_url":f"https://{m.FEEDS[seller][1]}/{sku}/",
                 "price_czk":100,"availability":"in_stock",
                 "verified_at":"2026-11-01"} for seller in merchants]}
            if pid in m.BATTERY_MODELS:row.update(charge_limit_required=True,parallel_max_units=1)
            rows.append(row)
        rows.append({"id":"panel-dah-555","availability":"discontinued"})
        data={"products":rows,"bundle_deals":[{"id":"fixture",
               "offers":[{"merchant":"battery-cz","price_czk":100,"verified_at":"2026-11-01"}]}]}
        battery=("<SHOP>"+xml_item("E8286","GOOWEI CNLFP100-25.6",
                 "https://www.battery.cz/E8286/","14690")+"</SHOP>").encode()
        solar=("<SHOP>"+xml_item("E8286","GOOWEI CNLFP100-25.6",
               "https://www.solar-import.cz/wrong/","14690")+"</SHOP>").encode()
        feeds={"battery-cz":battery,"solar-import-cz":solar}
        now=datetime(2026,12,9,8,tzinfo=timezone.utc)
        import copy
        baseline=copy.deepcopy(data)
        with patch.object(m,"read_source",side_effect=AssertionError("network forbidden")) as reader:
            report=m.manual_snapshot_triage(data,feeds,now)
            reader.assert_not_called()
        self.assertEqual(data,baseline)
        self.assertEqual(report["priority_zero_count"],62)
        self.assertEqual(report["priority_zero_exact_archived_candidates"],1)
        self.assertEqual(report["exact_archived_candidates"],1)
        self.assertEqual(report["merchant_requests"],0)
        self.assertFalse(report["release_authorized"])
        self.assertFalse(report["automatic_date_refresh"])
        self.assertFalse(report["catalog_snapshot_is_live_verified"])
        self.assertTrue(all(q["observed_at_utc"] is None for q in report["rows"]))
        self.assertTrue(all(s["merchant_export_generated_at"] is None for s in report["sources"].values()))
        self.assertEqual(next(q for q in report["rows"] if q["id"]=="fixture")["snapshot_status"],"bundle_requires_separate_evidence")
        matched=next(q for q in report["rows"] if q["snapshot_status"]=="exact_archived_candidate")
        self.assertEqual(matched["snapshot_price_czk"],14690)
        self.assertEqual(matched["verified_at"],"2026-11-01")
        self.assertNotIn("https://",str(report))
        with self.assertRaises(m.Blocked):m.manual_snapshot_triage(data,{"battery-cz":battery},now)
        with self.assertRaises(m.Blocked):m.manual_snapshot_triage(data,{**feeds,"battery-cz":b"<!DOCTYPE x><SHOP/>"},now)

    def test_manual_cli_invalid_arguments_do_not_start_network(self):
        with patch.object(m.sys,"argv",["tool","--manual-snapshot","only-one"]),patch.object(m,"read_source") as reader,patch("sys.stderr"):
            with self.assertRaises(SystemExit) as exc:m.main()
            self.assertEqual(exc.exception.code,2)
            reader.assert_not_called()

if __name__=="__main__":unittest.main()
