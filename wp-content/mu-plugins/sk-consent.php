<?php
/**
 * Plugin Name: SK – súhlas s cookies
 * Description: Lišta súhlasu. Google Analytics (MonsterInsights) a OneSignal sa načítajú až po „Prijať všetko“;
 * Google Consent Mode v2 je predvolene „denied“. Voľba sa uloží do cookie sk_consent (all | necessary) na 12 mesiacov.
 * Beží iba na doménach zo SK_DESIGN_HOSTS.
 */
defined('ABSPATH') || exit;

function sk_consent(): string {
	$v = (string) ($_COOKIE['sk_consent'] ?? '');
	return in_array($v, ['all', 'necessary'], true) ? $v : '';
}

function sk_consent_on(): bool {
	return !is_admin() && function_exists('sk_seo_host') && sk_seo_host();
}

/** Bez súhlasu: žiadne meranie ani notifikácie. */
add_filter('monsterinsights_track_user', static fn($track) => (sk_consent_on() && sk_consent() !== 'all') ? false : $track, 99);
add_action('wp', static function () {
	if (!sk_consent_on() || sk_consent() === 'all') return;
	remove_action('wp_head', 'onesignal_init');
	if (class_exists('OneSignal_Public')) remove_action('wp_head', ['OneSignal_Public', 'onesignal_header'], 10);
}, 99);

/** Consent Mode v2 – predvolené hodnoty pred akýmkoľvek značkovaním Google. */
add_action('wp_head', static function () {
	if (!sk_consent_on()) return;
	$granted = sk_consent() === 'all' ? 'granted' : 'denied';
	echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'$granted',wait_for_update:500});</script>\n";
}, 0);

/** Lišta a odkaz „Nastavenia cookies“. */
add_action('wp_footer', static function () {
	if (!sk_consent_on()) return;
	$privacy = get_privacy_policy_url() ?: home_url('/ochrana-osobnych-udajov/');
	$show = sk_consent() === '' ? '' : ' hidden';
	?>
<div id="sk-consent" class="sk-consent" role="dialog" aria-live="polite" aria-label="Súhlas s cookies"<?php echo $show; ?>>
	<div class="sk-consent-in">
		<p><b>Cookies na tomto webe</b>Nevyhnutné cookies potrebujeme, aby web fungoval. S vaším súhlasom použijeme aj analytické cookies (Google Analytics) a upozornenia OneSignal. <a href="<?php echo esc_url($privacy); ?>">Ochrana osobných údajov</a></p>
		<div class="sk-consent-btns">
			<button type="button" class="sk-consent-no" data-sk-consent="necessary">Iba nevyhnutné</button>
			<button type="button" class="sk-consent-yes" data-sk-consent="all">Prijať všetko</button>
		</div>
	</div>
</div>
<script>
(function(){
	var box=document.getElementById('sk-consent');
	function save(v){
		document.cookie='sk_consent='+v+';path=/;max-age='+(v==='all'?31536000:15552000)+';SameSite=Lax'+(location.protocol==='https:'?';Secure':'');
		if(window.gtag)gtag('consent','update',{analytics_storage:v==='all'?'granted':'denied'});
		if(box)box.hidden=true;
		if(v==='all')location.reload();
	}
	document.addEventListener('click',function(e){
		var b=e.target.closest('[data-sk-consent]');if(b){save(b.getAttribute('data-sk-consent'));return;}
		if(e.target.closest('.sk-consent-open')){e.preventDefault();if(box){box.hidden=false;box.querySelector('button').focus();}}
	});
})();
</script>
	<?php
}, 50);
