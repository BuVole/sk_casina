<?php
/**
 * Plugin Name: SK – meranie výkonu (iba mimo produkcie)
 * Description: S parametrom ?sk_perf=1 pridá na koniec HTML komentár s počtom SQL dotazov, časom a pamäťou.
 *              Na produkčnej doméne nerobí nič.
 */
defined('ABSPATH') || exit;
$sk_perf_host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
if ($sk_perf_host === 'sk-casina.sk' || $sk_perf_host === 'www.sk-casina.sk' || !isset($_GET['sk_perf'])) return;
add_action('shutdown', static function () {
	global $wpdb, $timestart;
	$t = isset($timestart) ? round((microtime(true) - $timestart) * 1000) : 0;
	printf("\n<!-- sk-perf q=%d t=%dms mem=%.1fMB -->", (int) $wpdb->num_queries, $t, memory_get_peak_usage(true) / 1048576);
}, 9999);
