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

/**
 * TESTOVACÍ autor a snímky – len na ukážku rozloženia. Pred spustením nahradí konkrétny autor
 * (meno, rola, medailón, fotka) a skutočné snímky z testu. Pri 'test' => true sa zobrazí štítok „test“.
 */
const SK_REVIEW_AUTHOR = [
	'test'  => true,
	'name'  => 'Ján Novák',
	'role'  => 'Redaktor, recenzie online kasín',
	'bio'   => 'Online kasína so slovenskou licenciou sleduje od roku 2019. Pri recenziách kontroluje licenciu v zozname ÚRHH, registračný formulár, platobné metódy, bonusové podmienky a dostupnosť podpory. Ukážkový text – doplní konkrétny autor.',
	'photo' => '',
];
const SK_REVIEW_SHOTS = [
	['Lobby a filtre hier', 'Snímka z lobby kasína'],
	['Registračný formulár', 'Prvý krok registrácie'],
	['Pokladňa a platby', 'Ponuka platobných metód'],
];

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

function sk_review_data(int $id): array {
	$scores = [];
	foreach (SK_REVIEW_CRITERIA as $k => $label) {
		$v = get_post_meta($id, $k, true);
		if ($v !== '' && is_numeric($v)) $scores[$label] = (float) $v;
	}
	$overall = get_post_meta($id, 'casino_overall_rating', true);
	$overall = is_numeric($overall) ? (float) $overall : ($scores ? array_sum($scores) / count($scores) : 0.0);
	$isAvg = $scores && count($scores) === 4 && abs(array_sum($scores) / 4 - $overall) < 0.01;
	return ['name' => sk_review_name($id), 'overall' => $overall, 'scores' => $scores, 'avg' => $isAvg, 'updated' => sk_review_updated($id)];
}

function sk_review_author(): string {
	return SK_REVIEW_AUTHOR['name'] ?: 'Redakcia ' . html_entity_decode(get_bloginfo('name'), ENT_QUOTES, 'UTF-8');
}

function sk_review_avatar(string $cls = 'skr-ava'): string {
	$a = SK_REVIEW_AUTHOR;
	if ($a['photo']) return '<img class="' . $cls . '" src="' . esc_url($a['photo']) . '" alt="' . esc_attr($a['name']) . '" loading="lazy">';
	$ini = implode('', array_map(static fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim($a['name'])), 0, 2)));
	return '<span class="' . $cls . '" aria-hidden="true">' . esc_html(mb_strtoupper($ini)) . '</span>';
}

function sk_review_test_tag(): string {
	return SK_REVIEW_AUTHOR['test'] ? ' <em class="skr-test">test</em>' : '';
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
	$head .= '<div class="skr-score"><b>' . esc_html(sk_review_num($d['overall'])) . '</b><span>/ 5</span><small>Hodnotenie redakcie</small></div>';
	$head .= '<div class="skr-facts"><p class="skr-by">' . sk_review_avatar() . '<span><span class="skr-nm">Recenziu pripravil <a href="#skr-autor"><strong>' . esc_html(sk_review_author()) . '</strong></a>' . sk_review_test_tag() . '</span><small>' . esc_html(SK_REVIEW_AUTHOR['role']) . '</small></span></p>';
	$head .= '<p class="skr-date">Aktualizované: <time datetime="' . esc_attr(wp_date('Y-m-d', $d['updated'])) . '">' . esc_html(wp_date('j. n. Y', $d['updated'])) . '</time></p>';
	if ($d['scores']) {
		$head .= '<details class="skr-how"><summary>Ako hodnotíme</summary>';
		$head .= '<p>' . ($d['avg'] ? 'Celkové hodnotenie je priemer štyroch kritérií, každé na stupnici 1 až 5:' : 'Hodnotenie redakcie vychádza z týchto kritérií (stupnica 1 až 5):') . '</p><ul>';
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

	// Snímky z testu pred druhým H2.
	$shots = '<figure class="skr-shots"><figcaption><b>Snímky z našej kontroly</b>' . sk_review_test_tag() . '<span>Ako vyzerá ' . esc_html($d['name']) . ' po otvorení webu</span></figcaption><ul>';
	foreach (SK_REVIEW_SHOTS as $sh) $shots .= '<li><div class="skr-shot-ph" role="img" aria-label="' . esc_attr($sh[1]) . '"><span>' . esc_html($sh[1]) . '</span></div><p>' . esc_html($sh[0]) . '</p></li>';
	$shots .= '</ul></figure>';
	$n = 0;
	$html = preg_replace_callback('~<h2[\s>]~i', static function ($m) use (&$n, $shots) { return ++$n === 2 ? $shots . $m[0] : $m[0]; }, $html);

	// Medailón autora.
	$bio = '<section class="skr-author" id="skr-autor">' . sk_review_avatar('skr-ava skr-ava-l') . '<div><p class="skr-author-k">O autorovi recenzie' . sk_review_test_tag() . '</p><p class="skr-author-n">' . esc_html(sk_review_author()) . '</p><p class="skr-author-r">' . esc_html(SK_REVIEW_AUTHOR['role']) . '</p><p class="skr-author-b">' . esc_html(SK_REVIEW_AUTHOR['bio']) . '</p></div></section>';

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
				. '<span class="skr-alt-score">' . esc_html(sk_review_num($ad['overall'])) . ' / 5</span>'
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
		$out = preg_replace('~(space-organization-float-bar-rating.*?<span>)\s*<i class="fas fa-star"></i>\s*[\d.,]+/5~s', '${1}' . sk_review_num($d['overall']) . ' / 5', $out, 1);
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
		$home = home_url('/');
		$site = html_entity_decode(get_bloginfo('name'), ENT_QUOTES, 'UTF-8');
		$item = ['@type' => 'Organization', 'name' => $d['name']];
		if ($logo = get_the_post_thumbnail_url($id, 'full')) $item['image'] = $logo;
		$desc = trim(wp_strip_all_tags((string) get_post_meta($id, 'casino_short_desc', true)));
		$ld = [
			'@context'      => 'https://schema.org',
			'@type'         => 'Review',
			'@id'           => get_permalink($id) . '#recenzia',
			'name'          => html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8'),
			'url'           => get_permalink($id),
			'inLanguage'    => 'sk-SK',
			'itemReviewed'  => $item,
			'author'        => SK_REVIEW_AUTHOR['name'] ? ['@type' => 'Person', 'name' => SK_REVIEW_AUTHOR['name'], 'jobTitle' => SK_REVIEW_AUTHOR['role'], 'url' => get_permalink($id) . '#skr-autor'] : ['@type' => 'Organization', 'name' => sk_review_author(), 'url' => $home],
			'publisher'     => ['@type' => 'Organization', 'name' => $site, 'url' => $home],
			'datePublished' => get_post_time('c', true, $id),
			'dateModified'  => wp_date('c', $d['updated']),
			'reviewRating'  => ['@type' => 'Rating', 'ratingValue' => round($d['overall'], 2), 'bestRating' => 5, 'worstRating' => 1],
		];
		if ($desc !== '') $ld['reviewBody'] = $desc;
		$tag = '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
		return preg_replace('~</head>~i', $tag . '</head>', $out, 1);
	});
}, 1);
