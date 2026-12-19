<?php
/**
 * Jednorazový skript (wp eval-file): vytvorí alebo aktualizuje stránky O nás, Kontakt, Zodpovedné hranie,
 * Ako hodnotíme a Ochrana osobných údajov a doplní ich do menu v pätičke. Údaje v [DOPLNIŤ: …] doplní majiteľ webu.
 */
$site = 'SK casina';
$pages = [
	'ochrana-osobnych-udajov' => ['Ochrana osobných údajov', <<<HTML
<p><strong>[DOPLNIŤ: dátum účinnosti]</strong> · Prevádzkovateľ webu sk-casina.sk: <strong>[DOPLNIŤ: meno alebo obchodné meno, IČO, adresa]</strong>, e-mail <strong>[DOPLNIŤ: e-mail]</strong>.</p>
<h2>Aké údaje spracúvame</h2>
<ul>
<li><strong>Technické údaje</strong> (IP adresa, typ prehliadača, čas návštevy) – nevyhnutné na prevádzku a ochranu webu, ukladá ich hosting a Cloudflare.</li>
<li><strong>Analytické údaje</strong> – iba s vaším súhlasom cez Google Analytics (Google Ireland Ltd.). Pomáhajú nám zistiť, ktoré stránky sú užitočné.</li>
<li><strong>Upozornenia (push notifikácie)</strong> – iba ak ich povolíte, cez službu OneSignal.</li>
<li><strong>Komentáre</strong> – meno, e-mail a text komentára, ak nám ho pošlete.</li>
</ul>
<h2>Cookies</h2>
<p>Nevyhnutné cookies: <code>sk_consent</code> (vaša voľba súhlasu, 6–12 mesiacov), <code>__cf_bm</code> a <code>cf_clearance</code> (ochrana webu Cloudflare). Analytické cookies <code>_ga</code> a <code>_ga_*</code> (Google Analytics, až 2 roky) ukladáme iba po kliknutí na „Prijať všetko“. Voľbu môžete kedykoľvek zmeniť odkazom <em>Nastavenia cookies</em> v pätičke.</p>
<h2>Partnerské odkazy</h2>
<p>Odkazy „Do kasína“ a „Získať bonus“ vedú na weby licencovaných prevádzkovateľov. Po kliknutí platia ich zásady ochrany osobných údajov a cookies.</p>
<h2>Vaše práva</h2>
<p>Máte právo na prístup k údajom, opravu, vymazanie, obmedzenie spracúvania, prenosnosť a námietku a právo odvolať súhlas. Sťažnosť môžete podať Úradu na ochranu osobných údajov SR. Žiadosti posielajte na <strong>[DOPLNIŤ: e-mail]</strong>.</p>
HTML],
	'o-nas' => ['O nás', <<<HTML
<p>$site je slovenský porovnávací web o online kasínach s licenciou Úradu pre reguláciu hazardných hier (ÚRHH). Každý deň o 9:00 aktualizujeme kalendár free spinov, bonusov a súťaží a pravidelne prechádzame recenzie kasín.</p>
<h2>Čo robíme</h2>
<ul>
<li>Píšeme recenzie licencovaných kasín podľa rovnakých kritérií – pozrite si, <a href="/ako-hodnotime/">ako hodnotíme</a>.</li>
<li>Zbierame denné ponuky do <a href="/kalendar-free-spiny-dnes/">kalendára free spinov</a>.</li>
<li>Vysvetľujeme pravidlá bonusov, pretočenia a výberov.</li>
</ul>
<h2>Ako sa financujeme</h2>
<p>Niektoré odkazy sú partnerské: ak sa cez ne zaregistrujete, môžeme dostať províziu. Hodnotenie ani poradie kasín to neovplyvňuje.</p>
<h2>Kto za webom stojí</h2>
<p><strong>[DOPLNIŤ: meno alebo obchodné meno prevádzkovateľa, redakcia a autori]</strong></p>
<p>Hazardné hry sú určené iba osobám starším ako 18 rokov. <a href="/zodpovedne-hranie/">Zodpovedné hranie</a></p>
HTML],
	'kontakt' => ['Kontakt', <<<HTML
<p>Napíšte nám na <strong>[DOPLNIŤ: e-mail]</strong>. Odpovedáme spravidla do 2 pracovných dní.</p>
<h2>Čo vám vybavíme</h2>
<ul>
<li>opravy a doplnenia v recenziách, bonusoch a kalendári,</li>
<li>spoluprácu a reklamu,</li>
<li>otázky k ochrane osobných údajov.</li>
</ul>
<p>Nie sme prevádzkovateľom kasína: s výberom peňazí, overením účtu alebo bonusom vám pomôže zákaznícka podpora daného kasína.</p>
<p>Prevádzkovateľ: <strong>[DOPLNIŤ: meno alebo obchodné meno, IČO, adresa]</strong></p>
HTML],
	'zodpovedne-hranie' => ['Zodpovedné hranie', <<<HTML
<p><strong>Hazardné hry sú určené iba osobám starším ako 18 rokov. Predstavujú riziko vysokých finančných strát a nadmerné hranie môže viesť k závislosti.</strong></p>
<h2>Ako hrať s rozumom</h2>
<ul>
<li>Hrajte iba za peniaze, ktoré si môžete dovoliť stratiť, a nikdy si na hru nepožičiavajte.</li>
<li>Nastavte si v kasíne limity vkladov, strát a času.</li>
<li>Nehrajte, aby ste dohnali prehru, a nehrajte pod vplyvom alkoholu.</li>
<li>Bonus nie je zárobok: pred aktiváciou si prečítajte podmienky pretočenia.</li>
</ul>
<h2>Varovné signály</h2>
<p>Hráte dlhšie alebo za viac, než ste plánovali, tajíte hranie pred blízkymi, myslíte na hru stále, alebo kvôli nej máte dlhy či problémy v práci a doma.</p>
<h2>Kde nájsť pomoc</h2>
<ul>
<li><strong>Linka pomoci pre problémy s hraním 0800 131 000</strong> – bezplatná a anonymná, prevádzkuje ju OLÚP Predná Hora v spolupráci s ÚRHH. Je určená hráčom aj ich blízkym.</li>
<li><strong>Register vylúčených osôb (RVO)</strong> – na vlastnú žiadosť sa môžete vylúčiť z hrania u všetkých licencovaných prevádzkovateľov. Informácie nájdete na webe <a href="https://www.urhh.sk/" rel="noopener" target="_blank">Úradu pre reguláciu hazardných hier</a>.</li>
<li>Samovylúčenie a limity priamo v kasíne – pozrite si náš návod <a href="/samovylucenie-z-hazardu/">Ako sa dobrovoľne vylúčiť z hazardných hier</a>.</li>
</ul>
HTML],
	'ako-hodnotime' => ['Ako hodnotíme kasína', <<<HTML
<p>Každé kasíno hodnotíme v štyroch kritériách na stupnici 1 až 5. Celkové hodnotenie je ich priemer.</p>
<h2>Kritériá</h2>
<ul>
<li><strong>Dôvera a férovosť</strong> – licencia ÚRHH, prevádzkovateľ, jasné podmienky a nástroje zodpovedného hrania.</li>
<li><strong>Hry a softvér</strong> – počet a kvalita hier, výrobcovia, live casino, mobilná verzia.</li>
<li><strong>Bonusy a propagácia</strong> – výška bonusov, podmienky pretočenia, pravidelné akcie a free spiny.</li>
<li><strong>Zákaznícka podpora</strong> – dostupnosť, kanály (chat, e-mail, telefón) a rýchlosť odpovedí.</li>
</ul>
<h2>Odkiaľ berieme údaje</h2>
<p>Údaje overujeme na oficiálnych weboch kasín a v zozname licencovaných prevádzkovateľov ÚRHH. Pri každej recenzii uvádzame dátum poslednej aktualizácie.</p>
<h2>Nezávislosť</h2>
<p>Niektoré odkazy sú partnerské, hodnotenie ani poradie kasín to však neovplyvňuje. Na webe uvádzame iba kasína so slovenskou licenciou.</p>
HTML],
];

$ids = [];
foreach ($pages as $slug => [$title, $html]) {
	$ex = get_page_by_path($slug, OBJECT, 'page');
	$data = ['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => trim($html), 'comment_status' => 'closed'];
	if ($ex) { $data['ID'] = $ex->ID; $id = wp_update_post($data, true); } else { $id = wp_insert_post($data, true); }
	if (is_wp_error($id)) { WP_CLI::warning("$slug: " . $id->get_error_message()); continue; }
	$ids[$slug] = (int) $id;
	WP_CLI::log("$slug → $id");
}
if (!empty($ids['ochrana-osobnych-udajov'])) update_option('wp_page_for_privacy_policy', $ids['ochrana-osobnych-udajov']);

// Menu v pätičke
$menu = wp_get_nav_menu_object('Footer Menu');
if ($menu) {
	$have = [];
	foreach ((array) wp_get_nav_menu_items($menu->term_id) as $it) $have[] = (int) $it->object_id . '|' . $it->url;
	$pos = 10;
	foreach (['o-nas', 'ako-hodnotime', 'zodpovedne-hranie', 'kontakt', 'ochrana-osobnych-udajov'] as $slug) {
		if (empty($ids[$slug])) continue;
		$pos++;
		$exists = false; foreach ($have as $h) if (strpos($h, $ids[$slug] . '|') === 0) $exists = true;
		if (!$exists) wp_update_nav_menu_item($menu->term_id, 0, ['menu-item-object-id' => $ids[$slug], 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-position' => $pos]);
	}
	$cookie = false; foreach ($have as $h) if (substr($h, -9) === '#cookies') $cookie = true;
	if (!$cookie) wp_update_nav_menu_item($menu->term_id, 0, ['menu-item-title' => 'Nastavenia cookies', 'menu-item-url' => '#cookies', 'menu-item-type' => 'custom', 'menu-item-classes' => 'sk-consent-open', 'menu-item-status' => 'publish', 'menu-item-position' => 30]);
	WP_CLI::success('Pätička doplnená.');
}
