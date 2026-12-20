import re,os
raw=open(os.path.expanduser('~/.skauth')).read()
U='https://dev.sk-casina.sk/kalendar-free-spiny-dnes/'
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
