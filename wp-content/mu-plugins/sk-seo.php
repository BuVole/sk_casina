<?php
/**
 * Plugin Name: SK – SEO a bezpečnosť
 * Description: Opravy z auditu (19. 12. 2026): demo stránky 410, presmerovania, noindex prošlých bonusov a tenkých archívov,
 * náhradné popisy a titulky, jeden H1, alt obrázkov, robots.txt, bezpečnostné hlavičky, skrytie používateľov.
 * Beží iba na doménach zo SK_DESIGN_HOSTS (sk-design.php).
 */
defined('ABSPATH') || exit;

/** Demo a testovacie stránky šablóny (slug). Front page sa nikdy nezaradí. */
const SK_DEMO_PAGES = [
	'our-story', 'our-services', 'contact-us', 'global-styles', 'sk-casina', 'home', 'test', 'zkusebni-stranka',
	'terms-and-conditions', 'post-shortcodes', 'game-shortcodes', 'casino-shortcodes', 'bonus-shortcodes',
	'games-archive-template-2', 'casinos-archive-template-2', 'casinos-archive-template-3', 'casinos-archive-template-4',
	'casinos-archive-template-5', 'casinos-archive-template-6', 'casinos-archive-template-7', 'casinos-archive-template-8',
	'casinos-archive-template-9',
];
/** Staré adresy → nové (301). */
const SK_REDIRECTS = ['casinos' => '/online-kasina/', 'novinky/blog' => '/novinky/'];

/**
 * SEO, súhlas a cache bežia na vlastnej doméne webu (doména z home_url) nezávisle od vzhľadu.
 * Vypnutie: SK_SEO_OFF (SEO), SK_CONSENT_OFF (súhlas), SK_CACHE_OFF (pravidlá cache), SK_WEBP_OFF (WebP), SK_DESIGN_OFF (vzhľad).
 */
function sk_seo_host(): bool {
	return !(defined('SK_SEO_OFF') && SK_SEO_OFF) && function_exists('sk_own_host') && sk_own_host();
}

function sk_demo_ids(): array {
	static $ids = null;
	if ($ids !== null) return $ids;
	$front = (int) get_option('page_on_front');
	$ids = [];
	foreach (get_posts(['post_type' => 'page', 'post_status' => 'publish', 'post_name__in' => SK_DEMO_PAGES, 'numberposts' => -1, 'fields' => 'ids']) as $id) {
		if ((int) $id !== $front) $ids[] = (int) $id;
	}
	return $ids;
}

/** Prošlý bonus (pravidlo v sk-bonus-platnost.php). Vracia true/false kvôli spätnej kompatibilite. */
function sk_bonus_expired(int $id): bool {
	return function_exists('sk_bonus_is_expired') && sk_bonus_is_expired($id);
}

function sk_expired_bonus_ids(): array {
	return function_exists('sk_bonus_expired_ids') ? sk_bonus_expired_ids() : [];
}

/** Archív kategórie/štítku/taxonómie s 0–1 položkou. */
function sk_thin_term(): bool {
	if (!(is_category() || is_tag() || is_tax())) return false;
	$t = get_queried_object();
	return $t instanceof WP_Term && (int) $t->count <= 1;
}

function sk_noindex_here(): bool {
	if (is_singular('bonus') && sk_bonus_expired(get_queried_object_id())) return true;
	return sk_thin_term();
}

/* ---------- Presmerovania, 410, autori ---------- */
add_action('template_redirect', static function () {
	if (!sk_seo_host() || is_admin()) return;
	$path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
	if (isset(SK_REDIRECTS[$path])) { wp_safe_redirect(home_url(SK_REDIRECTS[$path]), 301); exit; }
	// Archívy autorov presmerujeme, okrem autorov recenzií s vlastným profilom (sk-recenzia.php).
	if (is_author() && !(function_exists('sk_review_author_ids') && in_array((int) get_queried_object_id(), sk_review_author_ids(), true))) { wp_safe_redirect(home_url('/'), 301); exit; }
	if (is_page() && in_array(get_queried_object_id(), sk_demo_ids(), true)) {
		global $wp_query;
		$wp_query->set_404();
		status_header(410);
		nocache_headers();
	}
}, 1);

/* ---------- Robots (noindex) ---------- */
add_filter('wp_robots', static function ($r) {
	if (sk_seo_host() && !is_admin() && sk_noindex_here()) { unset($r['index']); $r['noindex'] = true; if (empty($r['nofollow'])) $r['follow'] = true; }
	return $r;
}, 20);
add_filter('wpseo_robots', static fn($s) => (sk_seo_host() && sk_noindex_here()) ? 'noindex, follow' : $s, 20);

/* ---------- Yoast sitemap: bez demo stránok, prošlých bonusov, tenkých archívov a autorov ---------- */
add_filter('wpseo_exclude_from_sitemap_by_post_ids', static fn($ids) => sk_seo_host() ? array_values(array_unique(array_merge((array) $ids, sk_demo_ids(), sk_expired_bonus_ids()))) : $ids);
add_filter('wpseo_exclude_from_sitemap_by_term_ids', static function ($ids) {
	if (!sk_seo_host()) return $ids;
	global $wpdb;
	$thin = $wpdb->get_col("SELECT term_id FROM {$wpdb->term_taxonomy} WHERE count <= 1");
	return array_values(array_unique(array_merge((array) $ids, array_map('intval', $thin))));
});
add_filter('wpseo_sitemap_exclude_author', static fn($users) => sk_seo_host() ? [] : $users);
add_filter('wp_sitemaps_add_provider', static fn($p, $name) => (sk_seo_host() && $name === 'users') ? false : $p, 10, 2);

/* ---------- robots.txt: odkaz na sitemapu ---------- */
add_filter('robots_txt', static function ($out) {
	if (!sk_seo_host() || stripos($out, 'Sitemap:') !== false) return $out;
	$map = defined('WPSEO_VERSION') ? home_url('/sitemap_index.xml') : home_url('/wp-sitemap.xml');
	return rtrim($out) . "\n\nSitemap: " . $map . "\n";
}, 99);

/* ---------- Popis (meta description), ak chýba ---------- */
function sk_trim_desc(string $t, int $max = 155): string {
	$t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags(strip_shortcodes($t)), ENT_QUOTES, 'UTF-8')));
	if (mb_strlen($t) <= $max) return $t;
	$cut = mb_substr($t, 0, $max - 1);
	$sp = mb_strrpos($cut, ' ');
	return rtrim(mb_substr($cut, 0, $sp ?: $max - 1), " ,.;:–-") . '…';
}

/** Vlastný popis archívov (stránka noviniek, kategórie, taxonómie) – ak ho nemajú nastavený v Yoaste. */
function sk_archive_desc(): string {
	if (is_home() && !is_front_page()) {
		return 'Novinky zo slovenského trhu online kasín: zmeny zákonov, dane z výhier, výbery, nové kasína so slovenskou licenciou a bonusy.';
	}
	if (is_category() || is_tag() || is_tax()) {
		$t = get_queried_object();
		if (!$t instanceof WP_Term) return '';
		$d = sk_trim_desc((string) term_description($t));
		return $d !== '' ? $d : sk_trim_desc($t->name . ' – prehľad na SK casina: aktuálne ponuky a články o slovenských online kasínach.');
	}
	return '';
}

function sk_auto_desc(): string {
	if (!is_singular()) return sk_archive_desc();
	$id = get_queried_object_id();
	$post = get_post($id);
	if (!$post) return '';
	$field = ['bonus' => 'bonus_short_desc', 'casino' => 'casino_short_desc', 'game' => 'game_short_desc'][$post->post_type] ?? '';
	$src = $field ? (string) get_post_meta($id, $field, true) : '';
	if (trim(wp_strip_all_tags($src)) === '') $src = $post->post_excerpt;
	if (trim(wp_strip_all_tags($src)) === '' && preg_match_all('~<p[^>]*>(.*?)</p>~is', (string) $post->post_content, $m)) {
		foreach ($m[1] as $p) { if (mb_strlen(trim(wp_strip_all_tags($p))) > 60) { $src = $p; break; } }
	}
	$d = sk_trim_desc((string) $src);
	if ($d === '' && $post->post_type === 'page' && $post->post_name === 'novinky') {
		$d = 'Novinky zo slovenského trhu online kasín: zmeny zákonov, dane z výhier, výbery, nové kasína so slovenskou licenciou a bonusy.';
	}
	if ($post->post_type === 'bonus' && $d !== '' && ($cid = sk_bonus_casino_id($id))) {
		$name = trim(preg_replace('/\s+recenzia$/iu', '', get_the_title($cid)));
		if ($name && mb_stripos($d, $name) === false && mb_stripos($post->post_title, $name) === false) $d = sk_trim_desc($name . ': ' . $d);
	}
	return $d;
}

function sk_bonus_casino_id(int $id): int {
	$c = array_filter(array_map('intval', (array) get_post_meta($id, 'bonus_parent_casino', true)));
	return $c ? (int) reset($c) : 0;
}

add_filter('wpseo_metadesc', static fn($d) => (sk_seo_host() && trim((string) $d) === '') ? sk_auto_desc() : $d, 20);
add_action('wp_head', static function () {
	if (!sk_seo_host() || defined('WPSEO_VERSION') || !(is_singular() || is_home() || is_category() || is_tag() || is_tax())) return;
	$d = sk_auto_desc();
	if ($d !== '') echo '<meta name="description" content="' . esc_attr($d) . '">' . "\n";
}, 2);

/* ---------- Titulky: kasíno pri bonusoch, bez názvu webu pri dlhých ---------- */
function sk_fix_title(string $title): string {
	if (!is_singular()) return $title;
	$id = get_queried_object_id();
	if (get_post_type($id) === 'bonus' && ($cid = sk_bonus_casino_id($id))) {
		$name = trim(preg_replace('/\s+(casino\s+)?recenzia$/iu', '', html_entity_decode(get_the_title($cid), ENT_QUOTES, 'UTF-8')));
		$plain = html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8');
		if ($name && mb_stripos($plain, preg_replace('/\s+casino$/iu', '', $name)) === false && mb_stripos($title, $plain) !== false) {
			$title = str_replace($plain, $plain . ' – ' . $name, html_entity_decode($title, ENT_QUOTES, 'UTF-8'));
		}
	}
	$site = html_entity_decode(get_bloginfo('name'), ENT_QUOTES, 'UTF-8');
	if (mb_strlen($title) > 60 && preg_match('~\s[-–|]\s' . preg_quote($site, '~') . '$~u', $title)) {
		$title = preg_replace('~\s[-–|]\s' . preg_quote($site, '~') . '$~u', '', $title);
	}
	return $title;
}
add_filter('wpseo_title', static fn($t) => sk_seo_host() ? sk_fix_title((string) $t) : $t, 20);
add_filter('pre_get_document_title', static function ($t) {
	static $busy = false;
	if ($busy || !sk_seo_host() || defined('WPSEO_VERSION') || !is_singular()) return $t;
	$busy = true;
	$full = wp_get_document_title();
	$busy = false;
	return sk_fix_title($full);
}, 20);

/* ---------- Jeden H1: druhý a ďalší H1 na stránke → H2 (rieši sa v úprave HTML nižšie) ---------- */

/* ---------- Alt obrázkov ---------- */
add_filter('wp_get_attachment_image_attributes', static function ($attr, $att) {
	if (!sk_seo_host() || (isset($attr['alt']) && trim($attr['alt']) !== '')) return $attr;
	$alt = trim((string) get_the_title($att));
	if ($att->post_parent) $alt = trim(preg_replace('/\s+recenzia$/iu', '', get_the_title($att->post_parent))) ?: $alt;
	if ($alt !== '') $attr['alt'] = $alt;
	return $attr;
}, 20, 2);
add_filter('wp_content_img_tag', static function ($img, $ctx, $id) {
	if (!sk_seo_host() || preg_match('~\salt="[^"]+~', $img)) return $img;
	$alt = $id ? trim((string) get_post_meta($id, '_wp_attachment_image_alt', true)) : '';
	if ($alt === '' && $id) $alt = trim((string) get_the_title($id));
	if ($alt === '') $alt = trim(wp_strip_all_tags(get_the_title()));
	if ($alt === '') return $img;
	$img = preg_replace('~\salt=""~', '', $img);
	return preg_replace('~<img~', '<img alt="' . esc_attr($alt) . '"', $img, 1);
}, 20, 3);

/* ---------- Bezpečnosť ---------- */
remove_action('wp_head', 'wp_generator');
add_filter('the_generator', static fn($g) => sk_seo_host() ? '' : $g);
add_filter('rest_endpoints', static function ($e) {
	if (!sk_seo_host() || is_user_logged_in()) return $e;
	foreach (array_keys($e) as $route) if (strpos($route, '/wp/v2/users') === 0) unset($e[$route]);
	return $e;
});
add_action('send_headers', static function () {
	if (!sk_seo_host() || headers_sent()) return;
	header('X-Content-Type-Options: nosniff');
	header('X-Frame-Options: SAMEORIGIN');
	header('Referrer-Policy: strict-origin-when-cross-origin');
	header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
	if (is_ssl()) header('Strict-Transport-Security: max-age=31536000');
});

/* ---------- Úpravy HTML: generator (Elementor) a upozornenie na skončený bonus ---------- */
add_action('template_redirect', static function () {
	if (!sk_seo_host() || is_admin() || is_feed()) return;
	ob_start(static function ($out) {
		if (!is_string($out) || stripos($out, '<html') === false) return $out;
		$out = preg_replace('~<meta name="generator"[^>]*>\s*~i', '', $out);
		$n = 0; $open = [];
		$out = preg_replace_callback('~<(/?)h1(\s[^>]*)?>~i', static function ($m) use (&$n, &$open) {
			if ($m[1] === '') { $n++; $open[] = $n > 1; return $n > 1 ? '<h2' . ($m[2] ?? '') . '>' : $m[0]; }
			return array_pop($open) ? '</h2>' : $m[0];
		}, $out);
		if (is_singular('bonus') && sk_bonus_expired(get_queried_object_id())) {
			$id = get_queried_object_id();
			$cid = sk_bonus_casino_id($id);
			$link = home_url('/bonusy/'); $name = '';
			if ($cid) {
				$name = trim(preg_replace('/\s+recenzia$/iu', '', html_entity_decode(get_the_title($cid), ENT_QUOTES, 'UTF-8')));
				$term = get_term_by('slug', get_post_field('post_name', $cid), 'casino-bonus');
				$link = ($term && !is_wp_error($term)) ? get_term_link($term) : get_permalink($cid);
			}
			$end = function_exists('sk_bonus_end_label') ? sk_bonus_end_label($id) : '';
			$label = $name ? 'Aktuálne bonusy ' . $name : 'Aktuálne bonusy';
			$box = '<div class="sk-expired" role="status"><b>' . ($end ? 'Ponuka skončila ' . esc_html($end) : 'Ponuka skončila') . '</b><span>Podmienky nižšie už neplatia.</span>'
				. '<a href="' . esc_url($link) . '">' . esc_html($label) . ' →</a></div>';
			$out = apply_filters('sk_expired_bonus_html', $out, $id, (string) $link, $label);
			$out = preg_replace('~(<div class="space-aces-single-offer-info-ins-wrap[^"]*"[^>]*>)~', '$1' . $box, $out, 1);
			$out = preg_replace('~<body([^>]*)class="~', '<body$1class="sk-bonus-expired ', $out, 1);
		}
		return $out;
	});
}, 2);
