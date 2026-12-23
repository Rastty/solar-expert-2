import unittest
from unittest.mock import patch,MagicMock
from urllib.error import URLError,HTTPError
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
    def test_public_get_retry_only(self):
        url=c.w.SITE+c.SLUG
        response=MagicMock()
        response.__enter__.return_value=response
        response.status=200;response.url=url;response.headers={'Content-Type':'text/html'}
        response.read.return_value=b'<html>ok</html>'
        with patch.object(c.w.request,'build_opener') as opener,patch.object(c.time,'sleep'):
            opener.return_value.open.side_effect=[URLError('transient'),response]
            self.assertEqual(c.read_public_exact(url),'<html>ok</html>')
            self.assertEqual(opener.return_value.open.call_count,2)
            self.assertTrue(all(call.args[0].get_method()=='GET' for call in opener.return_value.open.call_args_list))
        with patch.object(c.w.request,'build_opener') as opener:
            opener.return_value.open.side_effect=HTTPError(url,403,'denied',{},None)
            with self.assertRaises(HTTPError):c.read_public_exact(url)
            self.assertEqual(opener.return_value.open.call_count,1)
        with patch.object(c.w.request,'build_opener') as opener,patch.object(c.time,'sleep'):
            opener.return_value.open.side_effect=URLError('transient')
            with self.assertRaises(URLError):c.read_public_exact(url)
            self.assertEqual(opener.return_value.open.call_count,2)
        with self.assertRaises(c.w.Blocked):c.read_public_exact('https://ehub.cz/')
        for path in ('/','/solarni-sestava-na-chatu/'):
            control=c.w.SITE+path+'?solar_panel_dimensions_offers_probe=20261129'
            response.url=control
            with patch.object(c.w.request,'build_opener') as opener,patch.object(c.time,'sleep'):
                opener.return_value.open.side_effect=[URLError('transient'),response]
                self.assertEqual(c.read_public_exact(control),'<html>ok</html>')
                self.assertEqual(opener.return_value.open.call_count,2)
        with self.assertRaises(c.w.Blocked):c.read_public_exact(c.w.SITE+'/unrelated/')
if __name__=='__main__':unittest.main()
