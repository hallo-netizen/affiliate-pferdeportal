from playwright.sync_api import sync_playwright
from pathlib import Path
with sync_playwright() as p:
 b=p.chromium.launch()
 page=b.new_page(viewport={'width':1440,'height':900})
 page.route('https://**/*',lambda r:r.abort())
 page.goto('file:///tmp/hd003-order.html')
 selectors=['.hd-article-products-v150817','.hd-article-affiliate-v150816','.hd-article-market-v150829','.hd-article-related-v150817']
 for w in [1440,1024,768,767,390,1440]:
  page.set_viewport_size({'width':w,'height':900})
  page.wait_for_function("""(mobile)=>document.querySelector('.hd-article-products-v150817').parentElement.classList.contains(mobile?'hd-article-reading-v150804':'hd-article-sidebar-v150804')""",arg=w<768)
  positions=[page.locator(s).first.bounding_box()['y'] for s in selectors]
  assert positions==sorted(positions),(w,positions)
  assert all(page.locator(s).count()==1 for s in selectors)
  print('ORDER PASS',w,positions)
 b.close()
