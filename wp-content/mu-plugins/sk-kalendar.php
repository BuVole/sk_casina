<?php
/** Plugin Name: SK – nový kalendár ponúk (dizajn A) */
defined('ABSPATH') || exit;

add_action('init', static function () {
	if (!function_exists('sk_design_active') || !sk_design_active()) return;
	remove_shortcode('kalendar');
	add_shortcode('kalendar', 'sk_kalendar_render');
}, 99);

function sk_kalendar_items(string $cat): array {
	$q = new WP_Query([
		'post_type' => 'casino-kalendar', 'post_status' => 'publish', 'posts_per_page' => -1, 'no_found_rows' => true,
		'meta_key' => 'top_kalendar', 'orderby' => ['meta_value' => 'DESC', 'title' => 'ASC'],
		'tax_query' => [['taxonomy' => 'casino_kalendar_category', 'field' => 'slug', 'terms' => $cat]],
	]);
	$out = [];
	foreach ($q->posts as $p) {
		$f = static fn($k) => function_exists('get_field') ? get_field($k, $p->ID) : get_post_meta($p->ID, $k, true);
		$rel = $f('kalendar_kasino');
		$cid = (is_array($rel) && !empty($rel[0]->ID)) ? $rel[0]->ID : 0;
		$url = (string) $f('kalendar_url');
		if ($url === '' && $cid) $url = (string) get_post_meta($cid, 'casino_external_link', true);
		$tags = [];
		foreach ((array) get_the_terms($p->ID, 'casino_subcategory') as $t) if ($t instanceof WP_Term) $tags[] = $t->name;
		$casino = $cid ? trim(preg_replace('/\s+(casino\s+)?recenzia$/iu', '', html_entity_decode(get_the_title($cid), ENT_QUOTES, 'UTF-8'))) : '';
		$out[] = [
			'title' => html_entity_decode(get_the_title($p), ENT_QUOTES, 'UTF-8'),
			'excerpt' => get_the_excerpt($p),
			'info' => (string) $f('kalendar_info_popis'),
			'top' => (bool) $f('top_kalendar'),
			'url' => $url,
			'logo' => $cid ? get_the_post_thumbnail_url($cid, 'mercury-100-100') : '',
			'casino' => $casino,
			'tags' => $tags,
		];
	}
	return $out;
}

function sk_kalendar_text(string $excerpt): string {
	$html = esc_html(trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($excerpt))));
	return preg_replace_callback('/(?<![\p{L}\p{N}_\/.:&])#([^\s]+)/u', static function ($m) {
		$code = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
		return '<button type="button" class="skk-code" data-code="' . esc_attr($code) . '" aria-label="Kopírovať promo kód ' . esc_attr($code) . '">'
			. '<span>' . esc_html($code) . '</span><em>Kopírovať</em></button>';
	}, $html);
}

function sk_kalendar_render(): string {
	$sections = [
		'free-spiny' => ['Free spiny', 'Dnešné free spiny zo slovenských kasín'],
		'sutaze' => ['Súťaže', 'Turnaje a súťaže o ceny'],
		'bonus' => ['Bonusy', 'Bonusy na dnes'],
		'opakujuce-sa-bonusy' => ['Opakujúce sa bonusy', 'Pravidelné akcie, ktoré sa vracajú'],
	];
	$data = [];
	$total = 0;
	foreach ($sections as $slug => $s) {
		$data[$slug] = sk_kalendar_items($slug);
		$total += count($data[$slug]);
	}
	$date = wp_date('j. F Y');
	ob_start();
	echo '<div class="skk" id="skk">';
	echo '<div class="skk-bar"><div class="skk-date"><b>' . esc_html(wp_date('j')) . '</b><span>' . esc_html(wp_date('F')) . '</span></div>';
	echo '<nav class="skk-tabs" aria-label="Kategórie kalendára"><button type="button" class="is-on" data-skk="all">Všetko <i>' . (int) $total . '</i></button>';
	foreach ($sections as $slug => $s) {
		if (!$data[$slug]) continue;
		echo '<button type="button" data-skk="' . esc_attr($slug) . '">' . esc_html($s[0]) . ' <i>' . count($data[$slug]) . '</i></button>';
	}
	echo '</nav></div>';
	$first = true;
	foreach ($sections as $slug => $s) {
		$items = $data[$slug];
		if (!$items) continue;
		echo '<section class="skk-sec skk-' . esc_attr($slug) . '" data-skk-sec="' . esc_attr($slug) . '">';
		echo '<header class="skk-head"><h2>' . esc_html($s[0]) . '</h2><p>' . esc_html($s[1]) . ' · ' . esc_html($date) . '</p></header><ol class="skk-list">';
		$i = 0;
		foreach ($items as $it) {
			$hidden = $i >= 6 ? ' skk-more' : '';
			echo '<li class="skk-item' . ($it['top'] ? ' is-top' : '') . $hidden . '">';
			echo $it['logo'] ? '<img class="skk-logo" width="56" height="56" loading="lazy" alt="' . esc_attr($it['casino']) . '" src="' . esc_url($it['logo']) . '">' : '<span class="skk-logo" aria-hidden="true"></span>';
			echo '<div class="skk-body"><div class="skk-meta">';
			if ($it['top']) echo '<span class="skk-top">TOP</span>';
			if ($it['casino']) echo '<span class="skk-casino">' . esc_html($it['casino']) . '</span>';
			foreach ($it['tags'] as $t) echo '<span class="skk-tag">' . esc_html($t) . '</span>';
			echo '</div><h3>' . esc_html($it['title']) . '</h3>';
			if (trim($it['excerpt']) !== '') echo '<p>' . sk_kalendar_text($it['excerpt']) . '</p>';
			if (trim(wp_strip_all_tags($it['info'])) !== '') echo '<details class="skk-terms"><summary>Podmienky ponuky</summary><div>' . wp_kses_post($it['info']) . '</div></details>';
			echo '</div>';
			if ($it['url']) echo '<a class="skk-cta" href="' . esc_url($it['url']) . '" rel="sponsored nofollow" target="_blank">Získať bonus</a>';
			echo '</li>';
			$i++;
		}
		echo '</ol>';
		if (count($items) > 6) echo '<button type="button" class="skk-showmore" data-skk-more>Zobraziť ďalšie (' . (count($items) - 6) . ')</button>';
		echo '</section>';
		if ($first) {
			$first = false;
			$banner = do_shortcode('[kalendar_banner]');
			if (trim($banner) !== '') echo '<div class="skk-banner">' . $banner . '</div>';
		}
	}
	if (!$total) echo '<p class="skk-empty">Dnešné ponuky práve pripravujeme. Skúste to o chvíľu.</p>';
	echo '</div>';
	?>
<script>
(function(){var r=document.getElementById('skk');if(!r)return;
r.querySelectorAll('[data-skk]').forEach(function(b){b.addEventListener('click',function(){var k=b.getAttribute('data-skk');
r.querySelectorAll('[data-skk]').forEach(function(x){x.classList.toggle('is-on',x===b)});
r.querySelectorAll('[data-skk-sec]').forEach(function(s){s.hidden=k!=='all'&&s.getAttribute('data-skk-sec')!==k});
var bn=r.querySelector('.skk-banner');if(bn)bn.hidden=k!=='all';});});
r.querySelectorAll('[data-skk-more]').forEach(function(b){b.addEventListener('click',function(){b.parentNode.querySelectorAll('.skk-more').forEach(function(i){i.classList.remove('skk-more')});b.remove();});});
r.querySelectorAll('.skk-code').forEach(function(b){b.addEventListener('click',function(){var c=b.getAttribute('data-code');(navigator.clipboard?navigator.clipboard.writeText(c):Promise.reject()).then(function(){b.classList.add('is-copied');b.querySelector('em').textContent='Skopírované';setTimeout(function(){b.classList.remove('is-copied');b.querySelector('em').textContent='Kopírovať'},1800)}).catch(function(){});});});
})();
</script>
	<?php
	return ob_get_clean();
}
