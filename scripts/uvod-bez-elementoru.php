<?php
/**
 * Úvodná stránka (ID 645) bez Elementoru.
 *
 * Prevedie obsah z Elementoru na bežný HTML obsah stránky (rovnaké texty, shortcody, obrázky, tlačidlá),
 * aby sa Elementor dal vypnúť a odstrániť. Pôvodný obsah a príznak Elementoru sa uložia do metadát stránky.
 *
 *   wp eval-file scripts/uvod-bez-elementoru.php            – iba výpis nového obsahu (nič nemení)
 *   wp eval-file scripts/uvod-bez-elementoru.php apply      – zapíše nový obsah, záloha do _sk_elementor_zaloha_*
 *   wp eval-file scripts/uvod-bez-elementoru.php spat       – vráti pôvodný obsah a príznak Elementoru
 */
defined('ABSPATH') || exit;
$mode = $args[0] ?? 'dry';
$id = 645;
$post = get_post($id);
if (!$post || $post->post_type !== 'page') { WP_CLI::error('Stránka 645 neexistuje.'); }

if ($mode === 'spat') {
	$old = get_post_meta($id, '_sk_elementor_zaloha_content', true);
	if ($old === '') WP_CLI::error('Záloha neexistuje.');
	wp_update_post(['ID' => $id, 'post_content' => wp_slash($old)]);
	update_post_meta($id, '_elementor_edit_mode', get_post_meta($id, '_sk_elementor_zaloha_mode', true) ?: 'builder');
	WP_CLI::success('Úvod vrátený na Elementor. Elementor musí byť aktívny.');
	return;
}

$img = static function (int $att, string $alt): string {
	$h = wp_get_attachment_image($att, 'medium_large', false, ['alt' => $alt, 'loading' => 'lazy', 'decoding' => 'async']);
	return $h ?: '';
};
$btn = static fn(string $url, string $text, string $rel = '') =>
	'<p class="skh-more"><a class="skh-btn" href="' . esc_url($url) . '"' . ($rel ? ' rel="' . esc_attr($rel) . '"' : '') . '>' . esc_html($text) . '</a></p>';

$c = [];
$c[] = '<!--skh-intro--><div class="skh-intro">';
$c[] = '<h1>Dnešné FREE spiny a online kasína</h1>';
$c[] = '<p>Hľadáte tie najlepšie online kasína, free spiny, bonusy a promo akcie na Slovensku? S nami nájdete všetko, čo potrebujete pre zábavu a výhry v slovenských kasínach online.</p>';
$c[] = '<h2>FREE spiny [date-today]</h2>';
$c[] = '[kasino_kalendar top="1" kategorie="" pocet="2" tlacitko="0" ]';
$c[] = $btn('/kalendar-free-spiny-dnes/', 'Všetky FS');
$c[] = '</div><!--/skh-intro-->';

$c[] = '<section class="skh-sec skh-center">';
$c[] = '<h2>Online kasína</h2>';
$c[] = '[aces-casinos-4 items_number="5" external_link="1" category="" items_id="" exclude_id="" game_id="" show_title="1" order="DESC" orderby="rating" title=""]';
$c[] = $btn('/online-kasina/', 'Všetky kasína');
$c[] = '</section>';

$c[] = '<section class="skh-sec skh-split">';
$c[] = '<div class="skh-txt"><h3>Najlepšie SK kasína</h3>';
$c[] = '<p><em>Na slovenskom trhu je mnoho online kasín, ale len niektoré stoja za vašu pozornosť.</em></p><p>Naším poslaním je odporučiť vám iba tie najkvalitnejšie a najspoľahlivejšie kasína, ktoré ponúkajú skvelé bonusy, široký výber hier a bezproblémový zákaznícky servis. Pridajte sa k nám a objavte tie najlepšie zážitky v online kasínach na Slovensku!</p></div>';
$c[] = '<figure class="skh-img">' . $img(559, 'Najlepšie SK kasína') . '</figure>';
$c[] = '</section>';

$c[] = '<section class="skh-sec skh-center">';
$c[] = '<h2>Nové casino bonusy</h2>';
$c[] = '<p class="skh-lead">V svete online kasín je konkurencia obrovská, a preto sa kasína snažia prilákať hráčov pomocou rôznych bonusov. Práve nové bonusy sú často tie najzaujímavejšie. Ponúkajú hráčom možnosť vyskúšať si kasíno s extra prostriedkami alebo s free spinmi, čo môže výrazne zvýšiť šance na výhru. S nami budete mať vždy aktuálne informácie o tých najnovších bonusových ponukách. Nechajte sa inšpirovať a využite tie najlepšie akcie, ktoré slovenské online kasína ponúkajú práve teraz!</p>';
$c[] = '[aces-bonuses-1 items_number="8" external_link="1" category="168, 169, 170, 171,172,173," items_id="" exclude_id="" parent_id="" columns="4" order="" orderby="" title=""]';
$c[] = $btn('/bonusy/', 'Všetky bonusy');
$c[] = '</section>';

$c[] = '<section class="skh-sec skh-split">';
$c[] = '<div class="skh-txt"><h3>Dnešné akcie v kasínach</h3>';
$c[] = '<p>Viete, že slovenské virtuálne kasína ponúkajú denné odmeny a nevyžadujú vklad? Získajte tie najlepšie možnosti ešte dnes!</p><ol><li><strong>Denné bonusové ponuky</strong>. Prezrite si aktuálne bonusové možnosti a promo akcie na dnešný deň.</li><li><strong>Denné odmeny bez nutnosti vloženia peňazí</strong>. Zistite, ktoré kasína dnes ponúkajú odmeny bez potreby vkladu.</li><li><strong>Získavanie bonusov bez vkladu</strong>. Ako môžete získať bonusové prostriedky vo virtuálnych kasínach zadarmo.</li><li><strong>Denné otáčky zdarma</strong>. Získavajte otáčky zadarmo denne a vylepšite svoje šance na výhru.</li></ol>';
$c[] = $btn('https://www.facebook.com/groups/skfreespiny', 'Dnešné casino akcie', 'noopener') . '</div>';
$c[] = '<figure class="skh-img">' . $img(868, 'Free spiny na FB skupine') . '</figure>';
$c[] = '</section>';

$c[] = '<section class="skh-sec skh-center">';
$c[] = '<h2>Kasínové hry</h2>';
$c[] = '<p class="skh-lead">Vyskúšajte obľúbené automaty od výrobcov ako Apollo Games, Kajot, Synot Games či e-gaming. Demo verzie hráte zadarmo a bez registrácie priamo v prehliadači – spoznáte pravidlá, výherné línie aj bonusové kolá skôr, než budete hrať o skutočné peniaze. Hazardné hry sú určené iba osobám starším ako 18 rokov.</p>';
$c[] = '[aces-games-3 items_number="8" external_link="1" category="" items_id="" exclude_id="" vendor="" parent_id="" columns="4" order="" orderby="" title=""]';
$c[] = $btn('/automaty-zadarmo/', 'Všetky hry');
$c[] = '</section>';

$new = implode("\n", $c);

if ($mode !== 'apply') {
	WP_CLI::log($new);
	WP_CLI::log('--- Skúška: nič nezmenené. Zápis: wp eval-file ' . basename(__FILE__) . ' apply');
	return;
}
if (get_post_meta($id, '_sk_elementor_zaloha_content', true) === '') {
	update_post_meta($id, '_sk_elementor_zaloha_content', wp_slash($post->post_content));
	update_post_meta($id, '_sk_elementor_zaloha_mode', (string) get_post_meta($id, '_elementor_edit_mode', true));
}
$r = wp_update_post(['ID' => $id, 'post_content' => wp_slash($new)], true);
if (is_wp_error($r)) WP_CLI::error($r->get_error_message());
delete_post_meta($id, '_elementor_edit_mode');
if (function_exists('sk_cache_purge_post')) do_action('sk_cache_purge_post', $id);
WP_CLI::success('Úvod prevedený bez Elementoru (záloha v _sk_elementor_zaloha_content, späť: … spat).');
