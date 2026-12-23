import unittest
from scripts import solar_ctek1676_cta_release as c
class TestCTEKRelease(unittest.TestCase):
    def test_scope(self):
        self.assertEqual(c.SLUG,'/ctek-mxs-5-0-recenze/')
        self.assertEqual(c.w.SITE+c.SLUG,'https://solar-expert.cz/ctek-mxs-5-0-recenze/')
        self.assertEqual(c.BASELINE,'c80e08db9af419d251fec2c63ca04137a0f295790b13cbbfa59f879a50562c9c')
        self.assertEqual(c.VIDEO,'https://www.youtube.com/watch?v=L1-H9rjhMbU')
    def test_base_keys(self):
        self.assertEqual(c.base_keys('https://ehub.cz/system/scripts/click.php?a_aid=a&a_bid=b'),{'a_aid':['a'],'a_bid':['b']})
        for url in ('https://evil.example/system/scripts/click.php?a_aid=a&a_bid=b',
                    'https://ehub.cz/system/scripts/click.php?a_aid=a&a_bid=b&a_bid=c',
                    'https://ehub.cz/system/scripts/click.php?a_aid=a&a_bid=b&desturl=https://evil.example',
                    'https://ehub.cz:443/system/scripts/click.php?a_aid=a&a_bid=b'):
            with self.assertRaises(c.w.Blocked):c.base_keys(url)
if __name__=='__main__':unittest.main()
