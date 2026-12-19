# SK-casina.sk – redesign

Kód vlastného dizajnu a šablóny pre **sk-casina.sk** (WordPress + Mercury + Aces + Elementor).
Pracovná verzia beží na `https://dev.sk-casina.sk/` (chránené HTTP autentizáciou, `noindex`).
Pôvodný vzhľad na porovnanie: `https://dev.sk-casina.sk/?sk_original=1`.

## Čo je v repozitári
| Cesta | Obsah |
|---|---|
| `wp-content/mu-plugins/sk-design.php` | Načítanie spoločného dizajnu, slovenské preklady, `[toc]`, oprava neuzavretých HTML značiek v krátkych popisoch |
| `wp-content/mu-plugins/sk-kalendar.php` | Nový kalendár ponúk (agenda so záložkami, podmienky, kopírovanie promo kódov) – nahrádza shortcode `[kalendar]` na deve |
| `wp-content/mu-plugins/sk-bonus.php` | Nová karta bonusu (kasíno, kategórie, platnosť, promo kód, podmienky). Šablóna `aces/bonus-item-new.php` ju volá prvým riadkom, mimo dev ostáva pôvodná karta |
| `wp-content/mu-plugins/sk-recenzia.php` | Recenzie kasín: autor (zatiaľ TESTOVACÍ – konštanty SK_REVIEW_AUTHOR a SK_REVIEW_SHOTS nahradiť skutočným autorom a snímkami), dátum aktualizácie, hodnotenie s kritériami, partnerské upozornenie, obsah recenzie, alternatívy a správne JSON-LD `Review` (nahrádza chybný zápis z témy) |
| `wp-content/mu-plugins/sk-seo.php` | Opravy z auditu: demo stránky 410, presmerovania /casinos/ a /novinky/blog/, noindex prošlých bonusov a archívov s 0–1 položkou (aj mimo Yoast sitemap), náhradné meta popisy a titulky, jeden H1, alt obrázkov, bezpečnostné hlavičky, skrytie používateľov v REST API, bez meta generator, upozornenie „Ponuka skončila“ |
| `wp-content/mu-plugins/sk-consent.php` | Lišta súhlasu s cookies; Google Analytics (MonsterInsights) a OneSignal až po „Prijať všetko“, Consent Mode v2 |
| `docs/scripts/sk-pages.php` | Skript (wp eval-file) na stránky O nás, Kontakt, Zodpovedné hranie, Ako hodnotíme, Ochrana osobných údajov + pätičku |
| `wp-content/mu-plugins/sk-webp.php` | Obrázky ako WebP (max. 900 px): ku každému obrázku v uploads vytvorí `<súbor>.sk.webp`, originály ostávajú; na webe podáva WebP. Nové nahrávky sa prevádzajú automaticky. Po nasadení spustiť `wp sk-webp convert` |
| `wp-content/mu-plugins/sk-uvod/icons.css` + `fonts/sk-fa-*.woff2` | Ikony: podmnožina Font Awesome 5 Free iba s použitými ikonami (≈8 kB) |
| `wp-content/mu-plugins/sk-uvod.php` | Nový úvod homepage (stránka ID 645, `#skx`) |
| `wp-content/mu-plugins/sk-uvod/site.css` | Globálny dizajn celého webu |
| `wp-content/mu-plugins/sk-uvod/uvod.css`, `uvod.js`, `ikony.svg` | Dizajn a prvky úvodu |
| `wp-content/mu-plugins/sk-staging-safeguards.php` | Ochrana dev prostredia – **neupravovať** |
| `wp-content/themes/mercury-child/` | Child téma (šablóny bonusov, kalendár, preklady) |
| `docs/verzie.csv` | Verzie WordPressu, témy a pluginov na deve |

## Čo v repozitári **nie je**
Databáza, zálohy, `wp-content/uploads`, `wp-config.php`, heslá ani súkromné kľúče.
Zálohy databázy sú len súkromne na serveri mimo webu (`../private/claude-backup.*`).

## Nasadenie na dev
1. Skontrolovať syntax: `php -l wp-content/mu-plugins/sk-design.php`
2. Nahrať súbory do `web/wp-content/…` (cez dočasný `.new` súbor a `mv`).
3. Overiť kontrolné URL (200), `?sk_original=1`, 401 bez prihlásenia a `noindex`.

Dizajn je zatiaľ zapnutý iba pre hostiteľa `dev.sk-casina.sk` (podmienka v `sk_design_active()`).
Pred nasadením na produkciu treba túto podmienku upraviť.

## Dizajn
Aktuálny smer: **A – „Nočná modrá“** (tmavomodrá hlavička a úvod, mätové akcenty, biele zaoblené karty).
Písmo Plus Jakarta Sans je uložené lokálne v `sk-uvod/fonts/` (licencia SIL OFL), bez Google Fonts.

## Farby
Tmavomodrá `#101D40` · Primárna modrá `#174ED7` · Mätová `#A7F4D3` · Svetlé pozadie `#F1F5FB`

## Nasazení na produkci

Postup krok za krokem: [docs/nasadenie.md](docs/nasadenie.md). Design se na produkci zapne jedním řádkem ve `wp-config.php` (`SK_DESIGN_HOSTS`) a stejně rychle se vypne.
