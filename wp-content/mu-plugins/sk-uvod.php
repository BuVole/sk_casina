<?php
/** Plugin Name: SK úvod – pracovná verzia */
defined('ABSPATH') || exit;
add_action('wp', static function(){
 if (is_admin() || !is_front_page() || get_queried_object_id() !== 645 || is_feed() || is_preview()
 || ($_SERVER['HTTP_HOST'] ?? '') !== 'dev.sk-casina.sk' || home_url('/') !== 'https://dev.sk-casina.sk/'
 || isset($_GET['sk_original']) || isset($_GET['elementor-preview']) || !class_exists('DOMDocument')) return;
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
  wp_enqueue_style('sk-uvod',$base.'uvod.css',[],filemtime(__DIR__.'/sk-uvod/uvod.css'));
  wp_enqueue_script('sk-uvod',$base.'uvod.js',[],filemtime(__DIR__.'/sk-uvod/uvod.js'),true);
 },99);
 add_filter('the_content',static function($html){
  if (get_the_ID()!=645 || strpos($html,'id="skx"')!==false) return $html;
  try {
   $offsets=[];
   foreach (['ac97f82','4e9492b3','82325e6','676d595'] as $id) {
    if (!preg_match('~<div\b[^>]*\bdata-id="'.$id.'"[^>]*>~',$html,$matches,PREG_OFFSET_CAPTURE)) return $html;
    $offsets[]=$matches[0][1];
   }
   [$first,$title,$calendar,$end]=$offsets;
   if (!($first<$title && $title<$calendar && $calendar<$end)) return $html;
   $part=substr($html,$calendar,$end-$calendar);
   $doc=new DOMDocument();
   if (!@$doc->loadHTML('<html><head><meta charset="utf-8"></head><body>'.$part.'</body></html>',LIBXML_NONET))return $html;
   $xp=new DOMXPath($doc);
   $cards=$xp->query('//div[contains(concat(" ",@class," ")," kalendar-nabidka ")]');
   $out='';
   foreach($cards as $card){
    $get=static function($path)use($xp,$card){return $xp->query($path,$card)->item(0);};
    $name=$get('.//p[contains(@class,"hlavni-nabidka") and not(contains(@class,"popis"))]');
    $desc=$get('.//p[contains(@class,"hlavni-nabidka-popis")]');
    $cta=$get('.//div[contains(@class,"nabidka-cta")]//a');
    $info=$get('.//div[contains(@class,"nabidka-tooltip-box")]//span[contains(@class,"tooltip-text")]');
    $img=$get('.//div[contains(@class,"nabidka-logo")]//img');
    $date=$get('.//div[contains(@class,"nabidka-date-shortcode")]');
    if(!$name||!$desc||!$cta||$get('.//*[contains(@class,"promocode")]'))return $html;
    $out.='<article><div class="skx-head">';
    if($img)$out.='<img width="58" height="58" alt="" src="'.esc_url($img->getAttribute('src')).'">';
    $out.='<div><div class="meta">'.esc_html(trim(preg_replace('/\s+/u',' ',$date?$date->textContent:''))).'</div><h3>'.esc_html(trim($name->textContent)).'</h3></div></div>';
    $out.='<div class="skx-desc">'.wp_kses_post($doc->saveHTML($desc)).'</div><div class="skx-tags">';
    $tags=[]; foreach($xp->query('.//ul[contains(@class,"nabidka-tagy")]//li',$card) as $li)$tags[]=trim($li->textContent);
    if($get('.//*[contains(@class,"top-nabidka")]'))array_unshift($tags,'TOP');
    foreach(array_unique($tags) as $tag)$out.='<span class="chip">'.esc_html($tag).'</span>';
    $out.='</div><div class="skx-end">';
    if($info && trim($info->textContent)!=='')$out.='<details><summary>Podmienky</summary>'.str_replace('tooltip-text','skx-info',wp_kses_post($doc->saveHTML($info))).'</details>';
    $out.='<a class="cta" rel="sponsored nofollow" href="'.esc_url($cta->getAttribute('href')).'">'.esc_html(trim($cta->textContent)).' →</a></div></article>';
   }
   $out=$out?:'<p>Výber ponúk sa pripravuje. Pozri si celý kalendár.</p>';
   $intro='<section id="skx" lang="sk"><div class="skx-wrap"><div class="skx-flex"><h1>Slovenské online kasína</h1><span class="age">18+</span></div><p class="skx-sub">Recenzie a dnešné ponuky</p><div class="shortcuts"><a href="/kalendar-free-spiny-dnes/"><span data-caption="Free spiny, súťaže a bonusy na jednom mieste.">Kalendár</span><i aria-hidden="true" class="art" style="--pos:0% 0%"></i></a><a href="/online-kasina/"><span data-caption="Prehľad online kasín a ich recenzií.">Porovnať</span><i aria-hidden="true" class="art" style="--pos:50% 0%"></i></a><a href="/wagering-pretocenie-bonusu/"><span data-caption="Ako čítať pravidlá bonusov a výberov.">Príručky</span><i aria-hidden="true" class="art" style="--pos:100% 0%"></i></a></div><div class="controls" hidden><button type="button" aria-label="Predchádzajúci snímok">←</button><output aria-live="polite"></output><button type="button" aria-label="Ďalší snímok">→</button></div><div class="skx-flex"><h2>Dnešné ponuky</h2><a href="/kalendar-free-spiny-dnes/">Celý kalendár →</a></div><div class="skx-grid">'.$out.'</div></div></section>';
   return substr($html,0,$first).$intro.substr($html,$end);
  }catch(Throwable $e){return $html;}
 },999);
});

