from pathlib import Path
import json
from playwright.sync_api import sync_playwright
asset=json.loads(Path('/tmp/hd003-market-hero.json').read_text())['asset']
image=Path('/tmp/hd003_150833/affiliate-portal-template-kit')/asset
url='https://hobby-depot.de/wp-content/plugins/affiliate-portal-template-kit/'+asset
with sync_playwright() as p:
 b=p.chromium.launch()
 page=b.new_page()
 page.route('https://**/*',lambda r:r.fulfill(path=image) if r.request.url==url else r.abort())
 page.goto('file:///tmp/hd003-market-fixture.html')
 for w in [1440,1024,768,767,390,360,1440]:
  page.set_viewport_size({'width':w,'height':900})
  page.locator('.hd-market-link-v150829 img').scroll_into_view_if_needed()
  page.wait_for_function("document.querySelector('.hd-market-link-v150829 img').naturalWidth>0")
  d=page.evaluate("""()=>{const q=s=>document.querySelector(s),r=s=>q(s).getBoundingClientRect();return {count:document.querySelectorAll('.hd-article-market-v150829').length,market:r('.hd-article-market-v150829').toJSON(),reading:r('.hd-article-reading-v150804').toJSON(),img:r('.hd-market-link-v150829 img').toJSON(),url:q('.hd-market-link-v150829').href,source:q('.hd-market-link-v150829 img').src}}""")
  assert d['count']==1 and d['url'].endswith('/anzeigenmarkt/') and d['source']==url and d['img']['width']>0,d
  assert (d['market']['left']>=d['reading']['right']-1 if w>=768 else d['market']['top']>=d['reading']['bottom']-1),(w,d)
  print('BROWSER PASS',w,d['url'],d['source'])
 b.close()
