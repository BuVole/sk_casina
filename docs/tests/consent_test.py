from playwright.sync_api import sync_playwright
import re,os,json
raw=open(os.path.expanduser('~/.skauth')).read(); m=re.search(r'user\s*=\s*"?([^:"]+):([^"\n]*)"?',raw)
U='https://dev.sk-casina.sk/kalendar-free-spiny-dnes/'
fails=0
def ok(c,msg):
    global fails
    print(('OK   ' if c else 'CHYBA')+'  '+msg)
    if not c: fails+=1
ext=[]
with sync_playwright() as p:
    b=p.chromium.launch()
    def prof():
        c=b.new_context(viewport={'width':390,'height':844},is_mobile=True,http_credentials={'username':m.group(1),'password':m.group(2)})
        c.on('request',lambda r: ext.append(r.url) if re.search(r'googletagmanager|google-analytics|onesignal\.com',r.url) else None)
        return c
    def go(pg):
        for i in range(4):
            try:
                pg.goto(U,wait_until='domcontentloaded',timeout=60000)
                if pg.query_selector('#sk-consent-cfg'): return
            except Exception: pass
            pg.wait_for_timeout(2000)
        raise SystemExit('dev nedostupný')
    def ck(c):
        return {x['name']:x['value'] for x in c.cookies()}
    def log(pg): return pg.evaluate('window.skConsentLog||[]')
    def vis(pg): return pg.evaluate('!document.getElementById("sk-consent").hidden')
    c1=prof(); c2=prof()
    p1=c1.new_page(); go(p1)
    ok(vis(p1) and log(p1)==[] and 'sk_consent' not in ck(c1),'P1 prvá návšteva: lišta viditeľná, nič sa nenačítalo, bez cookie súhlasu')
    p1.click('[data-sk-consent="a0n0"]')
    ok(ck(c1).get('sk_consent')=='a0n0' and not vis(p1) and not [x for x in log(p1) if x.startswith('dry-load')],'P1 odmietnutie: a0n0, lišta skrytá, nič sa nenačítalo')
    p2=c2.new_page(); go(p2)
    ok(vis(p2) and log(p2)==[],'P2 prvá návšteva tej istej URL: voľba P1 ho neovplyvnila')
    p2.click('[data-sk-consent-set]'); p2.check('#sk-consent [name=a]'); p2.click('[data-sk-consent-save]')
    ok(ck(c2).get('sk_consent')=='a1n0' and 'dry-load:sk-ga' in log(p2) and 'dry-load:sk-onesignal' not in log(p2),'P2 dielčí súhlas (len analytika): GA áno, OneSignal nie')
    go(p2)
    ok(log(p2)==['dry-load:sk-ga'] and not vis(p2),'P2 po obnovení: GA sa načíta z uloženej voľby, lišta skrytá')
    go(p1)
    ok(log(p1)==[] and not vis(p1),'P1 po obnovení: nič sa nenačíta')
    # odvolanie analytiky cez odkaz v pätičke
    c2.add_cookies([{'name':'_ga','value':'GA1.1.test','domain':'.sk-casina.sk','path':'/'},{'name':'_ga_TEST','value':'x','domain':'dev.sk-casina.sk','path':'/'}])
    p2.evaluate('''()=>{const a=document.createElement('a');a.href=location.origin+'/#cookies';a.id='t-cookies';a.textContent='Nastavenia cookies';document.body.appendChild(a)}''')
    p2.click('#t-cookies')
    ok(vis(p2) and p2.is_checked('#sk-consent [name=a]'),'odkaz s absolútnou URL …/#cookies otvorí nastavenia s aktuálnou voľbou')
    p2.uncheck('#sk-consent [name=a]'); p2.click('[data-sk-consent-save]'); p2.wait_for_timeout(300)
    cc=ck(c2)
    ok(cc.get('sk_consent')=='a0n0' and '_ga' not in cc and '_ga_TEST' not in cc and 'ga-cookies-deleted' in log(p2) and 'reload' in log(p2),'P2 odvolanie analytiky: a0n0, cookies _ga zmazané, stránka sa obnoví')
    # P1: všetko, potom odvolanie upozornení
    p1.evaluate('document.querySelector(".sk-consent").hidden=false'); p1.click('[data-sk-consent="a1n1"]')
    ok(ck(c1).get('sk_consent')=='a1n1' and 'dry-load:sk-ga' in log(p1) and 'dry-load:sk-onesignal' in log(p1),'P1 prijať všetko: GA aj OneSignal')
    p1.evaluate('document.querySelector(".sk-consent").hidden=false'); p1.click('[data-sk-consent-set]')
    p1.uncheck('#sk-consent [name=n]'); p1.click('[data-sk-consent-save]'); p1.wait_for_timeout(500)
    ok(ck(c1).get('sk_consent')=='a1n0' and 'onesignal-revoked' in log(p1) and p1.inner_text('#sk-consent-live')!='','P1 odvolanie upozornení: odhlásenie OneSignal, zmazanie údajov, správa pre používateľa')
    # opačné poradie: najprv všetko, potom odmietnutie
    c3=prof(); p3=c3.new_page(); go(p3); p3.click('[data-sk-consent="a1n1"]')
    p3.evaluate('document.querySelector(".sk-consent").hidden=false'); p3.click('[data-sk-consent="a0n0"]'); p3.wait_for_timeout(500)
    ok(ck(c3).get('sk_consent')=='a0n0' and 'onesignal-revoked' in log(p3) and 'ga-cookies-deleted' in log(p3),'opačné poradie (všetko → iba nevyhnutné): odvolá GA aj OneSignal')
    # klávesnica: lišta ovládateľná, focus viditeľný
    c4=prof(); p4=c4.new_page(); go(p4); p4.focus('[data-sk-consent-set]'); p4.keyboard.press('Enter')
    ok(p4.get_attribute('[data-sk-consent-set]','aria-expanded')=='true','klávesnica: Nastavenia sa otvoria Enterom (aria-expanded)')
    b.close()
ok(ext==[],'žiadna požiadavka na Google Analytics ani OneSignal (suchý režim na devu): %d'%len(ext))
print('VÝSLEDOK:', 'všetko OK' if not fails else '%d chýb'%fails)
# rovnaké HTML pre všetky voľby (bezpečné pre zdieľanú cache)
import subprocess,hashlib
def html(cookie):
    u=re.search(r'user\s*=\s*"?([^"\n]+)',raw).group(1)
    h=subprocess.run(['curl','-s','-u',u,'-H','Cookie: sk_consent='+cookie if cookie else 'X-T: 1',U],capture_output=True,text=True).stdout
    h=re.sub(r'(nonce|_wpnonce)["\']?\s*[:=]\s*["\'][0-9a-f]+["\']','N',h)
    h=re.sub(r'[0-9a-f]{24}','',h)
    h=re.sub(r'<a href="[^"]+" rel="sponsored nofollow">\s*<img[^>]+alt="Bonusová ponuka[^"]*">','BANNER',h)  # náhodná rotácia bannerov
    h=re.sub(r"window.__CF\$cv\$params=\{[^}]+\}",'CF',h); h=re.sub(r'ray=[0-9a-f]+','',h)
    return hashlib.md5(h.encode()).hexdigest(), len(h)
hs=[html(c) for c in ['', 'a0n0', 'a1n1', 'a1n0']]
print(hs)
print(('OK   ' if len(set(x[0] for x in hs))==1 else 'POZOR')+'  HTML je rovnaké bez súhlasu aj pri každej voľbe (md5)')
