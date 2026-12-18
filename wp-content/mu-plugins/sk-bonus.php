<?php
/** Plugin Name: SK – nová karta bonusu (dizajn A) */
defined('ABSPATH') || exit;

/**
 * Vykreslí kartu aktuálneho bonusu v slučke. Volá ju šablóna aces/bonus-item-new.php.
 * Vráti false, ak nový dizajn nie je aktívny – vtedy šablóna pokračuje pôvodnou kartou.
 */
function sk_bonus_card(): bool {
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
	$url = $ext !== '' ? $ext : get_permalink($id);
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
	echo '<h3 class="skb-title"><a href="' . esc_url(get_permalink($id)) . '">' . esc_html(html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8')) . '</a></h3>';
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
