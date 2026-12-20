from playwright.sync_api import sync_playwright
import re,os,sys,json
raw=open(os.path.expanduser('~/.skauth')).read(); m=re.search(r'user\s*=\s*"?([^:"]+):([^"\n]*)"?',raw)
mode=sys.argv[1]; pages=sys.argv[2:]
CHECK='''()=>{const W=document.documentElement.clientWidth;const out={};
out.overflow=document.documentElement.scrollWidth-W;
const wide=[];document.querySelectorAll('body *').forEach(e=>{const r=e.getBoundingClientRect();if(r.width>0&&r.right>W+2&&getComputedStyle(e).position!=='fixed'){let p=e.parentElement,clip=false;while(p&&p!==document.body){const o=getComputedStyle(p).overflowX;if(o==='hidden'||o==='auto'||o==='scroll'||o==='clip'){clip=true;break}p=p.parentElement}if(!clip)wide.push((e.tagName+'.'+(e.className||'').toString().split(' ')[0]).slice(0,40)+':'+Math.round(r.right))}});out.wide=wide.slice(0,5);
const imgs=[...document.images];out.imgs=imgs.length;out.broken=imgs.filter(i=>i.complete&&i.naturalWidth===0&&i.loading!=='lazy').map(i=>i.currentSrc.split('/').pop()).slice(0,5);
const small=[];document.querySelectorAll('a,button,input,select,[role=button]').forEach(e=>{const r=e.getBoundingClientRect();const s=getComputedStyle(e);if(r.width>0&&r.height>0&&s.visibility!=='hidden'&&(r.height<24||r.width<24)&&!e.closest('p,li,td')){small.push((e.tagName+':'+(e.innerText||e.getAttribute('aria-label')||'').trim()).slice(0,30)+' '+Math.round(r.width)+'x'+Math.round(r.height))}});out.smallTap=small.length;out.smallEx=small.slice(0,4);
let tiny=0;document.querySelectorAll('body *').forEach(e=>{if(e.childNodes.length&&[...e.childNodes].some(n=>n.nodeType===3&&n.textContent.trim())){const r=e.getBoundingClientRect();if(r.width&&parseFloat(getComputedStyle(e).fontSize)<12)tiny++}});out.tiny=tiny;
out.h1=document.querySelectorAll('h1').length;return out}'''
with sync_playwright() as p:
    b=p.chromium.launch()
    for u in pages:
        ctx=b.new_context(viewport={'width':390,'height':844},device_scale_factor=(1 if mode=='shot' else 2),is_mobile=True,has_touch=True,user_agent='Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1',http_credentials={'username':m.group(1),'password':m.group(2)})
        pg=ctx.new_page(); errs=[]
        pg.on('pageerror',lambda e: errs.append(str(e)[:80]))
        cdp=ctx.new_cdp_session(pg); cdp.send('Network.enable')
        if mode=='slow':
            cdp.send('Network.emulateNetworkConditions',{'offline':False,'latency':150,'downloadThroughput':1.6*1024*1024/8,'uploadThroughput':750*1024/8})
            cdp.send('Emulation.setCPUThrottlingRate',{'rate':4})
        sizes={};codes={}
        cdp.on('Network.loadingFinished',lambda e: sizes.__setitem__(e['requestId'],e['encodedDataLength']))
        cdp.on('Network.responseReceived',lambda e: codes.__setitem__(e['requestId'],(e['response']['status'],e['response']['url'])))
        try: pg.goto('https://dev.sk-casina.sk'+u,wait_until='load',timeout=90000)
        except Exception as e: print('ERR',u,e); ctx.close(); continue
        pg.wait_for_timeout(1500)
        r=pg.evaluate('''()=>new Promise(res=>{let v=0,cls=0;new PerformanceObserver(l=>{for(const e of l.getEntries())v=e.startTime}).observe({type:"largest-contentful-paint",buffered:true});new PerformanceObserver(l=>{for(const e of l.getEntries())if(!e.hadRecentInput)cls+=e.value}).observe({type:"layout-shift",buffered:true});setTimeout(()=>{const n=performance.getEntriesByType("navigation")[0];const fcp=(performance.getEntriesByName("first-contentful-paint")[0]||{}).startTime||0;res({lcp:Math.round(v),cls:+cls.toFixed(3),ttfb:Math.round(n.responseStart),fcp:Math.round(fcp),load:Math.round(n.loadEventEnd)})},400)})''')
        tot=sum(sizes.values())//1024; bad=[(s,u2.split('/')[-1][:40]) for s,u2 in codes.values() if s>=400]
        c=pg.evaluate(CHECK)
        print(f"{u} | {tot}KB {len(codes)}req | TTFB {r['ttfb']} FCP {r['fcp']} LCP {r['lcp']} CLS {r['cls']} load {r['load']} | ovf {c['overflow']} {c['wide']} | img {c['imgs']} broken {c['broken']} http>=400 {bad[:3]} | tap<24 {c['smallTap']} {c['smallEx']} | font<12 {c['tiny']} | h1 {c['h1']} | jserr {errs[:2]}")
        if mode=='shot':
            name=sys.argv[0]
            H=pg.evaluate('document.body.scrollHeight')
            for yy in range(0,H,600): pg.evaluate(f'window.scrollTo({{top:{yy},behavior:"instant"}})'); pg.wait_for_timeout(60)
            pg.wait_for_timeout(1500); pg.evaluate('window.scrollTo({top:0,behavior:"instant"})'); pg.wait_for_timeout(400)
            fn=os.path.expanduser('~/shots/mob_'+(u.strip('/').replace('/','_') or 'home')+'.png'); pg.screenshot(path=fn,full_page=True)
        ctx.close()
    b.close()
