from pathlib import Path
from playwright.sync_api import sync_playwright
rows=[]
Path('/tmp/nav-proof').mkdir(exist_ok=True)
with sync_playwright() as p:
    b=p.chromium.launch()
    page=b.new_page()
    page.route('http://**/*',lambda route:route.abort())
    page.route('https://**/*',lambda route:route.abort())
    for theme in ['1.2.6','1.2.13']:
        for n in [0,1,2]:
            old=Path(f'/tmp/nav-{theme}-826-{n}.html').read_text()
            new=Path(f'/tmp/nav-{theme}-827-{n}.html').read_text()
            for w in [1440,1024,768,390,320]:
                page.set_viewport_size({'width':w,'height':1000})
                page.set_content(old,wait_until='domcontentloaded')
                selector='.post--single > .post-navbar'
                nav=page.locator(selector)
                assert nav.count()==1 and nav.is_visible(),(theme,n,w,'old failure not reproduced')
                assert page.locator(selector+' .post-navbar__link a').count()==(2 if n==1 else 1)
                old_links=page.locator('.post--single a').evaluate_all("els=>els.map(e=>e.getAttribute('href'))")
                if n==1 and w in [390,1440]:
                    page.locator('.post--single').screenshot(path=f'/tmp/nav-proof/{theme}-{w}-vorher.png')
                page.set_content(new,wait_until='domcontentloaded')
                nav=page.locator(selector)
                assert nav.count()==1 and not nav.is_visible(),(theme,n,w,'new nav visible')
                assert nav.evaluate("(e)=>getComputedStyle(e).display")=='none'
                assert nav.evaluate("(e)=>e.getBoundingClientRect().height")==0
                assert page.locator('.hd-article-related-v150817').is_visible()
                assert page.get_by_text('EditorialLinkFixture',exact=True).is_visible()
                assert page.locator('.post__tags').is_visible()
                assert page.locator('nav.pagination').is_visible()
                assert page.locator('.footer-navbar').is_visible()
                assert page.locator('.post--single a').evaluate_all("els=>els.map(e=>e.getAttribute('href'))")==old_links
                if n==1 and w in [390,1440]:
                    page.locator('.post--single').screenshot(path=f'/tmp/nav-proof/{theme}-{w}-nachher.png')
                page.locator('#hd003-listinghive-adjacent-navigation-v150827').evaluate('(e)=>e.remove()')
                assert nav.is_visible(),(theme,n,w,'causal control failed')
                rows.append(f'{theme} | {n} | {w} | old visible / new hidden / other links unchanged / style removed visible')
                print('POSITIVE_NEGATIVE_PASS',rows[-1])
    b.close()
assert len(rows)==30
Path('/tmp/nav-proof/PRUEFPROTOKOLL.txt').write_text('\n'.join(rows)+'\n30/30 PASS\nOriginal ListingHive templates, real WordPress. Production theme version/access not established.')
print('REAL_THEME_BROWSER_CASES_PASS',len(rows))
