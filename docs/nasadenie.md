# Nasazení redesignu na produkci (sk-casina.sk)

Postup pro přenos nového designu z `dev.sk-casina.sk` na produkci. Všechno je napsané tak,
aby šlo okamžitě vrátit zpět (viz poslední oddíl).

## 1. Před nasazením

- [ ] Projít dev na počítači i telefonu a schválit vzhled.
- [ ] **Testovací autor recenzí:** v `wp-content/mu-plugins/sk-recenzia.php` nahoře
      (`SK_REVIEW_AUTHOR`, `SK_REVIEW_SHOTS`) doplnit skutečného autora, roli, medailonek,
      fotku a nastavit `'test' => false`. Místa pro snímky z testu nahradit skutečnými snímky,
      nebo blok vypnout.
- [ ] Úplná záloha produkce: databáze + `wp-content` (mimo veřejný web).
- [ ] Ověřit, že úvodní stránka na produkci má ID **645** (`wp option get page_on_front`).
- [ ] **Údaje provozovatele:** ve stránkách O nás, Kontakt a Ochrana osobných údajov nahradit všechna místa
      `[DOPLNIŤ: …]` (jméno nebo obchodní jméno, IČO, adresa, e-mail, datum účinnosti).

## 2. Soubory ke zkopírování

Z repozitáře na produkci (stejné cesty):

| Soubor | Poznámka |
|---|---|
| `wp-content/mu-plugins/sk-design.php` | společný design, zapínání podle domény |
| `wp-content/mu-plugins/sk-uvod.php` | úvodní stránka |
| `wp-content/mu-plugins/sk-uvod/` (celá složka) | `site.css`, `uvod.css`, `uvod.js`, `icons.css`, `fonts/` |
| `wp-content/mu-plugins/sk-bonus.php` | karty bonusů |
| `wp-content/mu-plugins/sk-kalendar.php` | kalendář free spinů |
| `wp-content/mu-plugins/sk-recenzia.php` | recenze kasin (autor, hodnocení, JSON-LD, lišta) |
| `wp-content/mu-plugins/sk-webp.php` | obrázky WebP max. 900 px |
| `wp-content/mu-plugins/sk-seo.php` | opravy z auditu: demo stránky 410, přesměrování, noindex prošlých bonusů a tenkých archivů, popisy, titulky, H1, alt, hlavičky, REST |
| `wp-content/mu-plugins/sk-consent.php` | cookie lišta; Google Analytics a OneSignal až po souhlasu |
| `wp-content/themes/mercury-child/aces/bonus-item-new.php` | upravený (1 řádek navíc) |
| `wp-content/themes/mercury-child/aces/bonus-item-style-1.php` | nový |
| `wp-content/themes/mercury-child/aces/related/bonus-item-style-1.php` | nový |

**Nekopírovat** `sk-staging-safeguards.php` – patří jen na dev (401, noindex).

Po zkopírování ověřit syntaxi: `php -l` u každého `.php`.

## 3. Zapnutí designu na produkční doméně

Do `wp-config.php` na produkci (nad řádek „That's all, stop editing!“):

```php
define('SK_DESIGN_HOSTS', ['sk-casina.sk', 'www.sk-casina.sk']);
```

Bez této konstanty se na produkci nic nezmění (design běží jen na `dev.sk-casina.sk`).

## 4. Data

- [ ] Obrázky na WebP: `wp sk-webp convert` (cca 3 minuty; originály zůstávají).
- [ ] Přejmenovat termíny (jen názvy, slugy a adresy zůstávají):

| Taxonomie | Původní název | Nový název |
|---|---|---|
| category | Nezařazené | Nezaradené |
| category | Aplikace | Aplikácie |
| bonus-category | Narozeniny 🎂 | Narodeniny 🎂 |
| game-category | Čtyřválcové hrací automaty | Štvorvalcové hracie automaty |
| game-category | Dobrodružství | Dobrodružstvo |
| withdrawal-limit | Loterie | Lotérie |
| withdrawal-limit | Losy | Žreby |

- [ ] Stránky a patička: `wp eval-file docs/scripts/sk-pages.php` (vytvoří O nás, Kontakt, Zodpovedné hranie,
      Ako hodnotíme, Ochrana osobných údajov, nastaví stránku zásad ochrany údajů a doplní patičku vč. „Nastavenia cookies“).
      Provozovatel „SK Kasína“ a datum účinnosti 19. 12. 2026 už skript doplní; zbývá kontaktní e-mail `[DOPLNIŤ: e-mail]`.
- [ ] Značka: `wp option update blogname "SK casina"`; v menu přejmenovat „Online SK casina“ na „Online kasína“;
      v přizpůsobení šablony patička „© Copyright 2026 SK casina“.
- [ ] Rozbitý odkaz: `wp search-replace "/bonus/velkorysy-vstupny-casino-bonus-7777-eur/" "/bonus/vstupny-bonus-az-7-777-e/" sk_posts --include-columns=post_content --precise`.
- [ ] Logo Game World BET: nahradit soubor `wp-content/uploads/2024/08/Gameworldbet.sk_.png` novým čtvercovým logem
      (na devu, v Gitu není – uploads se do repozitáře nedávají), pak `wp media regenerate 1254 --yes` a `wp sk-webp convert`.
- [ ] Sazka Hry: v kasinu smazat vlastní text tlačítka „Recenzia kasína“ (pole `casino_permalink_button_title`).
- [ ] `robots.txt` je na produkci fyzický soubor: doplnit řádek `Sitemap: https://sk-casina.sk/sitemap_index.xml`.
- [ ] Complianz nechat vypnutý – lištu souhlasu řeší `sk-consent.php` (dvě lišty by se překrývaly).
- [ ] Aktualizovat pluginy Elementor (4.4.3) a Smart Slider 3 (3.5.1.43); na devu to nejde (`DISALLOW_FILE_MODS`).
      Nepoužívané neaktivní pluginy a šablony smazat.
- [ ] Vyčistit cache (Cloudflare, případně cache pluginu).
- [ ] Zapnout cache HTML (Cloudflare APO nebo pravidlo cache pro HTML) – server generuje stránku 1–2,5 s
      a při zátěži hostingu vrací Cloudflare chybu 522.

## 5. Kontrola po nasazení

- [ ] Stránky vracejí 200: `/`, `/bonusy/`, `/online-kasina/`, `/casina/tipsport-casino/`, `/novinky/`,
      `/automaty-zadarmo/`, `/kalendar-free-spiny-dnes/`, `/promo-akcie/free-spiny/`, detail bonusu, detail hry, článek.
- [ ] Neexistující adresa vrací 404 s vyhledáváním.
- [ ] Odkazy `/go/…` vedou na stejné cíle jako předtím; tlačítka bonusů a „Do kasína“ fungují.
- [ ] Produkce **nemá** noindex (Yoast / nastavení čtení).
- [ ] Kalendář: počty položek a filtry, promo kódy se kopírují.
- [ ] Mobil: menu, spodní lišta na detailu kasína, demo hry po kliknutí.
- [ ] V Google Search Console otestovat jednu recenzi (strukturovaná data Review).
- [ ] Cookie lišta: bez souhlasu se nesmí uložit `_ga` ani načíst OneSignal; po „Prijať všetko“ ano.
- [ ] Demo stránky (např. `/our-story/`) vracejí 410, `/casinos/` a `/novinky/blog/` přesměrují.
- [ ] Prošlý bonus ukazuje „Ponuka skončila“ a má `noindex`; v sitemap (Yoast) prošlé bonusy a demo stránky nejsou.
- [ ] Hlavičky `X-Frame-Options`, `Strict-Transport-Security` atd. jsou v odpovědi; `/wp-json/wp/v2/users` vrací chybu.

## 6. Návrat zpět

Okamžitě: v `wp-config.php` odebrat produkční doménu ze `SK_DESIGN_HOSTS` (nebo celý řádek) –
web se vrátí k původnímu vzhledu a vypnou se i SEO opravy a cookie lišta (pozor: pak zase běží Google Analytics bez souhlasu).
WebP kopie obrázků se pak nepoužívají a mohou zůstat.
Úplné vrácení: obnovit zálohu z bodu 1.
