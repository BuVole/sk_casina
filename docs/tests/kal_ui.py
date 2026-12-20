from playwright.sync_api import sync_playwright
import re,os
raw=open(os.path.expanduser('~/.skauth')).read(); m=re.search(r'user\s*=\s*"?([^:"]+):([^"\n]*)"?',raw)
U='https://dev.sk-casina.sk/kalendar-free-spiny-dnes/'
F=0
def ok(c,t):
    global F; print(('OK   ' if c else 'CHYBA')+'  '+t); F+= (not c)
with sync_playwright() as p:
    b=p.chromium.launch()
    def ctx(perm):
        c=b.new_context(viewport={'width':390,'height':844},is_mobile=True,http_credentials={'username':m.group(1),'password':m.group(2)},permissions=perm)
        pg=c.new_page()
        for i in range(3):
            try: pg.goto(U,wait_until='domcontentloaded',timeout=60000); pg.wait_for_selector('#skk',timeout=20000); pg.wait_for_load_state('load',timeout=60000); pg.wait_for_timeout(1500); break
            except Exception: pg.wait_for_timeout(2000)
        pg.evaluate('document.getElementById("sk-consent").hidden=true')
        return pg
    pg=ctx(['clipboard-read','clipboard-write'])
    code=pg.query_selector('.skk-code')
    ok(code and code.get_attribute('data-code')=='ABC123','promo kód „#ABC123,“ → tlačidlo kopíruje iba ABC123')
    ok('ABC123,' not in (code.inner_text() if code else '') and ', a získaš' in pg.inner_text('#skk'),'čiarka ostáva v texte za tlačidlom')
    code.click(); pg.wait_for_timeout(400)
    ok(pg.evaluate('navigator.clipboard.readText()')=='ABC123','schránka obsahuje ABC123')
    pg.wait_for_timeout(400)
    ok('skopírovaný' in pg.inner_text('.skk-live'),'oznámenie pre čítačku: kód skopírovaný')
    # prázdny stav pre aktívnu záložku: Go4Games má bonus, ale žiadne free spiny
    pg.click('[data-skk="free-spiny"]')
    ok(pg.get_attribute('[data-skk="free-spiny"]','aria-pressed')=='true' and pg.get_attribute('[data-skk="all"]','aria-pressed')=='false','aktívna záložka má aria-pressed=true')
    pg.select_option('[data-skk-casino]','go4games'); pg.wait_for_timeout(200)
    ok(pg.is_visible('.skk-none'),'Free spiny + Go4Games (má len bonus): zobrazí sa prázdny stav s „Zrušiť filtre“')
    pg.click('[data-skk-reset]'); pg.wait_for_timeout(200)
    ok(not pg.is_visible('.skk-none') and pg.eval_on_selector('[data-skk-casino]','e=>e.value')=='','Zrušiť filtre: ponuky späť, výber kasína prázdny')
    pg.click('[data-skk="all"]'); pg.select_option('[data-skk-casino]','go4games'); pg.wait_for_timeout(200)
    vis=pg.eval_on_selector_all('.skk-item','els=>els.filter(e=>e.offsetParent!==null).length')
    ok(vis>=1 and not pg.is_visible('.skk-none'),'Všetko + Go4Games: %d ponuky viditeľné'%vis)
    # zoradenie a viac ako 6 položiek
    pg.select_option('[data-skk-casino]',''); pg.select_option('[data-skk-sort]','az'); pg.wait_for_timeout(200)
    t=pg.eval_on_selector_all('[data-skk-sec="free-spiny"] .skk-item','els=>els.filter(e=>e.offsetParent!==null).map(e=>e.dataset.title)')
    ok(t==sorted(t,key=lambda x:x) or len(t)<2,'zoradenie Názov A–Z v sekcii free spiny (%d položiek)'%len(t))
    # klávesnica
    pg.focus('[data-skk="bonus"]'); pg.keyboard.press('Enter'); pg.wait_for_timeout(150)
    ok(pg.get_attribute('[data-skk="bonus"]','aria-pressed')=='true','záložka sa prepne klávesom Enter')
    # zamietnutá schránka
    pg2=ctx([])
    pg2.evaluate('Object.defineProperty(navigator,"clipboard",{value:{writeText:()=>Promise.reject(new Error("denied"))}})')
    pg2.click('.skk-code'); pg2.wait_for_timeout(500)
    ok('Označené' in pg2.inner_text('.skk-code') and pg2.evaluate('getSelection().toString()')=='ABC123','zamietnutá schránka: kód označený na ručné kopírovanie')
    ok('ručne' in pg2.inner_text('.skk-live'),'oznámenie pre čítačku pri zamietnutí')
    # čas kontroly
    ok(re.search(r'Naposledy aktualizované: \d', pg.inner_text('.skk-checked')) is not None,'namiesto „denne o 9:00“: čas poslednej úpravy – '+pg.inner_text('.skk-checked'))
    b.close()
print('VÝSLEDOK:', 'všetko OK' if not F else '%d chýb'%F)
