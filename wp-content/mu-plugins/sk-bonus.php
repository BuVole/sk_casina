<?php
/** Plugin Name: SK – nová karta bonusu (dizajn A) */
defined('ABSPATH') || exit;

/**
 * Vykreslí kartu aktuálneho bonusu v slučke. Volá ju šablóna aces/bonus-item-new.php.
 * Vráti false, ak nový dizajn nie je aktívny – vtedy šablóna pokračuje pôvodnou kartou.
 */
function sk_bonus_card(bool $external = true): bool {
	if (!function_exists('sk_design_active') || !sk_design_active()) return false;
	$id = get_the_ID();
	if (!$id) return false;
	$allowed = ['a' => ['href' => true, 'title' => true, 'target' => true, 'rel' => true], 'br' => [], 'em' => [], 'strong' => [], 'b' => [], 'span' => ['class' => true], 'p' => [], 'ul' => [], 'li' => []];
	$m = static fn($k) => get_post_meta($id, $k, true);
	$desc = force_balance_tags(wp_kses((string) $m('bonus_short_desc'), $allowed));
	$ext = (string) $m('bonus_external_link');
	$btn = (string) $m('bonus_button_title') ?: ((string) get_option('bonuses_get_bonus_title') ?: 'Získať bonus');
	$code = trim((string) $m('bonus_code'));
	$valid = (string) $m('bonus_valid_date');
	$tc = force_balance_tags(wp_kses((string) $m('offer_detailed_tc'), $allowed));
	$notice = force_balance_tags(wp_kses((string) $m('bonus_button_notice'), $allowed));
	$top = function_exists('get_field') ? (bool) get_field('top_bonus', $id) : (bool) $m('top_bonus');
	$casinos = array_filter(array_map('intval', (array) $m('bonus_parent_casino')));
	$cid = $casinos ? reset($casinos) : 0;
	$casino = $cid ? trim(preg_replace('/\s+(casino\s+)?recenzia$/iu', '', html_entity_decode(get_the_title($cid), ENT_QUOTES, 'UTF-8'))) : '';
	$cats = [];
	foreach ((array) get_the_terms($id, 'bonus-category') as $t) {
		if ($t instanceof WP_Term) $cats[] = $t;
	}
	$url = ($external && $ext !== '') ? $ext : get_permalink($id);
	if (!$external) $ext = '';
	$date = '';
	if ($valid !== '' && ($ts = strtotime($valid))) $date = wp_date('j. n. Y', $ts);

	echo '<article class="space-offers-archive-item skb' . ($top ? ' is-top' : '') . '">';
	echo '<div class="skb-head">';
	if ($cid && has_post_thumbnail($cid)) {
		echo '<a class="skb-logo" href="' . esc_url(get_permalink($cid)) . '" title="' . esc_attr($casino) . '">' . get_the_post_thumbnail($cid, 'mercury-100-100', ['alt' => esc_attr($casino), 'loading' => 'lazy']) . '</a>';
	} else {
		echo '<span class="skb-logo" aria-hidden="true"></span>';
	}
	echo '<div class="skb-who">';
	if ($casino !== '') echo '<a class="skb-casino" href="' . esc_url(get_permalink($cid)) . '">' . esc_html($casino) . '</a>';
	if ($cats) {
		echo '<div class="skb-cats">';
		foreach (array_slice($cats, 0, 2) as $t) {
			$name = trim(preg_replace('/[^\p{L}\p{N}\s\-–%]/u', '', $t->name));
			echo '<a href="' . esc_url(get_term_link($t)) . '">' . esc_html($name) . '</a>';
		}
		echo '</div>';
	}
	echo '</div>';
	if ($top) echo '<span class="skb-top">TOP</span>';
	echo '</div>';
	$h = (is_singular() && !is_page()) ? 'h3' : 'h2'; // v archívoch a na stránkach-zoznamoch bez nadradeného H2
	echo '<' . $h . ' class="skb-title"><a href="' . esc_url(get_permalink($id)) . '">' . esc_html(html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8')) . '</a></' . $h . '>';
	if (trim(wp_strip_all_tags($desc)) !== '') echo '<div class="skb-desc">' . $desc . '</div>';
	if ($date !== '' || $code !== '') {
		echo '<dl class="skb-spec">';
		if ($date !== '') echo '<div><dt>Platí do</dt><dd>' . esc_html($date) . '</dd></div>';
		if ($code !== '') echo '<div><dt>Promo kód</dt><dd><button type="button" class="skk-code" data-code="' . esc_attr($code) . '"><span>' . esc_html($code) . '</span><em>Kopírovať</em></button></dd></div>';
		echo '</dl>';
	}
	echo '<a class="skb-cta" href="' . esc_url($url) . '"' . ($ext !== '' ? ' target="_blank" rel="sponsored nofollow"' : '') . '>' . esc_html($btn) . '</a>';
	$terms_html = $tc !== '' ? $tc : $notice;
	echo '<div class="skb-foot">';
	if (trim(wp_strip_all_tags($terms_html)) !== '') echo '<details class="skk-terms"><summary>Podmienky</summary><div>' . $terms_html . '</div></details>';
	echo '<a class="skb-more" href="' . esc_url(get_permalink($id)) . '">Detail bonusu</a>';
	echo '</div></article>';
	return true;
}

/** Kopírovanie promo kódov na stránkach s bonusmi. */
add_action('wp_footer', static function () {
	if (!function_exists('sk_design_active') || !sk_design_active()) return;
	?>
<script>
document.addEventListener('click',function(e){var b=e.target.closest('.skk-code');if(!b||b.closest('#skk'))return;var c=b.getAttribute('data-code');if(!navigator.clipboard)return;navigator.clipboard.writeText(c).then(function(){var em=b.querySelector('em');b.classList.add('is-copied');if(em)em.textContent='Skopírované';setTimeout(function(){b.classList.remove('is-copied');if(em)em.textContent='Kopírovať'},1800)});});
window.addEventListener('load',function(){setTimeout(function(){document.querySelectorAll('.space-categories-title').forEach(function(u){var a=u.querySelector('li.active');if(a&&u.scrollWidth>u.clientWidth){u.scrollLeft=Math.max(0,a.getBoundingClientRect().left-u.getBoundingClientRect().left+u.scrollLeft-24);}});},150);});
</script>
	<?php
}, 99);

/** Shortcode [aces-bonuses-1] s novou kartou (rovnaký výber bonusov ako pôvodný plugin). */
add_action('init', static function () {
	if (!function_exists('sk_design_active') || !sk_design_active() || !shortcode_exists('aces-bonuses-1')) return;
	remove_shortcode('aces-bonuses-1');
	add_shortcode('aces-bonuses-1', static function ($atts) {
		$a = shortcode_atts(['items_number' => 4, 'external_link' => '', 'category' => '', 'items_id' => '', 'parent_id' => '', 'exclude_id' => '', 'columns' => 4, 'order' => '', 'orderby' => '', 'title' => ''], $atts);
		$exclude = $a['exclude_id'] ? array_map('intval', explode(',', $a['exclude_id'])) : [];
		$args = ['posts_per_page' => (int) $a['items_number'], 'post_type' => 'bonus', 'no_found_rows' => true, 'post_status' => 'publish'];
		if ($a['category'] !== '') {
			$args += ['post__not_in' => $exclude, 'tax_query' => [['taxonomy' => 'bonus-category', 'field' => 'id', 'terms' => array_map('intval', explode(',', $a['category']))]], 'orderby' => $a['orderby'], 'order' => $a['order']];
		} elseif ($a['items_id'] !== '') {
			$args += ['post__in' => array_map('intval', explode(',', $a['items_id'])), 'orderby' => 'post__in'];
		} elseif ($a['parent_id'] !== '') {
			$args += ['post__not_in' => $exclude, 'meta_query' => [['key' => 'bonus_parent_casino', 'value' => '"' . $a['parent_id'] . '"', 'compare' => 'LIKE']]];
		} else {
			$args += ['post__not_in' => $exclude, 'orderby' => $a['orderby'], 'order' => $a['order']];
		}
		$q = new WP_Query($args);
		if (!$q->have_posts()) return '';
		ob_start();
		echo '<div class="space-shortcode-wrap space-shortcode-8 relative sk-bonuses"><div class="space-shortcode-wrap-ins relative">';
		if ($a['title'] !== '') echo '<div class="space-block-title relative"><span>' . esc_html($a['title']) . '</span></div>';
		echo '<div class="space-offers-archive-items box-100 relative sk-cols-' . (int) $a['columns'] . '">';
		while ($q->have_posts()) { $q->the_post(); sk_bonus_card((bool) $a['external_link']); }
		echo '</div>';
		if ($a['parent_id'] !== '' && ($pid = (int) $a['parent_id'])) {
			$term = get_term_by('slug', get_post_field('post_name', $pid), 'casino-bonus');
			if ($term && !is_wp_error($term) && $term->count > 0) {
				$name = trim(preg_replace('/\s+recenzia$/iu', '', html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8')));
				echo '<p class="sk-bonuses-all"><a href="' . esc_url(get_term_link($term)) . '">Všetky bonusy ' . esc_html($name) . ' →</a></p>';
			}
		}
		echo '</div></div>';
		wp_reset_postdata();
		return ob_get_clean();
	});
}, 99);

/** V nadpisoch blokov na detaile kasína vynechaj slovo „recenzia“ z názvu. */
add_action('wp_footer', static function () {
	if (!function_exists('sk_design_active') || !sk_design_active() || !is_singular('casino')) return;
	echo "<script>document.querySelectorAll('.space-block-title span,.space-organization-details-title h3').forEach(function(e){if(e.children.length)return;e.textContent=e.textContent.replace(/\\s+recenzia(?=\\s)/i,'');});</script>\n";
}, 98);

/** Detail bonusu: horný pás s kasínom (logo, hodnotenie, recenzia) a riadok s platnosťou a 18+ pod tlačidlom. */
add_action('wp_footer', static function () {
	if (!function_exists('sk_design_active') || !sk_design_active() || !is_singular('bonus')) return;
	$id = get_the_ID();
	$casinos = array_filter(array_map('intval', (array) get_post_meta($id, 'bonus_parent_casino', true)));
	$cid = $casinos ? reset($casinos) : 0;
	$band = '';
	if ($cid && get_post_status($cid) === 'publish') {
		$name = trim(preg_replace('/\s+(casino\s+)?recenzia$/iu', '', html_entity_decode(get_the_title($cid), ENT_QUOTES, 'UTF-8')));
		$score = '';
		if (function_exists('sk_review_data')) {
			$d = sk_review_data($cid);
			if (!empty($d['overall'])) $score = '<i class="skbd-score" aria-label="Hodnotenie redakcie ' . esc_attr(number_format_i18n((float) $d['overall'], 1)) . ' z 5">★ ' . esc_html(str_replace('.', ',', number_format((float) $d['overall'], 1))) . '</i>';
		}
		$band = '<a class="skbd-casino skbd-band" href="' . esc_url(get_permalink($cid)) . '">'
			. (has_post_thumbnail($cid) ? get_the_post_thumbnail($cid, 'mercury-100-100', ['alt' => esc_attr($name)]) : '')
			. '<span><small>Bonus od kasína</small><b>' . esc_html($name) . $score . '</b></span><em>Recenzia kasína →</em></a>';
	}
	$meta = '';
	if (function_exists('sk_bonus_end_label') && ($end = sk_bonus_end_label($id))) {
		$expired = function_exists('sk_bonus_is_expired') && sk_bonus_is_expired($id);
		$meta .= '<span class="skbd-chip' . ($expired ? ' is-off' : '') . '">' . ($expired ? 'Platnosť skončila ' : 'Platí do ') . esc_html($end) . '</span>';
	}
	$meta .= '<span class="skbd-chip skbd-18">18+ · Hrajte zodpovedne</span>';
	$meta = '<div class="skbd-meta">' . $meta . '</div>';
	$js = wp_json_encode(['band' => $band, 'meta' => $meta], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
	echo '<script>(function(d){var w=document.querySelector(".space-aces-single-offer-info-ins");if(!w)return;w.classList.add("skbd");if(d.band)w.insertAdjacentHTML("afterbegin",d.band);var c=w.querySelector(".space-aces-single-offer-info-code-button");if(c)c.insertAdjacentHTML("afterend",d.meta);})(' . $js . ');</script>' . "\n";
}, 97);
