<?php
/**
 * Plugin Name: SK – stav položiek kalendára
 * Description: Oddeľuje schválenie redakciou od platnosti. Neschválenú položku nič automaticky nezverejní;
 *              schválená sa zobrazí iba v deň svojho výskytu (časové pásmo WordPressu), skončená ide do Archívu.
 */
defined('ABSPATH') || exit;

const SK_KAL_PT = 'casino-kalendar';
const SK_KAL_OK = '_sk_kal_schvalene';   // '1' schválené redakciou, '0' / chýba = neschválené
const SK_KAL_CHECK = '_sk_kal_kontrola'; // '1' neúplné alebo nečitateľné dátumy – ručná kontrola

/* ---------- Stav Archív (ukončené ponuky bez straty dát) ---------- */
add_action('init', static function () {
	register_post_status('sk-archiv', [
		'label' => 'Archív',
		'public' => false,
		'protected' => true,
		'exclude_from_search' => true,
		'show_in_admin_all_list' => false,
		'show_in_admin_status_list' => true,
		'label_count' => _n_noop('Archív <span class="count">(%s)</span>', 'Archív <span class="count">(%s)</span>'),
	]);
});

/* ---------- Dátumy ---------- */
function sk_kal_today(): string {
	return wp_date('Ymd'); // Europe/Bratislava podľa nastavenia WordPressu
}

/** Vráti Ymd alebo null pri nečitateľnom vstupe. */
function sk_kal_parse_date($v): ?string {
	$v = trim(str_replace(' ', '', (string) $v));
	if ($v === '') return null;
	$utc = new DateTimeZone('UTC');
	if (preg_match('/^\d{8}$/', $v)) $d = DateTime::createFromFormat('!Ymd', $v, $utc);
	elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $d = DateTime::createFromFormat('!Y-m-d', $v, $utc);
	elseif (preg_match('/^\d{1,2}\.\d{1,2}\.\d{4}$/', $v)) $d = DateTime::createFromFormat('!j.n.Y', $v, $utc);
	elseif (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $v)) $d = DateTime::createFromFormat('!d/m/Y', $v, $utc);
	else return null;
	if (!$d) return null;
	$e = DateTime::getLastErrors();
	if ($e && ($e['warning_count'] || $e['error_count'])) return null;
	return $d->format('Ymd');
}

/** Zoznam dní výskytu (Ymd, zoradené) alebo null, ak je záznam neúplný či nečitateľný. */
function sk_kal_dates(int $id): ?array {
	$n = (int) get_post_meta($id, 'dalsi_zobrazeni', true);
	if ($n < 1) return null;
	$out = [];
	for ($i = 0; $i < $n; $i++) {
		$d = sk_kal_parse_date(get_post_meta($id, "dalsi_zobrazeni_{$i}_dalsi_den", true));
		if ($d === null) return null;
		$out[$d] = true;
	}
	ksort($out, SORT_STRING);
	return array_map('strval', array_keys($out));
}

/** today | future | past | incomplete */
function sk_kal_state(int $id, ?string $day = null): string {
	$dates = sk_kal_dates($id);
	if ($dates === null) return 'incomplete';
	$day = $day ?: sk_kal_today();
	if (in_array($day, $dates, true)) return 'today';
	return end($dates) > $day ? 'future' : 'past';
}

function sk_kal_approved(int $id): bool {
	return get_post_meta($id, SK_KAL_OK, true) === '1';
}

/** Jediné pravidlo viditeľnosti pre kalendár aj úvodnú stránku (nezávisí od toho, či už cron bežal). */
function sk_kal_is_visible(int $id, ?string $day = null): bool {
	return in_array(get_post_status($id), ['publish', 'draft'], true)
		&& sk_kal_approved($id)
		&& sk_kal_state($id, $day) === 'today';
}

/**
 * Položky viditeľné v daný deň. Zoradenie: TOP navrch (aj bez meta top_kalendar), potom podľa $order.
 * @param string|string[] $cat slug kategórie casino_kalendar_category alebo prázdne
 * @return WP_Post[]
 */
function sk_kal_visible_posts($cat = '', string $order = 'title', int $limit = 0, ?string $day = null): array {
	// Jeden dotaz na požiadavku (kalendár má 4 sekcie, úvod zoznam aj čas kontroly) – výsledok sa ďalej len filtruje.
	static $base = [];
	$day = $day ?: sk_kal_today();
	$key = $day . '|' . wp_cache_get_last_changed('posts'); // zmena príspevku cache zneplatní
	if (!isset($base[$key])) {
		$q = new WP_Query([
			'post_type' => SK_KAL_PT,
			'post_status' => ['publish', 'draft'],
			'posts_per_page' => -1,
			'no_found_rows' => true,
			'meta_query' => [['key' => SK_KAL_OK, 'value' => '1']],
		]);
		$base[$key] = array_values(array_filter($q->posts, static fn($p) => sk_kal_state($p->ID, $day) === 'today'));
	}
	$posts = $base[$key];
	if ($cat) $posts = array_values(array_filter($posts, static fn($p) => has_term((array) $cat, 'casino_kalendar_category', $p)));
	usort($posts, static function ($a, $b) use ($order) {
		$ta = (int) (bool) get_post_meta($a->ID, 'top_kalendar', true);
		$tb = (int) (bool) get_post_meta($b->ID, 'top_kalendar', true);
		if ($ta !== $tb) return $tb <=> $ta;
		if ($order === 'date') return strcmp($b->post_date, $a->post_date) ?: ($b->ID <=> $a->ID);
		return strcasecmp($a->post_title, $b->post_title) ?: ($a->ID <=> $b->ID);
	});
	return $limit > 0 ? array_slice($posts, 0, $limit) : $posts;
}

/* ---------- Synchronizácia stavu ---------- */
function sk_kal_set_status(int $id, string $status): void {
	$GLOBALS['sk_kal_internal'] = true;
	wp_update_post(['ID' => $id, 'post_status' => $status]);
	unset($GLOBALS['sk_kal_internal']);
}

/**
 * Upraví stav podľa dní výskytu. Mení iba schválené položky v stave publish / draft / sk-archiv.
 * Neschválené, čakajúce, súkromné a zahodené nechá tak. Neúplné označí na ručnú kontrolu a nemení.
 * @return string popis vykonanej zmeny
 */
function sk_kal_sync(int $id, bool $dry = false): string {
	if (get_post_type($id) !== SK_KAL_PT) return 'iný typ';
	$st = get_post_status($id);
	$state = sk_kal_state($id);
	if ($state === 'incomplete') {
		if (!$dry) update_post_meta($id, SK_KAL_CHECK, '1');
		return 'na ručnú kontrolu (dátumy)';
	}
	if (!$dry) delete_post_meta($id, SK_KAL_CHECK);
	if (!in_array($st, ['publish', 'draft', 'sk-archiv'], true)) return "bez zmeny ($st)";
	if (!sk_kal_approved($id)) {
		// Neschválenú zverejnenú položku (staré dáta pred migráciou) nezverejňujeme ďalej, ale ani nemažeme.
		return $st === 'publish' ? 'neschválená – čaká na migráciu' : 'neschválená – bez zmeny';
	}
	$target = ['today' => 'publish', 'future' => 'draft', 'past' => 'sk-archiv'][$state];
	if ($st === $target) return "bez zmeny ($st)";
	if (!$dry) sk_kal_set_status($id, $target);
	return "$st → $target";
}

/* ---------- Schválenie: výslovná akcia redaktora ---------- */
// Zverejnenie redaktorom (administrácia alebo REST) = schválenie. Stiahnutie zo zverejnenia = zrušenie schválenia.
// Čas poslednej redakčnej úpravy (nie zmeny stavu cronom) – zobrazuje sa ako „Naposledy aktualizované“.
add_action('save_post_' . SK_KAL_PT, static function ($id, $post, $update) {
	if (!empty($GLOBALS['sk_kal_internal']) || wp_is_post_revision($id) || wp_is_post_autosave($id) || (defined('DOING_CRON') && DOING_CRON)) return;
	update_post_meta($id, '_sk_kal_redakcia', time());
}, 5, 3);

add_action('transition_post_status', static function ($new, $old, $post) {
	if ($post->post_type !== SK_KAL_PT || !empty($GLOBALS['sk_kal_internal'])) return;
	if ($new === 'publish' && $old !== 'publish') {
		update_post_meta($post->ID, SK_KAL_OK, '1');
	} elseif ($old === 'publish' && in_array($new, ['draft', 'pending', 'private', 'trash'], true)) {
		update_post_meta($post->ID, SK_KAL_OK, '0');
	} elseif ($new === 'trash') {
		update_post_meta($post->ID, SK_KAL_OK, '0');
	}
}, 10, 3);

// REST (automatizácia): po uložení dopočítať dni a stav rovnako ako v administrácii.
add_action('rest_after_insert_' . SK_KAL_PT, static function ($post) {
	if (function_exists('update_kalendar_fields') && function_exists('get_field')) update_kalendar_fields($post->ID);
	else sk_kal_sync((int) $post->ID);
}, 20);

// Meta box v editore
add_action('add_meta_boxes_' . SK_KAL_PT, static function () {
	add_meta_box('sk-kal-stav', 'Kalendár – schválenie', static function ($post) {
		wp_nonce_field('sk_kal_stav', 'sk_kal_stav_nonce');
		$ok = sk_kal_approved($post->ID);
		$state = sk_kal_state($post->ID);
		$map = ['today' => 'Výskyt dnes', 'future' => 'Naplánované', 'past' => 'Skončené', 'incomplete' => 'Chýbajú alebo sú nečitateľné dátumy'];
		echo '<p><strong>' . ($ok ? '✅ Schválené redakciou' : '⏸️ Neschválené') . '</strong><br>' . esc_html($map[$state]) . '</p>';
		echo '<p><label for="sk_kal_akcia">Zmena:</label><br><select name="sk_kal_akcia" id="sk_kal_akcia">'
			. '<option value="">— bez zmeny —</option>'
			. '<option value="schvalit">Schváliť (zobrazí sa v dňoch výskytu)</option>'
			. '<option value="zrusit">Zrušiť schválenie (stiahnuť z kalendára)</option></select></p>'
			. '<p class="description">Zverejnenie položky ju schváli automaticky. Systém nikdy nezverejní neschválený koncept.</p>';
	}, SK_KAL_PT, 'side', 'high');
});

add_action('save_post_' . SK_KAL_PT, static function ($id) {
	if (!isset($_POST['sk_kal_stav_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sk_kal_stav_nonce'])), 'sk_kal_stav')) return;
	if (!current_user_can('edit_post', $id) || wp_is_post_revision($id)) return;
	$a = sanitize_key($_POST['sk_kal_akcia'] ?? '');
	if ($a === 'schvalit') update_post_meta($id, SK_KAL_OK, '1');
	elseif ($a === 'zrusit') {
		update_post_meta($id, SK_KAL_OK, '0');
		if (get_post_status($id) === 'publish') sk_kal_set_status($id, 'draft');
	}
}, 30);

// Stĺpec v zozname
add_filter('manage_' . SK_KAL_PT . '_posts_columns', static function ($c) {
	$c['sk_kal'] = 'Kalendár';
	return $c;
});
add_action('manage_' . SK_KAL_PT . '_posts_custom_column', static function ($col, $id) {
	if ($col !== 'sk_kal') return;
	$state = sk_kal_state((int) $id);
	$ok = sk_kal_approved((int) $id);
	if ($state === 'incomplete') echo '⚠️ Skontrolovať dátumy';
	elseif (!$ok) echo '⏸️ Neschválené';
	else echo ['today' => '🟢 Dnes viditeľné', 'future' => '🕒 Naplánované', 'past' => '📦 Skončené'][$state];
}, 10, 2);

/* ---------- Cron: každú hodinu (oneskorený cron aj zmena času nevadia) ---------- */
function sk_kal_cron(): void {
	$ids = get_posts(['post_type' => SK_KAL_PT, 'post_status' => ['publish', 'draft'], 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true]);
	foreach ($ids as $id) sk_kal_sync((int) $id);
}
add_action('sk_kal_hourly', 'sk_kal_cron');
add_action('delete_expired_events_hook', 'sk_kal_cron'); // pôvodný denný hook zo šablóny
add_action('init', static function () {
	if (!wp_next_scheduled('sk_kal_hourly')) wp_schedule_event(time() + 300, 'hourly', 'sk_kal_hourly');
});

/* ---------- WP-CLI: prehľad pre migráciu ---------- */
if (defined('WP_CLI') && WP_CLI) {
	/**
	 * wp sk-kalendar prehlad            – tabuľka položiek (bez zmien)
	 * wp sk-kalendar schval <id>...      – schváli konkrétne položky
	 * wp sk-kalendar schval --zverejnene – schváli iba položky, ktoré sú teraz zverejnené (koncepty nie)
	 * wp sk-kalendar sync [--dry-run]    – prepočíta stav schválených položiek
	 */
	WP_CLI::add_command('sk-kalendar', new class {
		public function prehlad($args, $assoc) {
			$ids = get_posts(['post_type' => SK_KAL_PT, 'post_status' => ['publish', 'draft', 'pending', 'private', 'future', 'sk-archiv'], 'posts_per_page' => -1, 'fields' => 'ids']);
			$rows = [];
			foreach ($ids as $id) {
				$d = sk_kal_dates($id);
				$rows[] = [
					'ID' => $id, 'stav' => get_post_status($id), 'schvalene' => sk_kal_approved($id) ? 'áno' : 'nie',
					'vyskyt' => sk_kal_state($id), 'dni' => $d ? (count($d) . ' (' . reset($d) . '–' . end($d) . ')') : '—',
					'navrh' => sk_kal_sync($id, true), 'nazov' => mb_substr(get_the_title($id), 0, 50),
				];
			}
			WP_CLI\Utils\format_items($assoc['format'] ?? 'table', $rows, array_keys($rows[0] ?? ['ID' => 0]));
		}
		public function schval($args, $assoc) {
			$ids = array_map('intval', $args);
			if (!empty($assoc['zverejnene'])) $ids = array_merge($ids, get_posts(['post_type' => SK_KAL_PT, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids']));
			foreach (array_unique($ids) as $id) {
				if (get_post_type($id) !== SK_KAL_PT) { WP_CLI::warning("$id nie je položka kalendára"); continue; }
				update_post_meta($id, SK_KAL_OK, '1');
				WP_CLI::log("$id schválené");
			}
		}
		public function sync($args, $assoc) {
			$dry = !empty($assoc['dry-run']);
			$ids = get_posts(['post_type' => SK_KAL_PT, 'post_status' => ['publish', 'draft', 'sk-archiv'], 'posts_per_page' => -1, 'fields' => 'ids']);
			foreach ($ids as $id) WP_CLI::log($id . ': ' . sk_kal_sync($id, $dry));
		}
	});
}
