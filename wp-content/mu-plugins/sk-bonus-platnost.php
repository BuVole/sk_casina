<?php
/**
 * Plugin Name: SK – platnosť bonusov
 * Description: Jedno pravidlo platnosti pre archív, karty, súvisiace bonusy, shortcody, detail aj sitemapu.
 *              Prošlý bonus si ponechá väzbu na kasíno a taxonómie; z výpisov ho skryje filter, nie mazanie dát.
 */
defined('ABSPATH') || exit;

const SK_BONUS_ENDED_TERM = 266; // bonus-category „Ukončené“ (staré označenie, už sa nepriraďuje)

/**
 * Platnosť bonusu: ['state' => 'none'|'date'|'invalid', 'ymd' => '20261231'|null, 'raw' => '…'].
 * none = neobmedzený (prázdne alebo 0), invalid = nečitateľný údaj (eviduje sa na kontrolu).
 */
function sk_bonus_validity(int $id): array {
	$raw = trim((string) get_post_meta($id, 'bonus_valid_date', true));
	if ($raw === '' || $raw === '0') return ['state' => 'none', 'ymd' => null, 'raw' => $raw];
	$v = str_replace(' ', '', $raw);
	$utc = new DateTimeZone('UTC');
	$d = null;
	if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $d = DateTime::createFromFormat('!Y-m-d', $v, $utc);
	elseif (preg_match('/^\d{8}$/', $v)) $d = DateTime::createFromFormat('!Ymd', $v, $utc);
	elseif (preg_match('/^\d{1,2}\.\d{1,2}\.\d{4}$/', $v)) $d = DateTime::createFromFormat('!j.n.Y', $v, $utc);
	$e = DateTime::getLastErrors();
	if (!$d || ($e && ($e['warning_count'] || $e['error_count']))) return ['state' => 'invalid', 'ymd' => null, 'raw' => $raw];
	return ['state' => 'date', 'ymd' => $d->format('Ymd'), 'raw' => $raw];
}

/** Bonus je prošlý: posledný deň platnosti je pred dneškom (miestny čas), alebo má staré označenie „Ukončené“ bez novšieho dátumu. */
function sk_bonus_is_expired(int $id, ?string $today = null): bool {
	$today = $today ?: wp_date('Ymd');
	$v = sk_bonus_validity($id);
	if ($v['state'] === 'date') return $v['ymd'] < $today;
	return has_term(SK_BONUS_ENDED_TERM, 'bonus-category', $id);
}

/** Posledný deň platnosti na zobrazenie (napr. „24. 8. 2025“) – bez prevodu časových pásiem, deň neposkočí. */
function sk_bonus_end_label(int $id): string {
	$v = sk_bonus_validity($id);
	if ($v['state'] !== 'date') return '';
	$d = DateTime::createFromFormat('!Ymd', $v['ymd'], new DateTimeZone('UTC'));
	return $d ? $d->format('j. n. Y') : '';
}

/** ID prošlých zverejnených bonusov; cache podľa dňa a verzie dát (zmena bonusu ju zneplatní). */
function sk_bonus_expired_ids(): array {
	$key = 'sk_bonus_exp_' . wp_date('Ymd') . '_' . (int) get_option('sk_bonus_ver', 0);
	$ids = get_transient($key);
	if (is_array($ids)) return $ids;
	$GLOBALS['sk_bonus_raw'] = true;
	$all = get_posts(['post_type' => 'bonus', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true, 'suppress_filters' => true]);
	unset($GLOBALS['sk_bonus_raw']);
	$ids = array_values(array_filter(array_map('intval', $all), static fn($id) => sk_bonus_is_expired($id)));
	set_transient($key, $ids, DAY_IN_SECONDS);
	return $ids;
}

function sk_bonus_bump(): void {
	update_option('sk_bonus_ver', (int) get_option('sk_bonus_ver', 0) + 1, false);
}
add_action('save_post_bonus', 'sk_bonus_bump');
add_action('deleted_post', 'sk_bonus_bump');
add_action('set_object_terms', static function ($id, $terms, $tt, $tax) { if ($tax === 'bonus-category') sk_bonus_bump(); }, 10, 4);
foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $h) {
	add_action($h, static function ($mid, $id, $key) { if ($key === 'bonus_valid_date') sk_bonus_bump(); }, 10, 3);
}

/* ---------- Výpisy: prošlé bonusy sa nezobrazujú (archív, shortcody, súvisiace, widgety) ---------- */
add_action('pre_get_posts', static function (WP_Query $q) {
	if (is_admin() || !empty($GLOBALS['sk_bonus_raw']) || $q->get('sk_bonus_vsetky')) return;
	if (defined('REST_REQUEST') && REST_REQUEST) return; // automatizácia pracuje so všetkými
	if (defined('WP_CLI') && WP_CLI && empty($GLOBALS['sk_bonus_cli_filter'])) return; // WP-CLI vidí všetky bonusy (test si filter zapne)
	$pt = (array) $q->get('post_type');
	if (!in_array('bonus', $pt, true)) return;
	if ($q->is_main_query() && $q->is_singular()) return; // detail prošlého bonusu ostáva dostupný (noindex + náhrada)
	// Staré vylúčenie kategórie 266 nahrádzame spoločným pravidlom (aj predĺžená ponuka sa vráti do výpisu).
	$tax = $q->get('tax_query');
	if (is_array($tax)) {
		$tax = array_values(array_filter($tax, static function ($c) {
			return !(is_array($c) && ($c['taxonomy'] ?? '') === 'bonus-category' && strtoupper($c['operator'] ?? 'IN') === 'NOT IN'
				&& array_map('intval', (array) ($c['terms'] ?? [])) === [SK_BONUS_ENDED_TERM]);
		}));
		$q->set('tax_query', $tax);
	}
	$ex = sk_bonus_expired_ids();
	if (!$ex) return;
	$in = array_map('intval', (array) $q->get('post__in'));
	if ($in) { // WordPress pri post__in ignoruje post__not_in – prošlé odoberieme priamo zo zoznamu
		$in = array_values(array_diff($in, $ex));
		$q->set('post__in', $in ?: [0]);
	} else {
		$q->set('post__not_in', array_values(array_unique(array_merge(array_map('intval', (array) $q->get('post__not_in')), $ex))));
	}
}, 20);

/* ---------- Synchronizácia (nahrádza pôvodný hodinový cron ds_cron_bonuses) ---------- */
/**
 * Nastaví ds_expired podľa platnosti. Väzbu na kasíno, kategórie ani využitie nemaže.
 * Predĺženému bonusu odoberie iba staré označenie „Ukončené“. Nečitateľný dátum označí na kontrolu.
 */
function sk_bonus_sync(bool $dry = false): array {
	$GLOBALS['sk_bonus_raw'] = true;
	$ids = get_posts(['post_type' => 'bonus', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true]);
	unset($GLOBALS['sk_bonus_raw']);
	$log = ['aktivne' => 0, 'prosle' => 0, 'neobmedzene' => 0, 'necitatelne' => [], 'predlzene' => []];
	foreach ($ids as $id) {
		$id = (int) $id;
		$v = sk_bonus_validity($id);
		$exp = sk_bonus_is_expired($id);
		if ($v['state'] === 'invalid') {
			$log['necitatelne'][] = $id;
			if (!$dry) update_post_meta($id, '_sk_bonus_kontrola', '1');
		} elseif (!$dry) {
			delete_post_meta($id, '_sk_bonus_kontrola');
		}
		if ($v['state'] === 'date' && !$exp && has_term(SK_BONUS_ENDED_TERM, 'bonus-category', $id)) {
			$log['predlzene'][] = $id;
			if (!$dry) wp_remove_object_terms($id, SK_BONUS_ENDED_TERM, 'bonus-category');
		}
		if (!$dry) {
			$was = get_post_meta($id, 'ds_expired', true);
			update_post_meta($id, 'ds_expired', $exp ? 'yes' : 'no');
			if ($was !== ($exp ? 'yes' : 'no')) do_action('sk_cache_purge_post', $id); // vyčistí detail aj dotknuté výpisy
		}
		$exp ? $log['prosle']++ : ($v['state'] === 'none' ? $log['neobmedzene']++ : $log['aktivne']++);
	}
	return $log;
}

/* ---------- Detail prošlého bonusu: bez výzvy na starý bonus ---------- */
add_filter('sk_expired_bonus_html', static function (string $out, int $id, string $link, string $label): string {
	$btn = '<div class="space-aces-single-offer-info-button-ins text-center relative"><a class="sk-expired-cta" href="' . esc_url($link) . '">' . esc_html($label) . ' →</a></div>';
	return preg_replace('~<div class="space-aces-single-offer-info-button-ins[^"]*"[^>]*>.*?</div>~s', $btn, $out, 1) ?? $out;
}, 10, 4);

/* ---------- WP-CLI ---------- */
if (defined('WP_CLI') && WP_CLI) {
	/**
	 * wp sk-bonus prehlad              – počty aktívnych / prošlých / neobmedzených, nečitateľné dátumy
	 * wp sk-bonus sync [--dry-run]     – nastaví ds_expired, predĺženým odoberie „Ukončené“
	 * wp sk-bonus obnova [--apply]     – zoznam bonusov bez kasína; väzbu obnoví len z overeného zdroja
	 *                                    (pôvodný termín casino-bonus = slug kasína), nikdy odhadom
	 */
	WP_CLI::add_command('sk-bonus', new class {
		public function prehlad() {
			$l = sk_bonus_sync(true);
			WP_CLI::log("aktívne s dátumom: {$l['aktivne']}, neobmedzené: {$l['neobmedzene']}, prošlé: {$l['prosle']}");
			WP_CLI::log('nečitateľný dátum (ručná kontrola): ' . ($l['necitatelne'] ? implode(', ', $l['necitatelne']) : 'žiadny'));
			WP_CLI::log('predĺžené s označením Ukončené: ' . ($l['predlzene'] ? implode(', ', $l['predlzene']) : 'žiadny'));
		}
		public function sync($a, $assoc) {
			$l = sk_bonus_sync(!empty($assoc['dry-run']));
			WP_CLI::success("aktívne {$l['aktivne']}, neobmedzené {$l['neobmedzene']}, prošlé {$l['prosle']}, nečitateľné " . count($l['necitatelne']) . ', predĺžené ' . count($l['predlzene']));
		}
		public function obnova($a, $assoc) {
			$apply = !empty($assoc['apply']);
			$rows = [];
			$GLOBALS['sk_bonus_raw'] = true;
			$ids = get_posts(['post_type' => 'bonus', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true]);
			unset($GLOBALS['sk_bonus_raw']);
			foreach ($ids as $id) {
				if (get_post_meta($id, 'bonus_parent_casino', true)) continue;
				$t = wp_get_object_terms($id, 'casino-bonus', ['fields' => 'slugs']);
				$c = (is_array($t) && count($t) === 1) ? get_page_by_path($t[0], OBJECT, 'casino') : null;
				$res = $c ? ($apply ? 'obnovené' : 'možno obnoviť') : 'ručne – chýba overený zdroj';
				if ($c && $apply) update_post_meta($id, 'bonus_parent_casino', [(string) $c->ID]);
				$rows[] = ['ID' => $id, 'bonus' => mb_substr(html_entity_decode(get_the_title($id)), 0, 50), 'kasino' => $c ? "{$c->ID} {$c->post_name}" : '—', 'zdroj' => $c ? 'termín casino-bonus' : '—', 'vysledok' => $res];
			}
			if ($apply) sk_bonus_bump();
			WP_CLI\Utils\format_items($assoc['format'] ?? 'table', $rows, ['ID', 'bonus', 'kasino', 'zdroj', 'vysledok']);
		}
	});
}
