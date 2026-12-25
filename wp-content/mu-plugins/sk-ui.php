<?php
/**
 * Plugin Name: SK UI – drobnosti rozhrania (nový vzhľad)
 * Description: Zbalený formulár komentárov, kratšie bočné zoznamy na mobile. Len s novým vzhľadom (sk_design_active).
 */
defined('ABSPATH') || exit;

/* Články: vlastný obsah (rovnaký ako na recenzii) namiesto pluginu Fixed TOC – ten pri posúvaní presúva obsah do plávajúcej
   ikony a v texte nechá prázdne miesto; na mobile ho skrýva úplne. */
function sk_ui_post_toc_on(): bool {
	return function_exists('sk_design_active') && sk_design_active() && is_singular('post');
}
add_action('wp_enqueue_scripts', static function () {
	if (!sk_ui_post_toc_on()) return;
	global $wp_filter;
	if (empty($wp_filter['wp_enqueue_scripts'])) return;
	foreach ($wp_filter['wp_enqueue_scripts']->callbacks as $prio => $cbs) {
		foreach ($cbs as $cb) {
			$f = $cb['function'];
			if (is_array($f) && is_object($f[0]) && stripos(get_class($f[0]), 'fixedtoc') !== false) remove_action('wp_enqueue_scripts', $f, $prio);
		}
	}
}, 1);
add_filter('the_content', static function ($html) {
	if (!sk_ui_post_toc_on() || !in_the_loop() || !is_main_query() || strpos($html, '<!--sk-toc-->') !== false) return $html;
	if (preg_match_all('~<h2[\s>]~i', $html) < 2) return $html;
	return preg_replace('~<h2[\s>]~i', '<!--sk-toc-->$0', $html, 1);
}, 11);

add_action('wp_footer', static function () {
	if (!function_exists('sk_design_active') || !sk_design_active()) return;
	?>
<script data-cfasync="false">(function(){
/* Komentáre: formulár až po kliknutí (ak ešte nie sú komentáre a nejde o odpoveď/odkaz #respond). */
var r=document.getElementById('respond'),box=r&&r.closest('.space-comments');
if(r&&box&&!box.querySelector('.comment-list,.commentlist,.comment')&&!/#(respond|comment)/.test(location.hash)&&!document.querySelector('.comment-form .error, #comment:focus')){
 var b=document.createElement('button');b.type='button';b.className='sk-cm-open';b.setAttribute('aria-expanded','false');b.setAttribute('aria-controls','respond');
 b.innerHTML='<span>Máte skúsenosť alebo otázku?</span><b>Napísať komentár</b>';
 r.hidden=true;r.parentNode.insertBefore(b,r);box.classList.add('sk-cm-closed');
 b.addEventListener('click',function(){r.hidden=false;b.remove();box.classList.remove('sk-cm-closed');var t=document.getElementById('comment');if(t)t.focus();});
}
/* Mobil: dlhé zoznamy v bočnom paneli a pätičke skrátiť na 4 položky + odkaz. */
if(matchMedia('(max-width:767px)').matches){
 document.querySelectorAll('.space-sidebar-section .space-news-1-items,.space-footer .space-news-1-items,.space-footer .space-organizations-4-archive-items,.space-sidebar-section .space-companies-2-archive-items').forEach(function(l){
  var it=[].filter.call(l.children,function(e){return e.nodeType===1;});if(it.length<=4)return;
  it.slice(4).forEach(function(e){e.classList.add('sk-more-hidden');});
  var isCas=/organizations|companies/.test(l.className),a=document.createElement(isCas?'a':'button');
  a.className='sk-list-more';
  if(isCas){a.href='/online-kasina/';a.textContent='Všetky kasína →';}else{a.type='button';a.textContent='Zobraziť ďalšie ('+(it.length-4)+')';a.addEventListener('click',function(){it.forEach(function(e){e.classList.remove('sk-more-hidden');});a.remove();});}
  l.after(a);
 });
}
})();</script>
	<?php
}, 99);
