<?php
/**
 * Plugin Name: SK Casina staging safeguards
 */
if (wp_get_environment_type() !== 'staging') {
    return;
}
add_filter('pre_wp_mail', '__return_false', PHP_INT_MAX);
add_filter('pre_http_request', function () {
    return new WP_Error('sk_staging_http_disabled', 'Outbound requests are disabled on staging.');
}, PHP_INT_MAX);
add_filter('wp_robots', function ($robots) {
    $robots['noindex'] = true;
    $robots['nofollow'] = true;
    return $robots;
}, PHP_INT_MAX);
