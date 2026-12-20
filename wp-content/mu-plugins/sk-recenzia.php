<?php
/**
 * Plugin Name: SK – recenzie kasín (transparentnosť a štruktúrované dáta)
 * Description: Na detaile kasína zobrazí autora, dátum aktualizácie, hodnotenie s kritériami a partnerské upozornenie,
 * pridá obsah recenzie a alternatívy a nahradí chybné JSON-LD z témy správnym Review. Iba keď je aktívny nový dizajn.
 */
defined('ABSPATH') || exit;

const SK_REVIEW_CRITERIA = [
	'casino_rating_trust'    => 'Dôvera a férovosť',
	'casino_rating_games'    => 'Hry a softvér',
	'casino_rating_bonus'    => 'Bonusy a propagácia',
	'casino_rating_customer' => 'Zákaznícka podpora',
];

/*
 * Autor recenzie: používateľ WordPressu vybraný pri kasíne (meta „sk_review_author“, pole v administrácii).
 * Rola: meta používateľa „sk_author_role“, medailón: „Životopisné údaje“ v profile, fotka: meta „sk_author_photo“ (ID obrázka).
 * Bez vybraného autora sa uvádza pravdivé redakčné autorstvo („Redakcia …“) – nič sa nevymýšľa.
 * Snímky z kontroly: meta „sk_review_shots“ = ID obrázkov z knižnice médií oddelené čiarkou (popis a dátum z obrázka).
 * Bez snímok sa sekcia nezobrazí.
 */

function sk_review_on(): bool {
	return function_exists('sk_design_active') && sk_design_active() && is_singular('casino');
}

/* Recenzia má vlastný obsah (TOC). Plugin Fixed TOC by pridal druhý obsah a prepísal ID nadpisov – na recenzii ho vypneme. */
add_action('wp_enqueue_scripts', static function () {
	if (!sk_review_on()) return;
	global $wp_filter;
	if (empty($wp_filter['wp_enqueue_scripts'])) return;
	foreach ($wp_filter['wp_enqueue_scripts']->callbacks as $prio => $cbs) {
		foreach ($cbs as $cb) {
			$f = $cb['function'];
			if (is_array($f) && is_object($f[0]) && stripos(get_class($f[0]), 'fixedtoc') !== false) remove_action('wp_enqueue_scripts', $f, $prio);
		}
	}
}, 1);

function sk_review_num(float $n): string {
	return rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',');
}

/** Názov hodnoteného kasína bez slova „recenzia“. */
function sk_review_name(int $id): string {
	$t = html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8');
	return trim(preg_replace('/\s+recenzia$/iu', '', $t));
}

/** Dátum poslednej kontroly: z vety „Recenzia bola aktualizovaná D. M. RRRR“ v texte, inak dátum úpravy. */
function sk_review_updated(int $id): int {
	$c = (string) get_post_field('post_content', $id);
	if (preg_match('/aktualizovan[áa]\s+(\d{1,2})\.\s*(\d{1,2})\.\s*(20\d\d)/u', $c, $m)) {
		$ts = mktime(12, 0, 0, (int) $m[2], (int) $m[1], (int) $m[3]);
		if ($ts) return $ts;
	}
	return (int) get_post_modified_time('U', true, $id);
}

/**
 * Hodnotenie redakcie – jedno pravidlo pre detail, lištu, alternatívy aj karty:
 * pri všetkých štyroch kritériách priemer (metodika), inak uložená celková známka (chýbajúce kritériá sa nedopočítavajú).
 */
function sk_review_data(int $id): array {
	$scores = [];
	foreach (SK_REVIEW_CRITERIA as $k => $label) {
		$v = get_post_meta($id, $k, true);
		if ($v !== '' && is_numeric($v)) $scores[$label] = (float) $v;
	}
	$stored = get_post_meta($id, 'casino_overall_rating', true);
	$stored = is_numeric($stored) ? (float) $stored : null;
	$full = count($scores) === count(SK_REVIEW_CRITERIA);
	$overall = $full ? array_sum($scores) / count($scores) : (float) ($stored ?? 0);
	return ['name' => sk_review_name($id), 'overall' => $overall, 'scores' => $scores, 'avg' => $full, 'stored' => $stored,
		'mismatch' => $full && $stored !== null && abs($stored - $overall) >= 0.005, 'updated' => sk_review_updated($id)];
}

/** Zaokrúhlenie hodnotenia na jedno desatinné miesto (rovnako ako karty kasín). */
function sk_review_score_label(float $v): string {
	return number_format(round($v + 1e-9, 1), 1, ',', '');
}

/** Vybraný autor recenzie alebo null (redakčné autorstvo). */
function sk_review_author_user(int $id): ?WP_User {
	$uid = (int) get_post_meta($id, 'sk_review_author', true);
	$u = $uid ? get_userdata($uid) : false;
	return ($u && trim($u->display_name) !== '' && user_can($u, 'edit_posts')) ? $u : null;
}

function sk_review_author(int $id = 0): string {
	$u = $id ? sk_review_author_user($id) : null;
	return $u ? $u->display_name : 'Redakcia ' . html_entity_decode(get_bloginfo('name'), ENT_QUOTES, 'UTF-8');
}

/** Profil autora: archív autora, ak má zverejnené články; inak medailón priamo v recenzii. */
function sk_review_author_url(int $id): string {
	$u = sk_review_author_user($id);
	if (!$u) return home_url('/o-nas/');
	return count_user_posts($u->ID, 'post', true) > 0 ? get_author_posts_url($u->ID) : get_permalink($id) . '#skr-autor';
}

function sk_review_avatar(int $id, string $cls = 'skr-ava'): string {
	$u = sk_review_author_user($id);
	$photo = $u ? (int) get_user_meta($u->ID, 'sk_author_photo', true) : 0;
	if ($photo && ($src = wp_get_attachment_image_url($photo, 'thumbnail'))) return '<img class="' . $cls . '" src="' . esc_url($src) . '" alt="' . esc_attr($u->display_name) . '" loading="lazy" width="72" height="72">';
	$name = $u ? $u->display_name : 'SK';
	$ini = implode('', array_map(static fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim($name)), 0, 2)));
	return '<span class="' . $cls . '" aria-hidden="true">' . esc_html(mb_strtoupper($ini)) . '</span>';
}

/** Skutočné snímky z kontroly (prílohy). */
function sk_review_shots(int $id): array {
	$ids = array_filter(array_map('intval', preg_split('/[\s,;]+/', (string) get_post_meta($id, 'sk_review_shots', true))));
	$out = [];
	foreach ($ids as $aid) {
		if (get_post_type($aid) !== 'attachment' || !wp_attachment_is_image($aid)) continue;
		$cap = trim(wp_get_attachment_caption($aid)) ?: trim((string) get_post_meta($aid, '_wp_attachment_image_alt', true));
		$out[] = ['id' => $aid, 'caption' => $cap, 'alt' => trim((string) get_post_meta($aid, '_wp_attachment_image_alt', true)) ?: $cap, 'date' => get_post_time('U', true, $aid)];
	}
	return $out;
}

function sk_review_terms(int $id, string $tax): array {
	$t = get_the_terms($id, $tax);
	return is_array($t) ? wp_list_pluck($t, 'name') : [];
}

function sk_review_list(array $a, int $max = 2): string {
	$a = array_slice(array_values($a), 0, $max);
	$map = ['Platobná karta' => 'platobnú kartu', 'Na prevádzke' => 'pobočku', 'Bankový prevod' => 'bankový prevod', 'Stávková kancelária' => 'stávková kancelária',
		'Casino turnaje' => 'turnaje', 'Progresívne jackpoty' => 'progresívne jackpoty', 'Lotérie' => 'lotérie', 'Žreby' => 'žreby', 'Automaty' => 'automaty', 'Ruleta' => 'ruleta', 'Blackjack' => 'blackjack'];
	$a = array_map(static fn($x) => $map[$x] ?? $x, $a);
	return count($a) > 1 ? implode(', ', array_slice($a, 0, -1)) . ' a ' . end($a) : ($a[0] ?? '');
}

/**
 * Krátky popis alternatívy oproti práve čítanému kasínu – iba z údajov na webe (hodnotenia, výrobcovia,
 * platby, ponuka). Vlastný text redakcie má prednosť: meta pole „sk_alt_pitch“ pri kasíne.
 */
function sk_review_pitch(int $cur, int $alt): string {
	$own = trim((string) get_post_meta($alt, 'sk_alt_pitch', true));
	if ($own !== '') return $own;
	$out = []; $feat = [];
	$better = ['casino_rating_bonus' => 'výhodnejšie bonusy', 'casino_rating_customer' => 'lepšia zákaznícka podpora', 'casino_rating_games' => 'silnejšia ponuka hier', 'casino_rating_trust' => 'vyššia dôvera a férovosť'];
	foreach ($better as $k => $txt) {
		$a = (float) get_post_meta($alt, $k, true); $c = (float) get_post_meta($cur, $k, true);
		if ($a > $c) $out[] = $txt . ' (' . sk_review_num($a) . '/5)';
	}
	$prod = array_diff(sk_review_terms($alt, 'withdrawal-limit'), sk_review_terms($cur, 'withdrawal-limit'));
	if ($prod) $feat[] = 'navyše ' . sk_review_list($prod);
	$wd = array_diff(sk_review_terms($alt, 'withdrawal-method'), sk_review_terms($cur, 'withdrawal-method'));
	if ($wd) $feat[] = 'výber aj cez ' . sk_review_list($wd);
	$sa = count(sk_review_terms($alt, 'software')); $sc = count(sk_review_terms($cur, 'software'));
	if ($sa >= $sc + 3) $feat[] = 'viac výrobcov hier (' . $sa . ' oproti ' . $sc . ')';
	$dep = array_diff(sk_review_terms($alt, 'deposit-method'), sk_review_terms($cur, 'deposit-method'));
	if ($dep) $feat[] = 'vklad aj cez ' . sk_review_list($dep);
	if (in_array('Stávková kancelária', sk_review_terms($cur, 'withdrawal-limit'), true) && !in_array('Stávková kancelária', sk_review_terms($alt, 'withdrawal-limit'), true)) $feat[] = 'samostatné kasíno bez športových stávok';
	$out = array_values(array_filter([$out[0] ?? null, $feat[0] ?? null, $out[1] ?? null, $feat[1] ?? null]));
	if (!$out) {
		$best = ''; $bv = 0;
		foreach (SK_REVIEW_CRITERIA as $k => $label) { $v = (float) get_post_meta($alt, $k, true); if ($v > $bv) { $bv = $v; $best = $label; } }
		if ($best) $out[] = 'silná stránka: ' . mb_strtolower($best) . ' (' . sk_review_num($bv) . '/5)';
	}
	$txt = implode(' · ', array_slice($out, 0, 2));
	return $txt === '' ? '' : mb_strtoupper(mb_substr($txt, 0, 1)) . mb_substr($txt, 1);
}

/** Pole hlavičky recenzie, obsah a alternatívy v texte. */
add_filter('the_content', static function ($html) {
	if (!sk_review_on() || !in_the_loop() || !is_main_query() || get_the_ID() !== get_queried_object_id()) return $html;
	$id = get_the_ID();
	$d = sk_review_data($id);
	if ($d['overall'] <= 0) return $html;

	$head = '<aside class="skr-meta" aria-label="O tejto recenzii">';
	$au = sk_review_author_user($id);
	$role = $au ? trim((string) get_user_meta($au->ID, 'sk_author_role', true)) : 'Recenzie podľa jednotnej metodiky';
	$head .= '<div class="skr-score"><b>' . esc_html(sk_review_score_label($d['overall'])) . '</b><span>/ 5</span><small>Hodnotenie redakcie</small></div>';
	$head .= '<div class="skr-facts"><p class="skr-by">' . sk_review_avatar($id) . '<span><span class="skr-nm">' . ($au ? 'Recenziu pripravil' : 'Recenziu pripravila') . ' <a href="#skr-autor"><strong>' . esc_html(sk_review_author($id)) . '</strong></a></span>' . ($role !== '' ? '<small>' . esc_html($role) . '</small>' : '') . '</span></p>';
	$head .= '<p class="skr-date">Aktualizované: <time datetime="' . esc_attr(wp_date('Y-m-d', $d['updated'])) . '">' . esc_html(wp_date('j. n. Y', $d['updated'])) . '</time></p>';
	if ($d['scores']) {
		$head .= '<details class="skr-how"><summary>Ako hodnotíme</summary>';
		$head .= '<p>' . ($d['avg'] ? 'Celkové hodnotenie je priemer štyroch kritérií, každé na stupnici 1 až 5, zaokrúhlený na jedno desatinné miesto:' : 'Niektoré kritériá zatiaľ nie sú ohodnotené, preto uvádzame celkové hodnotenie redakcie. Ohodnotené kritériá (stupnica 1 až 5):') . '</p><ul>';
		foreach ($d['scores'] as $label => $v) $head .= '<li><span>' . esc_html($label) . '</span><b>' . esc_html(sk_review_num($v)) . '</b></li>';
		$head .= '</ul><p class="skr-more"><a href="' . esc_url(home_url('/ako-hodnotime/')) . '">Podrobne o hodnotení →</a></p></details>';
	}
	$head .= '</div>';
	$head .= '<p class="skr-disc"><span class="skr-disc-i" aria-hidden="true">i</span><span class="skr-disc-t">Odkazy „Do kasína“ a „Získať bonus“ sú partnerské. Ak sa cez ne zaregistrujete, môžeme získať províziu; hodnotenie to neovplyvňuje. Hazardné hry sú určené iba osobám starším ako 18 rokov. <a href="' . esc_url(home_url('/zodpovedne-hranie/')) . '">Zodpovedné hranie</a></span></p>';
	$head .= '</aside>';

	// Obsah recenzie pred prvým H2 (ak ho text ešte nemá).
	if (strpos($html, '<!--sk-toc-->') === false && substr_count(strtolower($html), '<h2') > 2) {
		$html = preg_replace('~<h2[\s>]~i', '<!--sk-toc--><!--skr-toc-->$0', $html, 1);
	}

	// Snímky z kontroly pred druhým H2 – iba skutočné obrázky; bez nich sa sekcia nezobrazí.
	$list = sk_review_shots($id);
	if ($list) {
		$shots = '<figure class="skr-shots"><figcaption><b>Snímky z našej kontroly</b><span>' . esc_html($d['name']) . '</span></figcaption><ul>';
		foreach ($list as $sh) {
			$shots .= '<li>' . wp_get_attachment_image($sh['id'], 'large', false, ['alt' => $sh['alt'], 'loading' => 'lazy', 'class' => 'skr-shot-img'])
				. '<p>' . esc_html($sh['caption']) . ' <time datetime="' . esc_attr(wp_date('Y-m-d', $sh['date'])) . '">' . esc_html(wp_date('j. n. Y', $sh['date'])) . '</time></p></li>';
		}
		$shots .= '</ul></figure>';
		$n = 0;
		$html = preg_replace_callback('~<h2[\s>]~i', static function ($m) use (&$n, $shots) { return ++$n === 2 ? $shots . $m[0] : $m[0]; }, $html);
	}

	// Medailón autora (skutočný profil) alebo pravdivé redakčné autorstvo.
	if ($au) {
		$bio = '<section class="skr-author" id="skr-autor">' . sk_review_avatar($id, 'skr-ava skr-ava-l') . '<div><p class="skr-author-k">O autorovi recenzie</p><p class="skr-author-n"><a href="' . esc_url(get_author_posts_url($au->ID)) . '">' . esc_html($au->display_name) . '</a></p>'
			. ($role !== '' ? '<p class="skr-author-r">' . esc_html($role) . '</p>' : '')
			. (trim($au->description) !== '' ? '<p class="skr-author-b">' . esc_html($au->description) . '</p>' : '') . '</div></section>';
	} else {
		$bio = '<section class="skr-author" id="skr-autor">' . sk_review_avatar($id, 'skr-ava skr-ava-l') . '<div><p class="skr-author-k">O recenzii</p><p class="skr-author-n">' . esc_html(sk_review_author($id)) . '</p>'
			. '<p class="skr-author-b">Recenzie pripravujeme podľa jednotnej metodiky a pravidelne ich aktualizujeme. <a href="' . esc_url(home_url('/ako-hodnotime/')) . '">Ako hodnotíme kasína</a> · <a href="' . esc_url(home_url('/o-nas/')) . '">O nás</a></p></div></section>';
	}

	// Alternatívy: iné kasína s najvyšším hodnotením redakcie.
	$alts = get_posts(['post_type' => 'casino', 'post_status' => 'publish', 'posts_per_page' => 3, 'post__not_in' => [$id],
		'meta_key' => 'casino_overall_rating', 'orderby' => ['meta_value_num' => 'DESC', 'modified' => 'DESC'], 'no_found_rows' => true]);
	$alt = '';
	if ($alts) {
		$alt = '<section class="skr-alts"><h2>Alternatívy k ' . esc_html($d['name']) . '</h2><p>Ak vám niečo nesedí, porovnajte ďalšie kasína, ktoré sme hodnotili rovnakými kritériami. Pri každom uvádzame, v čom sa od ' . esc_html($d['name']) . ' líši.</p><ul>';
		foreach ($alts as $a) {
			$ad = sk_review_data($a->ID);
			$alt .= '<li><a href="' . esc_url(get_permalink($a)) . '">'
				. (has_post_thumbnail($a) ? get_the_post_thumbnail($a, 'mercury-100-100', ['alt' => esc_attr($ad['name']), 'loading' => 'lazy']) : '<span class="skr-ph"></span>')
				. '<span class="skr-alt-name">' . esc_html($ad['name']) . '</span>'
				. '<span class="skr-alt-score">' . esc_html(sk_review_score_label($ad['overall'])) . ' / 5</span>'
				. (($pt = sk_review_pitch($id, $a->ID)) !== '' ? '<span class="skr-alt-why">' . implode('', array_map(static fn($x) => '<span>' . esc_html(mb_strtoupper(mb_substr($x, 0, 1)) . mb_substr($x, 1)) . '</span>', explode(' · ', $pt))) . '</span>' : '')
				. '<span class="skr-alt-go">Recenzia →</span></a></li>';
		}
		$alt .= '</ul><p class="skr-alts-all"><a href="' . esc_url(home_url('/online-kasina/')) . '">Porovnanie všetkých online kasín →</a></p></section>';
	}
	return $head . $html . $bio . $alt;
}, 11);

/** Nadpis obsahu pre recenzie. */
add_filter('the_content', static function ($html) {
	if (strpos($html, '<!--skr-toc-->') === false) return $html;
	return str_replace(['<!--skr-toc-->', '<summary>Obsah článku</summary>'], ['', '<summary>Obsah recenzie</summary>'], $html);
}, 13);

/** JSON-LD: nahradí Review z témy (prázdny autor, zlý názov a formát dátumu) správnym zápisom. */
add_action('template_redirect', static function () {
	if (!sk_review_on()) return;
	ob_start(static function ($out) {
		$id = get_queried_object_id();
		if (!$id || stripos($out, '</head>') === false) return $out;
		$out = preg_replace('~<script type="application/ld\+json">\s*\{\s*"@context":\s*"http://schema\.org/",\s*"@type":\s*"Review".*?</script>~s', '', $out);
		$d = sk_review_data($id);
		if ($d['overall'] <= 0) return $out;
		// Plávajúca lišta: rovnaké číslo hodnotenia ako v recenzii a názov kasína bez slova „recenzia“.
		$out = preg_replace('~(space-organization-float-bar-rating.*?<span>)\s*<i class="fas fa-star"></i>\s*[\d.,]+/5~s', '${1}' . sk_review_score_label($d['overall']) . ' / 5', $out, 1);
		$out = preg_replace('~(space-organization-float-bar-title-wrap[^>]*>)\s*[^<]*~', '${1}' . esc_html($d['name']), $out, 1);
		// Plávajúca lišta: bonus kasína (z poľa „casino_terms_desc“, rovnaký text ako v karte kasína).
		$terms = (string) get_post_meta($id, 'casino_terms_desc', true);
		if ($terms !== '') {
			$main = preg_match('~<strong[^>]*>(.*?)</strong>~is', $terms, $mm) ? trim(wp_strip_all_tags($mm[1])) : '';
			$rest = $main !== '' ? trim(wp_strip_all_tags(preg_replace('~^.*?</strong>~is', '', $terms))) : '';
			if ($main === '') $main = trim(wp_strip_all_tags($terms));
			$rest = trim(preg_replace('/\s+/u', ' ', $rest));
			$bonus = '<div class="skfb-bonus"><small>Bonus</small><b>' . esc_html($main) . '</b>' . ($rest !== '' ? '<span>' . esc_html($rest) . '</span>' : '') . '</div>';
			$out = preg_replace('~<div class="space-organization-float-bar-button ~', $bonus . '$0', $out, 1);
		}
		// Redakčné hodnotenie vlastnou organizáciou nemá nárok na hviezdičky Google → bez Review/Rating.
		// Article s pravdivým autorom; s Yoastom sa odkazuje na jeho WebPage a Organization (@id).
		$home = home_url('/');
		$site = html_entity_decode(get_bloginfo('name'), ENT_QUOTES, 'UTF-8');
		$url = get_permalink($id);
		$au = sk_review_author_user($id);
		$org = ['@type' => 'Organization', 'name' => $site, 'url' => $home];
		if (defined('WPSEO_VERSION')) $org = ['@id' => $home . '#organization'];
		$ld = [
			'@context'         => 'https://schema.org',
			'@type'            => 'Article',
			'@id'              => $url . '#recenzia',
			'headline'         => html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8'),
			'url'              => $url,
			'mainEntityOfPage' => defined('WPSEO_VERSION') ? ['@id' => $url] : $url,
			'inLanguage'       => 'sk-SK',
			'author'           => $au ? ['@type' => 'Person', 'name' => $au->display_name, 'url' => sk_review_author_url($id)] : $org,
			'publisher'        => $org,
			'datePublished'    => get_post_time('c', true, $id),
			'dateModified'     => wp_date('c', $d['updated']),
			'about'            => ['@type' => 'Organization', 'name' => $d['name']],
		];
		if ($logo = get_the_post_thumbnail_url($id, 'full')) $ld['image'] = $logo;
		$tag = '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
		return preg_replace('~</head>~i', $tag . '</head>', $out, 1);
	});
}, 1);

/* Yoast: na recenzii bez vybraného autora nevypisovať osobu „Admin“ (autor príspevku vo WordPresse). */
add_filter('wpseo_schema_needs_author', static function ($need) {
	return (is_singular('casino') && !sk_review_author_user(get_queried_object_id())) ? false : $need;
});
add_filter('wpseo_enhanced_slack_data', static function ($data) {
	if (!is_singular('casino') || !is_array($data)) return $data;
	foreach (array_keys($data) as $k) if (stripos((string) $k, 'written') !== false || stripos((string) $k, 'autor') !== false || stripos((string) $k, 'napísal') !== false) $data[$k] = sk_review_author(get_queried_object_id());
	return $data;
});

/* ---------- Administrácia: autor a snímky pri kasíne ---------- */
add_action('add_meta_boxes_casino', static function () {
	add_meta_box('sk-review-meta', 'Recenzia – autor a snímky', static function ($post) {
		wp_nonce_field('sk_review_meta', 'sk_review_meta_nonce');
		$cur = (int) get_post_meta($post->ID, 'sk_review_author', true);
		echo '<p><label for="sk_review_author"><b>Autor recenzie</b></label><br><select name="sk_review_author" id="sk_review_author" style="width:100%"><option value="0">— Redakcia (bez konkrétneho autora) —</option>';
		foreach (get_users(['capability' => 'edit_posts', 'orderby' => 'display_name']) as $u) echo '<option value="' . (int) $u->ID . '"' . selected($cur, $u->ID, false) . '>' . esc_html($u->display_name) . '</option>';
		echo '</select><br><small>Rola a fotka: profil používateľa (polia „sk_author_role“, „sk_author_photo“), medailón: Životopisné údaje.</small></p>';
		echo '<p><label for="sk_review_shots"><b>Snímky z kontroly</b> (ID obrázkov, oddelené čiarkou)</label><input type="text" class="widefat" name="sk_review_shots" id="sk_review_shots" value="' . esc_attr((string) get_post_meta($post->ID, 'sk_review_shots', true)) . '"><small>Popis a dátum sa berú z obrázka. Bez snímok sa sekcia nezobrazí.</small></p>';
	}, 'casino', 'side');
});
add_action('save_post_casino', static function ($id) {
	if (!isset($_POST['sk_review_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sk_review_meta_nonce'])), 'sk_review_meta') || !current_user_can('edit_post', $id)) return;
	$a = (int) ($_POST['sk_review_author'] ?? 0);
	$a ? update_post_meta($id, 'sk_review_author', $a) : delete_post_meta($id, 'sk_review_author');
	$sh = implode(',', array_filter(array_map('intval', preg_split('/[\s,;]+/', sanitize_text_field(wp_unslash($_POST['sk_review_shots'] ?? ''))))));
	$sh ? update_post_meta($id, 'sk_review_shots', $sh) : delete_post_meta($id, 'sk_review_shots');
});
add_action('show_user_profile', 'sk_review_user_fields');
add_action('edit_user_profile', 'sk_review_user_fields');
function sk_review_user_fields($u): void {
	echo '<h2>Autor recenzií (SK)</h2><table class="form-table"><tr><th><label for="sk_author_role">Rola</label></th><td><input type="text" class="regular-text" name="sk_author_role" id="sk_author_role" value="' . esc_attr((string) get_user_meta($u->ID, 'sk_author_role', true)) . '"></td></tr>'
		. '<tr><th><label for="sk_author_photo">Fotka (ID obrázka)</label></th><td><input type="number" name="sk_author_photo" id="sk_author_photo" value="' . esc_attr((string) get_user_meta($u->ID, 'sk_author_photo', true)) . '"></td></tr></table>';
}
add_action('personal_options_update', 'sk_review_user_save');
add_action('edit_user_profile_update', 'sk_review_user_save');
function sk_review_user_save($uid): void {
	if (!current_user_can('edit_user', $uid)) return;
	check_admin_referer('update-user_' . $uid);
	update_user_meta($uid, 'sk_author_role', sanitize_text_field(wp_unslash($_POST['sk_author_role'] ?? '')));
	update_user_meta($uid, 'sk_author_photo', (int) ($_POST['sk_author_photo'] ?? 0));
}

/** Používatelia vybraní ako autori recenzií – ich profil (archív autora) sa nepresmerúva. */
function sk_review_author_ids(): array {
	global $wpdb;
	return array_map('intval', $wpdb->get_col("SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'sk_review_author' AND meta_value > 0"));
}

/* ---------- WP-CLI: kontrola hodnotení ---------- */
if (defined('WP_CLI') && WP_CLI) {
	/** wp sk-recenzia skore – priemer kritérií oproti uloženej celkovej známke (rozpory pred opravou dát). */
	WP_CLI::add_command('sk-recenzia skore', static function ($a, $assoc) {
		$rows = [];
		foreach (get_posts(['post_type' => 'casino', 'post_status' => 'publish', 'numberposts' => -1]) as $p) {
			$d = sk_review_data($p->ID);
			$rows[] = ['ID' => $p->ID, 'kasino' => $d['name'], 'kriteria' => count($d['scores']) . '/4', 'priemer' => $d['avg'] ? round($d['overall'], 2) : '—',
				'ulozene' => $d['stored'] ?? '—', 'zobrazene' => sk_review_score_label($d['overall']), 'stav' => !$d['avg'] ? 'neúplné kritériá' : ($d['mismatch'] ? 'ROZPOR' : 'OK'),
				'autor' => sk_review_author($p->ID), 'snimky' => count(sk_review_shots($p->ID))];
		}
		WP_CLI\Utils\format_items($assoc['format'] ?? 'table', $rows, array_keys($rows[0]));
	});
}
