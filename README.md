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
| `wp-content/mu-plugins/sk-recenzia.php` | Recenzie kasín: autor vybraný v administrácii (inak „Redakcia SK casina“), skutočné snímky z knižnice médií (bez nich sa sekcia nezobrazí), jednotné hodnotenie (priemer 4 kritérií, 1 desatinné miesto), partnerské upozornenie, obsah, alternatívy; JSON-LD `Article` (bez Review a bez osoby Admin); `wp sk-recenzia skore` |
| `wp-content/mu-plugins/sk-seo.php` | Opravy z auditu: demo stránky 410, presmerovania /casinos/ a /novinky/blog/, noindex prošlých bonusov a archívov s 0–1 položkou (aj mimo Yoast sitemap), náhradné meta popisy a titulky, jeden H1, alt obrázkov, bezpečnostné hlavičky, skrytie používateľov v REST API, bez meta generator, upozornenie „Ponuka skončila“ |
| `wp-content/mu-plugins/sk-consent.php` | Lišta súhlasu: rovnaké HTML pre všetkých, GA a OneSignal načíta až prehliadač podľa voľby (zvlášť analytika a upozornenia), odvolanie zmaže `_ga` a odhlási OneSignal; Consent Mode v2; na deve suchý režim |
| `docs/scripts/sk-pages.php` | Skript (wp eval-file) na stránky O nás, Kontakt, Zodpovedné hranie, Ako hodnotíme, Ochrana osobných údajov + pätičku |
| `wp-content/mu-plugins/sk-webp.php` | Obrázky ako WebP (max. 900 px): ku každému obrázku v uploads vytvorí `<súbor>.sk.webp`, originály ostávajú; na webe podáva WebP. Nové nahrávky sa prevádzajú automaticky. Po nasadení spustiť `wp sk-webp convert` |
| `wp-content/mu-plugins/sk-uvod/icons.css` + `fonts/sk-fa-*.woff2` | Ikony: podmnožina Font Awesome 5 Free iba s použitými ikonami (≈8 kB) |
| `wp-content/mu-plugins/sk-uvod.php` | Nový úvod homepage (stránka ID 645, `#skx`) |
| `wp-content/mu-plugins/sk-uvod/site.css` | Globálny dizajn celého webu |
| `wp-content/mu-plugins/sk-uvod/uvod.css`, `uvod.js`, `ikony.svg` | Dizajn a prvky úvodu |
| `wp-content/mu-plugins/sk-0-zaklad.php` | Prepínače modulov (`SK_DESIGN_OFF`, `SK_SEO_OFF`, `SK_CONSENT_OFF`, `SK_CACHE_OFF`, `SK_WEBP_OFF`) a kontrola domény |
| `wp-content/mu-plugins/sk-kalendar-stav.php` | Kalendár: schválenie redakciou oddelené od platnosti, archív namiesto koša, hodinový cron, jedno pravidlo viditeľnosti pre kalendár aj úvod; `wp sk-kalendar prehlad|schval|sync` |
| `wp-content/mu-plugins/sk-bonus-platnost.php` | Platnosť bonusov bez mazania väzieb, skrývanie prošlých vo všetkých výpisoch, detail prošlého bonusu bez výzvy; `wp sk-bonus prehlad|sync|obnova` |
| `wp-content/mu-plugins/sk-cache.php` | Hlavičky no-store (prihlásení, náhľady, REST, /go/) a čistenie dotknutých výpisov v Cloudflare |
| `wp-content/mu-plugins/sk-perf.php` | Meranie `?sk_perf=1` (SQL, čas, pamäť) – iba mimo produkcie |
| `docs/tests/` | Regresné testy (PHP cez `wp eval-file`, bash na serveri devu, Playwright) |
| `docs/pluginy.md` | Pluginy dev vs. produkcia a výsledok testu kombinácie |
| `docs/opravy-audit-2026-12.md` | Prehľad opráv podľa auditu z 20. 12. 2026 |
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
