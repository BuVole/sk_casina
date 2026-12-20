<?php
/**
 * Regresný test stavu kalendára (P0-01). Spúšťať len na devu / kópii DB:
 *   wp eval-file docs/tests/test-kalendar.php --user=1
 * Vytvorí dočasné položky s titulkom "TEST-KAL …", overí pravidlá a na konci ich natrvalo zmaže.
 */
defined('ABSPATH') || exit;
if (!function_exists('sk_kal_sync') || !function_exists('update_kalendar_fields')) { echo "CHÝBA sk-kalendar-stav.php alebo šablóna\n"; return; }
wp_set_current_user(1);

$fails = 0; $made = [];
$ok = static function ($cond, $msg) use (&$fails) { echo ($cond ? 'OK   ' : 'CHYBA') . "  $msg\n"; if (!$cond) $fails++; };
$tz = wp_timezone();
$day = static function (int $off) use ($tz) { return (new DateTimeImmutable('today', $tz))->modify("$off day"); };
$jny = static function (int $off) use ($day) { return $day($off)->format('j.n.Y'); };
$ymd = static function (int $off) use ($day) { return $day($off)->format('Ymd'); };

$mk = static function (string $title, string $status, array $f) use (&$made) {
	$id = wp_insert_post(['post_type' => 'casino-kalendar', 'post_title' => "TEST-KAL $title", 'post_status' => $status, 'post_excerpt' => 'test'], true);
	$made[] = $id;
	foreach ($f as $k => $v) update_field($k, $v, $id);
	if ($f) update_kalendar_fields($id); // rovnako ako uloženie v administrácii (acf/save_post)
	clean_post_cache($id);
	return $id;
};

// A: neschválený koncept s dnešným dátumom
$a = $mk('A koncept dnes', 'draft', ['kalendar_datum' => $jny(0), 'kalendar_konec' => $jny(0)]);
// B: zverejnený redaktorom, dnes
$b = $mk('B schválená dnes', 'publish', ['kalendar_datum' => $jny(0), 'kalendar_konec' => $jny(0)]);
// C: zverejnený redaktorom, budúci
$c = $mk('C budúca', 'publish', ['kalendar_datum' => $jny(1), 'kalendar_konec' => $jny(2)]);
// D: opakovaná s prestávkou (včera + o 6 dní)
$d = $mk('D opakovaná s prestávkou', 'publish', ['kalendar_datum' => $jny(-1), 'kalendar_konec' => $jny(-1), 'opakovani' => 1, 'opakovani_frekvence' => 'tydne', 'opakovani_pocet' => 1]);
// D2: opakovaná, výskyt dnes (pred týždňom + dnes)
$d2 = $mk('D2 opakovaná dnes', 'publish', ['kalendar_datum' => $jny(-7), 'kalendar_konec' => $jny(-7), 'opakovani' => 1, 'opakovani_frekvence' => 'tydne', 'opakovani_pocet' => 1]);
// E: zamietnutá – zverejnená, potom redaktor stiahne do konceptu
$e = $mk('E zamietnutá', 'publish', ['kalendar_datum' => $jny(0), 'kalendar_konec' => $jny(0)]);
wp_update_post(['ID' => $e, 'post_status' => 'draft']);
// F: bez dátumu (vložené mimo ACF)
$f = $mk('F bez dátumu', 'publish', []);
// G: skončená
$g = $mk('G skončená', 'publish', ['kalendar_datum' => $jny(-5), 'kalendar_konec' => $jny(-3)]);

// REST: koncept a zverejnenie
$rest = static function (string $status, string $title) use (&$made, $ymd) {
	$r = new WP_REST_Request('POST', '/wp/v2/casino-kalendar');
	$r->set_body_params(['title' => "TEST-KAL $title", 'status' => $status, 'excerpt' => 'test', 'acf' => ['kalendar_datum' => $ymd(0), 'kalendar_konec' => $ymd(0)]]);
	$res = rest_do_request($r);
	$id = (int) ($res->get_data()['id'] ?? 0);
	if ($id) $made[] = $id;
	return [$id, $res->get_status()];
};
[$ra, $sa] = $rest('draft', 'RA REST koncept dnes');
[$rb, $sb] = $rest('publish', 'RB REST zverejnená dnes');

// dvakrát cron
sk_kal_cron(); sk_kal_cron();
foreach ($made as $id) clean_post_cache($id);

$st = static fn($id) => get_post_status($id);
$vis = static fn($id, $o = 0) => sk_kal_is_visible($id, $ymd($o));
$list = array_map(static fn($p) => $p->ID, sk_kal_visible_posts());

echo "--- administrácia (ACF)\n";
$ok($st($a) === 'draft' && !sk_kal_approved($a) && !$vis($a) && !in_array($a, $list, true), 'A neschválený dnešný koncept ostáva konceptom a nie je viditeľný');
$ok($st($b) === 'publish' && sk_kal_approved($b) && in_array($b, $list, true), 'B schválená dnešná je zverejnená a v zozname');
$ok($st($c) === 'draft' && sk_kal_approved($c) && !$vis($c) && $vis($c, 1), 'C budúca: koncept dnes, viditeľná zajtra');
$ok(!$vis($d) && $vis($d, 6) && !$vis($d, 3) && $st($d) === 'draft', 'D s prestávkou: dnes nie, o 3 dni nie, o 6 dní áno');
$ok($vis($d2) && in_array($d2, $list, true), 'D2 opakovaná s výskytom dnes je viditeľná');
$ok($st($e) === 'draft' && !sk_kal_approved($e) && !$vis($e), 'E stiahnutú položku cron znovu nezverejní');
$ok($st($f) === 'publish' && get_post_meta($f, SK_KAL_CHECK, true) === '1' && !$vis($f), 'F bez dátumu: ostáva, označená na kontrolu, nezobrazí sa');
$ok($st($g) === 'sk-archiv' && get_post_meta($g, 'dalsi_zobrazeni', true) == 3, 'G skončená ide do Archívu, dni zostali (3)');
echo "--- REST\n";
$ok($sa === 201 && $st($ra) === 'draft' && !sk_kal_approved($ra) && !$vis($ra), "RA REST koncept (HTTP $sa) sa nezverejní");
$ok($sb === 201 && $st($rb) === 'publish' && sk_kal_approved($rb) && $vis($rb), "RB REST zverejnenie (HTTP $sb) = schválenie, viditeľná dnes");
echo "--- čas\n";
$ok(wp_timezone_string() === 'Europe/Bratislava', 'časové pásmo WordPressu je Europe/Bratislava (' . wp_timezone_string() . ')');
$ok(wp_date('Ymd', strtotime('2026-12-20 23:30:00 UTC')) === '20261221', 'polnoc: 23:30 UTC = 21. 12. miestneho času');
$x = $mk('X letný čas', 'publish', ['kalendar_datum' => '27.3.2027', 'kalendar_konec' => '29.3.2027']);
$dd = sk_kal_dates($x);
$ok($dd === ['20270327', '20270328', '20270329'], 'zmena času 28. 3. 2027: vznikli presne 3 dni (' . implode(',', (array) $dd) . ')');
$ok(sk_kal_state($x, '20270328') === 'today', 'položka je viditeľná v deň zmeny času');
// oneskorený cron: schválená položka v koncepte s výskytom dnes sa zobrazí ešte pred behom cronu
$GLOBALS['sk_kal_internal'] = true; wp_update_post(['ID' => $b, 'post_status' => 'draft']); unset($GLOBALS['sk_kal_internal']);
clean_post_cache($b);
$ok(in_array($b, array_map(static fn($p) => $p->ID, sk_kal_visible_posts()), true), 'oneskorený cron: dnešná schválená položka je v zozname aj v stave koncept');
echo "--- žiadny koncept nezmizol\n";
$gone = array_filter($made, static fn($id) => !get_post($id) || get_post_status($id) === 'trash');
$ok(!$gone, 'žiadna testovacia položka nebola zmazaná ani presunutá do koša');

foreach ($made as $id) wp_delete_post($id, true);
echo $fails ? "VÝSLEDOK: $fails chýb\n" : "VÝSLEDOK: všetko OK\n";
