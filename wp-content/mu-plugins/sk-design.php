<?php
/** Plugin Name: SK – spoločný dizajn */
defined('ABSPATH') || exit;
add_action('wp', static function(){
 if (is_admin() || is_feed() || is_preview() || is_embed()
  || ($_SERVER['HTTP_HOST'] ?? '') !== 'dev.sk-casina.sk'
  || home_url('/') !== 'https://dev.sk-casina.sk/'
  || isset($_GET['sk_original']) || isset($_GET['elementor-preview'])) return;
 add_filter('body_class',static function($classes){ $classes[]='sk-design'; return $classes; });
 add_action('wp_enqueue_scripts',static function(){
  wp_enqueue_style('sk-design',plugin_dir_url(__FILE__).'sk-uvod/site.css',[],filemtime(__DIR__.'/sk-uvod/site.css'));
 },999);
});
