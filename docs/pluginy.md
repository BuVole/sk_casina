# Pluginy: dev vs. produkcia (P0-04)

Overené 20. 12. 2026. Produkcia len podľa verejného HTML (`wp-content/plugins/…` a komentáre v zdrojovom kóde),
dev cez `wp plugin list`.

| Plugin | Verzia (dev) | Produkcia (viditeľné v HTML) | Dev pred auditom | Dev teraz | Poznámka |
|---|---|---|---|---|---|
| Elementor | 4.4.1 | áno | aktívny | aktívny | na deve od 21. 12. vypnutý a presunutý do `../private/odstranene-pluginy-20261221/`; úvod je bežné HTML (`scripts/uvod-bez-elementoru.php`) – na produkcii po prevode zmazať |
| Smart Slider 3 | 3.5.1.40 | áno | aktívny | aktívny | |
| Aces, Mercury Addons, ACF Pro | 3.0.2 / 2.6.1 / 6.8.6 | áno | aktívny | aktívny | |
| Yoast SEO | 28.9 | áno (v28.9) | neaktívny | **aktívny** | na deve chýbali súbory v priečinkoch `cache` – doplnené z oficiálneho balíka rovnakej verzie |
| MonsterInsights | 11.3.1 | áno | neaktívny | **aktívny** | rovnako chýbal priečinok `includes/cache` (bez neho fatálna chyba) – doplnený |
| OneSignal | 3.9.4 | áno | neaktívny | **aktívny** | odchádzajúce HTTP na deve blokuje sk-staging-safeguards → notifikácie sa neodošlú |
| Fixed TOC | 3.1.27 | áno (na článkoch) | neaktívny | **aktívny** | na recenzii kasína ho vypína sk-recenzia.php (vlastný obsah) |
| Jetpack | 16.4 | áno | neaktívny | **aktívny** | |
| Complianz | 7.5.7 | **áno** | neaktívny | neaktívny | na produkcii pri nasadení **vypnúť** – lištu rieši sk-consent.php (dve lišty) |
| Affiliate Links (/go/) | 7.7.1 | áno (odkazy /go/) | neaktívny | neaktívny | známe obmedzenie devu, tracking sa nezapína |
| Cloudflare | 4.14.5 | nezistiteľné z HTML | neaktívny | neaktívny | API Cloudflare sa z devu nevolá; čistenie cache otestovať až na produkcii |

## Výsledok testu kombinácie na deve (Yoast + MonsterInsights + OneSignal + Fixed TOC + Jetpack + Elementor + Smart Slider + Cloudflare Rocket Loader)

8 adries (úvod, recenzia, bonusy, novinky, článok, detail bonusu, hra, kalendár):
- 1× `<title>`, 1× meta robots, 1× og:title, najviac 1× meta description (na `/novinky/` chýba – P1-07).
- Canonical na deve chýba všade: Yoast ho nevypisuje pri `noindex`, ktorý dev vynucuje. Na produkcii overiť po nasadení.
- Obsah článku: Fixed TOC iba na článkoch a stránkach, na recenzii iba vlastný obsah (žiadny dvojitý obsah, kotvy fungujú).
- Žiadna Complianz lišta, jedna lišta súhlasu.
- **Cloudflare Rocket Loader** je zapnutý (zóna dev, pravdepodobne aj produkcia). Skripty súhlasu majú `data-cfasync="false"`,
  aby predvolený zákaz a lišta bežali pred ostatnými skriptami.
- MonsterInsights by aj s `mi_track_user=false` načítal gtag.js → jeho výpis v hlavičke sk-consent.php odstraňuje.

## Neotestované kombinácie

- Cloudflare plugin + APO (čistenie URL pri zmene) – iba na produkcii.
- Affiliate Links (/go/ presmerovanie) – na deve vypnuté.
- Skutečné odoslanie notifikácie OneSignal a meranie GA – zámerne neprebehlo (dev v suchom režime).
