<?php
/**
 * Regresný test platnosti bonusov (P0-02). Len dev / kópia DB:
 *   wp eval-file docs/tests/test-bonus.php --user=1 [keep]
 * Vytvorí bonusy "TEST-BON …", dvakrát spustí cron, overí väzby a výpisy. S argumentom "keep" ich nezmaže
 * (na kontrolu detailu cez HTTP), inak ich na konci natrvalo zmaže.
 */
defined('ABSPATH') || exit;
wp_set_current_user(1);
$keep = in_array('keep', $args ?? [], true);
$fails = 0; $made = [];
$ok = static function ($c, $m) use (&$fails) { echo ($c ? 'OK   ' : 'CHYBA') . "  $m\n"; if (!$c) $fails++; };
$tz = wp_timezone();
$d = static function (int $o) use ($tz) { return (new DateTimeImmutable('today', $tz))->modify("$o day")->format('Y-m-d'); };

$casino = get_posts(['post_type' => 'casino', 'numberposts' => 1, 'fields' => 'ids'])[0];
$cslug = get_post_field('post_name', $casino);
$use = get_terms(['taxonomy' => 'vyuziti', 'hide_empty' => false, 'number' => 1, 'fields' => 'ids'])[0] ?? 0;
$cat = get_terms(['taxonomy' => 'bonus-category', 'hide_empty' => false, 'exclude' => [266], 'number' => 1, 'fields' => 'ids'])[0] ?? 0;

$mk = static function ($title, $valid, $ended = false) use (&$made, $casino, $cslug, $use, $cat) {
	$id = wp_insert_post(['post_type' => 'bonus', 'post_status' => 'publish', 'post_title' => "TEST-BON $title"]);
	$made[] = $id;
	update_post_meta($id, 'bonus_valid_date', $valid);
	update_post_meta($id, 'bonus_parent_casino', [(string) $casino]);
	update_post_meta($id, 'bonus_external_link', home_url('/go/test/'));
	wp_set_object_terms($id, $ended ? [$cat, 266] : [$cat], 'bonus-category');
	if ($use) wp_set_object_terms($id, [$use], 'vyuziti');
	wp_set_object_terms($id, [$cslug], 'casino-bonus');
	return $id;
};
$y = $mk('včerajší', $d(-1));
$t = $mk('dnešný', $d(0));
$f = $mk('budúci', $d(30));
$x = $mk('predĺžený', $d(10), true);
$u = $mk('neobmedzený', '');
$z = $mk('nulový', '0');
$n = $mk('nečitateľný', '31.2.2026');

ds_cron_bonuses(); ds_cron_bonuses();
foreach ($made as $id) clean_post_cache($id);

$links = static fn($id) => (array) get_post_meta($id, 'bonus_parent_casino', true) === [(string) $casino]
	&& (!$use || wp_get_object_terms($id, 'vyuziti', ['fields' => 'ids']) === [$use])
	&& wp_get_object_terms($id, 'casino-bonus', ['fields' => 'slugs']) === [$cslug];
$ok(array_reduce($made, static fn($c, $id) => $c && $links($id), true), 'po dvoch behoch cronu majú všetky bonusy väzbu na kasíno, využitie aj casino-bonus');
$ok(!has_term(266, 'bonus-category', $y), 'prošlému sa už nepriraďuje kategória Ukončené');
$ok(get_post_meta($y, 'ds_expired', true) === 'yes' && get_post_meta($t, 'ds_expired', true) === 'no', 'ds_expired: včerajší yes, dnešný no');
$ok(sk_bonus_is_expired($y) && !sk_bonus_is_expired($t) && !sk_bonus_is_expired($f), 'platnosť: včera prošlý, dnes a budúci platný');
$ok(!sk_bonus_is_expired($x) && !has_term(266, 'bonus-category', $x), 'predĺžený: platný a odobraté staré označenie Ukončené');
$ok(!sk_bonus_is_expired($u) && !sk_bonus_is_expired($z), 'neobmedzený (prázdny aj 0) je platný');
$ok(!sk_bonus_is_expired($n) && get_post_meta($n, '_sk_bonus_kontrola', true) === '1', 'nečitateľný dátum: neskrýva sa, eviduje sa na ručnú kontrolu');
$ok(sk_bonus_end_label($y) === (new DateTimeImmutable($d(-1)))->format('j. n. Y'), 'zobrazený koniec včerajšieho = ' . sk_bonus_end_label($y) . ' (neposkočí o deň)');
$ok(sk_bonus_is_expired($t, (new DateTimeImmutable($d(1)))->format('Ymd')), 'dnešný bude zajtra prošlý');

$GLOBALS['sk_bonus_cli_filter'] = true; // správanie ako na webe
// výpis ako v archíve (pôvodné vylúčenie kategórie 266) a bežný shortcode/WP_Query
$arch = (new WP_Query(['post_type' => 'bonus', 'posts_per_page' => -1, 'fields' => 'ids', 'post__in' => $made,
	'tax_query' => [['taxonomy' => 'bonus-category', 'field' => 'term_id', 'terms' => [266], 'operator' => 'NOT IN']]]))->posts;
$plain = (new WP_Query(['post_type' => 'bonus', 'posts_per_page' => -1, 'fields' => 'ids', 'post__in' => $made]))->posts;
$want = [$t, $f, $x, $u, $z, $n];
sort($arch); sort($plain); sort($want);
$ok($arch === $want, 'archív: prošlý vynechaný, predĺžený späť vo výpise');
$ok($plain === $want, 'shortcody/súvisiace (bežný WP_Query): prošlý vynechaný');
$ok(in_array($y, sk_expired_bonus_ids(), true) && !in_array($x, sk_expired_bonus_ids(), true), 'sitemap Yoast: prošlý vylúčený, predĺžený nie');

// predĺženie prošlého bonusu zneplatní cache
update_post_meta($y, 'bonus_valid_date', $d(5));
$ok(!in_array($y, sk_bonus_expired_ids(), true), 'po predĺžení dátumu sa bonus hneď vráti (cache zneplatnená)');
update_post_meta($y, 'bonus_valid_date', $d(-1));
$ok(in_array($y, sk_bonus_expired_ids(), true), 'a po vrátení dátumu je opäť prošlý');

if ($keep) { echo 'PONECHANÉ: ' . implode(',', $made) . ' prošlý=' . get_permalink($y) . "\n"; }
else foreach ($made as $id) wp_delete_post($id, true);
echo $fails ? "VÝSLEDOK: $fails chýb\n" : "VÝSLEDOK: všetko OK\n";
