# Mobil: zbalené filtre Filter / Kasíno / Zoradiť (bez fixtúry, číta aktuálne ponuky)
from playwright.sync_api import sync_playwright
import re,os
raw=open(os.path.expanduser('~/.skauth')).read(); m=re.search(r'user\s*=\s*"?([^:"]+):([^"\n]*)"?',raw)
U='https://dev.sk-casina.sk/kalendar-free-spiny-dnes/'
F=0
def ok(c,t):
    global F; print(('OK   ' if c else 'CHYBA')+'  '+t); F+=(not c)
VIS='els=>els.filter(e=>e.offsetParent!==null)'
with sync_playwright() as p:
    b=p.chromium.launch()
    for w in (320,390):
        c=b.new_context(viewport={'width':w,'height':800},is_mobile=True,has_touch=True,http_credentials={'username':m.group(1),'password':m.group(2)})
        c.add_cookies([{'name':'sk_consent','value':'a0n0','domain':'dev.sk-casina.sk','path':'/'}])
        pg=c.new_page(); pg.goto(U,wait_until='load',timeout=90000); pg.wait_for_selector('#skk'); pg.wait_for_timeout(1200)
        sw=pg.evaluate('document.documentElement.scrollWidth')
        ok(sw<=w,'%dpx: bez vodorovného posunu (scrollWidth %d)'%(w,sw))
        if w==320: c.close(); continue
        ok(pg.is_visible('.skk-ftoggle') and not pg.is_visible('.skk-fgroup'),'tlačidlo Filter viditeľné, typy ponúk zbalené')
        ok(not pg.is_visible('.skk-bar'),'lišta kategórií (Všetko/Free spiny/Súťaže) na mobile skrytá')
        px=pg.query_selector('.skk-hero-txt h1+p'); ph=px.bounding_box()['height']
        ok(ph<=110 and pg.is_visible('.skk-pmore'),'perex skrátený na 3 riadky (%dpx) s „Zobraziť viac“'%ph)
        full=pg.eval_on_selector('.skk-hero-txt h1+p','e=>e.textContent')
        ok('aktualizovanom' in full,'celý text perexu ostáva v HTML (pre Google)')
        pg.click('.skk-pmore'); pg.wait_for_timeout(150)
        ok(px.bounding_box()['height']>ph and pg.get_attribute('.skk-pmore','aria-expanded')=='true','„Zobraziť viac“ rozbalí celý perex')
        pg.click('.skk-ftoggle'); pg.wait_for_timeout(200)
        cat=pg.query_selector('.skk-fgroup [data-skk]:not([data-skk="all"])'); ck=cat.get_attribute('data-skk'); cat.click(); pg.wait_for_timeout(250)
        secs=pg.eval_on_selector_all('[data-skk-sec]','els=>els.filter(e=>!e.hidden).map(e=>e.dataset.skkSec)')
        ok(secs==[ck] and pg.inner_text('.skk-ftoggle i').strip()=='1' and not pg.is_visible('.skk-fgroup'),'kategória „%s“ z panelu: zobrazená len jej sekcia, štítok 1, panel zbalený'%ck)
        pg.click('.skk-ftoggle'); pg.click('.skk-fgroup [data-skk="all"]'); pg.wait_for_timeout(200)
        h=pg.eval_on_selector('.skk-filters','e=>Math.round(e.getBoundingClientRect().height)')
        ok(h<=60,'riadok filtrov zaberá %dpx'%h)
        for s in ('.skk-ftoggle','[data-skk-casino]','[data-skk-sort]'):
            bh=pg.eval_on_selector(s,'e=>e.getBoundingClientRect().height')
            ok(bh>=44,'%s: dotyková plocha %dpx'%(s,bh))
        pg.click('.skk-ftoggle'); pg.wait_for_timeout(250)
        ok(pg.get_attribute('.skk-ftoggle','aria-expanded')=='true' and pg.is_visible('.skk-fgroup'),'Filter otvorí typy ponúk (aria-expanded=true)')
        chip=pg.query_selector('[data-skk-sub]:not([data-skk-sub=""]):not([disabled])')
        sub=chip.get_attribute('data-skk-sub'); chip.click(); pg.wait_for_timeout(250)
        subs=pg.eval_on_selector_all('.skk-item',VIS+'.map(e=>e.dataset.subs||"")')
        ok(len(subs)>0 and all(sub in s.split() for s in subs),'typ „%s“: %d viditeľných ponúk, všetky toho typu'%(sub,len(subs)))
        ok(not pg.is_visible('.skk-fgroup') and pg.get_attribute('.skk-ftoggle','aria-expanded')=='false','po výbere sa panel zbalí')
        ok(pg.inner_text('.skk-ftoggle i').strip()=='1' and 'Filter:' in (pg.get_attribute('.skk-ftoggle','aria-label') or ''),'štítok „1“ a aria-label s názvom typu')
        opts=pg.eval_on_selector_all('[data-skk-casino] option','os=>os.map(o=>o.value).filter(Boolean)')
        pg.select_option('[data-skk-casino]',opts[0]); pg.wait_for_timeout(200)
        ok(pg.eval_on_selector('[data-skk-casino]','e=>e.closest(".skk-select").classList.contains("is-set")'),'Kasíno vybrané → zvýraznené')
        pg.select_option('[data-skk-sort]','az'); pg.wait_for_timeout(200)
        ok(pg.eval_on_selector('[data-skk-sort]','e=>e.closest(".skk-select").classList.contains("is-set")'),'Zoradiť zmenené → zvýraznené')
        if pg.is_visible('[data-skk-reset]'):
            pg.click('[data-skk-reset]')
        else:
            pg.click('.skk-ftoggle'); pg.click('[data-skk-sub=""]'); pg.select_option('[data-skk-casino]','')
        pg.wait_for_timeout(250)
        ok(pg.eval_on_selector('[data-skk-casino]','e=>e.value')=='' and pg.inner_text('.skk-ftoggle i').strip()=='','reset: kasíno aj typ prázdne, štítok zmizol')
        c.close()
    c=b.new_context(viewport={'width':1366,'height':800},http_credentials={'username':m.group(1),'password':m.group(2)})
    pg=c.new_page(); pg.goto(U,wait_until='load',timeout=90000); pg.wait_for_selector('#skk')
    ok(not pg.is_visible('.skk-ftoggle') and pg.is_visible('.skk-fgroup') and pg.is_visible('.skk-select > span'),'desktop: bez tlačidla Filter, typy aj popisky viditeľné ako predtým')
    b.close()
print('CHYBY:',F)
