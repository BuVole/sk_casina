<?php
/**
 * Plugin Name: SK Hľadanie – našepkávač
 * Description: Po 3 znakoch vo vyhľadávaní ukáže kasína, platné bonusy, hry, články a stránky. REST: /wp-json/sk/v1/hladaj?q=
 */
defined('ABSPATH') || exit;

const SK_HL_MIN = 3;

function sk_hl_search(string $q): array {
	$q = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($q)));
	if (mb_strlen($q) < SK_HL_MIN) return [];
	$q = mb_substr($q, 0, 60);
	$key = 'sk_hl2_' . md5(mb_strtolower($q) . '|' . wp_cache_get_last_changed('posts') . '|' . wp_date('Ymd'));
	$hit = get_transient($key);
	if (is_array($hit)) return $hit;

	$groups = ['casino' => ['Kasíno', 4], 'bonus' => ['Bonus', 4], 'game' => ['Hra', 3], 'post' => ['Článok', 3], 'page' => ['Stránka', 2]];
	$exclude = [];
	if (function_exists('sk_bonus_expired_ids')) $exclude = array_merge($exclude, (array) sk_bonus_expired_ids());
	if (function_exists('sk_demo_ids')) $exclude = array_merge($exclude, (array) sk_demo_ids());
	$exclude = array_values(array_unique(array_map('intval', $exclude)));

	$out = [];
	$needle = mb_strtolower(remove_accents($q));
	foreach ($groups as $type => [$label, $limit]) {
		if (!post_type_exists($type)) continue;
		$ids = get_posts([
			'post_type' => $type, 'post_status' => 'publish', 's' => $q, 'posts_per_page' => 20,
			'fields' => 'ids', 'no_found_rows' => true, 'post__not_in' => $exclude,
			'suppress_filters' => false, 'orderby' => 'relevance',
		]);
		if (!$ids) continue;
		// Zhoda v názve má prednosť pred zhodou v texte.
		usort($ids, static function ($a, $b) use ($needle) {
			$ta = mb_strtolower(remove_accents(get_the_title($a))); $tb = mb_strtolower(remove_accents(get_the_title($b)));
			$sa = (int) (mb_strpos($ta, $needle) === 0) * 2 + (int) (mb_strpos($ta, $needle) !== false);
			$sb = (int) (mb_strpos($tb, $needle) === 0) * 2 + (int) (mb_strpos($tb, $needle) !== false);
			return $sb <=> $sa;
		});
		if ($type === 'casino') { // kasína: ak niektoré sedí názvom, ostatné (len zhoda v texte) vynechať
			$t = array_values(array_filter($ids, static fn($i) => mb_strpos(mb_strtolower(remove_accents(get_the_title($i))), $needle) !== false));
			if ($t) $ids = $t;
		}
		foreach (array_slice($ids, 0, $limit) as $id) {
			$sub = '';
			if ($type === 'casino' && function_exists('sk_review_data')) {
				$d = sk_review_data($id);
				if (!empty($d['overall'])) $sub = '★ ' . str_replace('.', ',', number_format((float) $d['overall'], 1));
			} elseif ($type === 'bonus') {
				$c = array_filter(array_map('intval', (array) get_post_meta($id, 'bonus_parent_casino', true)));
				if ($c) $sub = trim(preg_replace('/\s+recenzia$/iu', '', html_entity_decode(get_the_title(reset($c)), ENT_QUOTES, 'UTF-8')));
			} elseif ($type === 'post') {
				$sub = wp_date('j. n. Y', get_post_timestamp($id));
			}
			$out[] = [
				'type'  => $type,
				'label' => $label,
				'title' => $type === 'casino' ? trim(preg_replace('/\s+recenzia$/iu', '', html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8'))) : html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8'),
				'url'   => get_permalink($id),
				'img'   => (string) (get_the_post_thumbnail_url($id, 'thumbnail') ?: ''),
				'sub'   => $sub,
			];
		}
	}
	set_transient($key, $out, 15 * MINUTE_IN_SECONDS);
	return $out;
}

add_action('rest_api_init', static function () {
	register_rest_route('sk/v1', '/hladaj', [
		'methods' => 'GET',
		'permission_callback' => '__return_true',
		'args' => ['q' => ['type' => 'string', 'required' => true]],
		'callback' => static function (WP_REST_Request $r) {
			$res = new WP_REST_Response(['q' => (string) $r['q'], 'items' => sk_hl_search((string) $r['q'])]);
			$res->header('Cache-Control', 'public, max-age=300');
			return $res;
		},
	]);
});

add_action('wp_footer', static function () {
	if (!function_exists('sk_design_active') || !sk_design_active()) return;
	$api = esc_url_raw(rest_url('sk/v1/hladaj'));
	?>
<script data-cfasync="false">(function(){
var API=<?php echo wp_json_encode($api); ?>,MIN=<?php echo (int) SK_HL_MIN; ?>;
document.querySelectorAll('.space-header-search-block form, form.space-default-search-form').forEach(function(f,fi){
 var inp=f.querySelector('input[name="s"]');if(!inp||inp.dataset.skhl)return;inp.dataset.skhl=1;
 var id='skhl-'+fi,box=document.createElement('div');box.className='skhl';box.id=id;box.setAttribute('role','listbox');box.hidden=true;f.appendChild(box);
 f.classList.add('skhl-form');inp.setAttribute('autocomplete','off');inp.setAttribute('role','combobox');inp.setAttribute('aria-autocomplete','list');inp.setAttribute('aria-controls',id);inp.setAttribute('aria-expanded','false');
 var t=0,ctl=null,act=-1,last='';
 function esc(s){return String(s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
 function norm(s){return s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();}
 function hl(s,q){var n=norm(s),i=n.indexOf(norm(q));return i<0?esc(s):esc(s.slice(0,i))+'<mark>'+esc(s.slice(i,i+q.length))+'</mark>'+esc(s.slice(i+q.length));}
 function open(o){box.hidden=!o;inp.setAttribute('aria-expanded',o?'true':'false');if(!o){act=-1;inp.removeAttribute('aria-activedescendant');}}
 function opts(){return box.querySelectorAll('[role="option"]');}
 function mark(i){var o=opts();if(!o.length)return;act=(i+o.length)%o.length;o.forEach(function(e,k){e.classList.toggle('is-act',k===act);e.setAttribute('aria-selected',k===act?'true':'false');});inp.setAttribute('aria-activedescendant',o[act].id);o[act].scrollIntoView({block:'nearest'});}
 function all(q){return '<a class="skhl-all" href="'+esc(f.getAttribute('action')||'/')+'?s='+encodeURIComponent(q)+'">Všetky výsledky pre „'+esc(q)+'“ →</a>';}
 function render(q,items){
  if(!items.length){box.innerHTML='<p class="skhl-empty">Pre „'+esc(q)+'“ sme nič nenašli.</p>'+all(q);open(true);return;}
  var h='',g='';items.forEach(function(it,k){if(it.type!==g){g=it.type;h+='<div class="skhl-g" role="presentation">'+esc(it.label==='Kasíno'?'Kasína':it.label==='Bonus'?'Bonusy':it.label==='Hra'?'Hry':it.label==='Článok'?'Články':'Stránky')+'</div>';}
   h+='<a role="option" aria-selected="false" id="'+id+'-'+k+'" class="skhl-i skhl-'+esc(it.type)+'" href="'+esc(it.url)+'">'+(it.img?'<img src="'+esc(it.img)+'" alt="" width="40" height="40" decoding="async">':'<span class="skhl-ph" aria-hidden="true">'+esc(it.label.charAt(0))+'</span>')+'<span class="skhl-t"><b>'+hl(it.title,q)+'</b>'+(it.sub?'<small>'+esc(it.sub)+'</small>':'')+'</span><em>'+esc(it.label)+'</em></a>';});
  box.innerHTML=h+all(q);open(true);act=-1;
 }
 function run(){var q=inp.value.trim();if(q.length<MIN){if(ctl)ctl.abort();box.innerHTML='';open(false);last='';return;}
  if(q===last)return;last=q;if(ctl)ctl.abort();ctl=new AbortController();box.classList.add('is-busy');
  if(box.hidden){box.innerHTML='<p class="skhl-empty">Hľadám…</p>';open(true);}
  fetch(API+(API.indexOf('?')<0?'?':'&')+'q='+encodeURIComponent(q),{signal:ctl.signal,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){box.classList.remove('is-busy');if(inp.value.trim()===q)render(q,d.items||[]);}).catch(function(e){if(e.name!=='AbortError'){box.classList.remove('is-busy');box.innerHTML=all(q);open(true);}});
 }
 inp.addEventListener('input',function(){clearTimeout(t);t=setTimeout(run,180);});
 inp.addEventListener('focus',function(){if(box.innerHTML&&inp.value.trim().length>=MIN)open(true);});
 inp.addEventListener('keydown',function(e){
  if(box.hidden&&e.key==='ArrowDown'){run();return;}
  if(e.key==='ArrowDown'){e.preventDefault();mark(act+1);}
  else if(e.key==='ArrowUp'){e.preventDefault();mark(act-1);}
  else if(e.key==='Enter'&&act>=0){e.preventDefault();opts()[act].click();}
  else if(e.key==='Escape'&&!box.hidden){e.stopPropagation();open(false);}
 });
 document.addEventListener('click',function(e){if(!f.contains(e.target))open(false);});
});
})();</script>
	<?php
}, 99);
