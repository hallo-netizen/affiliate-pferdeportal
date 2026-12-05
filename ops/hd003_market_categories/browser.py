from playwright.sync_api import sync_playwright
from pathlib import Path
import json
js=Path('/tmp/hd003_150832/affiliate-portal-template-kit/assets/hd-market-live-v150831.js').read_text()
response=json.loads(Path('/tmp/hd003-market-category-response.json').read_text())
with sync_playwright() as p:
 b=p.chromium.launch()
 page=b.new_page()
 page.route('https://example.test/ajax',lambda r:r.fulfill(json=response))
 page.route('https://example.test/',lambda r:r.fulfill(body='<form data-hd-market-search><input name="s"><button>Suchen</button><div class="hd-market-suggest-v150831" hidden></div></form>',content_type='text/html'))
 page.goto('https://example.test/')
 page.evaluate("window.hdMarketAjax={endpoint:'https://example.test/ajax',nonce:'test'}")
 page.add_script_tag(content=js)
 page.locator('input[name=s]').fill('bogen')
 panel=page.locator('.hd-market-suggest-v150831')
 panel.locator('a[href="/anzeigen-kategorie/43"]').wait_for()
 assert panel.locator('a[href="/anzeige/1"]').is_visible()
 assert panel.locator('a').count()==2
 print('PASS unchanged browser AJAX renders real PHP category and listing links')
 b.close()
