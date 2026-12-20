# Opravy podle auditu z 20. 12. 2026 – předávací přehled

Větev: [`opravy-audit-2026-12`](https://github.com/BuVole/sk_casina/tree/opravy-audit-2026-12) ·
porovnání s auditovanou verzí: [`65a0566…opravy-audit-2026-12`](https://github.com/BuVole/sk_casina/compare/65a0566...opravy-audit-2026-12)

Vše bylo provedeno a otestováno **jen na devu** (`dev.sk-casina.sk`, HTTP autentizace, noindex, blokace odchozí pošty
a HTTP zachována). Produkce, živá data ani Cloudflare se neměnily. Před změnami: záloha devu (DB + soubory) v
`../private/claude-backup3.*`. HEAD před začátkem = auditovaná verze `65a0566` (kód na devu byl s Gitem shodný – porovnáno md5).

## Stav bodů

| Bod | Stav | Commit | Důkaz |
|---|---|---|---|
| 01 Kalendář – schválení redakcí | **opraveno a otestováno** | [dcabdb9](https://github.com/BuVole/sk_casina/commit/dcabdb9), [069f072](https://github.com/BuVole/sk_casina/commit/069f072), [07b2796](https://github.com/BuVole/sk_casina/commit/07b2796) | `docs/tests/test-kalendar.php` 16/16 OK |
| 02 Prošlé bonusy – vazby | **opraveno a otestováno**; obnova vazeb **čeká na schválení** | [73a00dd](https://github.com/BuVole/sk_casina/commit/73a00dd) | `docs/tests/test-bonus.php` 14/14 OK, HTTP kontrola detailu |
| 03 Souhlas a HTML cache | **opraveno a otestováno** (dev v suchém režimu); Cloudflare **čeká na schválení** | [5debea0](https://github.com/BuVole/sk_casina/commit/5debea0) | `docs/tests/consent_test.py` 13/13 OK, `consent_html.py` stejné HTML |
| 04 Pluginy jako na produkci | **otestováno**, neotestované kombinace vypsány | [5debea0](https://github.com/BuVole/sk_casina/commit/5debea0) | `docs/pluginy.md` |
| 05 Autor, snímky, skóre | **opraveno a otestováno**; skutečný autor a snímky **čekají na podklady** | [d64ddac](https://github.com/BuVole/sk_casina/commit/d64ddac) | `docs/tests/test-recenzia.sh` 17/17 OK |
| 06 Právní stránky a skript | **opraveno a otestováno**; e-mail a identifikace správce **čekají na podklady** | [77fd4f8](https://github.com/BuVole/sk_casina/commit/77fd4f8) | dvojí běh na devu, viz níže |
| 07 SEO | **opraveno a otestováno**; robots.txt a Search Console **jen produkce** | [5417c9e](https://github.com/BuVole/sk_casina/commit/5417c9e) | `docs/tests/test-seo.sh` 19/19 OK |
| 08 Filtry a promo kódy | **opraveno a otestováno** | [dfe639b](https://github.com/BuVole/sk_casina/commit/dfe639b) | `docs/tests/kal_ui.py` 13/13 OK |
| 09 Výkon, cache, obrázky | **částečně**: kalendář a WebP opraveno a otestováno; TTFB hostingu a 522 **nelze z devu** | [069f072](https://github.com/BuVole/sk_casina/commit/069f072) | `docs/tests/test-webp.php` 12/12 OK, měření níže |
| 10 Přepínače, mobil, návrat | **opraveno a otestováno**; návrat na kopii DB **neproveden** | [54d759c](https://github.com/BuVole/sk_casina/commit/54d759c), [07b2796](https://github.com/BuVole/sk_casina/commit/07b2796) | přepínače, 320–1366 px |

## Co se změnilo (stručně)

**01 Kalendář** (`sk-kalendar-stav.php`, `functions.php`). Schválení = meta `_sk_kal_schvalene`; vzniká jen výslovnou akcí
redaktora (zveřejnění v administraci nebo přes REST, případně volba v boxu „Kalendár – schválenie“). Stažení do konceptu
schválení ruší. Cron (nově každou hodinu) mění stav jen u schválených položek: den výskytu → publish, budoucí → koncept,
skončené → nový stav **Archív** (místo koše, data zůstávají). Neúplné/nečitelné datumy → `_sk_kal_kontrola`, beze změny.
Kalendář i úvod používají jedno pravidlo (`sk_kal_visible_posts`) podle skutečného výskytu v časovém pásmu WordPressu
(Europe/Bratislava) – funguje i při zpožděném cronu. Migrace: `wp sk-kalendar prehlad|schval|sync`; na devu schváleno
16 zveřejněných položek, koncepty nebyly žádné.

**02 Bonusy** (`sk-bonus-platnost.php`). Hodinový cron už nepřepisuje kategorii na „Ukončené“, nemaže kasino ani „využitie“.
Platnost se počítá z data v místním čase; prošlé bonusy filtruje jediné pravidlo ve všech výpisech (archiv, shortcody,
související, sitemap); prodloužená akce se hned vrátí (cache se zneplatní). Detail prošlého bonusu: datum konce bez
posunu o den, noindex, místo tlačítka starého bonusu odkaz na aktuální bonusy kasina. Nečitelné datum → evidence k ruční kontrole.

**03 Souhlas** (`sk-consent.php`, `sk-cache.php`). HTML je pro všechny stejné; MonsterInsights ani OneSignal server
nevypisuje, GA a OneSignal načte až prohlížeč podle cookie `sk_consent` (`aXnY`, zvlášť analytika a upozornění).
Odvolání analytiky smaže `_ga*`, odvolání upozornění odhlásí OneSignal, smaže jeho data a service worker a upozorní,
že povolení prohlížeče se ruší v prohlížeči. Nastavení jde otevřít i z absolutní URL `…/#cookies` a funguje i při vypnutém
vzhledu. Skripty mají `data-cfasync="false"` (na zóně je zapnutý Cloudflare Rocket Loader). Mimo produkční doménu běží
suchý režim – nic se neposílá Googlu ani OneSignalu.

**05 Recenze** (`sk-recenzia.php`). Testovací Ján Novák a makety snímků odstraněny. Autor se vybírá u kasina
(bez výběru „Redakcia SK casina“), snímky z knihovny médií s popiskem a datem (bez nich sekce není). Hodnocení:
průměr 4 kritérií podle metodiky, zaokrouhlení na 1 desetinné místo všude (detail, lišta, alternativy, karty).
JSON-LD: `Article` s pravdivým autorem, bez `Review`/`Rating` (redakční hodnocení vlastní organizací nemá nárok na hvězdičky),
bez osoby „Admin“ z Yoastu. Kontrola dat: `wp sk-recenzia skore` – na devu 11/11 kasin bez rozporu.

**06 Stránky** (`docs/scripts/sk-pages.php`). Bez voleb jen náhled; `apply` vytvoří chybějící stránky jako koncepty,
existující nemění; `aktualizovat` a `menu` jen výslovně. Do menu a do nastavení zásad soukromí jen zveřejněné stránky bez
`[DOPLNIŤ`. Opravena kontrola fragmentu `#cookies` (dříve `-9` místo `-8` → při opakování by vznikaly duplikáty).
Na devu stránky **Kontakt** a **Ochrana osobných údajov** přepnuty do konceptu (obsahovaly `[DOPLNIŤ: e-mail]`).

**07 SEO.** `/novinky/` a archivy mají popis; demo stránky 410 a mimo sitemap; prošlé bonusy mimo sitemap s noindex;
jeden H1; přesměrování jedním krokem 301; noindex devu zůstává oddělený (sk-staging-safeguards).
Opraveno také `noindex, nofollow, follow` (konflikt značek) → `follow` jen bez `nofollow`.

**08 Kalendář UI.** `#ABC123,` → kopíruje `ABC123`; při zamítnuté schránce se kód označí k ručnímu kopírování; oznámení pro
čtečky (`role=status`); `aria-pressed` u záložek a filtrů; prázdný stav podle aktivní záložky; položky bez `top_kalendar`
se neztratí; místo „Aktualizované denne o 9:00“ čas poslední redakční úpravy (změny stavu cronem se nepočítají).
Text „každý deň od 9:00“ v obsahu stránky kalendáře je redakční – **ponechán k rozhodnutí redakce**.

**09 WebP.** Animované PNG/WebP se nepřevádí; když je kopie větší než originál, nepoužije se (na devu odstraněno 30 kopií);
Open Graph a JSON-LD dostávají originál; opraven náhradní editor bez Imagick (ukládal jinou příponu).

**10 Přepínače** (`sk-0-zaklad.php`): `SK_DESIGN_OFF`, `SK_SEO_OFF`, `SK_CONSENT_OFF`, `SK_CACHE_OFF`, `SK_WEBP_OFF`.
SEO, souhlas, cache a WebP běží na vlastní doméně webu nezávisle na vzhledu. `[toc]` se registruje jen při aktivním vzhledu.
`sk_design_active()` už si neukládá výsledek před rozpoznáním REST požadavku.

## Testy (všechny na devu, 20. 12. 2026)

`php -l` – bez chyb: `sk-0-zaklad.php`, `sk-bonus-platnost.php`, `sk-cache.php`, `sk-consent.php`, `sk-design.php`,
`sk-kalendar-stav.php`, `sk-kalendar.php`, `sk-perf.php`, `sk-recenzia.php`, `sk-seo.php`, `sk-uvod.php`, `sk-webp.php`,
`themes/mercury-child/functions.php`, `docs/scripts/sk-pages.php`. Error log webu: žádná nová chyba po 10:17.

| Test | Výsledek | Pokrývá |
|---|---|---|
| `test-kalendar.php` | 16/16 | neschválený dnešní koncept, schválený dnešní, budoucí, opakovaný s přestávkou, zamítnutý, bez data, skončený; REST koncept i zveřejnění; 2× cron; půlnoc; změna času 28. 3. 2027; zpožděný cron; nic nezmizelo |
| `test-bonus.php` | 14/14 | včerejší, dnešní, budoucí, prodloužený, neomezený (prázdný i 0), nečitelný; 2× cron, vazby beze změny; archiv, shortcody, sitemap; datum bez posunu |
| `consent_test.py` + `consent_html.py` | 13/13 + HTML shodné | 3 čisté profily, první návštěva, odmítnutí, dílčí souhlas, vše, odvolání analytiky a upozornění, opačné pořadí, `#cookies` s absolutní URL, klávesnice, 0 požadavků na Google/OneSignal |
| `test-recenzia.sh` | 17/17 | bez autora, s autorem, 2 snímky, neúplné skóre, rozpor uložené × průměr, JSON-LD |
| `test-seo.sh` | 19/19 | 410, sitemapy, Kasíno FEST 2025, H1, popisy, schéma Tipsport, přesměrování, 404, noindex devu |
| `kal_ui.py` | 13/13 | promo kód, schránka povolená i zamítnutá, prázdný stav, zrušení filtrů, řazení, klávesnice |
| `test-webp.php` | 12/12 | průhlednost, editor bez Imagick, menší originál, animace, OG/JSON-LD, chybějící kopie, srcset |
| Přepínače (ručně) | OK | vzhled/SEO/souhlas/WebP vypnuté zvlášť i vše najednou; návrat vzhledu nespustí GA |
| Mobil 320/375/390/430/640/1366 px | OK | bez vodorovného posunu (opraveno přechodné přetečení boxu detailů kasina), menu, focus 3 px |

**Ověřené URL (200):** `/`, `/bonusy/`, `/online-kasina/`, `/casina/tipsport-casino/`, `/novinky/`, `/automaty-zadarmo/`,
`/kalendar-free-spiny-dnes/`, `/promo-akcie/free-spiny/`, detail bonusu, detail hry, článek, `/o-nas/`, `/zodpovedne-hranie/`,
`/ako-hodnotime/`. 404: `/kontakt/`, `/ochrana-osobnych-udajov/` (koncepty), neexistující adresa, `/wp-json/wp/v2/users`.
410: `/our-story/`. 301: `/casinos/`. Bez hesla: 401.

**Neprovedeno:** Rich Results Test (dev je za heslem – HTML nelze bezpečně předat bez přístupů), návrat zálohy na samostatné
kopii DB, skutečné odeslání GA/OneSignal, čištění cache přes API Cloudflare, Affiliate Links (/go/) na devu.

## Výkon

Server (dev, `?sk_perf=1`, 3 měření, zátěž hostingu 9–17):

| Stránka | SQL dotazy | Čas PHP | Paměť |
|---|---:|---:|---:|
| `/` | 266 | 2,2–3,4 s | 112 MB |
| `/kalendar-free-spiny-dnes/` | 248 → **228** | 2,2–2,8 s | 110 MB |
| `/bonusy/` | 247 | 2,2–3,0 s | 112 MB |
| `/casina/tipsport-casino/` | 256 | 2,1–2,2 s | 110 MB |

Každý z pluginů Jetpack, Yoast, MonsterInsights přidá ≈ 20 dotazů; samotný start WordPressu na tomto hostingu ≈ 1 s.
Archiv bonusů dál načítá všechny aktivní bonusy (≈ 70) před stránkováním po 16 – při tomto počtu ponecháno.

Obrázky (mobil, celá stránka po posunu): WebP vs. originály – `/` 536 vs. 1 003 kB, recenze 416 vs. 787 kB,
`/bonusy/` 154 vs. 419 kB, kalendář 167 vs. 470 kB (úspora 47–67 % přenosu obrázků).

Dev pod zátěží vrací občas Cloudflare 522 i na CSS (dev se kvůli heslu necachuje) – příčinu (Ray ID, logy hostingu) je
nutné zjistit na straně hostingu/Cloudflare.

## Čeká na schválení nebo ruční krok

| Položka | Kde | Typ |
|---|---|---|
| Identifikace správce (obchodní jméno, IČO, sídlo) a kontaktní e-mail | stránky Kontakt, Ochrana osobných údajov | podklady od Aleše |
| Právní kontrola zásad a propagace hazardu | obsah stránek | odpovědná osoba |
| Autor recenzí a skutečné snímky | administrace kasin | redakce |
| Obnova 130 vazeb bonusů z ověřeného zdroje, 30 ručně | `docs/data/bonus-obnova-dev-2026-12-20.csv`, `wp sk-bonus obnova --apply` | schválení |
| Migrace schválení kalendáře na produkci | `wp sk-kalendar …` | schválení |
| Vypnutí Complianz, pravidla a TTL cache, Rocket Loader | produkce, Cloudflare | schválení |
| Text „od 9:00“ v obsahu stránky kalendáře | obsah stránky | redakce |

Rozdělení kroků Git × databáze × Cloudflare a návrat zpět: [`docs/nasadenie.md`](nasadenie.md).

## Zbývající rizika a doporučení

- **Doporučení: produkci zatím nenasazovat**, dokud nebudou doplněny údaje správce (bez nich zůstává zásada soukromí
  v konceptu a lišta souhlasu by na ni neodkazovala) a dokud redakce neschválí migraci kalendáře.
- Po nasazení souborů běží SEO, souhlas, cache a WebP okamžitě; Complianz musí být vypnutý ve stejnou chvíli.
- MonsterInsights bez lišty (`SK_CONSENT_OFF`) měří bez souhlasu – při návratu nejdřív zapnout Complianz.
- Ztráta měření odkazů MonsterInsights (jeho frontend skript se nenačítá) – GA4 měří zobrazení stránek přes gtag.
- TTFB 2+ s je dané hostingem a pluginy; bez HTML cache se nezlepší.
- Na devu byly aktivovány Yoast, MonsterInsights, OneSignal, Fixed TOC a Jetpack (jako na produkci); u Yoastu a
  MonsterInsights chyběly v kopii devu složky `cache` – doplněny z oficiálních balíčků stejné verze.
