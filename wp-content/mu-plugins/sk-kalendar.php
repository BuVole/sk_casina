<?php
/** Plugin Name: SK – nový kalendár ponúk (dizajn A) */
defined('ABSPATH') || exit;

add_action('init', static function () {
	if (!function_exists('sk_design_active') || !sk_design_active()) return;
	remove_shortcode('kalendar');
	add_shortcode('kalendar', 'sk_kalendar_render');
}, 99);

function sk_kalendar_items(string $cat): array {
	// Rovnaké pravidlo ako úvodná stránka: schválené redakciou a s výskytom dnes (sk-kalendar-stav.php).
	// TOP navrch, položky bez meta top_kalendar sa nestratia.
	$posts = function_exists('sk_kal_visible_posts') ? sk_kal_visible_posts($cat, 'title') : [];
	$out = [];
	foreach ($posts as $p) {
		$f = static fn($k) => function_exists('get_field') ? get_field($k, $p->ID) : get_post_meta($p->ID, $k, true);
		$rel = $f('kalendar_kasino');
		$cid = (is_array($rel) && !empty($rel[0]->ID)) ? $rel[0]->ID : 0;
		$url = (string) $f('kalendar_url');
		if ($url === '' && $cid) $url = (string) get_post_meta($cid, 'casino_external_link', true);
		$tags = []; $subs = [];
		foreach ((array) get_the_terms($p->ID, 'casino_subcategory') as $t) if ($t instanceof WP_Term) { $tags[] = $t->name; $subs[$t->slug] = $t->name; }
		$casino = $cid ? trim(preg_replace('/\s+(casino\s+)?recenzia$/iu', '', html_entity_decode(get_the_title($cid), ENT_QUOTES, 'UTF-8'))) : '';
		$out[] = [
			'title' => html_entity_decode(get_the_title($p), ENT_QUOTES, 'UTF-8'),
			'excerpt' => get_the_excerpt($p),
			'info' => (string) $f('kalendar_info_popis'),
			'top' => (bool) $f('top_kalendar'),
			'url' => $url,
			'logo' => $cid ? get_the_post_thumbnail_url($cid, 'mercury-100-100') : '',
			'casino' => $casino,
			'tags' => $tags,
			'subs' => $subs,
			'cslug' => $cid ? (string) get_post_field('post_name', $cid) : '',
			'date' => (int) get_post_time('U', true, $p),
		];
	}
	return $out;
}

/**
 * Čas poslednej redakčnej úpravy dnes viditeľných položiek (0 = žiadne údaje). Zmeny stavu cronom sa nerátajú:
 * berie sa meta _sk_kal_redakcia (uloženie redaktorom), pri starších položkách dátum vytvorenia.
 */
function sk_kalendar_checked(): int {
	$t = 0;
	foreach (function_exists('sk_kal_visible_posts') ? sk_kal_visible_posts() : [] as $p) {
		$r = (int) get_post_meta($p->ID, '_sk_kal_redakcia', true);
		$t = max($t, $r ?: (int) get_post_time('U', true, $p));
	}
	return $t;
}

/** Čas redakčnej úpravy, iba ak bola dnes (inak 0 – nič netvrdíme). */
function sk_kalendar_checked_today(): int {
	$t = sk_kalendar_checked();
	return ($t && wp_date('Ymd', $t) === wp_date('Ymd')) ? $t : 0;
}

/** Grafika „list z kalendára“ vedľa perexu stránky kalendára. */
function sk_kalendar_card(): string {
	$n = function_exists('sk_kal_visible_posts') ? count(sk_kal_visible_posts()) : 0;
	$chk = sk_kalendar_checked_today();
	$word = $n === 1 ? 'ponuka' : ($n >= 2 && $n <= 4 ? 'ponuky' : 'ponúk');
	// Modrá karta s týždňom (Ales vybral 21. 12. 2026).
	$tz = wp_timezone();
	$today = new DateTimeImmutable('today', $tz);
	$mon = $today->modify('-' . ((int) $today->format('N') - 1) . ' days');
	$week = '';
	foreach (['Po', 'Ut', 'St', 'Št', 'Pi', 'So', 'Ne'] as $i => $dn) {
		$d = $mon->modify("+$i day");
		$on = $d->format('Ymd') === $today->format('Ymd');
		$week .= '<li' . ($on ? ' class="is-today"' : '') . '><small>' . $dn . '</small><b>' . $d->format('j') . '</b></li>';
	}
	return '<aside class="skk-cal skk-cal-b" aria-label="Dnes ' . esc_attr(wp_date('l j. F Y')) . '">'
		. '<p class="skk-cal-m">' . esc_html(wp_date('F Y')) . '</p>'
		. '<p class="skk-cal-d"><time datetime="' . esc_attr(wp_date('Y-m-d')) . '"><b>' . esc_html(wp_date('j')) . '</b><span>' . esc_html(wp_date('l')) . '</span></time></p>'
		. '<ol class="skk-cal-w" aria-hidden="true">' . $week . '</ol>'
		. '<p class="skk-cal-n"><b>' . $n . '</b> ' . $word . ' dnes' . ($chk ? ' · ' . esc_html(wp_date('G:i', $chk)) : '') . '</p></aside>';
}

// Stránka kalendára: nadpis a perex vedľa grafiky kalendára (iba pri novom vzhľade).
add_filter('the_content', static function ($html) {
	if (!function_exists('sk_design_active') || !sk_design_active() || !is_page('kalendar-free-spiny-dnes') || strpos($html, 'skk-cal') !== false) return $html;
	return preg_replace('~(<h1\b[^>]*>.*?</h1>)\s*(?:<p>(?:&nbsp;|\s)*</p>\s*)?(<p\b[^>]*>.*?</p>)~s',
		'<div class="skk-hero"><div class="skk-hero-txt">$1$2</div>' . str_replace('$', '\\$', sk_kalendar_card()) . '</div>', $html, 1) ?? $html;
}, 20);

function sk_kalendar_text(string $excerpt): string {
	$html = esc_html(trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($excerpt))));
	// Kód = písmená, číslice, „_“ a „-“; koncová interpunkcia („#ABC123,“) ostáva textom.
	return preg_replace_callback('/(?<![\p{L}\p{N}_\/.:&])#([\p{L}\p{N}](?:[\p{L}\p{N}_-]*[\p{L}\p{N}])?)/u', static function ($m) {
		$code = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
		return '<button type="button" class="skk-code" data-code="' . esc_attr($code) . '" aria-label="Kopírovať promo kód ' . esc_attr($code) . '">'
			. '<span>' . esc_html($code) . '</span><em>Kopírovať</em></button>';
	}, $html);
}

function sk_kalendar_render(): string {
	$sections = [
		'free-spiny' => ['Free spiny', 'Dnešné free spiny zo slovenských kasín'],
		'sutaze' => ['Súťaže', 'Turnaje a súťaže o ceny'],
		'bonus' => ['Bonusy', 'Bonusy na dnes'],
		'opakujuce-sa-bonusy' => ['Opakujúce sa bonusy', 'Pravidelné akcie, ktoré sa vracajú'],
	];
	$data = [];
	$total = 0;
	foreach ($sections as $slug => $s) {
		$data[$slug] = sk_kalendar_items($slug);
		$total += count($data[$slug]);
	}
	$date = wp_date('j. F Y');
	ob_start();
	echo '<div class="skk" id="skk">';
	echo '<div class="skk-live screen-reader-text" role="status" aria-live="polite"></div>';
	echo '<div class="skk-bar">';
	echo '<nav class="skk-tabs" aria-label="Kategórie kalendára"><button type="button" class="is-on" aria-pressed="true" data-skk="all">Všetko <i>' . (int) $total . '</i></button>';
	foreach ($sections as $slug => $s) {
		if (!$data[$slug]) continue;
		echo '<button type="button" aria-pressed="false" data-skk="' . esc_attr($slug) . '">' . esc_html($s[0]) . ' <i>' . count($data[$slug]) . '</i></button>';
	}
	echo '</nav></div>';
	$allsubs = []; $allcas = [];
	foreach ($data as $items) foreach ($items as $it) {
		foreach ($it['subs'] as $sl => $nm) $allsubs[$sl] = ($allsubs[$sl] ?? ['n' => $nm, 'c' => 0]) + [];
		foreach ($it['subs'] as $sl => $nm) $allsubs[$sl]['c'] = ($allsubs[$sl]['c'] ?? 0) + 1;
		if ($it['cslug'] !== '') $allcas[$it['cslug']] = $it['casino'];
	}
	asort($allcas, SORT_NATURAL | SORT_FLAG_CASE);
	if ($total > 1) {
		echo '<div class="skk-filters"><button type="button" class="skk-ftoggle" aria-expanded="false" aria-controls="skk-fpanel">Filter <i hidden></i></button>'
			. '<div class="skk-fgroup" id="skk-fpanel">';
		// Na mobile sú kategórie (inak lišta záložiek) v paneli Filter.
		echo '<span class="skk-flabel skk-mcat">Kategória</span><div class="skk-chips skk-mcat" role="group" aria-label="Kategória">'
			. '<button type="button" class="is-on" aria-pressed="true" data-skk="all">Všetko <i>' . (int) $total . '</i></button>';
		foreach ($sections as $slug => $sct) {
			if (!$data[$slug]) continue;
			echo '<button type="button" aria-pressed="false" data-skk="' . esc_attr($slug) . '">' . esc_html($sct[0]) . ' <i>' . count($data[$slug]) . '</i></button>';
		}
		echo '</div><span class="skk-flabel">Typ ponuky</span><div class="skk-chips" role="group" aria-label="Typ ponuky">';
		echo '<button type="button" class="is-on" aria-pressed="true" data-skk-sub="">Všetky</button>';
		$terms = get_terms(['taxonomy' => 'casino_subcategory', 'hide_empty' => false]);
		foreach (is_array($terms) ? $terms : [] as $t) if (!isset($allsubs[$t->slug])) $allsubs[$t->slug] = ['n' => $t->name, 'c' => 0];
		uasort($allsubs, static fn($a, $b) => ($b['c'] <=> $a['c']) ?: strcmp($a['n'], $b['n']));
		foreach ($allsubs as $sl => $x) echo '<button type="button" aria-pressed="false" data-skk-sub="' . esc_attr($sl) . '"' . ($x['c'] ? '' : ' disabled') . '>' . esc_html($x['n']) . ' <i>' . (int) $x['c'] . '</i></button>';
		echo '</div></div><div class="skk-selects">';
		echo '<label class="skk-select"><span>Kasíno</span><select data-skk-casino><option value="">Všetky kasína</option>';
		foreach ($allcas as $sl => $nm) echo '<option value="' . esc_attr($sl) . '">' . esc_html($nm) . '</option>';
		echo '</select></label>';
		echo '<label class="skk-select"><span>Zoradiť</span><select data-skk-sort><option value="top">Odporúčané</option><option value="new">Najnovšie</option><option value="casino">Kasíno A–Z</option><option value="az">Názov A–Z</option></select></label>';
		echo '</div></div>';
		echo '<div class="skk-none" hidden><p>Pre zvolený filter dnes nemáme žiadnu ponuku.</p><button type="button" data-skk-reset>Zrušiť filtre</button></div>';
	}
	$first = true;
	foreach ($sections as $slug => $s) {
		$items = $data[$slug];
		if (!$items) continue;
		echo '<section class="skk-sec skk-' . esc_attr($slug) . '" data-skk-sec="' . esc_attr($slug) . '">';
		$ico = [
			'free-spiny' => '<path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 4v5h-5"/><circle cx="12" cy="12" r="3"/>',
			'sutaze' => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4Z"/><path d="M17 6h3v1a4 4 0 0 1-3 3.87M7 6H4v1a4 4 0 0 0 3 3.87"/>',
			'bonus' => '<rect x="3" y="8" width="18" height="13" rx="2"/><path d="M12 8v13M3 12h18M12 8S10.5 3 7.5 4.5 9 8 12 8Zm0 0s1.5-5 4.5-3.5S15 8 12 8Z"/>',
			'opakujuce-sa-bonusy' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/><path d="M9.5 15.5a2.5 2.5 0 1 0 2.5-2.5h-1"/>',
		][$slug] ?? '<circle cx="12" cy="12" r="8"/>';
		$cnt = count($data[$slug]);
		echo '<header class="skk-head"><span class="skk-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $ico . '</svg></span>'
			. '<div class="skk-ht"><h2>' . esc_html($s[0]) . ' <span class="skk-cnt" aria-label="Počet ponúk">' . (int) $cnt . '</span></h2><p>' . esc_html($s[1]) . '</p></div></header><ol class="skk-list">';
		$i = 0;
		foreach ($items as $it) {
			$hidden = $i >= 6 ? ' skk-more' : '';
			echo '<li class="skk-item' . ($it['top'] ? ' is-top' : '') . $hidden . '" data-i="' . $i . '" data-top="' . ($it['top'] ? 1 : 0) . '" data-date="' . (int) $it['date'] . '" data-casino="' . esc_attr($it['cslug']) . '" data-cname="' . esc_attr(mb_strtolower($it['casino'])) . '" data-title="' . esc_attr(mb_strtolower($it['title'])) . '" data-subs="' . esc_attr(implode(' ', array_keys($it['subs']))) . '">';
			echo $it['logo'] ? '<img class="skk-logo" width="56" height="56" loading="lazy" alt="' . esc_attr($it['casino']) . '" src="' . esc_url($it['logo']) . '">' : '<span class="skk-logo" aria-hidden="true"></span>';
			echo '<div class="skk-body"><div class="skk-meta">';
			if ($it['top']) echo '<span class="skk-top"><i aria-hidden="true">★</i> TOP ponuka</span>';
			if ($it['casino']) echo '<span class="skk-casino">' . esc_html($it['casino']) . '</span>';
			foreach ($it['tags'] as $t) {
				$nodep = sanitize_title(remove_accents(wp_strip_all_tags($t))) === 'bez-vkladu';
				echo '<span class="skk-tag' . ($nodep ? ' is-nodep' : '') . '">' . ($nodep ? '<i aria-hidden="true">✓</i> ' : '') . esc_html($t) . '</span>';
			}
			echo '</div><h3>' . esc_html($it['title']) . '</h3>';
			if (trim($it['excerpt']) !== '') echo '<p>' . sk_kalendar_text($it['excerpt']) . '</p>';
			if (trim(wp_strip_all_tags($it['info'])) !== '') echo '<details class="skk-terms"><summary>Podmienky ponuky</summary><div>' . wp_kses_post($it['info']) . '</div></details>';
			echo '</div>';
			if ($it['url']) echo '<a class="skk-cta" href="' . esc_url($it['url']) . '" rel="sponsored nofollow" target="_blank">Získať bonus</a>';
			echo '</li>';
			$i++;
		}
		echo '</ol>';
		if (count($items) > 6) echo '<button type="button" class="skk-showmore" data-skk-more><span>Zobraziť ďalšie ponuky</span><b>+' . (count($items) - 6) . '</b></button>';
		echo '</section>';
		if ($first) {
			$first = false;
			$banner = do_shortcode('[kalendar_banner]');
			if (trim($banner) !== '') echo '<div class="skk-banner">' . $banner . '</div>';
		}
	}
	if (!$total) echo '<p class="skk-empty">Dnešné ponuky práve pripravujeme. Skúste to o chvíľu.</p>';
	echo '</div>';
	?>
<script>
(function(){var r=document.getElementById('skk');if(!r)return;
var st={tab:'all',sub:'',cas:'',sort:'top'};
var secs=[].slice.call(r.querySelectorAll('[data-skk-sec]')),bn=r.querySelector('.skk-banner'),none=r.querySelector('.skk-none');
function cmp(a,b){var d=a.dataset,e=b.dataset;
 if(st.sort==='new')return (+e.date)-(+d.date)||(+d.i)-(+e.i);
 if(st.sort==='casino')return d.cname.localeCompare(e.cname,'sk')||(+e.top)-(+d.top)||(+d.i)-(+e.i);
 if(st.sort==='az')return d.title.localeCompare(e.title,'sk');
 return (+d.i)-(+e.i);}
function apply(){var filt=!!(st.sub||st.cas),tot=0,cnt={};
 r.classList.toggle('is-filtering',filt||st.sort!=='top');
 secs.forEach(function(s){var k=s.getAttribute('data-skk-sec'),ol=s.querySelector('.skk-list'),its=[].slice.call(ol.children),n=0;
  its.sort(cmp).forEach(function(li){ol.appendChild(li);var ok=(!st.sub||(' '+li.dataset.subs+' ').indexOf(' '+st.sub+' ')>-1)&&(!st.cas||li.dataset.casino===st.cas);li.hidden=!ok;if(ok)n++;});
  cnt[k]=n;tot+=n;var sc=s.querySelector('.skk-cnt');if(sc)sc.textContent=n;s.hidden=!n||(st.tab!=='all'&&st.tab!==k);});
 r.querySelectorAll('[data-skk]').forEach(function(b){var k=b.getAttribute('data-skk'),i=b.querySelector('i');if(i)i.textContent=k==='all'?tot:(cnt[k]||0);b.classList.toggle('is-off',k!=='all'&&!cnt[k]);});
 if(bn)bn.hidden=filt||st.tab!=='all';
 var vis=st.tab==='all'?tot:(cnt[st.tab]||0);
 if(none)none.hidden=vis>0;
 say(vis?('Zobrazené ponuky: '+vis):'Pre zvolený filter dnes nemáme žiadnu ponuku.');}
var live=r.querySelector('.skk-live'),lt;function say(t){if(!live)return;clearTimeout(lt);lt=setTimeout(function(){live.textContent=t;},250);}
function press(sel,b){var a=sel.slice(1,-1),v=b.getAttribute(a);r.querySelectorAll(sel).forEach(function(x){var on=x.getAttribute(a)===v;x.classList.toggle('is-on',on);x.setAttribute('aria-pressed',on?'true':'false');});}
var ft=r.querySelector('.skk-ftoggle'),fl=r.querySelector('.skk-filters');
function fclose(){if(ft&&getComputedStyle(ft).display!=='none'){fl.classList.remove('is-open');ft.setAttribute('aria-expanded','false');}}
r.querySelectorAll('[data-skk]').forEach(function(b){b.addEventListener('click',function(){st.tab=b.getAttribute('data-skk');press('[data-skk]',b);apply();ftb();if(b.closest('.skk-fgroup'))fclose();});});
function ftb(){if(!ft)return;var i=ft.querySelector('i'),l=[];[['.skk-fgroup [data-skk].is-on',st.tab!=='all'],['[data-skk-sub].is-on',!!st.sub]].forEach(function(q){var e=q[1]&&r.querySelector(q[0]);if(e)l.push(e.firstChild.textContent.trim());});i.hidden=!l.length;i.textContent=l.length?l.length:'';ft.setAttribute('aria-label',l.length?'Filter: '+l.join(', '):'Filter');ft.classList.toggle('is-set',!!l.length);}
if(ft)ft.addEventListener('click',function(){var o=!fl.classList.contains('is-open');fl.classList.toggle('is-open',o);ft.setAttribute('aria-expanded',o?'true':'false');});
r.querySelectorAll('[data-skk-sub]').forEach(function(b){b.addEventListener('click',function(){st.sub=b.getAttribute('data-skk-sub');press('[data-skk-sub]',b);apply();ftb();fclose();});});
var cs=r.querySelector('[data-skk-casino]'),ss=r.querySelector('[data-skk-sort]');
if(cs)cs.addEventListener('change',function(){st.cas=cs.value;cs.closest('.skk-select').classList.toggle('is-set',!!cs.value);apply();});
if(ss)ss.addEventListener('change',function(){st.sort=ss.value;ss.closest('.skk-select').classList.toggle('is-set',ss.value!=='top');apply();});
var rs=r.querySelector('[data-skk-reset]');if(rs)rs.addEventListener('click',function(){st.sub='';st.cas='';if(cs){cs.value='';cs.closest('.skk-select').classList.remove('is-set');}press('[data-skk-sub]',r.querySelector('[data-skk-sub=""]'));if(ft&&getComputedStyle(ft).display!=='none'){st.tab='all';press('[data-skk]',r.querySelector('[data-skk="all"]'));}apply();ftb();});
var px=document.querySelector('.skk-hero-txt h1+p');if(px&&matchMedia('(max-width:767px)').matches&&px.scrollHeight>px.clientHeight+4){var pb=document.createElement('button');pb.type='button';pb.className='skk-pmore';pb.textContent='Zobraziť viac';pb.setAttribute('aria-expanded','false');px.after(pb);pb.addEventListener('click',function(){var o=px.classList.toggle('is-open');pb.textContent=o?'Zobraziť menej':'Zobraziť viac';pb.setAttribute('aria-expanded',o?'true':'false');});}
r.querySelectorAll('[data-skk-more]').forEach(function(b){b.addEventListener('click',function(){b.parentNode.querySelectorAll('.skk-more').forEach(function(i){i.classList.remove('skk-more')});b.remove();});});
r.querySelectorAll('.skk-code').forEach(function(b){b.addEventListener('click',function(){var c=b.getAttribute('data-code'),em=b.querySelector('em');
 (navigator.clipboard&&window.isSecureContext?navigator.clipboard.writeText(c):Promise.reject()).then(function(){b.classList.add('is-copied');em.textContent='Skopírované';say('Promo kód '+c+' je skopírovaný.');setTimeout(function(){b.classList.remove('is-copied');em.textContent='Kopírovať'},1800)})
 .catch(function(){var s=window.getSelection(),g=document.createRange();g.selectNodeContents(b.querySelector('span'));s.removeAllRanges();s.addRange(g);em.textContent='Označené – skopírujte Ctrl+C';say('Kopírovanie nie je povolené. Kód '+c+' je označený, skopírujte ho ručne.');});});});
})();
</script>
	<?php
	return ob_get_clean();
}
