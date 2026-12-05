from playwright.sync_api import sync_playwright
from pathlib import Path
js=Path('/tmp/hd003_150831/affiliate-portal-template-kit/assets/hd-market-live-v150831.js').read_text()
with sync_playwright() as p:
 b=p.chromium.launch()
 page=b.new_page()
 requests=[]
 def route(r):
  requests.append(r.request.post_data)
  r.fulfill(json={'success':True,'data':{'html':'<a href="/anzeige/1">Bogen</a>'}})
 page.route('https://example.test/ajax',route)
 page.route('https://example.test/',lambda r:r.fulfill(body='<form><input id="global"></form><form data-hd-market-search><input name="s"><input name="_category" value="42"><button>Suchen</button><div class="hd-market-suggest-v150831" hidden></div></form>',content_type='text/html'))
 page.goto('https://example.test/')
 page.evaluate("window.hdMarketAjax={endpoint:'https://example.test/ajax',nonce:'test'}")
 page.add_script_tag(content=js)
 page.locator('#global').fill('bogen')
 page.wait_for_timeout(350)
 assert not requests
 field=page.locator('input[name=s]');panel=page.locator('.hd-market-suggest-v150831')
 field.fill('b');page.wait_for_timeout(350);assert not requests and panel.is_hidden()
 field.fill('bogen');panel.locator('a').wait_for()
 assert len(requests)==1 and 'category=42' in requests[0] and 'action=hd_market_search_v150831' in requests[0]
 field.press('Escape');assert panel.is_hidden()
 field.fill('');assert panel.is_hidden()
 print('PASS actual Hab-derived JS: global isolation, min length, scoped AJAX, visible links, Escape and clear')
 b.close()
