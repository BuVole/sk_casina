# Nasazení na produkci (sk-casina.sk) a návrat zpět

Platí pro větev `opravy-audit-2026-12` (audit z 20. 12. 2026). **Nic z toho se neprovádí bez Alešova schválení.**
Kroky jsou rozdělené na: soubory z Gitu · databáze a administrace · Cloudflare.

## 0. Co musí být hotové předem (čeká na podklady)

- [ ] **Provozovatel a kontakt:** identifikace správce osobních údajů (obchodní jméno/jméno, IČO, sídlo) a kontaktní
      e-mail. Samotná značka „SK Kasína“ správce nemusí identifikovat. Bez e-mailu zůstávají stránky
      **Kontakt** a **Ochrana osobných údajov** jako koncepty (na devu už jsou v konceptu).
- [ ] **Právní kontrola** zásad ochrany údajů (účely, právní základy, příjemci, doba uchování, přenosy mimo EU)
      a pravidel propagace hazardu na Slovensku – odpovědná osoba, ne skript.
- [ ] **Autor recenzí:** u každého kasina v administraci (box „Recenzia – autor a snímky“) vybrat skutečného autora;
      v profilu autora vyplnit roli, medailon a fotku. Bez výběru se uvádí „Redakcia SK casina“ (pravdivé, bez vymýšlení).
- [ ] **Snímky z kontroly:** nahrát skutečné snímky kasina do knihovny médií (popisek = co je na snímku) a zadat jejich ID.
      Bez snímků se sekce nezobrazí.
- [ ] **Vazby prošlých bonusů:** schválit obnovu podle `docs/data/bonus-obnova-dev-2026-12-20.csv`
      (130 lze obnovit z ověřeného zdroje, 30 ručně). Na produkci vygenerovat nový seznam: `wp sk-bonus obnova`.

## 1. Před nasazením

- [ ] Úplná záloha produkce: databáze + `wp-content` (mimo veřejný web). Ověřit, že záloha jde rozbalit.
- [ ] Ověřit prostředí: `wp option get home` = `https://sk-casina.sk`, `wp option get page_on_front` = **645**,
      `wp option get timezone_string` = `Europe/Bratislava`, PHP ≥ 8.1.
- [ ] Zapsat aktuální stav pluginů: `wp plugin list --format=csv > pluginy-pred.csv`.
- [ ] Zjistit nastavení Cloudflare (Rocket Loader, APO/Cache Rules, Page Rules) a uložit si je (screenshot/export).

## 2. Soubory z Gitu (stejné cesty)

| Soubor | Co dělá | Vypnutí |
|---|---|---|
| `mu-plugins/sk-0-zaklad.php` | **nový** – společná kontrola domény a přepínače | – |
| `mu-plugins/sk-design.php`, `sk-uvod.php`, `sk-uvod/` | vzhled „Nočná modrá“ | `SK_DESIGN_OFF` nebo odebrat doménu ze `SK_DESIGN_HOSTS` |
| `mu-plugins/sk-bonus.php`, `sk-kalendar.php`, `sk-recenzia.php` | karty, kalendář, recenze (vzhled) | se vzhledem |
| `mu-plugins/sk-kalendar-stav.php` | **nový** – schválení redakcí, platnost, archiv, hodinový cron | datové pravidlo (nevypíná se) |
| `mu-plugins/sk-bonus-platnost.php` | **nový** – platnost bonusů bez mazání vazeb | datové pravidlo |
| `mu-plugins/sk-seo.php` | 410, přesměrování, noindex, popisy, H1, hlavičky | `SK_SEO_OFF` |
| `mu-plugins/sk-consent.php` | lišta souhlasu, GA a OneSignal až v prohlížeči | `SK_CONSENT_OFF` |
| `mu-plugins/sk-cache.php` | **nový** – hlavičky no-store, čištění výpisů v Cloudflare | `SK_CACHE_OFF` |
| `mu-plugins/sk-webp.php` | WebP kopie max. 900 px | `SK_WEBP_OFF` |
| `mu-plugins/sk-ui.php` | **nový** – vlastní obsah článků místo Fixed TOC, zbalený formulář komentářů, kratší seznamy na mobilu | se vzhledem |
| `mu-plugins/sk-perf.php` | měření `?sk_perf=1` – na produkční doméně nedělá nic | – |
| `themes/mercury-child/functions.php` | kalendář a cron bonusů už nemažou data | – |
| `themes/mercury-child/aces/…` | karty bonusů | – |

**Nekopírovat:** `sk-staging-safeguards.php`, `0-sk-test-prepinace.php` (jen dev), `docs/tests/*`.

Pozor: SEO, souhlas, cache a WebP běží na **vlastní doméně webu hned po nahrání souborů** (nezávisle na vzhledu).
Pokud má jít nejdřív jen část, předem do `wp-config.php` dát příslušné `define('SK_…_OFF', true);`.

Po nahrání: `php -l` každého `.php` (na devu: bez chyb), pak `wp eval 'echo "ok";'`.

## 3. Databáze a administrace (v tomto pořadí)

1. [ ] **Complianz vypnout** (`wp plugin deactivate complianz-gdpr`) – jinak dvě lišty.
2. [ ] **Kalendář – migrace schválení:** `wp sk-kalendar prehlad` → zkontrolovat. Zveřejněné položky schválit
       `wp sk-kalendar schval --zverejnene`; koncepty projít ručně (`wp sk-kalendar schval <ID>`), **neschvalovat hromadně**.
       Pak `wp sk-kalendar sync --dry-run`, a teprve potom `wp sk-kalendar sync`.
3. [ ] **Bonusy:** `wp sk-bonus prehlad`, `wp sk-bonus sync --dry-run`, `wp sk-bonus sync`. Obnova vazeb jen po schválení:
       `wp sk-bonus obnova` (náhled) → `wp sk-bonus obnova --apply`.
4. [ ] **Hodnocení:** `wp sk-recenzia skore` – rozpory (`ROZPOR`) opravit v datech ručně.
5. [ ] **Stránky:** `wp eval-file docs/scripts/sk-pages.php` (náhled) → `… apply` (vytvoří jen chybějící koncepty).
       Po doplnění údajů a kontrole je zveřejnit v administraci, pak `… apply menu` (menu + zásady ochrany údajů).
6. [ ] Značka a data z dřívějška: `wp option update blogname "SK casina"`; menu „Online SK casina“ → „Online kasína“;
       patička „© Copyright 2026 SK casina“; `wp search-replace "/bonus/velkorysy-vstupny-casino-bonus-7777-eur/"
       "/bonus/vstupny-bonus-az-7-777-e/" sk_posts --include-columns=post_content --precise`; Sazka Hry: smazat
       `casino_permalink_button_title`; přejmenovat 7 termínů (Nezařazené → Nezaradené, Aplikace → Aplikácie,
       Narozeniny → Narodeniny, Čtyřválcové… → Štvorvalcové…, Dobrodružství → Dobrodružstvo, Loterie → Lotérie, Losy → Žreby).
7. [ ] Logo Game World BET: nahradit `uploads/2024/08/Gameworldbet.sk_.png` (soubor z devu), `wp media regenerate 1254 --yes`.
8. [ ] `robots.txt` (fyzický soubor): doplnit `Sitemap: https://sk-casina.sk/sitemap_index.xml`.
9. [ ] Pluginy: Smart Slider 3.5.1.43 (na devu nešlo – DISALLOW_FILE_MODS).
       **Elementor pryč:** úvod (stránka 645) převést na běžné HTML – `wp eval-file scripts/uvod-bez-elementoru.php`
       (náhled) → `… apply` (původní obsah se uloží do `_sk_elementor_zaloha_content`). Zkontrolovat úvod, pak
       `wp plugin deactivate elementor`, znovu zkontrolovat úvod, kalendář, bonusy, kasína, novinky a až potom
       Elementor smazat. Na devu ověřeno 21.–25. 12. (úvod vypadá stejně, ostatní stránky Elementor nepoužívají;
       stránky our-story, contact-us … postavené v Elementoru jsou demo a vracejí 410).
       Nepotřebné pluginy (na produkci podle zálohy DB ze 17. 12. neaktivní, na devu 21. 12. přesunuté do
       `../private/odstranene-pluginy-20261221/`): ACF (zdarma – běží ACF Pro), Affiliate Links (odkazy /go/ obsluhuje
       „GH odkazy“), iThemeland Alert For VC, Jetpack Boost, WPConsent, WP Crontrol → na produkci smazat.
       Query Monitor je na produkci aktivní (ladicí nástroj) → vypnout. Complianz smazat až po ověření nové lišty.
9b. [ ] **Chybějící odkazy /go/ (zjištěno 25. 12.):** 7 odkazů vrací i na produkci 404 – mimo jiné hlavní odkaz SYNOT TIP
       Casino a bonusy Go4Games/Fortuna. `wp eval-file scripts/go-aliasy.php` (náhled) → `… apply` vytvoří chybějící odkazy
       jako kopie existujících se stejným cílem (synottip, synot-reg → synottip-hp; go4games → go4games-bonus;
       ifortunahp, fortuna-hp → ifortuna-hp; tipsport-casove-akce → tipsport-cas-akce; eurogoldpartners-2 → eurogold-bonus).
       Lze i ručně v administraci (Odkazy). Ověřit jedním proklikem – proklik se započítá do statistik.
9c. [ ] **Dema her:** `wp eval-file scripts/hry-dema.php` (náhled) → `… apply` – nové oficiální adresy dem pro Frutiki Tribe,
       Happy Nuts, Oldskool Spin 81 (Apollo), Joker 27 Plus (Kajot), Mega Cross 4 (Adell); původní obsah v `_sk_demo_zaloha`,
       návrat `… spat`. Frog Fortunes, Diamond Fiesta (RTG) a 81 Vegas Multifruits (Synot) nemají funkční veřejné demo –
       zobrazí se oznámení s odkazem na další hry; až výrobce demo opraví, odebrat server ze seznamu `sk_demo_dead_hosts` v sk-design.php.
10. [ ] `wp sk-webp convert` (≈3 min; originály zůstávají).
11. [ ] Do `wp-config.php`: `define('SK_DESIGN_HOSTS', ['sk-casina.sk', 'www.sk-casina.sk']);` – zapne vzhled.

## 4. Cloudflare

- [ ] **Sdílená HTML cache až po ověření souhlasu** (HTML je stejné pro všechny – ověřeno na devu testem
      `docs/tests/consent_html.py`). Do té doby nechat HTML „DYNAMIC“.
- [ ] Pravidla vynechání cache: `/wp-admin/*`, `/wp-login.php`, `/wp-json/*`, `/go/*`, `*preview=*`, `*sk_original*`,
      cookie `wordpress_logged_in_*` a `wp-postpass_*`. (WordPress navíc posílá `Cache-Control: private, no-store`.)
- [ ] Návrh TTL (upravit podle měření): úvod 5–10 min, kalendář 2–5 min, výpisy 10–15 min, detail bonusu 15–30 min,
      recenze 6–12 h, články 12–24 h. Změna, zveřejnění a expirace mají přednost – plugin Cloudflare čistí detail
      i dotčené výpisy (filtr `cloudflare_purge_by_url` v `sk-cache.php`).
- [ ] Rocket Loader může zůstat – skripty souhlasu mají `data-cfasync="false"`.
- [ ] Chyby 522: zjistit časy, Ray ID a logy hostingu (z devu nelze; 401 autentizace sama timeout nevysvětluje).

## 5. Kontrola po nasazení

- [ ] `bash docs/tests/test-seo.sh` (upravit doménu), stránky vracejí 200, neexistující 404, demo 410, přesměrování 1 krok.
- [ ] Produkce **nemá** noindex; canonical je na každé stránce (na devu chybí kvůli noindex).
- [ ] Lišta souhlasu: bez souhlasu žádný požadavek na googletagmanager.com ani onesignal.com, žádná cookie `_ga`;
      dílčí souhlas, odvolání (smaže `_ga`). V produkci běží „ostrý“ režim (`sk_consent_dry()` = false jen na sk-casina.sk).
- [ ] Kalendář a úvod ukazují stejné položky; nic schváleného nezmizelo.
- [ ] Recenze: Rich Results Test – Article, žádné Review ani „Admin“.
- [ ] Odkazy `/go/…` vedou na stejné cíle jako předtím.
- [ ] Mobil 320–430 px: menu, lišty, bez vodorovného posunu.

## 6. Návrat zpět

| Co vrátit | Jak | Poznámka |
|---|---|---|
| Jen vzhled | `define('SK_DESIGN_OFF', true);` nebo odebrat doménu ze `SK_DESIGN_HOSTS` | SEO, souhlas, WebP dál běží |
| SEO úpravy | `SK_SEO_OFF` | demo stránky se vrátí na 200 |
| Lišta souhlasu | `SK_CONSENT_OFF` + zapnout zpět Complianz | jinak GA poběží bez souhlasu |
| WebP | `SK_WEBP_OFF` | kopie `*.sk.webp` mohou zůstat |
| Kalendář/bonusy (data) | obnovit soubory `functions.php` + smazat `sk-kalendar-stav.php`, `sk-bonus-platnost.php` | stav `sk-archiv` vrátit na `publish`/`trash` ručně; vazby bonusů zůstanou (nic se nemazalo) |
| Úvod bez Elementoru | nahrát Elementor zpět, aktivovat, `wp eval-file scripts/uvod-bez-elementoru.php spat` | vrátí obsah i příznak Elementoru |
| Vše | obnovit zálohu z bodu 1 | **pozor na novější redakční změny** – před obnovou vyexportovat položky kalendáře a bonusy změněné po nasazení (`wp post list --post_type=casino-kalendar,bonus --post_status=any --date_query…`) a po obnově je vrátit |

Po každém návratu: vyčistit cache Cloudflare (Purge Everything) a zkontrolovat lištu souhlasu.
Ověřeno na devu (20. 12.): návrat **jen vzhledu** (`SK_DESIGN_OFF` / `?sk_original=1`) ponechá lištu souhlasu a v HTML
není žádný skript Google (0×). Naopak s `SK_CONSENT_OFF` vypíše MonsterInsights `gtag.js` hned (1×) –
**před vypnutím lišty musí být zapnutý Complianz** (nebo vypnutý MonsterInsights), jinak se měří bez souhlasu.
