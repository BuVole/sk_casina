<?php
/**
 * Plugin Name: SK – súhlas s cookies
 * Description: Rovnaké HTML pre všetkých návštevníkov (bezpečné pre HTML cache). Google Analytics a OneSignal
 * server nikdy nevypíše – načíta ich až skript v prehliadači podľa platnej voľby. Súhlas je zvlášť pre analytiku
 * a pre upozornenia; odvolanie zastaví ďalšie spracovanie a zmaže dostupné analytické cookies.
 * Beží na vlastnej doméne webu nezávisle od vzhľadu a SEO; vypína ho iba SK_CONSENT_OFF.
 * Mimo produkcie beží v „suchom režime“: externé skripty sa nenačítajú, iba sa zaznamenajú (window.skConsentLog).
 */
defined('ABSPATH') || exit;

function sk_consent_on(): bool {
	if (defined('SK_CONSENT_OFF') && SK_CONSENT_OFF) return false;
	return !is_admin() && function_exists('sk_own_host') && sk_own_host(); // nezávisle od SEO aj vzhľadu
}

/** Suchý režim: na devu / stagingu sa nič neposiela Googlu ani OneSignalu. */
function sk_consent_dry(): bool {
	if (defined('SK_CONSENT_DRY')) return (bool) SK_CONSENT_DRY;
	$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
	return $host !== 'sk-casina.sk' && $host !== 'www.sk-casina.sk';
}

/** Meranie GA4 z nastavení MonsterInsights (alebo konštanta SK_GA_ID). */
function sk_consent_ga_id(): string {
	if (defined('SK_GA_ID')) return (string) SK_GA_ID;
	$id = function_exists('monsterinsights_get_v4_id') ? (string) monsterinsights_get_v4_id() : '';
	if ($id === '') {
		$p = get_option('monsterinsights_site_profile');
		$id = is_array($p) ? (string) ($p['v4'] ?? ($p['viewname'] ?? '')) : '';
	}
	return preg_match('/^G-[A-Z0-9]{4,20}$/', $id) ? $id : '';
}

/** Nastavenia OneSignal (ako ich vypisuje plugin OneSignal v3) alebo prázdne pole, ak plugin nie je aktívny. */
function sk_consent_onesignal(): array {
	if (!defined('ONESIGNAL_PLUGIN_URL')) return [];
	$s = get_option('OneSignalWPSetting');
	$app = is_array($s) ? (string) ($s['app_id'] ?? '') : '';
	if (!preg_match('/^[0-9a-f-]{36}$/i', $app)) return [];
	$path = rtrim((string) wp_parse_url(ONESIGNAL_PLUGIN_URL, PHP_URL_PATH), '/');
	return ['appId' => $app, 'path' => ONESIGNAL_PLUGIN_URL . 'sdk_files/', 'scope' => $path . '/sdk_files/push/onesignal/', 'worker' => 'OneSignalSDKWorker.js'];
}

/* ---------- Server: žiadne meranie ani notifikácie priamo v HTML ---------- */
add_filter('monsterinsights_track_user', static fn($track) => sk_consent_on() ? false : $track, 99);
add_action('wp', static function () {
	if (!sk_consent_on()) return;
	remove_action('wp_head', 'monsterinsights_tracking_script', 6); // MonsterInsights by inak načítal gtag.js aj bez súhlasu
	remove_action('wp_head', 'onesignal_init');
	if (class_exists('OneSignal_Public')) remove_action('wp_head', ['OneSignal_Public', 'onesignal_header'], 10);
}, 99);
add_action('wp_enqueue_scripts', static function () {
	if (!sk_consent_on()) return;
	wp_dequeue_script('monsterinsights-frontend-script');
	wp_deregister_script('monsterinsights-frontend-script');
}, 100);

/* ---------- Hlavička: Consent Mode „denied“ a načítanie podľa voľby v prehliadači ---------- */
add_action('wp_head', static function () {
	if (!sk_consent_on()) return;
	$cfg = ['ga' => sk_consent_ga_id(), 'os' => sk_consent_onesignal() ?: null, 'dry' => sk_consent_dry()];
	?>
<script id="sk-consent-cfg" data-cfasync="false">
window.skConsentCfg=<?php echo wp_json_encode($cfg, JSON_UNESCAPED_SLASHES); ?>;
window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}
gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',wait_for_update:500});
(function(){
	var C=window.skConsentCfg,L=window.skConsentLog=window.skConsentLog||[];
	function read(){var m=document.cookie.match(/(?:^|;\s*)sk_consent=([^;]+)/);if(!m)return null;var v=decodeURIComponent(m[1]);
		if(v==='all')return{a:1,n:1};if(v==='necessary')return{a:0,n:0};
		var r=/^a([01])n([01])$/.exec(v);return r?{a:+r[1],n:+r[2]}:null;}
	function add(src,id){if(C.dry){L.push('dry-load:'+id);return;}var s=document.createElement('script');s.async=true;s.src=src;s.id=id;document.head.appendChild(s);}
	window.skConsentRead=read;
	window.skConsentLoadGA=function(){if(!C.ga||window.skGALoaded)return;window.skGALoaded=1;
		gtag('consent','update',{analytics_storage:'granted'});gtag('js',new Date());gtag('config',C.ga,{anonymize_ip:true});
		add('https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(C.ga),'sk-ga');};
	window.skConsentLoadOS=function(){if(!C.os||window.skOSLoaded)return;window.skOSLoaded=1;
		window.OneSignalDeferred=window.OneSignalDeferred||[];
		OneSignalDeferred.push(function(OneSignal){return OneSignal.init({appId:C.os.appId,serviceWorkerOverrideForTypical:true,path:C.os.path,serviceWorkerParam:{scope:C.os.scope},serviceWorkerPath:C.os.worker});});
		add('https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js','sk-onesignal');};
	var c=read();if(c){if(c.a)window.skConsentLoadGA();if(c.n)window.skConsentLoadOS();}
})();
</script>
	<?php
}, 0);

/* ---------- Lišta a nastavenia (vždy v HTML, zobrazí ju skript) ---------- */
add_action('wp_footer', static function () {
	if (!sk_consent_on()) return;
	$privacy = get_privacy_policy_url(); // prázdne, kým stránka zásad nie je zverejnená – odkaz sa vtedy nevypíše
	?>
<style id="sk-consent-css">
.sk-consent{position:fixed;left:16px;right:16px;bottom:16px;z-index:100000;display:flex;justify-content:center;pointer-events:none}
.sk-consent[hidden]{display:none}
.sk-consent-in{pointer-events:auto;max-width:820px;width:100%;display:flex;align-items:center;gap:18px;background:#101d40;color:#dfe6f5;border-radius:20px;padding:18px 20px;box-shadow:0 18px 50px #0b142e59;font-family:"Plus Jakarta Sans",system-ui,sans-serif;max-height:calc(100vh - 32px);overflow:auto}
.sk-consent-txt{flex:1;min-width:0}
.sk-consent-in p{margin:0!important;font-size:13.5px!important;line-height:1.5!important;color:#dfe6f5!important}
.sk-consent-in p b{display:block;color:#fff;font-size:15px;margin-bottom:2px}
.sk-consent-in a{color:#a7f4d3!important;text-decoration:underline!important}
.sk-consent-opts{display:grid;gap:8px;margin-top:12px}
.sk-consent-opts[hidden],.sk-consent-btns [hidden]{display:none!important}
.sk-consent-opts label{display:flex;align-items:center;gap:10px;font-size:14px;color:#fff;cursor:pointer}
.sk-consent-opts input{width:20px;height:20px;accent-color:#a7f4d3;margin:0}
.sk-consent-opts small{color:#aab6d3;font-size:12px}
.sk-consent-live{position:fixed;left:50%;bottom:20px;transform:translateX(-50%);z-index:100001;margin:0;max-width:min(520px,calc(100% - 32px));background:#101d40;color:#a7f4d3;border-radius:14px;padding:12px 16px;font:600 14px/1.4 "Plus Jakarta Sans",system-ui,sans-serif;box-shadow:0 12px 40px #0b142e59}
.sk-consent-live:empty{display:none}
.sk-consent-btns{display:flex;flex-wrap:wrap;gap:10px;flex:none;max-width:330px;justify-content:flex-end}
.sk-consent-btns button{min-height:44px;padding:0 16px;border-radius:12px;font:inherit;font-weight:800;font-size:14px;cursor:pointer;border:1px solid #ffffff40;background:transparent;color:#fff}
.sk-consent-btns .sk-consent-yes,.sk-consent-btns .sk-consent-save{background:#a7f4d3;color:#101d40;border-color:#a7f4d3}
.sk-consent :is(a,button,input):focus-visible{outline:3px solid #a7f4d3;outline-offset:2px}
@media (max-width:700px){.sk-consent{left:10px;right:10px;bottom:10px}.sk-consent-in{flex-direction:column;align-items:stretch;gap:14px;padding:16px}.sk-consent-btns{max-width:none}.sk-consent-btns button{flex:1 1 40%}}
</style>
<div id="sk-consent" class="sk-consent" role="dialog" aria-modal="false" aria-labelledby="sk-consent-t" hidden>
	<div class="sk-consent-in">
		<div class="sk-consent-txt">
			<p id="sk-consent-t"><b>Cookies na tomto webe</b></p>
			<p>Nevyhnutné cookies potrebujeme, aby web fungoval. S vaším súhlasom použijeme aj analytiku (Google Analytics) a upozornenia (OneSignal). Súhlas môžete kedykoľvek zmeniť v pätičke cez „Nastavenia cookies“.<?php if ($privacy) : ?> <a href="<?php echo esc_url($privacy); ?>">Ochrana osobných údajov</a><?php endif; ?></p>
			<div class="sk-consent-opts" hidden>
				<label><input type="checkbox" checked disabled> Nevyhnutné <small>vždy zapnuté</small></label>
				<label><input type="checkbox" name="a"> Analytika <small>Google Analytics</small></label>
				<label><input type="checkbox" name="n"> Upozornenia <small>OneSignal; povolenie v prehliadači sa pýta zvlášť</small></label>
			</div>
		</div>
		<div class="sk-consent-btns">
			<button type="button" class="sk-consent-no" data-sk-consent="a0n0">Iba nevyhnutné</button>
			<button type="button" class="sk-consent-set" data-sk-consent-set aria-expanded="false">Nastavenia</button>
			<button type="button" class="sk-consent-save" data-sk-consent-save hidden>Uložiť výber</button>
			<button type="button" class="sk-consent-yes" data-sk-consent="a1n1">Prijať všetko</button>
		</div>
	</div>
</div>
<p id="sk-consent-live" class="sk-consent-live" role="status" aria-live="polite"></p>
<script data-cfasync="false">
(function(){
	var box=document.getElementById('sk-consent');if(!box)return;
	var opts=box.querySelector('.sk-consent-opts'),save=box.querySelector('[data-sk-consent-save]'),setBtn=box.querySelector('[data-sk-consent-set]'),msg=document.getElementById('sk-consent-live');
	var L=window.skConsentLog=window.skConsentLog||[],dry=window.skConsentCfg&&window.skConsentCfg.dry;
	function open(details){var c=window.skConsentRead()||{a:0,n:0};box.querySelector('[name=a]').checked=!!c.a;box.querySelector('[name=n]').checked=!!c.n;
		if(details){opts.hidden=false;save.hidden=false;setBtn.setAttribute('aria-expanded','true');}box.hidden=false;(box.querySelector(details?'[name=a]':'button')||box).focus();}
	function delCookie(n){var h=location.hostname.split('.'),ds=[''];for(var i=0;i<h.length-1;i++)ds.push(';domain=.'+h.slice(i).join('.'));
		ds.forEach(function(d){document.cookie=n+'=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/'+d;});}
	function dropGA(){document.cookie.split(';').forEach(function(p){var n=p.split('=')[0].trim();if(/^(_ga|_gid|_gat)/.test(n))delCookie(n);});L.push('ga-cookies-deleted');}
	function dropOS(done){var fin=function(){try{indexedDB.deleteDatabase('ONE_SIGNAL_SDK_DB');}catch(e){}
		if(navigator.serviceWorker&&navigator.serviceWorker.getRegistrations){navigator.serviceWorker.getRegistrations().then(function(rs){rs.forEach(function(r){var u=(r.active&&r.active.scriptURL)||'';if(u.indexOf('OneSignalSDKWorker')>-1)r.unregister();});}).finally(done);}else done();L.push('onesignal-revoked');};
		if(window.OneSignal&&window.OneSignal.User){try{Promise.resolve(window.OneSignal.User.PushSubscription.optOut()).finally(fin);}catch(e){fin();}}else fin();}
	function apply(v){var prev=window.skConsentRead(),r=/^a([01])n([01])$/.exec(v),c={a:+r[1],n:+r[2]};
		document.cookie='sk_consent='+v+';path=/;max-age='+(c.a||c.n?31536000:15552000)+';SameSite=Lax'+(location.protocol==='https:'?';Secure':'');
		L.push('consent:'+v);
		var revokeA=prev&&prev.a&&!c.a,revokeN=prev&&prev.n&&!c.n;
		if(!c.a){gtag('consent','update',{analytics_storage:'denied'});dropGA();}
		box.hidden=true;opts.hidden=true;save.hidden=true;setBtn.setAttribute('aria-expanded','false');
		var reload=function(){if(revokeA||revokeN){if(dry){L.push('reload');}else location.reload();}};
		if(revokeN){msg.textContent='Upozornenia sú vypnuté. Povolenie v prehliadači zrušíte v jeho nastaveniach.';setTimeout(function(){msg.textContent='';},8000);dropOS(reload);}else reload();
		if(c.a)window.skConsentLoadGA();if(c.n)window.skConsentLoadOS();}
	if(!window.skConsentRead())box.hidden=false;
	document.addEventListener('click',function(e){
		var b=e.target.closest('[data-sk-consent]');if(b){apply(b.getAttribute('data-sk-consent'));return;}
		if(e.target.closest('[data-sk-consent-set]')){var o=opts.hidden;if(o){var c=window.skConsentRead()||{a:0,n:0};box.querySelector('[name=a]').checked=!!c.a;box.querySelector('[name=n]').checked=!!c.n;}
			opts.hidden=!o;save.hidden=!o;setBtn.setAttribute('aria-expanded',String(o));if(o)box.querySelector('[name=a]').focus();return;}
		if(e.target.closest('[data-sk-consent-save]')){apply('a'+(box.querySelector('[name=a]').checked?1:0)+'n'+(box.querySelector('[name=n]').checked?1:0));return;}
		var a=e.target.closest('a');
		if(e.target.closest('.sk-consent-open')||(a&&/#cookies$/.test(a.getAttribute('href')||''))){e.preventDefault();open(true);}
	});
	if(location.hash==='#cookies')open(true);
})();
</script>
	<?php
}, 50);
