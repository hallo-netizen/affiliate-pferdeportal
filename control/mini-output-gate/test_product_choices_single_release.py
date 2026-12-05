"""MINI product choices: single existing release; synthetic data, no user exports."""
import copy
import json
import tempfile
import unittest
from pathlib import Path
from mini_release_gate import init, write
from mini_single_release import run, RELEASE_DIR, RELEASE_NAME
from test_mini_single_release import base_source, stage


class ProductMiniSingleFileRegression(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        self.ws = self.root / "work"
        self.src = base_source()
        self.src["product_catalog_contract"] = "TXE_MINI_PRODUCT_CATALOG_V1"
        self.src["product_catalog"] = [
            {"id": 990170, "title": "Renkforce Dummy-Kamera", "source": "idealo_product_feed_v1"}
        ]
        self.src["existing_wordpress_and_plan_inventory"] = [
            {"id": 990970, "source": "WORDPRESS", "type": "post",
             "title": "Kameraattrappe für außen auswählen"},
            {"id": 123456, "source": "WORDPRESS", "type": "post",
             "title": "Vorhandener identischer Beitrag"}
        ]
        raw = self.root / "ORIGINAL_MINI.json"
        write(raw, self.src)
        init(raw, self.ws)

    def complete(self, *, match=True, wrong_id=False):
        write(self.ws / "CATEGORY.json", stage(self.src, "CATEGORY", [
            {"route":"FACH","category_slug":"test-cat","article_type":"FAQ"}]*3))
        choice = {"id": 990170 if not wrong_id else 991234,
                  "title":"Renkforce Dummy-Kamera","source":"idealo_product_feed_v1"}
        editorial = stage(self.src,"EDITORIAL",[
            {"box":"FREI","intent_summary":"synthetic QA","matched_ref":"","reason":"","product_choices":[choice]},
            {"box":"BELEGT","intent_summary":"","matched_ref":"WORDPRESS:123456","reason":"","product_choices":[]},
            {"box":"KLAERUNG","intent_summary":"","matched_ref":"","reason":"synthetic uncertainty","product_choices":[]}
        ])
        editorial["existing_article_products"] = [
            {"article_id":990970,"article_title":"Kameraattrappe für außen auswählen",
             "choices":[choice] if match else [],
             "status":"MATCH" if match else "UNCLEAR",
             "reason":"existing WordPress editorial selection"}
        ]
        write(self.ws / "EDITORIAL.json", editorial)
        write(self.ws / "TITLE.json", stage(self.src,"TITLE",[
            {"approved_title":"Was brauchen Pferde im Winter?"},
            {"approved_title":""},{"approved_title":""}
        ]))

    def test_existing_and_new_product_in_exactly_one_signed_json(self):
        self.complete()
        report = run(self.ws)
        self.assertEqual(report["status"],"FREIGEGEBEN",report)
        files = sorted(x.name for x in (self.ws / RELEASE_DIR).iterdir())
        self.assertEqual(files,[RELEASE_NAME,"NACHWEIS.json"])
        payload = json.loads((self.ws / RELEASE_DIR / RELEASE_NAME).read_text())
        self.assertEqual(payload["item_count"],3)
        self.assertEqual(payload["decisions"][0]["editorial"]["product_choices"][0]["id"],990170)
        self.assertEqual(payload["existing_article_products"][0]["choices"][0]["id"],990170)
        self.assertTrue(payload["release"]["finished"])
        self.assertEqual(run(self.ws)["status"],"FREIGEGEBEN")

    def test_wrong_product_id_does_not_release(self):
        self.complete(wrong_id=True)
        report = run(self.ws)
        self.assertNotEqual(report["status"],"FREIGEGEBEN")
        self.assertFalse((self.ws/RELEASE_DIR).exists())

    def test_deny_product_for_locked_nonfree_article(self):
        self.complete()
        d = json.loads((self.ws/"EDITORIAL.json").read_text())
        d["items"][1]["product_choices"] = [d["items"][0]["product_choices"][0]]
        write(self.ws/"EDITORIAL.json",d)
        report=run(self.ws)
        self.assertNotEqual(report["status"],"FREIGEGEBEN")
        self.assertFalse((self.ws/RELEASE_DIR).exists())


if __name__ == "__main__":
    unittest.main()
