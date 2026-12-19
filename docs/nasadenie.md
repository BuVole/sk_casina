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

- [ ] Vyčistit cache (Cloudflare, případně cache pluginu).

## 5. Kontrola po nasazení

- [ ] Stránky vracejí 200: `/`, `/bonusy/`, `/online-kasina/`, `/casina/tipsport-casino/`, `/novinky/`,
      `/automaty-zadarmo/`, `/kalendar-free-spiny-dnes/`, `/promo-akcie/free-spiny/`, detail bonusu, detail hry, článek.
- [ ] Neexistující adresa vrací 404 s vyhledáváním.
- [ ] Odkazy `/go/…` vedou na stejné cíle jako předtím; tlačítka bonusů a „Do kasína“ fungují.
- [ ] Produkce **nemá** noindex (Yoast / nastavení čtení).
- [ ] Kalendář: počty položek a filtry, promo kódy se kopírují.
- [ ] Mobil: menu, spodní lišta na detailu kasína, demo hry po kliknutí.
- [ ] V Google Search Console otestovat jednu recenzi (strukturovaná data Review).

## 6. Návrat zpět

Okamžitě: v `wp-config.php` odebrat produkční doménu ze `SK_DESIGN_HOSTS` (nebo celý řádek) –
web se vrátí k původnímu vzhledu. WebP kopie obrázků se pak nepoužívají a mohou zůstat.
Úplné vrácení: obnovit zálohu z bodu 1.
