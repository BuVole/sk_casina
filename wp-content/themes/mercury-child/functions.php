<?php
require_once get_theme_file_path('inc/acf-rest.php');


function casino_hra_datum($atts, $content = null)
{
    $atts = shortcode_atts(array(
        'format' => '',
    ), $atts);

    $localeSet = setlocale(LC_TIME, 'sk_SK.UTF-8', 'sk_SK', 'slovak');

    $date_time = '';

    if ($atts['format'] == '') {
        $date_time .= $localeSet ? strftime('%e. %B %Y') : date('j. F Y');
    } else {
        $date_time .= $localeSet ? strftime($atts['format']) : date($atts['format']);
    }

    return $date_time;
}

add_shortcode('date-today', 'casino_hra_datum');

/**
 * Game shortcode
 * @param array $atts shortcode attributes
 * @return string
 */
function mch_game($atts)
{
    $atts = shortcode_atts([
        'iframe'        => '',
        'iframe_height' => '600', // default height
    ], $atts, 'mch_game');

    ob_start();

    if ($atts['iframe']) : ?>
        <div class="game-iframe-wrapper">
            <iframe src="<?= esc_url($atts['iframe']) ?>" width="100%" height="<?= intval($atts['iframe_height']) ?>"
                frameborder="0" allowfullscreen>
            </iframe>
        </div>
    <?php endif;

    return ob_get_clean();
}

add_shortcode('mch_game', 'mch_game');




add_action('admin_head-nav-menus.php', function () {

    foreach (['casino', 'game', 'bonus'] as $pt) {
        $pt_obj = get_post_type_object($pt);
        if ($pt_obj && !empty($pt_obj->show_ui)) {
            add_meta_box(
                "add-{$pt}",
                $pt_obj->labels->name,
                'wp_nav_menu_item_post_type_meta_box',
                'nav-menus',
                'side',
                'default',
                $pt_obj
            );
        }
    }

    foreach (['vyuziti', 'bonus-category'] as $tx) {
        $tx_obj = get_taxonomy($tx);
        if ($tx_obj && !empty($tx_obj->show_ui) && !empty($tx_obj->show_in_nav_menus)) {
            add_meta_box(
                "add-{$tx}",
                $tx_obj->labels->name,
                'wp_nav_menu_item_taxonomy_meta_box',
                'nav-menus',
                'side',
                'default',
                $tx_obj
            );
        }
    }
}, 99);

add_action('load-nav-menus.php', function () {
    if (!is_user_logged_in()) {
        return;
    }
    $user_id = get_current_user_id();
    $key     = 'metaboxhidden_nav-menus';
    $hidden  = (array) get_user_option($key, $user_id);

    $want_visible = ['add-vyuziti', 'add-bonus-category', 'add-casino', 'add-game', 'add-bonus'];

    $new_hidden = array_diff($hidden, $want_visible);

    if ($new_hidden !== $hidden) {
        update_user_option($user_id, $key, array_values($new_hidden), true);
    }
});

add_action('admin_notices', function () {
    global $pagenow;
    if ($pagenow !== 'nav-menus.php') {
        return;
    }

    $missing = [];
    foreach (['vyuziti', 'bonus-category'] as $tx) {
        $tx_obj = get_taxonomy($tx);
        if (!$tx_obj) {
            $missing[] = $tx;
        }
    }

    if (!empty($missing)) {
        echo '<div class="notice notice-error"><p><strong>Menu Taxonomies Missing:</strong> '
            . esc_html(implode(', ', $missing))
            . ' were not registered when the Menus screen loaded. Ensure register_taxonomy() runs on init (or earlier) on all admin requests.</p></div>';
    }
});





add_action('acf/save_post', 'aces_sync_casino_bonus_taxonomy', 20);

function aces_sync_casino_bonus_taxonomy($post_id)
{
    if (get_post_type($post_id) !== 'bonus') return;

    $casino_ids = get_post_meta($post_id, 'bonus_parent_casino', true);

    if (empty($casino_ids)) {
        $casino_ids = array();
    } elseif (!is_array($casino_ids)) {
        $casino_ids = array($casino_ids);
    }

    if (empty($casino_ids)) {
        wp_set_object_terms($post_id, array(), 'casino-bonus', false);
        return;
    }

    $term_ids = array();

    foreach ($casino_ids as $casino_id) {
        $casino = get_post((int) $casino_id);
        if (!$casino) continue;

        if ($casino->post_type !== 'casino') continue;

        $slug = $casino->post_name;
        $name = $casino->post_title;

        $exists = term_exists($slug, 'casino-bonus');
        if (!$exists) {
            $created = wp_insert_term($name, 'casino-bonus', array('slug' => $slug));
            if (!is_wp_error($created)) {
                $term_ids[] = (int) $created['term_id'];
            }
        } else {
            $term_ids[] = is_array($exists) ? (int) $exists['term_id'] : (int) $exists;
        }
    }

    wp_set_object_terms($post_id, $term_ids, 'casino-bonus', false);
}

function ds_add_cron_interval($schedules)
{
    $schedules['one_day3'] = array(
        'interval' => 3600,
        'display' => esc_html__('Every Days'),
    );
    return $schedules;
}
add_filter('cron_schedules', 'ds_add_cron_interval');


add_action('ds_cron_hook3', 'ds_cron_bonuses');
function ds_cron_bonuses()
{
    $ds_args = array(
        'post_type' => 'bonus',
        'post_status' => array('publish'),
        'numberposts' => -1,
        'meta_query' => array(
            'relation' => 'AND',
            array(
                'key'     => 'bonus_valid_date',
                'value'   => date("Y-m-d"),
                'type'    => 'date',
                'compare' => '<',
            ),
            array(
                'key'     => 'bonus_valid_date',
                'value'   => 0,
                'type'    => 'numeric',
                'compare' => '!=',
            ),
        ),
    );
    $bonuses = get_posts($ds_args);
    foreach ($bonuses as $item) {
        update_post_meta($item->ID, 'ds_expired', 'yes');
        /*$post_id = wp_update_post([
            'ID' => $item->ID,
            'post_status' => 'draft',
          ], true);*/
        wp_set_post_terms($item->ID, array(266), 'bonus-category');
        delete_post_meta($item->ID, 'bonus_parent_casino');
        wp_set_post_terms($item->ID, array(), 'vyuziti');
    }
}
if (!wp_next_scheduled('ds_cron_hook3')) {
    wp_schedule_event(time(), 'one_day3', 'ds_cron_hook3');
}

function ds_add_bonus_valid_date_column($columns)
{
    $columns['bonus_valid_date'] = __('Platí do', 'textdomain');
    return $columns;
}
add_filter('manage_bonus_posts_columns', 'ds_add_bonus_valid_date_column');

function ds_show_bonus_valid_date_column($column, $post_id)
{
    if ($column === 'bonus_valid_date') {
        $date = get_post_meta($post_id, 'bonus_valid_date', true);
        echo $date ? esc_html($date) : '—';
    }
}
add_action('manage_bonus_posts_custom_column', 'ds_show_bonus_valid_date_column', 10, 2);


/* IRP */
function inline_related_posts_shortcode($atts)
{
    $atts = shortcode_atts(
        array(
            'posts' => '',
        ),
        $atts,
        'irp'
    );

    if (empty($atts['posts'])) {
        $current_year = date('Y');
        $random_post = get_posts(array(
            'post_type' => 'post',
            'posts_per_page' => 1,
            'orderby' => 'rand',
            'date_query' => array(
                array(
                    'year' => $current_year,
                ),
            ),
        ));

        if (!empty($random_post)) {
            $post = $random_post[0];
            $atts['posts'] = $post->ID;
        } else {
            return '<p>Žádné příspěvky pro tento rok nebyly nalezeny.</p>';
        }
    }

    $post_ids = explode(',', $atts['posts']);
    $output = '';

    foreach ($post_ids as $post_id) {
        $post = get_post(intval($post_id));

        if ($post) {
            $output .= '<div
        class="row align-items-center justify-content-end bg-2 rounded me-0 ms-0 mb-5 mt-5 py-3 px-3 shortcode-news">';
            $output .= '<div class="col-12 col-lg-8 text-center text-lg-end shortcode-text">';
            $output .= '<span class="fw-bold text-white font-size-2">' . esc_html(get_the_title($post)) . '</span>';
            $output .= '</div>';
            $output .= '<div class="col-12 col-lg-2 text-center text-lg-end shortcode-text">';
            $output .= '<a href="' . esc_url(get_permalink($post)) . '" class="btn btn-irp">Čtěte</a>';
            $output .= '</div>';
            $output .= '<div class="bg-featured">';
            $output .= '<img src="' . esc_url(get_the_post_thumbnail_url($post, 'medium')) . '" alt="">';
            $output .= '</div>';
            $output .= '</div>';
        } else {
            $output .= '<p>Článek ID: ' . intval($post_id) . ' nebyl nalezen.</p>';
        }
    }

    return $output;
}

add_shortcode('irp', 'inline_related_posts_shortcode');

function irp_register_tinymce_plugin($buttons)
{
    array_push($buttons, 'irp_button');
    return $buttons;
}

function irp_add_tinymce_plugin($plugin_array)
{
    $plugin_array['irp'] = get_stylesheet_directory_uri() . '/js/irp-tinymce.js';
    return $plugin_array;
}
function irp_enqueue_scripts($hook)
{
    if ($hook !== 'post.php' && $hook !== 'post-new.php') {
        return;
    }

    wp_enqueue_script('irp-tinymce', get_stylesheet_directory_uri() . '/js/irp-tinymce.js', array('jquery', 'editor', 'wp-tinymce'), null, true);
}


function irp_custom_tinymce_button()
{
    if (!current_user_can('edit_posts') && !current_user_can('edit_pages')) {
        return;
    }
    if (get_user_option('rich_editing') === 'true') {
        add_filter('mce_external_plugins', 'irp_add_tinymce_plugin');
        add_filter('mce_buttons', 'irp_register_tinymce_plugin');
    }
}
add_action('admin_head', 'irp_custom_tinymce_button');

/* End IRP */

// For custom functions and hooks...


function mercury_dequeue_scripts()
{
    wp_dequeue_script('fontawesome');
    wp_enqueue_style('fontawesome', get_theme_file_uri('/fontawesome/css/all.css'), array(), '5.15.4');
}

add_action('wp_enqueue_scripts', 'mercury_dequeue_scripts', 11);



/* zacatek kalendare */

function check_and_trash_expired_post($post_id)
{
    $current_date = new DateTime(current_time('Y-m-d'));
    $current_date_str = $current_date->format('Y-m-d');

    $future_dates = get_field('dalsi_zobrazeni', $post_id);
    $todays_date_found = false;
    $future_date_found = false;
    $all_dates_past = true;

    if ($future_dates) {
        foreach ($future_dates as $date) {
            $repeat_date = DateTime::createFromFormat('j.n.Y', $date['dalsi_den']);
            if ($repeat_date) {
                $repeat_date_str = $repeat_date->format('Y-m-d');

                if ($repeat_date_str === $current_date_str) {
                    $todays_date_found = true;
                    $all_dates_past = false;
                    break;
                }

                if ($repeat_date_str > $current_date_str) {
                    $future_date_found = true;
                    $all_dates_past = false;
                }
            }
        }
    }

    if ($todays_date_found) {
        wp_update_post(array(
            'ID' => $post_id,
            'post_status' => 'publish'
        ));
    } elseif ($future_date_found) {
        wp_update_post(array(
            'ID' => $post_id,
            'post_status' => 'draft'
        ));
    } elseif ($all_dates_past) {
        wp_trash_post($post_id);
    }
}



add_action('acf/save_post', 'update_kalendar_fields', 20);

function update_kalendar_fields($post_id)
{
    $post_type = get_post_type($post_id);

    if ($post_type != 'casino-kalendar') {
        return;
    }

    $publish_date = get_post_field('post_date', $post_id);
    $publish_date_formatted = date('j.n.Y', strtotime($publish_date));
    $today_date_formatted = date('j.n.Y');

    $kalendar_datum = get_field('kalendar_datum', $post_id);
    $kalendar_konec = get_field('kalendar_konec', $post_id);
    $opakovani = get_field('opakovani', $post_id);

    if (empty($kalendar_datum)) {
        $kalendar_datum = $publish_date_formatted;
        update_field('kalendar_datum', $kalendar_datum, $post_id);
    }

    if (empty($kalendar_konec)) {
        $kalendar_konec = $today_date_formatted;
        update_field('kalendar_konec', $kalendar_konec, $post_id);
    }

    $start_date = strtotime($kalendar_datum);
    $end_date = strtotime($kalendar_konec);

    delete_field('dalsi_zobrazeni', $post_id);
    $initial_dates = [];
    $status = 'draft';

    for ($date = $start_date; $date <= $end_date; $date = strtotime('+1 day', $date)) {
        $date_formatted = date(
            'j.n.Y',
            $date
        );
        $initial_dates[] = $date;
        add_row('dalsi_zobrazeni', ['dalsi_den' => $date_formatted], $post_id);

        if ($date_formatted == $today_date_formatted) {
            $status = 'publish';
        }
    }

    if ($opakovani) {
        $opakovani_frekvence = get_field('opakovani_frekvence', $post_id);
        $opakovani_pocet = get_field('opakovani_pocet', $post_id);

        if (!$opakovani_pocet) {
            $opakovani_pocet = 1;
        }

        for ($i = 1; $i <= $opakovani_pocet; $i++) {
            foreach ($initial_dates as $date) {
                switch ($opakovani_frekvence) {
                    case 'tydne':
                        $repeat_date = strtotime("+$i week", $date);
                        break;
                    case 'mesicne':
                        $repeat_date = strtotime("+$i month", $date);
                        break;
                    default:
                        $repeat_date = strtotime("+$i day", $date);
                        break;
                }
                $date_formatted = date('j.n.Y', $repeat_date);
                add_row(
                    'dalsi_zobrazeni',
                    ['dalsi_den' => $date_formatted],
                    $post_id
                );

                if ($date_formatted == $today_date_formatted) {
                    $status = 'publish';
                }
            }
        }
    }

    wp_update_post([
        'ID' => $post_id,
        'post_status' => $status
    ]);
}

if (!wp_next_scheduled('delete_expired_events_hook')) {
    wp_schedule_event(strtotime('midnight'), 'daily', 'delete_expired_events_hook');
}

add_action('delete_expired_events_hook', 'delete_expired_events');

function delete_expired_events()
{
    $args = [
        'post_type' => 'casino-kalendar',
        'posts_per_page' => -1,
        'post_status' => 'any',
        'fields' => 'ids',
    ];

    $events = get_posts($args);

    if ($events) {
        foreach ($events as $post_id) {
            check_and_trash_expired_post($post_id);
        }
    }
}



function kalendar_posttype()
{
    $labels = array(
        'name' => _x('Casino kalendář', 'post type general name', 'textdomain'),
        'singular_name' => _x('Casino kalendář', 'post type singular name', 'textdomain'),
        'menu_name' => _x('Casino kalendář', 'admin menu', 'textdomain'),
        'name_admin_bar' => _x('Casino kalendář', 'add new on admin bar', 'textdomain'),
        'add_new' => _x('Přidat', 'casino-kalendar', 'textdomain'),
        'add_new_item' => __('Přidat kalendář', 'textdomain'),
        'new_item' => __('Nový kalendář', 'textdomain'),
        'edit_item' => __('Upravit kalendář', 'textdomain'),
        'view_item' => __('Zobrazit kalendář', 'textdomain'),
        'all_items' => __('Vše z kalendáře', 'textdomain'),
        'search_items' => __('Search Casino kalendář', 'textdomain'),
        'parent_item_colon' => __('Parent Casino kalendář:', 'textdomain'),
        'not_found' => __('Žádný kalendář nenalezen.', 'textdomain'),
        'not_found_in_trash' => __('Žádný kalendář v koši.', 'textdomain')
    );

    $args = array(
        'labels' => $labels,
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'casino-kalendar'),
        'capability_type' => 'post',
        'has_archive' => false,
        'hierarchical' => false,
        'menu_position' => null,
        'supports' => array('title', 'editor', 'author', 'thumbnail', 'excerpt', 'comments')
    );

    register_post_type('casino-kalendar', $args);
}

add_action('init', 'kalendar_posttype');


function kalendar_kategorie()
{
    $labels = array(
        'name' => _x('Kalendář kategorie', 'taxonomy general name', 'textdomain'),
        'singular_name' => _x('Kalendář kategorie', 'taxonomy singular name', 'textdomain'),
        'search_items' => __('Hledej v kategoriích', 'textdomain'),
        'all_items' => __('Všechny kategorie', 'textdomain'),
        'parent_item' => __('Parent kategorie', 'textdomain'),
        'parent_item_colon' => __('Parent kategorie:', 'textdomain'),
        'edit_item' => __('Upravit kategorii', 'textdomain'),
        'update_item' => __('Upravit kategorii', 'textdomain'),
        'add_new_item' => __('Přidat kategorii', 'textdomain'),
        'new_item_name' => __('Nová kategorie', 'textdomain'),
        'menu_name' => __('Kalendář kategorie', 'textdomain'),
    );

    $args = array(
        'hierarchical' => true,
        'labels' => $labels,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'kalendar-kategorie'),
        'public' => false,
    );

    register_taxonomy('casino_kalendar_category', array('casino-kalendar'), $args);
}

add_action('init', 'kalendar_kategorie', 0);


function kalendar_podkategorie()
{
    $labels = array(
        'name' => _x('Kalendář podkategorie', 'taxonomy general name', 'textdomain'),
        'singular_name' => _x('Kalendář podkategorie', 'taxonomy singular name', 'textdomain'),
        'search_items' => __('Hledej v podkategorie', 'textdomain'),
        'all_items' => __('Všechny kategorie', 'textdomain'),
        'parent_item' => __('Parent kategorie', 'textdomain'),
        'parent_item_colon' => __('Parent kategorie:', 'textdomain'),
        'edit_item' => __('Upravit kategorii', 'textdomain'),
        'update_item' => __('Upravit kategorii', 'textdomain'),
        'add_new_item' => __('Přidat kategorii', 'textdomain'),
        'new_item_name' => __('Nová podkategorie', 'textdomain'),
        'menu_name' => __('Kalendář podkategorie', 'textdomain'),
    );

    $args = array(
        'hierarchical' => true,
        'labels' => $labels,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'kalendar-podkategorie'),
        'public' => false,
    );

    register_taxonomy('casino_subcategory', array('casino-kalendar'), $args);
}

add_action('init', 'kalendar_podkategorie', 0);



function get_casino_affiliate_link($casino_id)
{
    $affiliate_link = get_post_meta($casino_id, '_affiliate_link', true);

    if (!empty($affiliate_link)) {
        return $affiliate_link;
    } else {
        return null;
    }
}


function display_kasino_kalendar_posts($atts)
{
    $atts = shortcode_atts(array(
        'pocet' => -1,
        'kategorie' => '',
        'nadpis' => '',
        'top' => 0,
        'tlacitko' => 0,
        'kasino' => '',
    ), $atts);

    $args = array(
        'post_type' => 'casino-kalendar',
        'posts_per_page' => $atts['pocet'],
        'orderby' => 'rand',
        'order' => 'DESC',
    );

    if (!empty($atts['kategorie'])) {
        $categories = array_map('trim', explode(',', $atts['kategorie']));
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'casino_kalendar_category',
                'field' => 'slug',
                'terms' => $categories,
            ),
        );
    }

    if ($atts['top'] == 1) {
        $args['meta_query'] = array(
            array(
                'key' => 'top_kalendar',
                'value' => '1',
                'compare' => '=',
            ),
        );
    }

    if (!empty($atts['kasino'])) {
        $args['meta_query'][] = array(
            'key' => 'kalendar_kasino',
            'value' => $atts['kasino'],
            'compare' => 'LIKE',
        );
    }

    $query = new WP_Query($args);

    ob_start();
    ?>
    <div class="kalendar">
        <div class="box-100 relative">


            <div class="space-offers-home-widget-ins space-page-wrapper relative" style="padding-top: 10px !important;">
                <div class="kalendar-box">
                    <div class="box-100">

                        <?php if ($atts['nadpis']) : ?>
                            <div class="space-block-title relative">
                                <span><?php echo esc_html($atts['nadpis']); ?></span>
                            </div>
                        <?php endif; ?>


                        <div class="space-offers-archive-items box-100 relative">
                            <?php
                            if ($query->have_posts()) :
                                while ($query->have_posts()) : $query->the_post();
                                    $top_kalendar = get_field('top_kalendar');
                                    $kalendar_url = get_field('kalendar_url');
                                    $kalendar_logo = get_field('kalendar_logo');
                                    $kalendar_info_popis = get_field('kalendar_info_popis');

                                    $excerpt = get_the_excerpt();
                                    $formatted_excerpt = preg_replace_callback(
                                        '/(?<![\p{L}\p{N}_\/.:&])#([^\s]+)/u',
                                        function ($m) {
                                            $code = $m[1];

                                            $src = esc_url(get_template_directory_uri() . '/img/promo-icon.svg');

                                            return '<span class="promocode tooltip-container" data-code="' . esc_attr($code) . '">' .
                                                '<img src="' . $src . '" alt="Promo SVG">' .
                                                '<span class="code-text">' . esc_html($code) . '</span>' .
                                                '<span class="tooltip-text">Kopírovať</span>' .
                                                '</span>';
                                        },
                                        $excerpt
                                    );

                                    $kasino_relationship = get_field('kalendar_kasino');
                                    $kasino_post_id = is_array($kasino_relationship) ? $kasino_relationship[0]->ID : '';
                                    $kalendar_logo = $kasino_post_id ? get_the_post_thumbnail_url($kasino_post_id, 'mercury-100-100') : '';

                                    $casino_external_link = esc_url(get_post_meta($kasino_post_id, 'casino_external_link', true));
                                    $kalendar_url = get_field('kalendar_url');
                            ?>
                                    <div
                                        class="space-offers-archive-item box-50 left relative kalendar-nabidka kalendar-free-spiny">
                                        <div class="space-offers-archive-item-ins relative">
                                            <?php if ($top_kalendar) : ?>
                                                <div class="top-nabidka">
                                                    <p>TOP</p>
                                                </div>
                                            <?php endif; ?>

                                            <div class="space-offers-archive-item-wrap relative">

                                                <div class="box-100">
                                                    <div class="nabidka-row">
                                                        <div class="nabidka-logo">
                                                            <?php if ($kalendar_logo) : ?>
                                                                <img src="<?php echo esc_url($kalendar_logo); ?>"
                                                                    alt="<?php the_title(); ?>">
                                                            <?php else : ?>
                                                                <span
                                                                    style="display: block;width: 60px;height: 60px;background: #1d2730;border-radius: 8px;"></span>
                                                            <?php endif; ?>
                                                            <div class=" nabidka-date-shortcode">
                                                                <p class="kalendarni-den">
                                                                    <b><?php echo date('d'); ?></b>
                                                                </p>
                                                                <p class="kaledarni-mesic"><?php echo date_i18n('F'); ?>
                                                                </p>
                                                            </div>
                                                        </div>

                                                        <div class="nabidka-obsah">
                                                            <p class="hlavni-nabidka"><b><?php the_title(); ?></b></p>
                                                            <p class="hlavni-nabidka-popis">
                                                                <?php echo $formatted_excerpt; ?></p>

                                                            <div class="box-100 pc-ps d-mobile">
                                                                <ul class="nabidka-tagy">
                                                                    <?php
                                                                    $terms = get_the_terms(get_the_ID(), 'casino_subcategory');
                                                                    if ($terms && !is_wp_error($terms)) {
                                                                        foreach ($terms as $term) {
                                                                            $term_class = $term->slug;
                                                                            echo '<li><p class="tag-' . esc_attr($term_class) . '">' . esc_html($term->name) . '</p></li>';
                                                                        }
                                                                    }
                                                                    ?>
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="box-100 pc-ps d-pc">
                                                    <ul class="nabidka-tagy">
                                                        <?php
                                                        $terms = get_the_terms(get_the_ID(), 'casino_subcategory');
                                                        if ($terms && !is_wp_error($terms)) {
                                                            foreach ($terms as $term) {
                                                                $term_class = $term->slug;
                                                                echo '<li><p class="tag-' . esc_attr($term_class) . '">' . esc_html($term->name) . '</p></li>';
                                                            }
                                                        }
                                                        ?>
                                                    </ul>
                                                </div>
                                                <div class="box-100 pc-ps">
                                                    <div class="nabidka-row nabidka-main-cta">
                                                        <?php if ($kalendar_url) : ?>
                                                            <div class="box-80">
                                                                <div class="nabidka-cta">
                                                                    <a href="<?php echo esc_url($kalendar_url); ?>"
                                                                        title="Získajte bonus">
                                                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                                            alt="Promo SVG">
                                                                        Získajte bonus
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php elseif ($casino_external_link) : ?>
                                                            <div class="box-80">
                                                                <div class="nabidka-cta">
                                                                    <a href="<?php echo esc_url($casino_external_link); ?>"
                                                                        title="Získajte bonus">
                                                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                                            alt="Promo SVG">
                                                                        Získajte bonus
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="box-20 nabidka-tooltip-box">
                                                            <?php if ($kalendar_info_popis) : ?>
                                                                <div class="nabidka-tooltip">
                                                                    i
                                                                    <span
                                                                        class="tooltip-text"><?php the_field('kalendar_info_popis'); ?></span>
                                                                    <div class="triangle-up"></div>
                                                                </div>

                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                            <?php
                                endwhile;
                                wp_reset_postdata();
                            else :
                                echo 'No posts found.';
                            endif;
                            ?>

                            <?php if ($atts['tlacitko']) : ?>
                                <div class="box-100 tlacitko-section" style="margin-bottom: 20px;">
                                    <a href="<?php echo esc_url(home_url('/kalendar-free-spiny-dnes')); ?>"
                                        class="zobraz-vice-button"
                                        style="color: #2e3246 !important; text-decoration: none !important;">Zobraziť
                                        viac
                                        bonusov</a>
                                </div>
                            <?php endif; ?>

                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('.promocode').forEach(function(el) {
                    el.addEventListener('click', function() {
                        const code = el.getAttribute('data-code');
                        const codeText = el.querySelector('.code-text');
                        const tooltip = el.querySelector('.tooltip-text');

                        if (code && codeText) {
                            navigator.clipboard.writeText(code).then(() => {
                                const originalText = codeText.textContent;
                                codeText.textContent = 'Kopírované';
                                if (tooltip) tooltip.textContent = 'Kopírované!';

                                setTimeout(() => {
                                    codeText.textContent = originalText;
                                    if (tooltip) tooltip.textContent = 'Kopírovať';
                                }, 2000);
                            });
                        }
                    });
                });
            });
        </script>
    </div>
<?php
    return ob_get_clean();
}
add_shortcode('kasino_kalendar', 'display_kasino_kalendar_posts');


function casino_kalendar_shortcode()
{
    ob_start();
?>
    <div class="kalendar">
        <div class="box-100 relative">
            <div class="space-offers-home-widget-ins space-page-wrapper relative">

                <div class="kalendar-box">
                    <div class="box-10 box-sticky d-pc">
                        <p class="kalendarni-den"><b><?php echo date('d'); ?></b></p>
                        <p class="kaledarni-mesic"><?php echo date_i18n('F'); ?></p>
                    </div>

                    <div class="box-90">

                        <!-- free spins -->
                        <?php
                        $args = array(
                            'post_type'      => 'casino-kalendar',
                            'posts_per_page' => -1,
                            'meta_key'       => 'top_kalendar',
                            'orderby'        => array(
                                'meta_value' => 'DESC',
                                'title'      => 'ASC',
                            ),
                            'post_status'    => 'publish',
                            'tax_query'      => array(
                                array(
                                    'taxonomy' => 'casino_kalendar_category',
                                    'field'    => 'slug',
                                    'terms'    => 'free-spiny',
                                ),
                            ),
                        );

                        $query = new WP_Query($args);

                        if ($query->have_posts()) :
                        ?>
                            <div class="kalendar-title title-free-spins">
                                <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/free-spiny-icon.svg"
                                    alt="Promo SVG">
                                <h2>Free spiny</h2>
                            </div>
                            <div class="space-offers-archive-items box-100 relative" id="free-spins-tab">
                                <?php
                                $total_count = $query->post_count;
                                $visible_count_pc = 0;
                                $visible_count_mobile = 0;
                                while ($query->have_posts()) : $query->the_post();
                                    $top_kalendar = get_field('top_kalendar');
                                    $kalendar_info_popis = get_field('kalendar_info_popis');

                                    $excerpt = get_the_excerpt();
                                    $formatted_excerpt = preg_replace_callback(
                                        '/(?<![\p{L}\p{N}_\/.:&])#([^\s]+)/u',
                                        function ($m) {
                                            $code = $m[1];

                                            $src = esc_url(get_template_directory_uri() . '/img/promo-icon.svg');

                                            return '<span class="promocode tooltip-container" data-code="' . esc_attr($code) . '">' .
                                                '<img src="' . $src . '" alt="Promo SVG">' .
                                                '<span class="code-text">' . esc_html($code) . '</span>' .
                                                '<span class="tooltip-text">Kopírovať</span>' .
                                                '</span>';
                                        },
                                        $excerpt
                                    );

                                    $kasino_relationship = get_field('kalendar_kasino');
                                    $kasino_post_id = is_array($kasino_relationship) ? $kasino_relationship[0]->ID : '';
                                    $kalendar_logo = $kasino_post_id ? get_the_post_thumbnail_url($kasino_post_id, 'mercury-100-100') : '';

                                    $casino_external_link = esc_url(get_post_meta($kasino_post_id, 'casino_external_link', true));
                                    $kalendar_url = get_field('kalendar_url');
                                ?>
                                    <div
                                        class="space-offers-archive-item box-50 left relative kalendar-nabidka kalendar-free-spiny <?php if ($visible_count_pc >= 6) echo ' hidden-item-pc';
                                                                                                                                    if ($visible_count_mobile >= 4) echo ' hidden-item-mobile'; ?>">
                                        <div class="space-offers-archive-item-ins relative">
                                            <?php if ($top_kalendar) : ?>
                                                <div class="top-nabidka">
                                                    <p>TOP</p>
                                                </div>
                                            <?php endif; ?>

                                            <div class="space-offers-archive-item-wrap relative">

                                                <div class="box-100">
                                                    <div class="nabidka-row">
                                                        <div class="nabidka-logo">
                                                            <?php if ($kalendar_logo) : ?>
                                                                <img src="<?php echo esc_url($kalendar_logo); ?>"
                                                                    alt="<?php the_title(); ?>">
                                                            <?php else : ?>
                                                                <span
                                                                    style="display: block;width: 60px;height: 60px;background: #1d2730;border-radius: 8px;"></span>
                                                            <?php endif; ?>
                                                            <div class=" nabidka-date-mobile">
                                                                <p class="kalendarni-den">
                                                                    <b><?php echo date('d'); ?></b>
                                                                </p>
                                                                <p class="kaledarni-mesic"><?php echo date_i18n('F'); ?>
                                                                </p>
                                                            </div>
                                                        </div>

                                                        <div class="nabidka-obsah">
                                                            <p class="hlavni-nabidka"><b><?php the_title(); ?></b></p>
                                                            <p class="hlavni-nabidka-popis">
                                                                <?php echo $formatted_excerpt; ?></p>

                                                            <div class="box-100 pc-ps d-mobile">
                                                                <ul class="nabidka-tagy">
                                                                    <?php
                                                                    $terms = get_the_terms(get_the_ID(), 'casino_subcategory');
                                                                    if ($terms && !is_wp_error($terms)) {
                                                                        foreach ($terms as $term) {
                                                                            $term_class = $term->slug;
                                                                            echo '<li><p class="tag-' . esc_attr($term_class) . '">' . esc_html($term->name) . '</p></li>';
                                                                        }
                                                                    }
                                                                    ?>
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="box-100 pc-ps d-pc">
                                                    <ul class="nabidka-tagy">
                                                        <?php
                                                        $terms = get_the_terms(get_the_ID(), 'casino_subcategory');
                                                        if ($terms && !is_wp_error($terms)) {
                                                            foreach ($terms as $term) {
                                                                $term_class = $term->slug;
                                                                echo '<li><p class="tag-' . esc_attr($term_class) . '">' . esc_html($term->name) . '</p></li>';
                                                            }
                                                        }
                                                        ?>
                                                    </ul>
                                                </div>
                                                <div class="box-100 pc-ps">
                                                    <div class="nabidka-row nabidka-main-cta">
                                                        <?php if ($kalendar_url) : ?>
                                                            <div class="box-80">
                                                                <div class="nabidka-cta">
                                                                    <a href="<?php echo esc_url($kalendar_url); ?>"
                                                                        title="Získajte bonus">
                                                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                                            alt="Promo SVG">
                                                                        Získajte bonus
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php elseif ($casino_external_link) : ?>
                                                            <div class="box-80">
                                                                <div class="nabidka-cta">
                                                                    <a href="<?php echo esc_url($casino_external_link); ?>"
                                                                        title="Získajte bonus">
                                                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                                            alt="Promo SVG">
                                                                        Získajte bonus
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="box-20 nabidka-tooltip-box">
                                                            <?php if ($kalendar_info_popis) : ?>
                                                                <div class="nabidka-tooltip">
                                                                    i
                                                                    <span
                                                                        class="tooltip-text"><?php the_field('kalendar_info_popis'); ?></span>
                                                                    <div class="triangle-up"></div>
                                                                </div>

                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php
                                    $visible_count_pc++;
                                    $visible_count_mobile++;

                                    if ($visible_count_pc == 4) {
                                    ?>
                                        <?php
                                        $zobrazit_newsletter = get_field('zobrazit_newsletter', 'option');
                                        $zobrazit_textovy_banner = get_field('zobrazit_textovy_banner', 'option');
                                        $zobrazit_obrazkovy_banner = get_field('zobrazit_obrazkovy_banner', 'option');

                                        if ($zobrazit_newsletter) {

                                            $newsletter_nadpis = get_field('newsletter_nadpis', 'option');
                                        ?>
                                            <div class="kalendar-newsletter">
                                                <div class="space-shortcode-wrap space-shortcode-4 relative">
                                                    <div class="space-shortcode-wrap-ins relative">
                                                        <div class="space-organizations-3-archive-items box-100 relative">
                                                            <div class="space-organizations-3-archive-item box-100 relative">
                                                                <div
                                                                    class="space-organizations-3-archive-item-ins relative kalendar-newsletter-bg">

                                                                    <div class="space-organizations-3-archive-item-terms box-50 relative ">
                                                                        <div class="kalendar-newsletter-title">
                                                                            <h2><?php echo $newsletter_nadpis; ?></h2>
                                                                        </div>
                                                                    </div>

                                                                    <div
                                                                        class="space-organizations-3-archive-item-button box-50 relative kalendar-newsletter-form">
                                                                        <form method="post" target="_self"
                                                                            action="https://app.smartemailing.cz/public/web-forms-v2/display-form/138095-h7ey0v61mp18nl2cuepolqsgpolwo6134ty1s82ysnx5rhhmfdyximosiw2781p7hkr2usl1ipw4se5n4f00zrz4zu6ao4xy9dru"
                                                                            id="se20-webform-138095-h7ey0v61mp18nl2cuepolqsgpolwo6134ty1s82ysnx5rhhmfdyximosiw2781p7hkr2usl1ipw4se5n4f00zrz4zu6ao4xy9dru"
                                                                            class="newsletter-form">

                                                                            <input type="text" name="fields[df_emailaddress]"
                                                                                placeholder="Váš email" data-emailaddress="1"
                                                                                id="frm-webFormHtmlRenderer-webFormForm-fields-df_emailaddress"
                                                                                required>

                                                                            <span class="newsletter-sign-up">
                                                                                <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                                                    alt="Promo SVG"> <input type="submit" name="_submit"
                                                                                    value="Odebírat">
                                                                                <input type="hidden" name="referrer" id="se-ref-field-id"
                                                                                    value=""><input type="hidden" name="sessionid"
                                                                                    id="se-sessionid-field" value=""><input type="hidden"
                                                                                    name="sessionUid" id="se-sessionUid-field"
                                                                                    value=""><input type="hidden" name="_do"
                                                                                    value="webFormHtmlRenderer-webFormForm-submit">
                                                                            </span>
                                                                        </form>

                                                                        <p class="newsletter-warning">Odesláním souhlasíte se <a
                                                                                href="https://www.casino-hra.cz/podminky-uziti/"
                                                                                title="Zásady zpracování osobních údajů"
                                                                                target="_blank">Zpracováním osobních údajů</a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>


                                        <?php
                                        } elseif ($zobrazit_textovy_banner) {
                                            $textovy_banner_content = get_field('textovy_banner', 'option');
                                        ?>
                                            <div class="kalendar-textovy-banner">
                                                <?php echo $textovy_banner_content; ?>
                                            </div>
                                            <?php
                                        } elseif ($zobrazit_obrazkovy_banner) {

                                            $desktop_banners = [
                                                [
                                                    'image' => get_field('obrazkovy_banner', 'option'),
                                                    'link' => get_field('banner_odkaz', 'option')
                                                ],
                                                [
                                                    'image' => get_field('obrazkovy_banner_2', 'option'),
                                                    'link' => get_field('banner_odkaz_2', 'option')
                                                ],
                                                [
                                                    'image' => get_field('obrazkovy_banner_3', 'option'),
                                                    'link' => get_field('banner_odkaz_3', 'option')
                                                ]
                                            ];

                                            $mobile_banners = [
                                                [
                                                    'image' => get_field('obrazkovy_banner_mobil', 'option'),
                                                    'link' => get_field('banner_odkaz', 'option')
                                                ],
                                                [
                                                    'image' => get_field('obrazkovy_banner_mobil_2', 'option'),
                                                    'link' => get_field('banner_odkaz_2', 'option')
                                                ],
                                                [
                                                    'image' => get_field('obrazkovy_banner_mobil_3', 'option'),
                                                    'link' => get_field('banner_odkaz_3', 'option')
                                                ]
                                            ];

                                            $desktop_banners = array_filter($desktop_banners, function ($banner) {
                                                return !empty($banner['image']['url']) && !empty($banner['link']);
                                            });

                                            $mobile_banners = array_filter($mobile_banners, function ($banner) {
                                                return !empty($banner['image']['url']) && !empty($banner['link']);
                                            });

                                            if (!empty($desktop_banners) && !wp_is_mobile()) {
                                                $random_desktop_banner = $desktop_banners[array_rand($desktop_banners)];
                                            ?>
                                                <div class="kalendar-banner">
                                                    <a href="<?php echo esc_url($random_desktop_banner['link']); ?>">
                                                        <img src="<?php echo esc_url($random_desktop_banner['image']['url']); ?>"
                                                            alt="<?php echo esc_attr($random_desktop_banner['image']['alt']); ?>">
                                                    </a>
                                                </div>
                                            <?php
                                            }

                                            if (!empty($mobile_banners) && wp_is_mobile()) {
                                                $random_mobile_banner = $mobile_banners[array_rand($mobile_banners)];
                                            ?>
                                                <div class="kalendar-banner">
                                                    <a href="<?php echo esc_url($random_mobile_banner['link']); ?>">
                                                        <img src="<?php echo esc_url($random_mobile_banner['image']['url']); ?>"
                                                            alt="<?php echo esc_attr($random_mobile_banner['image']['alt']); ?>">
                                                    </a>
                                                </div>
                                        <?php
                                            }
                                        } else {
                                        }
                                        ?>

                                <?php
                                    }

                                endwhile;
                                wp_reset_postdata();
                                ?>

                                <?php if ($total_count > 6) : ?>
                                    <button id="showMoreBtnPc" class="zobraz-vice-button zobraz-vice-pc">Zobraziť viac
                                        roztočení
                                        zadarmo
                                        (+<?php echo esc_html($total_count - 6); ?>)</button>
                                <?php endif; ?>

                                <?php if ($total_count > 4) : ?>
                                    <button id="showMoreBtnMobile" class="zobraz-vice-button zobraz-vice-mobile">Zobraziť viac
                                        roztočení zadarmo (+<?php echo esc_html($total_count - 4); ?>)</button>
                                <?php endif; ?>

                                <script>
                                    document.addEventListener("DOMContentLoaded", function() {
                                        var freeSpinsTab = document.getElementById("free-spins-tab");
                                        var showMoreBtnPc = freeSpinsTab.querySelector("#showMoreBtnPc");
                                        var showMoreBtnMobile = freeSpinsTab.querySelector(
                                            "#showMoreBtnMobile");

                                        if (showMoreBtnPc) {
                                            showMoreBtnPc.addEventListener("click", function() {
                                                var hiddenItemsPc = freeSpinsTab.querySelectorAll(
                                                    ".hidden-item-pc");
                                                hiddenItemsPc.forEach(function(item) {
                                                    item.classList.remove("hidden-item-pc");
                                                });
                                                showMoreBtnPc.style.display = "none";
                                            });
                                        }

                                        if (showMoreBtnMobile) {
                                            showMoreBtnMobile.addEventListener("click", function() {
                                                var hiddenItemsMobile = freeSpinsTab.querySelectorAll(
                                                    ".hidden-item-mobile");
                                                hiddenItemsMobile.forEach(function(item) {
                                                    item.classList.remove("hidden-item-mobile");
                                                });
                                                showMoreBtnMobile.style.display = "none";
                                            });
                                        }
                                    });
                                </script>
                            </div>
                        <?php else :
                        endif;
                        ?>
                        <!-- free spins -->




                        <!-- souteze -->
                        <?php
                        $args = array(
                            'post_type'      => 'casino-kalendar',
                            'posts_per_page' => -1,
                            'meta_key'       => 'top_kalendar',
                            'orderby'        => array(
                                'meta_value' => 'DESC',
                                'title'      => 'ASC',
                            ),
                            'post_status'    => 'publish',
                            'tax_query'      => array(
                                array(
                                    'taxonomy' => 'casino_kalendar_category',
                                    'field'    => 'slug',
                                    'terms'    => 'sutaze',
                                ),
                            ),
                        );

                        $query = new WP_Query($args);

                        if ($query->have_posts()) :
                        ?>
                            <div class="kalendar-title title-souteze">
                                <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/souteze-icon.svg"
                                    alt="Promo SVG">
                                <h2>Súťaže</h2>
                            </div>
                            <div class="space-offers-archive-items box-100 relative" id="souteze-tab">
                                <?php
                                $total_count = $query->post_count;
                                $visible_count_pc = 0;
                                $visible_count_mobile = 0;
                                while ($query->have_posts()) : $query->the_post();
                                    $top_kalendar = get_field('top_kalendar');
                                    $kalendar_info_popis = get_field('kalendar_info_popis');

                                    $excerpt = get_the_excerpt();
                                    $formatted_excerpt = preg_replace_callback(
                                        '/(?<![\p{L}\p{N}_\/.:&])#([^\s]+)/u',
                                        function ($m) {
                                            $code = $m[1];

                                            $src = esc_url(get_template_directory_uri() . '/img/promo-icon.svg');

                                            return '<span class="promocode tooltip-container" data-code="' . esc_attr($code) . '">' .
                                                '<img src="' . $src . '" alt="Promo SVG">' .
                                                '<span class="code-text">' . esc_html($code) . '</span>' .
                                                '<span class="tooltip-text">Kopírovať</span>' .
                                                '</span>';
                                        },
                                        $excerpt
                                    );

                                    $kasino_relationship = get_field('kalendar_kasino');
                                    $kasino_post_id = is_array($kasino_relationship) ? $kasino_relationship[0]->ID : '';
                                    $kalendar_logo = $kasino_post_id ? get_the_post_thumbnail_url($kasino_post_id, 'mercury-100-100') : '';

                                    $casino_external_link = esc_url(get_post_meta($kasino_post_id, 'casino_external_link', true));
                                    $kalendar_url = get_field('kalendar_url');
                                ?>
                                    <div
                                        class="space-offers-archive-item box-50 left relative kalendar-nabidka kalendar-souteze <?php if ($visible_count_pc >= 2) echo ' hidden-item-pc';
                                                                                                                                if ($visible_count_mobile >= 2) echo ' hidden-item-mobile'; ?>">
                                        <div class="space-offers-archive-item-ins relative">
                                            <?php if ($top_kalendar) : ?>
                                                <div class="top-nabidka">
                                                    <p>TOP</p>
                                                </div>
                                            <?php endif; ?>

                                            <div class="space-offers-archive-item-wrap relative">

                                                <div class="box-100">
                                                    <div class="nabidka-row">
                                                        <div class="nabidka-logo">
                                                            <?php if ($kalendar_logo) : ?>
                                                                <img src="<?php echo esc_url($kalendar_logo); ?>"
                                                                    alt="<?php the_title(); ?>">
                                                            <?php else : ?>
                                                                <span
                                                                    style="display: block;width: 60px;height: 60px;background: #1d2730;border-radius: 8px;"></span>
                                                            <?php endif; ?>
                                                            <div class=" nabidka-date-mobile">
                                                                <p class="kalendarni-den">
                                                                    <b><?php echo date('d'); ?></b>
                                                                </p>
                                                                <p class="kaledarni-mesic"><?php echo date_i18n('F'); ?>
                                                                </p>
                                                            </div>
                                                        </div>

                                                        <div class="nabidka-obsah">
                                                            <p class="hlavni-nabidka"><b><?php the_title(); ?></b></p>
                                                            <p class="hlavni-nabidka-popis">
                                                                <?php echo $formatted_excerpt; ?></p>

                                                            <div class="box-100 pc-ps d-mobile">
                                                                <ul class="nabidka-tagy">
                                                                    <?php
                                                                    $terms = get_the_terms(get_the_ID(), 'casino_subcategory');
                                                                    if ($terms && !is_wp_error($terms)) {
                                                                        foreach ($terms as $term) {
                                                                            $term_class = $term->slug;
                                                                            echo '<li><p class="tag-' . esc_attr($term_class) . '">' . esc_html($term->name) . '</p></li>';
                                                                        }
                                                                    }
                                                                    ?>
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="box-100 pc-ps d-pc">
                                                    <ul class="nabidka-tagy">
                                                        <?php
                                                        $terms = get_the_terms(get_the_ID(), 'casino_subcategory');
                                                        if ($terms && !is_wp_error($terms)) {
                                                            foreach ($terms as $term) {
                                                                $term_class = $term->slug;
                                                                echo '<li><p class="tag-' . esc_attr($term_class) . '">' . esc_html($term->name) . '</p></li>';
                                                            }
                                                        }
                                                        ?>
                                                    </ul>
                                                </div>
                                                <div class="box-100 pc-ps">
                                                    <div class="nabidka-row nabidka-main-cta">
                                                        <?php if ($kalendar_url) : ?>
                                                            <div class="box-80">
                                                                <div class="nabidka-cta">
                                                                    <a href="<?php echo esc_url($kalendar_url); ?>"
                                                                        title="Získajte bonus">
                                                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                                            alt="Promo SVG">
                                                                        Získajte bonus
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php elseif ($casino_external_link) : ?>
                                                            <div class="box-80">
                                                                <div class="nabidka-cta">
                                                                    <a href="<?php echo esc_url($casino_external_link); ?>"
                                                                        title="Získajte bonus">
                                                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                                            alt="Promo SVG">
                                                                        Získajte bonus
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="box-20 nabidka-tooltip-box">
                                                            <?php if ($kalendar_info_popis) : ?>
                                                                <div class="nabidka-tooltip">
                                                                    i
                                                                    <span
                                                                        class="tooltip-text"><?php the_field('kalendar_info_popis'); ?></span>
                                                                    <div class="triangle-up"></div>
                                                                </div>

                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php
                                    $visible_count_pc++;
                                    $visible_count_mobile++;
                                endwhile;
                                wp_reset_postdata();
                                ?>

                                <?php if ($total_count > 2) : ?>
                                    <button id="showMoreSoutezePc" class="zobraz-vice-button zobraz-vice-pc">Zobraziť
                                        viac súťaží
                                        (+<?php echo esc_html($total_count - 2); ?>)</button>
                                <?php endif; ?>

                                <?php if ($total_count > 2) : ?>
                                    <button id="showMoreSoutezeMobile" class="zobraz-vice-button zobraz-vice-mobile">Zobraziť viac
                                        súťaží (+<?php echo esc_html($total_count - 2); ?>)</button>
                                <?php endif; ?>

                                <script>
                                    document.addEventListener("DOMContentLoaded", function() {
                                        var freeSpinsTab = document.getElementById("souteze-tab");
                                        var showMoreBtnPc = freeSpinsTab.querySelector("#showMoreSoutezePc");
                                        var showMoreBtnMobile = freeSpinsTab.querySelector(
                                            "#showMoreSoutezeMobile");

                                        if (showMoreBtnPc) {
                                            showMoreBtnPc.addEventListener("click", function() {
                                                var hiddenItemsPc = freeSpinsTab.querySelectorAll(
                                                    ".hidden-item-pc");
                                                hiddenItemsPc.forEach(function(item) {
                                                    item.classList.remove("hidden-item-pc");
                                                });
                                                showMoreBtnPc.style.display = "none";
                                            });
                                        }

                                        if (showMoreBtnMobile) {
                                            showMoreBtnMobile.addEventListener("click", function() {
                                                var hiddenItemsMobile = freeSpinsTab.querySelectorAll(
                                                    ".hidden-item-mobile");
                                                hiddenItemsMobile.forEach(function(item) {
                                                    item.classList.remove("hidden-item-mobile");
                                                });
                                                showMoreBtnMobile.style.display = "none";
                                            });
                                        }
                                    });
                                </script>
                            </div>
                        <?php else :

                        endif;
                        ?>
                        <!-- souteze -->


                        <!-- bonusy -->
                        <?php
                        $args = array(
                            'post_type'      => 'casino-kalendar',
                            'posts_per_page' => -1,
                            'meta_key'       => 'top_kalendar',
                            'orderby'        => array(
                                'meta_value' => 'DESC',
                                'title'      => 'ASC',
                            ),
                            'post_status'    => 'publish',
                            'tax_query'      => array(
                                array(
                                    'taxonomy' => 'casino_kalendar_category',
                                    'field'    => 'slug',
                                    'terms'    => 'bonus',
                                ),
                            ),
                        );

                        $query = new WP_Query($args);

                        if ($query->have_posts()) :
                        ?>
                            <div class="kalendar-title title-bonusy">
                                <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/bonusy-icon.svg"
                                    alt="Promo SVG">
                                <h2>Bonusy</h2>
                            </div>
                            <div class="space-offers-archive-items box-100 relative" id="bonusy-tab">
                                <?php
                                $total_count = $query->post_count;
                                $visible_count_pc = 0;
                                $visible_count_mobile = 0;
                                while ($query->have_posts()) : $query->the_post();
                                    $top_kalendar = get_field('top_kalendar');
                                    $kalendar_info_popis = get_field('kalendar_info_popis');

                                    $excerpt = get_the_excerpt();
                                    $formatted_excerpt = preg_replace_callback(
                                        '/(?<![\p{L}\p{N}_\/.:&])#([^\s]+)/u',
                                        function ($m) {
                                            $code = $m[1];

                                            $src = esc_url(get_template_directory_uri() . '/img/promo-icon.svg');

                                            return '<span class="promocode tooltip-container" data-code="' . esc_attr($code) . '">' .
                                                '<img src="' . $src . '" alt="Promo SVG">' .
                                                '<span class="code-text">' . esc_html($code) . '</span>' .
                                                '<span class="tooltip-text">Kopírovať</span>' .
                                                '</span>';
                                        },
                                        $excerpt
                                    );

                                    $kasino_relationship = get_field('kalendar_kasino');
                                    $kasino_post_id = is_array($kasino_relationship) ? $kasino_relationship[0]->ID : '';
                                    $kalendar_logo = $kasino_post_id ? get_the_post_thumbnail_url($kasino_post_id, 'mercury-100-100') : '';

                                    $kalendar_url = get_field('kalendar_url');
                                    $casino_external_link = esc_url(get_post_meta($kasino_post_id, 'casino_external_link', true));
                                ?>
                                    <div
                                        class="space-offers-archive-item box-50 left relative kalendar-nabidka kalendar-bonusy <?php if ($visible_count_pc >= 4) echo ' hidden-item-pc';
                                                                                                                                if ($visible_count_mobile >= 2) echo ' hidden-item-mobile'; ?>">
                                        <div class="space-offers-archive-item-ins relative">
                                            <?php if ($top_kalendar) : ?>
                                                <div class="top-nabidka">
                                                    <p>TOP</p>
                                                </div>
                                            <?php endif; ?>

                                            <div class="space-offers-archive-item-wrap relative">

                                                <div class="box-100">
                                                    <div class="nabidka-row">
                                                        <div class="nabidka-logo">
                                                            <?php if ($kalendar_logo) : ?>
                                                                <img src="<?php echo esc_url($kalendar_logo); ?>"
                                                                    alt="<?php the_title(); ?>">
                                                            <?php else : ?>
                                                                <span
                                                                    style="display: block;width: 60px;height: 60px;background: #1d2730;border-radius: 8px;"></span>
                                                            <?php endif; ?>
                                                            <div class=" nabidka-date-mobile">
                                                                <p class="kalendarni-den">
                                                                    <b><?php echo date('d'); ?></b>
                                                                </p>
                                                                <p class="kaledarni-mesic"><?php echo date_i18n('F'); ?>
                                                                </p>
                                                            </div>
                                                        </div>

                                                        <div class="nabidka-obsah">
                                                            <p class="hlavni-nabidka"><b><?php the_title(); ?></b></p>
                                                            <p class="hlavni-nabidka-popis">
                                                                <?php echo $formatted_excerpt; ?></p>

                                                            <div class="box-100 pc-ps d-mobile">
                                                                <ul class="nabidka-tagy">
                                                                    <?php
                                                                    $terms = get_the_terms(get_the_ID(), 'casino_subcategory');
                                                                    if ($terms && !is_wp_error($terms)) {
                                                                        foreach ($terms as $term) {
                                                                            $term_class = $term->slug;
                                                                            echo '<li><p class="tag-' . esc_attr($term_class) . '">' . esc_html($term->name) . '</p></li>';
                                                                        }
                                                                    }
                                                                    ?>
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="box-100 pc-ps d-pc">
                                                    <ul class="nabidka-tagy">
                                                        <?php
                                                        $terms = get_the_terms(get_the_ID(), 'casino_subcategory');
                                                        if ($terms && !is_wp_error($terms)) {
                                                            foreach ($terms as $term) {
                                                                $term_class = $term->slug;
                                                                echo '<li><p class="tag-' . esc_attr($term_class) . '">' . esc_html($term->name) . '</p></li>';
                                                            }
                                                        }
                                                        ?>
                                                    </ul>
                                                </div>
                                                <div class="box-100 pc-ps">
                                                    <div class="nabidka-row nabidka-main-cta">
                                                        <?php if ($kalendar_url) : ?>
                                                            <div class="box-80">
                                                                <div class="nabidka-cta">
                                                                    <a href="<?php echo esc_url($kalendar_url); ?>"
                                                                        title="Získajte bonus">
                                                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                                            alt="Promo SVG">
                                                                        Získajte bonus
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php elseif ($casino_external_link) : ?>
                                                            <div class="box-80">
                                                                <div class="nabidka-cta">
                                                                    <a href="<?php echo esc_url($casino_external_link); ?>"
                                                                        title="Získajte bonus">
                                                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                                            alt="Promo SVG">
                                                                        Získajte bonus
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="box-20 nabidka-tooltip-box">
                                                            <?php if ($kalendar_info_popis) : ?>
                                                                <div class="nabidka-tooltip">
                                                                    i
                                                                    <span
                                                                        class="tooltip-text"><?php the_field('kalendar_info_popis'); ?></span>
                                                                    <div class="triangle-up"></div>
                                                                </div>

                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php
                                    $visible_count_pc++;
                                    $visible_count_mobile++;
                                endwhile;
                                wp_reset_postdata();
                                ?>

                                <?php if ($total_count > 4) : ?>
                                    <button id="showMoreBonusyPc" class="zobraz-vice-button zobraz-vice-pc">Zobraziť
                                        viac bonusov
                                        (+<?php echo esc_html($total_count - 4); ?>)</button>
                                <?php endif; ?>

                                <?php if ($total_count > 2) : ?>
                                    <button id="showMoreBonusyMobile" class="zobraz-vice-button zobraz-vice-mobile">Zobraziť viac
                                        bonusov (+<?php echo esc_html($total_count - 2); ?>)</button>
                                <?php endif; ?>

                                <script>
                                    document.addEventListener("DOMContentLoaded", function() {
                                        var freeSpinsTab = document.getElementById("bonusy-tab");
                                        var showMoreBtnPc = freeSpinsTab.querySelector("#showMoreBonusyPc");
                                        var showMoreBtnMobile = freeSpinsTab.querySelector(
                                            "#showMoreBonusyMobile");

                                        if (showMoreBtnPc) {
                                            showMoreBtnPc.addEventListener("click", function() {
                                                var hiddenItemsPc = freeSpinsTab.querySelectorAll(
                                                    ".hidden-item-pc");
                                                hiddenItemsPc.forEach(function(item) {
                                                    item.classList.remove("hidden-item-pc");
                                                });
                                                showMoreBtnPc.style.display = "none";
                                            });
                                        }

                                        if (showMoreBtnMobile) {
                                            showMoreBtnMobile.addEventListener("click", function() {
                                                var hiddenItemsMobile = freeSpinsTab.querySelectorAll(
                                                    ".hidden-item-mobile");
                                                hiddenItemsMobile.forEach(function(item) {
                                                    item.classList.remove("hidden-item-mobile");
                                                });
                                                showMoreBtnMobile.style.display = "none";
                                            });
                                        }
                                    });
                                </script>
                            </div>
                        <?php else :

                        endif;
                        ?>
                        <!-- bonusy -->


                        <!-- opakujici se -->
                        <?php
                        $args = array(
                            'post_type'      => 'casino-kalendar',
                            'posts_per_page' => -1,
                            'meta_key'       => 'top_kalendar',
                            'orderby'        => array(
                                'meta_value' => 'DESC',
                                'title'      => 'ASC',
                            ),
                            'post_status'    => 'publish',
                            'tax_query'      => array(
                                array(
                                    'taxonomy' => 'casino_kalendar_category',
                                    'field'    => 'slug',
                                    'terms'    => 'opakujuce-sa-bonusy',
                                ),
                            ),
                        );

                        $query = new WP_Query($args);

                        if ($query->have_posts()) :
                        ?>
                            <div class="kalendar-title title-opakujici">
                                <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/opakujici-akce-icon.svg"
                                    alt="Promo SVG">
                                <h2>Opakujúce sa bonusy</h2>
                            </div>
                            <div class="space-offers-archive-items box-100 relative" id="opakujici-tab">
                                <?php
                                $total_count = $query->post_count;
                                $visible_count_pc = 0;
                                $visible_count_mobile = 0;
                                while ($query->have_posts()) : $query->the_post();
                                    $top_kalendar = get_field('top_kalendar');
                                    $kalendar_info_popis = get_field('kalendar_info_popis');

                                    $excerpt = get_the_excerpt();
                                    $formatted_excerpt = preg_replace_callback(
                                        '/(?<![\p{L}\p{N}_\/.:&])#([^\s]+)/u',
                                        function ($m) {
                                            $code = $m[1];

                                            $src = esc_url(get_template_directory_uri() . '/img/promo-icon.svg');

                                            return '<span class="promocode tooltip-container" data-code="' . esc_attr($code) . '">' .
                                                '<img src="' . $src . '" alt="Promo SVG">' .
                                                '<span class="code-text">' . esc_html($code) . '</span>' .
                                                '<span class="tooltip-text">Kopírovať</span>' .
                                                '</span>';
                                        },
                                        $excerpt
                                    );

                                    $kasino_relationship = get_field('kalendar_kasino');
                                    $kasino_post_id = is_array($kasino_relationship) ? $kasino_relationship[0]->ID : '';
                                    $kalendar_logo = $kasino_post_id ? get_the_post_thumbnail_url($kasino_post_id, 'mercury-100-100') : '';

                                    $casino_external_link = esc_url(get_post_meta($kasino_post_id, 'casino_external_link', true));
                                    $kalendar_url = get_field('kalendar_url');
                                ?>
                                    <div
                                        class="space-offers-archive-item box-50 left relative kalendar-nabidka kalendar-opakujici <?php if ($visible_count_pc >= 4) echo ' hidden-item-pc';
                                                                                                                                    if ($visible_count_mobile >= 2) echo ' hidden-item-mobile'; ?>">
                                        <div class="space-offers-archive-item-ins relative">
                                            <?php if ($top_kalendar) : ?>
                                                <div class="top-nabidka">
                                                    <p>TOP</p>
                                                </div>
                                            <?php endif; ?>

                                            <div class="space-offers-archive-item-wrap relative">

                                                <div class="box-100">
                                                    <div class="nabidka-row">
                                                        <div class="nabidka-logo">
                                                            <?php if ($kalendar_logo) : ?>
                                                                <img src="<?php echo esc_url($kalendar_logo); ?>"
                                                                    alt="<?php the_title(); ?>">
                                                            <?php else : ?>
                                                                <span
                                                                    style="display: block;width: 60px;height: 60px;background: #1d2730;border-radius: 8px;"></span>
                                                            <?php endif; ?>
                                                            <div class=" nabidka-date-mobile">
                                                                <p class="kalendarni-den">
                                                                    <b><?php echo date('d'); ?></b>
                                                                </p>
                                                                <p class="kaledarni-mesic"><?php echo date_i18n('F'); ?>
                                                                </p>
                                                            </div>
                                                        </div>

                                                        <div class="nabidka-obsah">
                                                            <p class="hlavni-nabidka"><b><?php the_title(); ?></b></p>
                                                            <p class="hlavni-nabidka-popis">
                                                                <?php echo $formatted_excerpt; ?></p>

                                                            <div class="box-100 pc-ps d-mobile">
                                                                <ul class="nabidka-tagy">
                                                                    <?php
                                                                    $terms = get_the_terms(get_the_ID(), 'casino_subcategory');
                                                                    if ($terms && !is_wp_error($terms)) {
                                                                        foreach ($terms as $term) {
                                                                            $term_class = $term->slug;
                                                                            echo '<li><p class="tag-' . esc_attr($term_class) . '">' . esc_html($term->name) . '</p></li>';
                                                                        }
                                                                    }
                                                                    ?>
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="box-100 pc-ps d-pc">
                                                    <ul class="nabidka-tagy">
                                                        <?php
                                                        $terms = get_the_terms(get_the_ID(), 'casino_subcategory');
                                                        if ($terms && !is_wp_error($terms)) {
                                                            foreach ($terms as $term) {
                                                                $term_class = $term->slug;
                                                                echo '<li><p class="tag-' . esc_attr($term_class) . '">' . esc_html($term->name) . '</p></li>';
                                                            }
                                                        }
                                                        ?>
                                                    </ul>
                                                </div>
                                                <div class="box-100 pc-ps">
                                                    <div class="nabidka-row nabidka-main-cta">
                                                        <?php if ($kalendar_url) : ?>
                                                            <div class="box-80">
                                                                <div class="nabidka-cta">
                                                                    <a href="<?php echo esc_url($kalendar_url); ?>"
                                                                        title="Získajte bonus">
                                                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                                            alt="Promo SVG">
                                                                        Získajte bonus
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php elseif ($casino_external_link) : ?>
                                                            <div class="box-80">
                                                                <div class="nabidka-cta">
                                                                    <a href="<?php echo esc_url($casino_external_link); ?>"
                                                                        title="Získajte bonus">
                                                                        <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                                            alt="Promo SVG">
                                                                        Získajte bonus
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="box-20 nabidka-tooltip-box">
                                                            <?php if ($kalendar_info_popis) : ?>
                                                                <div class="nabidka-tooltip">
                                                                    i
                                                                    <span
                                                                        class="tooltip-text"><?php the_field('kalendar_info_popis'); ?></span>
                                                                    <div class="triangle-up"></div>
                                                                </div>

                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php
                                    $visible_count_pc++;
                                    $visible_count_mobile++;
                                endwhile;
                                wp_reset_postdata();
                                ?>

                                <?php if ($total_count > 4) : ?>
                                    <button id="showMoreopakujiciPc" class="zobraz-vice-button zobraz-vice-pc">Zobraziť
                                        ďalšie
                                        opakujúce sa bonusy (+<?php echo esc_html($total_count - 4); ?>)</button>
                                <?php endif; ?>

                                <?php if ($total_count > 2) : ?>
                                    <button id="showMoreopakujiciMobile" class="zobraz-vice-button zobraz-vice-mobile">Zobraziť
                                        ďalšie opakujúce sa bonusy (+<?php echo esc_html($total_count - 2); ?>)</button>
                                <?php endif; ?>

                                <script>
                                    document.addEventListener("DOMContentLoaded", function() {
                                        var freeSpinsTab = document.getElementById("opakujici-tab");
                                        var showMoreBtnPc = freeSpinsTab.querySelector("#showMoreopakujiciPc");
                                        var showMoreBtnMobile = freeSpinsTab.querySelector(
                                            "#showMoreopakujiciMobile");

                                        if (showMoreBtnPc) {
                                            showMoreBtnPc.addEventListener("click", function() {
                                                var hiddenItemsPc = freeSpinsTab.querySelectorAll(
                                                    ".hidden-item-pc");
                                                hiddenItemsPc.forEach(function(item) {
                                                    item.classList.remove("hidden-item-pc");
                                                });
                                                showMoreBtnPc.style.display = "none";
                                            });
                                        }

                                        if (showMoreBtnMobile) {
                                            showMoreBtnMobile.addEventListener("click", function() {
                                                var hiddenItemsMobile = freeSpinsTab.querySelectorAll(
                                                    ".hidden-item-mobile");
                                                hiddenItemsMobile.forEach(function(item) {
                                                    item.classList.remove("hidden-item-mobile");
                                                });
                                                showMoreBtnMobile.style.display = "none";
                                            });
                                        }
                                    });
                                </script>
                            </div>
                        <?php else :
                        endif;
                        ?>
                        <!-- opakujici se -->

                    </div>
                </div>


            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('.promocode').forEach(function(el) {
                    el.addEventListener('click', function() {
                        const code = el.getAttribute('data-code');
                        const codeText = el.querySelector('.code-text');
                        const tooltip = el.querySelector('.tooltip-text');

                        if (code && codeText) {
                            navigator.clipboard.writeText(code).then(() => {
                                const originalText = codeText.textContent;
                                codeText.textContent = 'Kopírované';
                                if (tooltip) tooltip.textContent = 'Kopírované!';

                                setTimeout(() => {
                                    codeText.textContent = originalText;
                                    if (tooltip) tooltip.textContent = 'Kopírovať';
                                }, 2000);
                            });
                        }
                    });
                });
            });
        </script>
    </div>
    <?php

    return ob_get_clean();
}

add_shortcode('kalendar', 'casino_kalendar_shortcode');


function kalendar_banner_shortcode()
{
    ob_start();

    $zobrazit_newsletter = get_field('zobrazit_newsletter', 'option');
    $zobrazit_textovy_banner = get_field('zobrazit_textovy_banner', 'option');
    $zobrazit_obrazkovy_banner = get_field('zobrazit_obrazkovy_banner', 'option');

    if ($zobrazit_newsletter) {

        $newsletter_nadpis = get_field('newsletter_nadpis', 'option');
    ?>
        <div class="kalendar">
            <div class="kalendar-newsletter">
                <div class="space-shortcode-wrap space-shortcode-4 relative">
                    <div class="space-shortcode-wrap-ins relative">
                        <div class="space-organizations-3-archive-items box-100 relative">
                            <div class="space-organizations-3-archive-item box-100 relative">
                                <div class="space-organizations-3-archive-item-ins relative kalendar-newsletter-bg">

                                    <div class="space-organizations-3-archive-item-terms box-50 relative ">
                                        <div class="kalendar-newsletter-title">
                                            <h2><?php echo esc_html($newsletter_nadpis); ?></h2>
                                        </div>
                                    </div>

                                    <div
                                        class="space-organizations-3-archive-item-button box-50 relative kalendar-newsletter-form">
                                        <form method="post" target="_self"
                                            action="https://app.smartemailing.cz/public/web-forms-v2/display-form/138095-h7ey0v61mp18nl2cuepolqsgpolwo6134ty1s82ysnx5rhhmfdyximosiw2781p7hkr2usl1ipw4se5n4f00zrz4zu6ao4xy9dru"
                                            id="se20-webform-138095-h7ey0v61mp18nl2cuepolqsgpolwo6134ty1s82ysnx5rhhmfdyximosiw2781p7hkr2usl1ipw4se5n4f00zrz4zu6ao4xy9dru"
                                            class="newsletter-form">

                                            <input type="text" name="fields[df_emailaddress]" placeholder="Váš email"
                                                data-emailaddress="1"
                                                id="frm-webFormHtmlRenderer-webFormForm-fields-df_emailaddress" required>

                                            <span class="newsletter-sign-up">
                                                <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/cta-icon.svg"
                                                    alt="Promo SVG">
                                                <input type="submit" name="_submit" value="Odebírat">
                                                <input type="hidden" name="referrer" id="se-ref-field-id" value="">
                                                <input type="hidden" name="sessionid" id="se-sessionid-field" value="">
                                                <input type="hidden" name="sessionUid" id="se-sessionUid-field" value="">
                                                <input type="hidden" name="_do" value="webFormHtmlRenderer-webFormForm-submit">
                                            </span>
                                        </form>

                                        <p class="newsletter-warning">Odesláním souhlasíte se <a
                                                href="https://www.casino-hra.cz/podminky-uziti/"
                                                title="Zásady zpracování osobních údajů" target="_blank">Zpracováním
                                                osobních
                                                údajů</a></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php
    } elseif ($zobrazit_textovy_banner) {
        $textovy_banner_content = get_field('textovy_banner', 'option');
    ?>
        <div class="kalendar">
            <div class="kalendar-textovy-banner">
                <?php echo wp_kses_post($textovy_banner_content); ?>
            </div>
        </div>
        <?php
    } elseif ($zobrazit_obrazkovy_banner) {
        $desktop_banners = [
            [
                'image' => get_field('obrazkovy_banner', 'option'),
                'link' => get_field('banner_odkaz', 'option')
            ],
            [
                'image' => get_field('obrazkovy_banner_2', 'option'),
                'link' => get_field('banner_odkaz_2', 'option')
            ],
            [
                'image' => get_field('obrazkovy_banner_3', 'option'),
                'link' => get_field('banner_odkaz_3', 'option')
            ]
        ];

        $mobile_banners = [
            [
                'image' => get_field('obrazkovy_banner_mobil', 'option'),
                'link' => get_field('banner_odkaz', 'option')
            ],
            [
                'image' => get_field('obrazkovy_banner_mobil_2', 'option'),
                'link' => get_field('banner_odkaz_2', 'option')
            ],
            [
                'image' => get_field('obrazkovy_banner_mobil_3', 'option'),
                'link' => get_field('banner_odkaz_3', 'option')
            ]
        ];

        $desktop_banners = array_filter($desktop_banners, function ($banner) {
            return !empty($banner['image']['url']) && !empty($banner['link']);
        });

        $mobile_banners = array_filter($mobile_banners, function ($banner) {
            return !empty($banner['image']['url']) && !empty($banner['link']);
        });

        if (!empty($desktop_banners) && !wp_is_mobile()) {
            $random_desktop_banner = $desktop_banners[array_rand($desktop_banners)];
        ?>
            <div class="kalendar">
                <div class="kalendar-banner">
                    <a href="<?php echo esc_url($random_desktop_banner['link']); ?>">
                        <img src="<?php echo esc_url($random_desktop_banner['image']['url']); ?>"
                            alt="<?php echo esc_attr($random_desktop_banner['image']['alt']); ?>">
                    </a>
                </div>
            </div>
        <?php
        }

        if (!empty($mobile_banners) && wp_is_mobile()) {
            $random_mobile_banner = $mobile_banners[array_rand($mobile_banners)];
        ?>
            <div class="kalendar">
                <div class="kalendar-banner">
                    <a href="<?php echo esc_url($random_mobile_banner['link']); ?>">
                        <img src="<?php echo esc_url($random_mobile_banner['image']['url']); ?>"
                            alt="<?php echo esc_attr($random_mobile_banner['image']['alt']); ?>">
                    </a>
                </div>
            </div>
<?php
        }
    }

    return ob_get_clean();
}

add_shortcode('kalendar_banner', 'kalendar_banner_shortcode');



/* konec kalendare */

add_filter( 'gettext', function ( $translated, $text, $domain ) {
    return ( 'mercury' === $domain && 'Read More' === $text && is_singular( 'post' ) )
        ? 'Čítaj ďalej' : $translated;
}, 10, 3 );
