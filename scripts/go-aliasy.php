<?php
/**
 * Chýbajúce partnerské odkazy /go/ (zistené 25. 12. 2026 – na deve aj na produkcii vracajú 404).
 * Vytvorí ich ako kópie existujúcich odkazov rovnakého kasína (rovnaký cieľ, žiadna nová URL partnera).
 *
 *   wp eval-file scripts/go-aliasy.php          – náhľad
 *   wp eval-file scripts/go-aliasy.php apply    – vytvorí chýbajúce odkazy (typ „surl“ pluginu GH odkazy)
 *
 * Kde sa používajú: synottip (recenzia SYNOT TIP Casino, 5 bonusov, hra Diamond Fiesta), go4games (8 bonusov),
 * ifortunahp (3 bonusy), fortuna-hp (článok o aplikácii), synot-reg (2 bonusy), tipsport-casove-akce (1 bonus),
 * eurogoldpartners-2 (2 bonusy – žrebovanie).
 */
defined('ABSPATH') || exit;
$mode = $args[0] ?? 'dry';
$map = [ // chýbajúci => existujúci odkaz s rovnakým cieľom
	'synottip'             => 'synottip-hp',
	'synot-reg'            => 'synottip-hp',
	'go4games'             => 'go4games-bonus',
	'ifortunahp'           => 'ifortuna-hp',
	'fortuna-hp'           => 'ifortuna-hp',
	'tipsport-casove-akce' => 'tipsport-cas-akce',
	'eurogoldpartners-2'   => 'eurogold-bonus',
];
$get = static function (string $slug) {
	$p = get_posts(['post_type' => 'surl', 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1, 'suppress_filters' => true]);
	return $p[0] ?? null;
};
foreach ($map as $missing => $from) {
	if ($get($missing)) { WP_CLI::log("$missing: už existuje"); continue; }
	$src = $get($from);
	if (!$src) { WP_CLI::warning("$missing: zdroj $from neexistuje – vynechané"); continue; }
	$url = (string) get_post_meta($src->ID, '_surl_redirect', true);
	$url_sk = (string) get_post_meta($src->ID, '_surl_redirect_sk', true);
	WP_CLI::log("$missing ← $from: " . trim($url) . ($url_sk ? " | SK: $url_sk" : ''));
	if ($mode !== 'apply') continue;
	$id = wp_insert_post(['post_type' => 'surl', 'post_status' => 'publish', 'post_name' => $missing, 'post_title' => $missing . ' (alias ' . $from . ')'], true);
	if (is_wp_error($id)) { WP_CLI::warning($id->get_error_message()); continue; }
	update_post_meta($id, '_surl_redirect', trim($url));
	if ($url_sk !== '') update_post_meta($id, '_surl_redirect_sk', $url_sk);
}
WP_CLI::success($mode === 'apply' ? 'Hotovo. Over odkazy v administrácii (Odkazy).' : 'Náhľad – nič nezmenené (zápis: … apply).');
