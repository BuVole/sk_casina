<?php
/** Plugin Name: SK úvod – pracovná verzia (dizajn A „Nočná modrá“) */
defined('ABSPATH') || exit;
// Úvod bez Elementoru: obsah je hotové HTML, bez automatických odsekov (aj bez nového vzhľadu).
add_action('wp', static function(){
 if (!is_admin() && is_front_page() && get_queried_object_id() === 645
     && strpos((string) get_post_field('post_content', 645), '<!--skh-intro-->') !== false) remove_filter('the_content', 'wpautop');
});
add_action('wp', static function(){
 if (is_admin() || !is_front_page() || get_queried_object_id() !== 645 || is_feed() || is_preview()
 || !function_exists('sk_design_active') || !sk_design_active() || !class_exists('DOMDocument')) return;
 // Odlož pôvodný slider, kým vieme, či sa podarila výmena úvodu.
 $legacy = null;
 add_filter('pre_do_shortcode_tag',static function($result,$tag,$attr,$match)use(&$legacy){
  if ($result !== false || $tag !== 'smartslider3' || (string)($attr['slider']??'') !== '2'
      || get_the_ID()!=645 || $legacy !== null || !doing_filter('the_content')) return $result;
  $legacy=$match[0];
  return '<!--skx-placeholder-->';
 },10,4);
 add_filter('the_content',static function($html)use(&$legacy){
  if ($legacy !== null && strpos($html,'<!--skx-placeholder-->')!==false) {
   return str_replace('<!--skx-placeholder-->',do_shortcode($legacy),$html);
  }
  return $html;
 },1000);
 add_action('wp_enqueue_scripts',static function(){
  $base=plugin_dir_url(__FILE__).'sk-uvod/';
  wp_enqueue_style('sk-uvod',$base.'uvod.css',['sk-design'],filemtime(__DIR__.'/sk-uvod/uvod.css'));
 },1000);
 add_filter('the_content',static function($html){
  if (get_the_ID()!=645 || strpos($html,'id="skx"')!==false) return $html;
  try {
   // Obsah bez Elementoru (scripts/uvod-bez-elementoru.php): úvodný blok medzi značkami.
   $ma=strpos($html,'<!--skh-intro-->'); $mb=strpos($html,'<!--/skh-intro-->');
   if ($ma!==false && $mb>$ma) {
    $first=$ma; $end=$mb+strlen('<!--/skh-intro-->');
   } else {
    $offsets=[];
    foreach (['ac97f82','4e9492b3','82325e6','676d595'] as $id) {
     if (!preg_match('~<div\b[^>]*\bdata-id="'.$id.'"[^>]*>~',$html,$matches,PREG_OFFSET_CAPTURE)) return $html;
     $offsets[]=$matches[0][1];
    }
    [$first,$title,$calendar,$end]=$offsets;
    if (!($first<$title && $title<$calendar && $calendar<$end)) return $html;
   }
   $rows=''; $n=0;
   $posts=function_exists('sk_kal_visible_posts')?sk_kal_visible_posts('','date'):[];
   foreach($posts as $p){
    $rel=function_exists('get_field')?get_field('kalendar_kasino',$p->ID):null;
    $cid=(is_array($rel)&&!empty($rel[0]->ID))?$rel[0]->ID:0;
    $url=function_exists('get_field')?(string)get_field('kalendar_url',$p->ID):'';
    if($url===''&&$cid)$url=(string)get_post_meta($cid,'casino_external_link',true);
    if($url==='')continue;
    $logo=$cid?get_the_post_thumbnail_url($cid,'mercury-100-100'):'';
    $top=function_exists('get_field')&&get_field('top_kalendar',$p->ID);
    $text=trim(preg_replace('/\s+/u',' ',wp_strip_all_tags(get_the_excerpt($p))));
    $text=preg_replace('/(?<![\p{L}\p{N}_\/.:&])#([\p{L}\p{N}](?:[\p{L}\p{N}_-]*[\p{L}\p{N}])?)/u','promo kód $1',$text);
    if(mb_strlen($text)>90)$text=rtrim(mb_substr($text,0,88)).'…';
    $rows.='<li class="skx-row">';
    $rows.=$logo?'<img width="48" height="48" loading="lazy" alt="" src="'.esc_url($logo).'">':'<span class="skx-logo" aria-hidden="true"></span>';
    $rows.='<div class="skx-row-txt"><h3>'.esc_html(html_entity_decode(get_the_title($p),ENT_QUOTES,'UTF-8')).($top?' <span class="skx-top">TOP</span>':'').'</h3>';
    $rows.='<p>'.esc_html($text).'</p></div>';
    $rows.='<a class="skx-get" rel="sponsored nofollow" href="'.esc_url($url).'">Získať</a></li>';
    if(++$n>=4)break;
   }
   $rows=$rows?:'<li class="skx-empty">Ponuky na dnes pripravujeme. Pozri celý kalendár.</li>';
   $date=wp_date('j. F');
   $intro='<section id="skx" lang="sk"><div class="skx-in">'
    .'<div class="skx-copy">'
    .'<p class="skx-badge">'.(($chk=function_exists('sk_kalendar_checked_today')?sk_kalendar_checked_today():0)?'Aktualizované dnes o '.esc_html(wp_date('G:i',$chk)):'Denné ponuky slovenských kasín').' · 18+</p>'
    .'<h1>Slovenské online kasína <span>a dnešné free spiny</span></h1>'
    .'<p class="skx-lead">Každý deň prechádzame licencované slovenské kasína a vyberáme free spiny, bonusy a súťaže na jednom mieste.</p>'
    .'<div class="skx-cta"><a class="skx-btn" href="/kalendar-free-spiny-dnes/">Pozrieť kalendár ponúk</a><a class="skx-btn skx-ghost" href="/online-kasina/">Porovnať kasína</a></div>'
    .'</div>'
    .'<div class="skx-card"><div class="skx-card-h"><h2>Kalendár · '.esc_html($date).'</h2><a href="/kalendar-free-spiny-dnes/">Celý kalendár →</a></div>'
    .'<ul class="skx-list">'.$rows.'</ul></div>'
    .'</div></section>';
   return substr($html,0,$first).$intro.substr($html,$end);
  }catch(Throwable $e){return $html;}
 },999);
 // Rozcestník pred pätičkou
 add_filter('the_content',static function($html){
  if (get_the_ID()!=645 || strpos($html,'id="skx"')===false || strpos($html,'id="skx-more"')!==false) return $html;
  return $html.'<section id="skx-more" lang="sk"><div class="skx-tiles">'
   .'<a class="skx-tile skx-t1" href="/automaty-zadarmo/"><span>Hry zadarmo</span><strong>Automaty bez registrácie</strong><em>Frutiki Tribe, Joker 27 Plus, Happy Nuts a ďalšie.</em></a>'
   .'<a class="skx-tile skx-t2" href="/wagering-pretocenie-bonusu/"><span>Príručka</span><strong>Ako funguje pretočenie bonusu</strong><em>Wagering vysvetlený za 5 minút.</em></a>'
   .'<a class="skx-tile skx-t3" href="/novinky/"><span>Novinky</span><strong>Čo je nové na slovenskom trhu</strong><em>Zákony, výbery, dane a nové kasína.</em></a>'
   .'</div></section>';
 },1001);
});
