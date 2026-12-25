<?php
/**
 * Hry zadarmo: náhrada nefunkčných dem za oficiálne demá výrobcov (overené 25. 12. 2026).
 *
 *   wp eval-file scripts/hry-dema.php          – náhľad (nič nemení)
 *   wp eval-file scripts/hry-dema.php apply    – zapíše, pôvodný obsah uloží do _sk_demo_zaloha
 *   wp eval-file scripts/hry-dema.php spat     – vráti pôvodný obsah zo zálohy
 *
 * Apollo Games presunulo demá z games-promo.apollogames.com (nefunguje) na wwsim0-tst.apollogames.com
 * (tak ich vkladá aj apollogames.com). Kajot: static.pre.kajotgames.cz má neplatný certifikát, nový spúšťač
 * je na kajotgames.com. Mega Cross 4: spúšťač Fortuna CZ ostáva čierny, výrobca (Adell) má vlastné demo.
 */
defined('ABSPATH') || exit;
$mode = $args[0] ?? 'dry';
$new = [
	'frutiki-tribe'    => 'https://wwsim0-tst.apollogames.com/casino-games/?gameName=frutikitribe&gameMode=Demo&currency=EUR&language=en',
	'happy-nuts'       => 'https://wwsim0-tst.apollogames.com/casino-games/?gameName=happynuts&gameMode=Demo&currency=EUR&language=en',
	'oldskool-spin-81' => 'https://wwsim0-tst.apollogames.com/casino-games/?gameName=oldskoolspin81&gameMode=Demo&currency=EUR&language=en',
	'joker-27-plus'    => 'https://wegas.stage.kajotgames.dev/api/dispatcher/launcher?casino_id=250&game_id=joker_27_plus&mode=free&currency=EUR&language=en',
	'mega-cross-4'     => 'https://kartac.adell-trading.cz/leris.aspx?game=mc&casino=kartac&currency=EUR&language=EN&real=false',
];
foreach ($new as $slug => $url) {
	$p = get_page_by_path($slug, OBJECT, 'game');
	if (!$p) { WP_CLI::warning("$slug: hra neexistuje"); continue; }
	if ($mode === 'spat') {
		$old = get_post_meta($p->ID, '_sk_demo_zaloha', true);
		if ($old === '') { WP_CLI::log("$slug: bez zálohy"); continue; }
		wp_update_post(['ID' => $p->ID, 'post_content' => wp_slash($old)]);
		delete_post_meta($p->ID, '_sk_demo_zaloha');
		WP_CLI::log("$slug: vrátené");
		continue;
	}
	$content = $p->post_content;
	$repl = preg_replace('~(\[mch_game\b[^\]]*?\biframe=")[^"]*(")~', '${1}' . str_replace('&', '&amp;', $url) . '${2}', $content, 1, $n);
	if (!$n) { WP_CLI::warning("$slug: shortcode [mch_game] nenájdený"); continue; }
	if ($repl === $content) { WP_CLI::log("$slug: už aktuálne"); continue; }
	WP_CLI::log("$slug: → $url");
	if ($mode !== 'apply') continue;
	if (get_post_meta($p->ID, '_sk_demo_zaloha', true) === '') add_post_meta($p->ID, '_sk_demo_zaloha', wp_slash($content), true);
	wp_update_post(['ID' => $p->ID, 'post_content' => wp_slash($repl)]);
	do_action('sk_cache_purge_post', $p->ID);
}
WP_CLI::success($mode === 'apply' ? 'Hotovo.' : ($mode === 'spat' ? 'Vrátené.' : 'Náhľad – nič nezmenené (zápis: … apply).'));
