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
		$head .= '</ul></details>';
	}
	$head .= '</div>';
	$head .= '<p class="skr-disc"><span aria-hidden="true">i</span>Odkazy „Do kasína“ a „Získať bonus“ sú partnerské. Ak sa cez ne zaregistrujete, môžeme získať províziu; hodnotenie to neovplyvňuje. Hazardné hry sú určené iba osobám starším ako 18 rokov.</p>';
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
		$alt = '<section class="skr-alts"><h2>Alternatívy k ' . esc_html($d['name']) . '</h2><p>Ak vám niečo nesedí, porovnajte ďalšie kasína, ktoré sme hodnotili rovnakými kritériami.</p><ul>';
		foreach ($alts as $a) {
			$ad = sk_review_data($a->ID);
			$alt .= '<li><a href="' . esc_url(get_permalink($a)) . '">'
				. (has_post_thumbnail($a) ? get_the_post_thumbnail($a, 'mercury-100-100', ['alt' => esc_attr($ad['name']), 'loading' => 'lazy']) : '<span class="skr-ph"></span>')
				. '<span class="skr-alt-name">' . esc_html($ad['name']) . '</span>'
				. '<span class="skr-alt-score">' . esc_html(sk_review_num($ad['overall'])) . ' / 5</span>'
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
