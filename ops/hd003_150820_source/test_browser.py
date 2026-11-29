from pathlib import Path
from playwright.sync_api import sync_playwright
from urllib.parse import quote
import itertools
css=Path('/tmp/hd009-frontend.css').read_text()
image='data:image/svg+xml,'+quote('<svg xmlns="http://www.w3.org/2000/svg" width="96" height="180"><rect width="96" height="180" fill="#d7c3aa"/></svg>')
title='Kidzroom Nostalgia Kinderrucksack Flugzeuge beige – lange Produktbezeichnung'
def native(i,multi=False):
    link='span' if multi else 'a'
    attr='' if multi else f' href="https://example.org/product-{i}" rel="sponsored nofollow"'
    buttons=f'<span class="ppar-article-product-cta">Bei idealo vergleichen</span>' if not multi else '<span class="ppar-article-product-actions"><a class="ppar-article-product-offer-button" href="https://example.org/amazon">Bei Amazon ansehen</a><a class="ppar-article-product-offer-button" href="https://example.org/idealo">Bei idealo vergleichen</a></span>'
    return f'<div class="ppar-article-product-card"><{link} class="ppar-article-product-link{" ppar-article-product-link--multi" if multi else ""}"{attr}><span class="ppar-article-product-media"><img class="ppar-article-product-image" src="{image}"></span><span class="ppar-article-product-body"><strong class="ppar-article-product-title">{title}</strong><span class="ppar-article-product-meta"><strong class="ppar-article-product-price">49.45 EUR</strong><span class="ppar-article-product-availability">available</span></span>{buttons}</span></{link}></div>'
def generic(i):
    return f'<div class="ppar-affiliate-slot ppar-slot-post_bottom_products" data-ppar-slot="post_bottom_products"><div class="ppar-affiliate-content"><a class="ppar-banner-link" href="https://example.org/product-{i}" rel="sponsored nofollow"><span class="ppar-banner-image-wrap"><img class="ppar-banner-image" src="{image}"></span><span class="ppar-banner-text"><strong class="ppar-banner-title">{title}</strong><span class="ppar-banner-meta"><strong class="ppar-banner-price">49.45 EUR</strong><span class="ppar-banner-availability">available</span></span><span class="ppar-banner-button">Bei idealo vergleichen</span></span></a></div></div>'
def markup(kind,count):
    if kind=='generic':return ''.join(generic(i) for i in range(count))
    return f'<section class="ppar-article-product-block" data-ppar-product-count="{count}"><div class="ppar-article-product-grid ppar-article-product-count-{count}">'+''.join(native(i,kind=='multi') for i in range(count))+'</div></section>'
geometry="""()=>{const p=document.querySelector('.hd-article-products-v150817'),side=document.querySelector('.hd-article-sidebar-v150804'),reading=document.querySelector('.hd-article-reading-v150804');const r=e=>e.getBoundingClientRect();const cards=[...p.querySelectorAll('.ppar-article-product-link,.ppar-banner-link')].map(c=>{const m=c.querySelector('.ppar-article-product-media,.ppar-banner-image-wrap'),b=c.querySelector('.ppar-article-product-body,.ppar-banner-text'),t=c.querySelector('.ppar-article-product-title,.ppar-banner-title'),bt=[...c.querySelectorAll('.ppar-article-product-cta,.ppar-banner-button,.ppar-article-product-offer-button')];return {x:r(c).x,y:r(c).y,bottom:r(c).bottom,width:r(c).width,mediaW:r(m).width,bodyW:r(b).width,titleW:r(t).width,vertical:r(b).top>=r(m).bottom-1,buttons:bt.map(e=>({w:r(e).width,h:r(e).height,color:getComputedStyle(e).backgroundColor,href:e.closest('a')?.getAttribute('href')||''})),overflow:c.scrollWidth>c.clientWidth+2,links:[...c.querySelectorAll('a[href]')].map(e=>e.getAttribute('href')).concat(c.matches('a[href]')?[c.getAttribute('href')]:[])}});return {cards,side:side.contains(p),reading:reading.contains(p),pageOverflow:document.documentElement.scrollWidth>innerWidth+1,box:getComputedStyle(p).backgroundColor}}"""
def setup(page,version):
    page.goto(f'file:///tmp/hd003-{version}.html')
    page.add_style_tag(content=css)
def load(page,kind,count):
    page.evaluate("""html=>{let p=document.querySelector('.hd-article-products-v150817');p.innerHTML='<h2>Passende Produkte</h2>'+html;}""",markup(kind,count))
    return page.evaluate(geometry)
with sync_playwright() as p:
    b=p.chromium.launch()
    page=b.new_page()
    page.route('https://**/*',lambda r:r.abort())
    page.set_viewport_size({'width':1024,'height':900})
    setup(page,'150819')
    before=load(page,'generic',1)
    print('BEFORE ORIGINAL 1.50.819',before)
    assert not before['cards'][0]['vertical'] or before['cards'][0]['bodyW']<before['cards'][0]['width']*.65, 'Original horizontal failure not reproduced'
    setup(page,'150820')
    after=load(page,'generic',1)
    print('AFTER 1.50.820',after)
    assert after['cards'][0]['vertical'] and after['cards'][0]['bodyW']>after['cards'][0]['width']*.85
    assert before['cards'][0]['links']==after['cards'][0]['links'] and before['box']==after['box']
    n=0
    for w,kind,count in itertools.product([1440,1024,900,768,767,390,360],['native','multi','generic'],[1,2,3]):
        page.set_viewport_size({'width':w,'height':900})
        page.mouse.move(0,0)
        d=load(page,kind,count)
        page.wait_for_timeout(30)
        d=page.evaluate(geometry)
        assert len(d['cards'])==count and not d['pageOverflow'],(w,kind,count,d)
        assert d['side']==(w>=768) and d['reading']==(w<768),(w,kind,count,d)
        for i,c in enumerate(d['cards']):
            assert c['vertical'] and c['bodyW']>=c['width']*.85 and c['titleW']>=c['bodyW']*.68 and c['titleW']>=95 and not c['overflow'],(w,kind,count,c)
            assert c['links'] and all(v['w']>=85 and v['h']<=85 and v['color']=='rgb(0, 119, 125)' and v['href'] for v in c['buttons']),(w,kind,count,c)
            if i:assert abs(c['x']-d['cards'][0]['x'])<2 and c['y']>=d['cards'][i-1]['bottom']-1,(w,kind,count,d)
        n+=1
        print('PASS',w,kind,count)
    print('PRODUCT MATRIX PASS',n)
    b.close()
