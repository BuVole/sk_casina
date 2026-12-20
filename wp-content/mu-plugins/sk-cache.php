<?php
/**
 * Plugin Name: SK – pravidlá cache
 * Description: Hlavičky, ktoré vylúčia z HTML cache administráciu, prihlásených, náhľady, REST a /go/ presmerovania,
 *              a čistenie dotknutých výpisov v Cloudflare pri zverejnení, zmene a expirácii (plugin Cloudflare).
 *              Samotné pravidlá cache v Cloudflare sa nastavujú ručne podľa docs/nasadenie.md. SK_CACHE_OFF ho vypne.
 */
defined('ABSPATH') || exit;
if (defined('SK_CACHE_OFF') && SK_CACHE_OFF) return;

function sk_cache_private(): void {
	if (headers_sent()) return;
	header('Cache-Control: private, no-store, max-age=0');
	header('CDN-Cache-Control: no-store');
}

// /go/ presmerovania (affiliate odkazy) nikdy necachovať – presmerovanie musí ísť cez server.
add_action('init', static function () {
	$path = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
	if (preg_match('~^/go/~', $path)) sk_cache_private();
}, 0);

// Prihlásený používateľ, náhľady, prispôsobenie šablóny, REST.
add_action('send_headers', static function () {
	if (is_user_logged_in() || is_preview() || is_customize_preview() || isset($_GET['preview']) || isset($_GET['sk_original'])) sk_cache_private();
});
add_filter('rest_post_dispatch', static function ($res) {
	if ($res instanceof WP_REST_Response) $res->header('Cache-Control', 'private, no-store, max-age=0');
	return $res;
});
// Cloudflare APO: neukladať pre prihlásených (predvolené) ani náhľady.
add_filter('cloudflare_use_cache', static fn($use) => $use && !is_preview() && !isset($_GET['sk_original']));

/* ---------- Čistenie dotknutých výpisov ---------- */
/** URL výpisov, ktoré zobrazujú daný bonus alebo položku kalendára. */
function sk_cache_related_urls(int $id): array {
	$u = [];
	$pt = get_post_type($id);
	if ($pt === 'bonus') {
		$u[] = home_url('/');
		$u[] = home_url('/bonusy/');
		foreach ((array) get_the_terms($id, 'casino-bonus') as $t) if ($t instanceof WP_Term) $u[] = get_term_link($t);
		foreach ((array) get_the_terms($id, 'bonus-category') as $t) if ($t instanceof WP_Term) $u[] = get_term_link($t);
		foreach ((array) get_the_terms($id, 'vyuziti') as $t) if ($t instanceof WP_Term) $u[] = get_term_link($t);
		foreach (array_filter(array_map('intval', (array) get_post_meta($id, 'bonus_parent_casino', true))) as $cid) $u[] = get_permalink($cid);
	} elseif ($pt === 'casino-kalendar') {
		$u[] = home_url('/');
		$u[] = home_url('/kalendar-free-spiny-dnes/');
	}
	return array_values(array_unique(array_filter(array_map(static fn($x) => is_string($x) ? $x : '', $u))));
}
add_filter('cloudflare_purge_by_url', static fn($urls, $id) => array_values(array_unique(array_merge((array) $urls, sk_cache_related_urls((int) $id)))), 10, 2);
// Akcia sk_cache_purge_post($id) – volá ju expirácia bonusov; plugin Cloudflare ju spracuje ako zmenu príspevku.
add_filter('cloudflare_purge_url_actions', static fn($a) => array_merge((array) $a, ['sk_cache_purge_post']));
