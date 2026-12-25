<?php
/** Plugin Name: SK – spoločný dizajn */
defined('ABSPATH') || exit;

/** Beží iba na doménach zo SK_DESIGN_HOSTS, mimo administrácie a bez ?sk_original. */
/**
 * Domény, na ktorých je nový dizajn zapnutý. Pri nasadení na produkciu sem pridať 'sk-casina.sk'
 * (a 'www.sk-casina.sk', ak web beží aj na www) – viac netreba meniť.
 */
if (!defined('SK_DESIGN_HOSTS')) define('SK_DESIGN_HOSTS', ['dev.sk-casina.sk']);

function sk_design_active(): bool {
	static $on = null;
	if ($on !== null) return $on;
	if (defined('SK_DESIGN_OFF') && SK_DESIGN_OFF) return $on = false;
	// Pred spracovaním požiadavky ešte nevieme, či ide o REST – výsledok vtedy neukladáme.
	$v = !(is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)
		|| !in_array($host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')), SK_DESIGN_HOSTS, true)
		|| wp_parse_url(home_url('/'), PHP_URL_HOST) !== $host
		|| isset($_GET['sk_original']) || isset($_GET['elementor-preview']));
	if (did_action('parse_request') || is_admin()) $on = $v;
	return $v;
}

add_action('wp', static function () {
	if (!sk_design_active() || is_feed() || is_preview() || is_embed()) return;
	add_filter('body_class', static function ($classes) { $classes[] = 'sk-design'; return $classes; });
	add_action('wp_enqueue_scripts', static function () {
		$file = __DIR__ . '/sk-uvod/site.css';
		wp_enqueue_style('sk-design', plugin_dir_url(__FILE__) . 'sk-uvod/site.css', [], filemtime($file));
	}, 999);
	add_action('wp_head', static function () {
		echo '<link rel="preload" href="' . esc_url(plugin_dir_url(__FILE__) . 'sk-uvod/fonts/pjs-latin.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}, 1);
});

/** Slovenské texty namiesto anglických reťazcov šablóny a jadra. */
add_filter('gettext', static function ($translation, $text, $domain) {
	if (!sk_design_active()) return $translation;
	static $map = [
		'More '        => 'Ďalšie ',
		'T&Cs Apply'   => 'Platia podmienky',
		'Read more'    => 'Čítať ďalej',
		'Read More'    => 'Čítať ďalej',
		'Comment'      => 'Komentár',
		'Name'         => 'Meno',
		'Email'        => 'E-mail',
		'Website'      => 'Web',
		'Post Comment' => 'Pridať komentár',
		'Save my name, email, and website in this browser for the next time I comment.' => 'Uložiť meno, e-mail a web v tomto prehliadači pre ďalší komentár.',
		'Search ...'   => 'Hľadať…',
		'Search'       => 'Hľadať',
		'Nothing found' => 'Nič sa nenašlo',
		'Comment*'     => 'Váš komentár*',
		'Name*'        => 'Meno*',
		'Email*'       => 'E-mail*',
		'by'           => 'od',
		'All'          => 'Všetko',
		'Details'      => '– detaily',
		'Bonus Code'   => 'Promo kód',
		'Valid Until:' => 'Platí do:',
		'Enter keyword...' => 'Zadajte hľadaný výraz…',
		'Search results for: %s' => 'Výsledky hľadania: %s',
		'Error 404'    => 'Chyba 404',
		'Page not Found' => 'Stránka sa nenašla',
		'Nothing found.' => 'Nič sa nenašlo.',
		'Nothing found. Please try another search query.' => 'Nič sa nenašlo. Skúste iný hľadaný výraz.',
		'Go back to home page' => 'Späť na úvodnú stránku',
		'Enter keyword…'   => 'Zadajte hľadaný výraz…',
	];
	if ($translation === $text && isset($map[$text])) return $map[$text];
	return $translation;
}, 20, 3);

add_filter('gettext_with_context', static function ($translation, $text, $context, $domain) {
	if (sk_design_active() && $text === '%s ago' && $translation === $text) return 'pred %s';
	return $translation;
}, 20, 4);

/** „pred 2 týždne“ → „pred 2 týždňami“ (inštrumentál). */
add_filter('human_time_diff', static function ($since) {
	if (!sk_design_active() || !did_action('wp_head')) return $since;
	static $forms = [
		'sekundy' => 'sekundami', 'sekúnd' => 'sekundami', 'sekunda' => 'sekundou',
		'minúty' => 'minútami', 'minút' => 'minútami', 'minúta' => 'minútou',
		'hodiny' => 'hodinami', 'hodín' => 'hodinami', 'hodina' => 'hodinou',
		'dni' => 'dňami', 'dní' => 'dňami', 'deň' => 'dňom',
		'týždne' => 'týždňami', 'týždňov' => 'týždňami', 'týždeň' => 'týždňom',
		'mesiace' => 'mesiacmi', 'mesiacov' => 'mesiacmi', 'mesiac' => 'mesiacom',
		'roky' => 'rokmi', 'rokov' => 'rokmi', 'rok' => 'rokom',
	];
	return preg_replace_callback('/\p{L}+$/u', static fn($m) => $forms[$m[0]] ?? $m[0], trim($since));
}, 20);

/** [toc] – obsah článku z nadpisov H2. */
// [toc] registrujeme iba pri aktívnom dizajne – inak ostáva pôvodné správanie (napr. shortcode pluginu Fixed TOC).
add_action('wp', static function () { if (sk_design_active()) add_shortcode('toc', static function () { return '<!--sk-toc-->'; }); });
add_filter('the_content', static function ($html) {
	if (!sk_design_active() || strpos($html, '<!--sk-toc-->') === false) return $html;
	$items = [];
	$used = [];
	$html = preg_replace_callback('~<h2(\s[^>]*)?>(.*?)</h2>~is', static function ($m) use (&$items, &$used) {
		$attrs = $m[1] ?? '';
		$label = trim(wp_strip_all_tags($m[2]));
		if ($label === '' || strpos($attrs, 'skx') !== false) return $m[0];
		if (preg_match('~\sid=["\']([^"\']+)~', $attrs, $id)) {
			$slug = $id[1];
		} else {
			$slug = sanitize_title($label) ?: 'sekcia';
			$base = $slug; $n = 2;
			while (isset($used[$slug])) $slug = $base . '-' . $n++;
			$attrs .= ' id="' . esc_attr($slug) . '"';
		}
		$used[$slug] = true;
		$items[] = '<li><a href="#' . esc_attr($slug) . '">' . esc_html($label) . '</a></li>';
		return '<h2' . $attrs . '>' . $m[2] . '</h2>';
	}, $html);
	$toc = count($items) > 1
		? '<details class="sk-toc" open><summary>Obsah článku</summary><ol>' . implode('', $items) . '</ol></details>'
		: '';
	return str_replace(['<p><!--sk-toc--></p>', '<!--sk-toc-->'], $toc, $html);
}, 12);

/** Krátke popisy z ACES: vyváž neuzavreté HTML značky, aby nerozbili mriežku kariet. */
add_filter('get_post_metadata', static function ($value, $post_id, $key, $single) {
	static $keys = ['bonus_short_desc' => 1, 'casino_short_desc' => 1, 'game_short_desc' => 1, 'offer_short_desc' => 1];
	static $busy = false;
	if ($busy || !isset($keys[$key]) || is_admin() || !sk_design_active()) return $value;
	$busy = true;
	$raw = get_post_meta($post_id, $key, $single);
	$busy = false;
	if (is_string($raw) && $raw !== '' && strpos($raw, '<') !== false) {
		$raw = force_balance_tags($raw);
	}
	return $single ? [$raw] : $raw;
}, 10, 4);

/** Prázdne odseky (&nbsp;) z editora robia zbytočné medzery. */
add_filter('the_content', static function ($html) {
	if (!sk_design_active() || strpos($html, '<p') === false) return $html;
	return preg_replace('~<p[^>]*>(?:\s|&nbsp;|\xC2\xA0)*</p>~u', '', $html);
}, 99);

/** Demo hry: iframe výrobcu sa načíta až po kliknutí (rýchlejšie načítanie stránky). */
add_action('init', static function () {
	if (!sk_design_active() || !shortcode_exists('mch_game')) return;
	remove_shortcode('mch_game');
	add_shortcode('mch_game', static function ($atts) {
		$a = shortcode_atts(['iframe' => '', 'iframe_height' => '600'], $atts, 'mch_game');
		if (!$a['iframe']) return '';
		// V obsahu býva URL zakódovaná aj dvakrát („&amp;amp;“) – inak sa demo nespustí.
		$u = trim((string) $a['iframe']);
		for ($i = 0; $i < 4 && preg_match('/&(amp|#0?38);/i', $u); $i++) $u = preg_replace('/&(amp|#0?38);/i', '&', $u);
		$src = esc_url($u);
		$h = max(300, (int) $a['iframe_height']);
		$img = get_the_post_thumbnail_url(get_the_ID(), 'mercury-450-450') ?: '';
		$title = esc_html(get_the_title());
		// Servery výrobcov, ktorých demo sa nespustí (overené 25. 12. 2026) – namiesto čiernej plochy oznam.
		$dead = apply_filters('sk_demo_dead_hosts', ['cdk.spinfinity.casino', 'neocz01pffbe.syngamtech.com', 'games-promo.apollogames.com', 'static.pre.kajotgames.cz', 'gamelauncher-uu-pop.ifortuna.cz']);
		if (in_array(strtolower((string) wp_parse_url($u, PHP_URL_HOST)), $dead, true)) {
			return '<div class="game-iframe-wrapper sk-demo sk-demo-off" style="--h:' . min($h, 420) . 'px">'
				. ($img ? '<img class="sk-demo-bg" src="' . esc_url($img) . '" alt="" loading="lazy">' : '')
				. '<div class="sk-demo-play" role="note"><b>Demo ' . $title . ' je dočasne nedostupné</b>'
				. '<small>Server výrobcu hru momentálne nespustí. Vyskúšajte iné automaty zadarmo.</small>'
				. '<a class="sk-demo-alt" href="/automaty-zadarmo/">Ďalšie hry zadarmo</a></div></div>';
		}
		return '<div class="game-iframe-wrapper sk-demo" data-src="' . $src . '" data-h="' . $h . '" style="--h:' . $h . 'px">'
			. ($img ? '<img class="sk-demo-bg" src="' . esc_url($img) . '" alt="" loading="lazy">' : '')
			. '<button type="button" class="sk-demo-play"><span class="sk-demo-ico" aria-hidden="true">▶</span><b>Spustiť demo ' . $title . '</b><small>Zadarmo, bez registrácie · 18+</small></button>'
			. '<noscript><iframe src="' . $src . '" width="100%" height="' . $h . '" frameborder="0" allowfullscreen></iframe></noscript></div>';
	});
}, 99);

add_action('wp_footer', static function () {
	if (!sk_design_active() || !is_singular()) return;
	echo "<script>document.addEventListener('click',function(e){var b=e.target.closest('.sk-demo-play');if(!b)return;var w=b.closest('.sk-demo');var f=document.createElement('iframe');f.src=w.dataset.src;f.width='100%';f.height=w.dataset.h;f.setAttribute('frameborder','0');f.setAttribute('allowfullscreen','');f.allow='fullscreen; autoplay';w.innerHTML='';w.appendChild(f);w.classList.add('is-on');});if(window.innerWidth<760)document.querySelectorAll('details.sk-toc[open]').forEach(function(d){d.removeAttribute('open')});</script>\n";
}, 96);

/** Drobnosti v pätičke: slovenský placeholder vyhľadávania v hlavičke a užitočná stránka 404. */
add_action('wp_footer', static function () {
	if (!sk_design_active()) return;
	$js = "document.querySelectorAll('input[name=s]').forEach(function(i){if(/keyword/i.test(i.placeholder))i.placeholder='Zadajte hľadaný výraz…';if(!i.getAttribute('aria-label'))i.setAttribute('aria-label','Hľadať');});document.querySelectorAll('#scrolltop').forEach(function(a){a.title='Späť hore';a.setAttribute('aria-label','Späť hore');});";
	if (is_404()) {
		$links = [
			['/kalendar-free-spiny-dnes/', 'Free spiny dnes', 'Kalendár ponúk na dnešný deň'],
			['/bonusy/', 'Bonusy', 'Aktuálne bonusy a promo kódy'],
			['/online-kasina/', 'Online kasína', 'Kasína so slovenskou licenciou'],
			['/novinky/', 'Novinky', 'Články a návody'],
		];
		$h = '<div class="sk-404"><form role="search" method="get" action="' . esc_url(home_url('/')) . '" class="sk-404-search"><input type="search" name="s" placeholder="Čo hľadáte? Napr. Tipsport, free spiny…" aria-label="Hľadať"><button type="submit">Hľadať</button></form><ul>';
		foreach ($links as $l) $h .= '<li><a href="' . esc_url(home_url($l[0])) . '"><b>' . esc_html($l[1]) . '</b><span>' . esc_html($l[2]) . '</span></a></li>';
		$h .= '</ul></div>';
		$js .= "var c=document.querySelector('.error404 .space-page-content');if(c){c.insertAdjacentHTML('beforeend'," . wp_json_encode($h) . ");}";
	}
	echo '<script>' . $js . "</script>\n";
}, 95);

/** Rýchlosť: písma Roboto (Google) a Poppins sa v novom dizajne nepoužívajú – nenačítavať ich. */
add_action('wp_enqueue_scripts', static function () {
	if (!sk_design_active()) return;
	foreach (['mercury-googlefonts', 'elementor-gf-local-poppins', 'elementor-gf-local-roboto'] as $h) {
		wp_dequeue_style($h);
		wp_deregister_style($h);
	}
}, 1000);
add_filter('wp_resource_hints', static function ($urls, $type) {
	if (!sk_design_active() || $type !== 'dns-prefetch') return $urls;
	return array_values(array_filter($urls, static fn($u) => strpos(is_array($u) ? ($u['href'] ?? '') : $u, 'fonts.googleapis') === false));
}, 10, 2);

/** Bannery (widget v pätičke, [kalendar_banner]): obrázky načítať lenivo, partnerské odkazy označiť rel="sponsored nofollow". */
function sk_lazy_aff(string $html): string {
	if (stripos($html, '<img') === false && stripos($html, 'href=') === false) return $html;
	$html = preg_replace('~<img(?![^>]*\sloading=)~i', '<img loading="lazy"', $html);
	// Prázdny alt pri obrázku v odkaze → popis podľa cieľa (napr. „Bonusová ponuka – Sazka bonus“).
	$html = preg_replace_callback('~(<a\s[^>]*href="([^"]+)"[^>]*>\s*<img\b[^>]*?)\salt=""~i', static function ($m) {
		$u = html_entity_decode($m[2]);
		$path = (string) wp_parse_url($u, PHP_URL_PATH);
		if (preg_match('~^/go/([^/]+)~', $path, $g)) $label = ucfirst(str_replace('-', ' ', $g[1]));
		else { $h = preg_replace('~^(www|record|m)\.~', '', (string) wp_parse_url($u, PHP_URL_HOST)); $label = ucfirst(explode('.', $h)[0] ?? ''); }
		return $m[1] . ' alt="' . esc_attr('Bonusová ponuka – ' . $label) . '"';
	}, $html);
	$home = wp_parse_url(home_url(), PHP_URL_HOST);
	return preg_replace_callback('~<a\s([^>]*href="(https?://[^"]+)"[^>]*)>~i', static function ($m) use ($home) {
		$host = wp_parse_url(html_entity_decode($m[2]), PHP_URL_HOST);
		$go = strpos((string) wp_parse_url(html_entity_decode($m[2]), PHP_URL_PATH), '/go/') === 0;
		if (!$host || ($host === $home && !$go) || stripos($m[1], 'rel=') !== false) return $m[0];
		return '<a ' . $m[1] . ' rel="sponsored nofollow">';
	}, $html);
}
add_filter('widget_block_content', static fn($h) => sk_design_active() ? sk_lazy_aff((string) $h) : $h, 20);
add_action('init', static function () {
	global $shortcode_tags;
	if (!sk_design_active() || empty($shortcode_tags['kalendar_banner'])) return;
	$orig = $shortcode_tags['kalendar_banner'];
	$shortcode_tags['kalendar_banner'] = static fn($a = [], $c = null, $t = '') => sk_lazy_aff((string) call_user_func($orig, $a, $c, $t));
}, 100);

/** Ikony: namiesto celého Font Awesome (≈170 kB písiem a CSS) iba podmnožina použitých ikon (≈8 kB). */
add_action('wp_enqueue_scripts', static function () {
	if (!sk_design_active()) return;
	foreach (['fontawesome', 'font-awesome', 'font-awesome-5-all', 'font-awesome-4-shim'] as $h) {
		wp_dequeue_style($h);
		wp_deregister_style($h);
	}
	$f = WPMU_PLUGIN_DIR . '/sk-uvod/icons.css';
	wp_enqueue_style('sk-icons', WPMU_PLUGIN_URL . '/sk-uvod/icons.css', [], file_exists($f) ? (string) filemtime($f) : null);
}, 1001);

/** Owl Carousel (+ animate.css) sa používa iba v karuseloch [mercury-posts-8/9]; inde ho nenačítavať (s náhradnou funkciou pre scripts.js témy). */
add_action('wp_enqueue_scripts', static function () {
	if (!sk_design_active()) return;
	$post = is_singular() ? get_post() : null;
	if ($post && (has_shortcode($post->post_content, 'mercury-posts-8') || has_shortcode($post->post_content, 'mercury-posts-9'))) return;
	wp_dequeue_script('owl-carousel');
	wp_dequeue_style('owl-carousel');
	wp_dequeue_style('owl-carousel-animate');
	wp_add_inline_script('mercury-global-js', 'if(window.jQuery&&!jQuery.fn.owlCarousel){jQuery.fn.owlCarousel=function(){return this;};}', 'before');
}, 1002);


/** Názvy kasín v zoznamoch bez slova „recenzia“ (v nadpise detailu kasína zostáva). */
add_filter('the_title', static function ($title, $id = 0) {
	if (!$id || is_admin() || !sk_design_active() || get_post_type($id) !== 'casino') return $title;
	if (is_singular('casino') && (int) $id === get_queried_object_id() && in_the_loop()) return $title;
	return preg_replace('/\s+recenzia$/iu', '', $title);
}, 10, 2);

/** Úvod: vlastný text pod „Kasínové hry“ (pôvodne kópia textu o bonusoch). */
add_filter('the_content', static function ($html) {
	if (!sk_design_active() || !is_front_page() || strpos($html, 'data-id="8589c8a"') === false) return $html;
	$new = 'Vyskúšajte obľúbené automaty od výrobcov ako Apollo Games, Kajot, Synot Games či e-gaming. Demo verzie hráte zadarmo a bez registrácie priamo v prehliadači – spoznáte pravidlá, výherné línie aj bonusové kolá skôr, než budete hrať o skutočné peniaze. Hazardné hry sú určené iba osobám starším ako 18 rokov.';
	return preg_replace('~(data-id="8589c8a".*?<p[^>]*>).*?(</p>)~s', '$1' . $new . '$2', $html, 1);
}, 1003);
