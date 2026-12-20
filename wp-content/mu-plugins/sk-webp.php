<?php
/**
 * Plugin Name: SK – obrázky ako WebP (max. 900 px)
 * Description: Ku každému obrázku v uploads vytvorí WebP kópiu „<súbor>.sk.webp“ so šírkou najviac 900 px
 * (originály ostávajú nedotknuté) a na webe ich podáva namiesto originálov. Nové nahrané obrázky sa prevádzajú hneď.
 * Hromadný prevod: wp sk-webp convert
 */
defined('ABSPATH') || exit;

const SK_WEBP_MAX = 900;

/** WebP beží nezávisle od vzhľadu; vypína ho SK_WEBP_OFF (prepis HTML aj tvorbu kópií pri nahrávaní). */
function sk_webp_on(): bool {
	return !(defined('SK_WEBP_OFF') && SK_WEBP_OFF);
}
const SK_WEBP_Q   = 80;

/** Treba pre súbor vytvoriť WebP kópiu? (WebP do 900 px je už v poriadku.) */
/** Animované PNG (acTL) alebo WebP (ANIM) – takéto obrázky neprevádzame, aby sa nestratila animácia. */
function sk_webp_animated(string $file): bool {
	$h = @file_get_contents($file, false, null, 0, 4096);
	if (!is_string($h)) return false;
	if (strncmp($h, "\x89PNG", 4) === 0) return strpos($h, 'acTL') !== false;
	if (strncmp($h, 'RIFF', 4) === 0 && substr($h, 8, 4) === 'WEBP') return strpos($h, 'ANIM') !== false;
	return false;
}

function sk_webp_needed(string $file): bool {
	if (!preg_match('~\.(jpe?g|png|webp)$~i', $file) || substr($file, -8) === '.sk.webp') return false;
	if (!preg_match('~\.jpe?g$~i', $file) && sk_webp_animated($file)) return false;
	if (preg_match('~\.webp$~i', $file)) {
		$s = @getimagesize($file);
		return $s && $s[0] > SK_WEBP_MAX;
	}
	return true;
}

/** Vytvorí „<súbor>.sk.webp“. Vráti true, ak kópia existuje (alebo vznikla). */
function sk_webp_make(string $file, bool $force = false): bool {
	if (!is_file($file) || !sk_webp_needed($file)) return false;
	$dest = $file . '.sk.webp';
	if (!$force && is_file($dest) && filemtime($dest) >= filemtime($file)) return true;
	try {
		if (class_exists('Imagick') && !(defined('SK_WEBP_NO_IMAGICK') && SK_WEBP_NO_IMAGICK)) {
			$im = new Imagick($file);
			if ($im->getNumberImages() > 1) { $im->clear(); return false; } // animácia (APNG/animované WebP) – originál ostáva
			$im->setImageColorspace(Imagick::COLORSPACE_SRGB);
			if ($im->getImageWidth() > SK_WEBP_MAX) $im->resizeImage(SK_WEBP_MAX, 0, Imagick::FILTER_LANCZOS, 1);
			$im->stripImage();
			$im->setImageFormat('webp');
			$im->setImageCompressionQuality(SK_WEBP_Q);
			$im->setOption('webp:method', '5');
			$ok = $im->writeImage($dest . '.tmp');
			$im->clear();
		} else {
			$e = wp_get_image_editor($file);
			if (is_wp_error($e)) return false;
			$sz = $e->get_size();
			if ($sz['width'] > SK_WEBP_MAX) $e->resize(SK_WEBP_MAX, null);
			$e->set_quality(SK_WEBP_Q);
			// Editor WordPressu upravuje príponu podľa formátu – uložíme ako .webp a presunieme na .tmp.
			$res = $e->save($dest . '.tmp.webp', 'image/webp');
			$ok = !is_wp_error($res) && !empty($res['path']) && @rename($res['path'], $dest . '.tmp');
		}
		if ($ok && is_file($dest . '.tmp') && filesize($dest . '.tmp') > 0) {
			// Menší originál má prednosť (napr. už optimalizovaný obrázok) – kópiu nepoužijeme.
			if (filesize($dest . '.tmp') >= filesize($file)) { @unlink($dest . '.tmp'); @unlink($dest); return false; }
			return rename($dest . '.tmp', $dest);
		}
	} catch (Throwable $t) {
		error_log('sk-webp: ' . $file . ': ' . $t->getMessage());
	}
	@unlink($dest . '.tmp');
	return false;
}

/** Nové nahrané obrázky: originál aj všetky vygenerované veľkosti. */
add_filter('wp_generate_attachment_metadata', static function ($meta, $id) {
	if (!sk_webp_on()) return $meta;
	$file = get_attached_file($id);
	if (!$file) return $meta;
	sk_webp_make($file);
	if (!empty($meta['original_image'])) sk_webp_make(path_join(dirname($file), $meta['original_image']));
	foreach ((array) ($meta['sizes'] ?? []) as $s) if (!empty($s['file'])) sk_webp_make(path_join(dirname($file), $s['file']));
	return $meta;
}, 20, 2);

/** Zmazanie prílohy: zmazať aj WebP kópie. */
add_filter('wp_delete_file', static function ($file) {
	if (is_string($file) && is_file($file . '.sk.webp')) @unlink($file . '.sk.webp');
	return $file;
});

/** Na webe: adresy obrázkov z uploads nahradiť WebP kópiou, ak existuje; v srcset vynechať varianty širšie ako 900 px. */
function sk_webp_rewrite(string $html): string {
	// Meta značky (Open Graph, Twitter) a JSON-LD ponechajú originál vo väčšom rozlíšení pre sociálne siete a vyhľadávače.
	$keep = [];
	$html = preg_replace_callback('~<meta\b[^>]*>|<script\b[^>]*application/ld\+json[^>]*>.*?</script>~is', static function ($m) use (&$keep) {
		$keep[] = $m[0];
		return '<!--sk-webp-keep-' . (count($keep) - 1) . '-->';
	}, $html);
	$html = sk_webp_rewrite_urls($html);
	return preg_replace_callback('~<!--sk-webp-keep-(\d+)-->~', static fn($m) => $keep[(int) $m[1]], $html);
}

function sk_webp_rewrite_urls(string $html): string {
	$up = wp_get_upload_dir();
	$baseUrl = preg_replace('~^https?:~', '', $up['baseurl']);
	$baseDir = $up['basedir'];
	$path = wp_parse_url($up['baseurl'], PHP_URL_PATH);
	static $cache = [];
	$re = '~((?:https?:)?' . preg_quote($baseUrl, '~') . '|(?<![\w/.])' . preg_quote($path, '~') . ')(/[^"\'\s()<>,]+?\.(?:jpe?g|png|webp))(?![\w.])~i';
	$html = preg_replace_callback($re, static function ($m) use ($baseDir, &$cache) {
		$rel = rawurldecode($m[2]);
		if (substr($rel, -8) === '.sk.webp' || strpos($rel, '/elementor/') === 0) return $m[0];
		$f = $baseDir . $rel;
		$cache[$f] ??= is_file($f . '.sk.webp');
		return $cache[$f] ? $m[0] . '.sk.webp' : $m[0];
	}, $html);
	// srcset: bez kandidátov nad 900 px (ak zostane aspoň jeden menší).
	return preg_replace_callback('~\ssrcset="([^"]+)"~i', static function ($m) {
		$keep = $all = [];
		foreach (array_map('trim', explode(',', $m[1])) as $c) {
			if ($c === '') continue;
			$all[] = $c;
			if (!preg_match('~\s(\d+)w$~', $c, $w) || (int) $w[1] <= SK_WEBP_MAX) $keep[] = $c;
		}
		return $keep && count($keep) < count($all) ? ' srcset="' . esc_attr(implode(', ', $keep)) . '"' : $m[0];
	}, $html);
}

add_action('template_redirect', static function () {
	if (!sk_webp_on() || is_admin() || is_feed() || is_robots() || is_preview() || isset($_GET['elementor-preview'])) return;
	if (!function_exists('sk_own_host') || !sk_own_host()) return;
	if (isset($_GET['sk_nowebp']) && !in_array(strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')), ['sk-casina.sk', 'www.sk-casina.sk'], true)) return; // porovnanie na deve
	ob_start(static fn($out) => (is_string($out) && stripos($out, '<html') !== false) ? sk_webp_rewrite($out) : $out);
}, 0);

if (defined('WP_CLI') && WP_CLI) {
	/**
	 * Prevedie obrázky v uploads na WebP kópie (max. 900 px).
	 * [--force] Prepíše existujúce kópie. [--dry-run] Iba spočíta.
	 */
	WP_CLI::add_command('sk-webp convert', static function ($args, $assoc) {
		$base = wp_get_upload_dir()['basedir'];
		$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
		$n = $ok = $skip = $fail = 0; $before = $after = 0;
		foreach ($it as $f) {
			$p = $f->getPathname();
			if (strpos($p, $base . '/elementor/') === 0 || !sk_webp_needed($p)) { $skip++; continue; }
			$n++;
			if (!empty($assoc['dry-run'])) continue;
			if (sk_webp_make($p, !empty($assoc['force']))) { $ok++; $before += filesize($p); $after += filesize($p . '.sk.webp'); }
			else $fail++;
			if ($n % 200 === 0) WP_CLI::log("… $n");
		}
		WP_CLI::success(sprintf('na prevod: %d, hotovo: %d, chyby: %d, preskočené: %d, originály %.1f MB → WebP %.1f MB', $n, $ok, $fail, $skip, $before / 1048576, $after / 1048576));
	});
}
