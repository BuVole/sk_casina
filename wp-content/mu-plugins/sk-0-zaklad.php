<?php
/**
 * Plugin Name: SK – základ (prepínače)
 * Description: Spoločná kontrola domény pre moduly SK. Každý modul sa dá vypnúť samostatne konštantou vo wp-config.php:
 *   SK_DESIGN_OFF  – nový vzhľad (inak podľa SK_DESIGN_HOSTS a ?sk_original=1)
 *   SK_SEO_OFF     – SEO úpravy (410, presmerovania, noindex, popisy, hlavičky)
 *   SK_CONSENT_OFF – lišta súhlasu (pozor: GA a OneSignal sa potom riadia vlastnými nastaveniami pluginov)
 *   SK_CACHE_OFF   – hlavičky a čistenie cache
 *   SK_WEBP_OFF    – WebP kópie a ich podávanie
 * Kalendár (sk-kalendar-stav.php) a platnosť bonusov (sk-bonus-platnost.php) sú dátové pravidlá – nevypínajú sa.
 */
defined('ABSPATH') || exit;

/** Požiadavka prišla na vlastnú doménu webu (podľa home_url). */
function sk_own_host(): bool {
	$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
	return $host !== '' && $host === strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
}
