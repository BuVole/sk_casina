<?php
global $post;
if (function_exists('sk_bonus_card') && sk_bonus_card()) return;
$bonus_allowed_html = array(
    'a' => array(
        'href' => true,
        'title' => true,
        'target' => true,
        'rel' => true
    ),
    'br' => array(),
    'em' => array(),
    'strong' => array(),
    'span' => array(
        'class' => true
    ),
    'div' => array(
        'class' => true
    ),
    'p' => array()
);
$bonus_short_desc = wp_kses(get_post_meta(get_the_ID(), 'bonus_short_desc', true), $bonus_allowed_html);
$bonus_external_link = esc_url(get_post_meta(get_the_ID(), 'bonus_external_link', true));
$bonus_button_title = esc_html(get_post_meta(get_the_ID(), 'bonus_button_title', true));
$bonus_button_notice = wp_kses(get_post_meta(get_the_ID(), 'bonus_button_notice', true), $bonus_allowed_html);
$bonus_code = esc_html(get_post_meta(get_the_ID(), 'bonus_code', true));
$bonus_valid_date = esc_html(get_post_meta(get_the_ID(), 'bonus_valid_date', true));
$bonus_dark_style = esc_attr(get_post_meta(get_the_ID(), 'bonus_dark_style', true));

$offer_detailed_tc = wp_kses(get_post_meta(get_the_ID(), 'offer_detailed_tc', true), $bonus_allowed_html);
$offer_popup_title = esc_html(get_post_meta(get_the_ID(), 'aces_offer_popup_title', true));

if ($bonus_button_title) {
    $button_title = $bonus_button_title;
} else {
    if (get_option('bonuses_get_bonus_title')) {
        $button_title = esc_html(get_option('bonuses_get_bonus_title'));
    } else {
        $button_title = esc_html__('Get Bonus', 'mercury');
    }
}

if ($offer_popup_title) {
    $custom_popup_title = $offer_popup_title;
} else {
    $custom_popup_title = esc_html__('T&Cs Apply', 'mercury');
}

if ($bonus_external_link) {
    $external_link_url = $bonus_external_link;
} else {
    $external_link_url = get_the_permalink();
}

$terms = get_the_terms($post->ID, 'bonus-category');

$box_size = 33;

if (strpos($_SERVER['REQUEST_URI'], '/hra/') !== false || strpos($_SERVER['REQUEST_URI'], '/casina/') !== false) {
    $box_size = 33;
}
if (strpos($_SERVER['REQUEST_URI'], '/promo-akce/') !== false || strpos($_SERVER['REQUEST_URI'], '/promo-akce/') !== false) {
    $box_size = 33;
}
if (strpos($_SERVER['REQUEST_URI'], '/casino-bonus/') !== false || strpos($_SERVER['REQUEST_URI'], '/casino-bonus/') !== false) {
    $box_size = 33;
}
if (strpos($_SERVER['REQUEST_URI'], '/vyuziti/') !== false || strpos($_SERVER['REQUEST_URI'], '/vyuziti/') !== false) {
    $box_size = 33;
}
?>

<div
    class="space-offers-archive-item box-<?= $box_size ?> left relative<?php if ($bonus_dark_style == true) { ?> space-dark-style<?php } ?> <?php if (get_field('top_bonus')) : ?>top-bonus-box<?php endif; ?>">
    <div class="space-offers-archive-item-ins relative">

        <?php if (get_field('top_bonus')) : ?>
            <div class="top-bonus-label">
                <p>TOP</p>
            </div>
        <?php endif; ?>

        <div class="space-offers-archive-item-wrap text-center relative">

            <?php
            $related_casinos = get_post_meta(get_the_ID(), 'bonus_parent_casino', true);

            if (! empty($related_casinos)) {
                echo '<div class="related-casino-logos">';
                foreach ($related_casinos as $casino_id) {
                    $casino_id = intval($casino_id);
                    if ($casino_id && has_post_thumbnail($casino_id)) {
                        echo '<div class="casino-logo">';
                        echo '<a href="' . esc_url(get_permalink($casino_id)) . '" title="' . esc_attr(get_the_title($casino_id)) . '">';
                        echo get_the_post_thumbnail($casino_id, 'mercury-100-100');
                        echo '</a>';
                        echo '</div>';
                    }
                }
                echo '</div>';
            }
            ?>
            <!--
            <?php if ($terms) { ?>
            <div class="space-offers-archive-item-cat relative">

                <?php foreach ($terms as $term) { ?>
                <a href="<?php echo esc_url(get_term_link((int)$term->term_id, $term->taxonomy)); ?>"
                    title="<?php echo esc_attr($term->name); ?>"><?php echo esc_html($term->name); ?></a>
                <?php } ?>

            </div>
            <?php } ?>

                -->

            <div class="space-offers-archive-item-title relative">
                <a href="<?php the_permalink(); ?>"
                    title="<?php the_title_attribute(); ?>"><?php get_the_title() ? the_title() : the_ID(); ?></a>
            </div>

            <?php if ($bonus_code) { ?>
                <div class="space-offers-archive-item-code relative">
                    <div class="space-offers-archive-item-code-value relative">
                        <?php echo esc_html($bonus_code); ?>
                    </div>
                    <div class="space-offers-archive-item-code-title absolute">
                        <span><?php esc_html_e('Bonus Code', 'mercury'); ?></span>
                    </div>
                </div>

                <?php if ($bonus_valid_date) { ?>
                    <div class="space-offers-archive-item-code-date relative">
                        <?php esc_html_e('Valid Until:', 'mercury'); ?>
                        <span><?php echo esc_html(date_i18n('M d, Y', strtotime($bonus_valid_date))); ?></span>
                    </div>
                <?php } ?>

            <?php } ?>

            <?php if ($bonus_short_desc) { ?>
                <div class="space-offers-archive-item-short-desc relative">
                    <?php echo wp_kses($bonus_short_desc, $bonus_allowed_html); ?>
                </div>
            <?php } ?>

            <div class="space-offers-archive-item-button relative">
                <a href="<?php echo esc_url($external_link_url); ?>" title="<?php echo esc_attr($button_title); ?>"
                    <?php if ($bonus_external_link) { ?>target="_blank" rel="nofollow"
                    <?php } ?>><?php echo esc_html($button_title); ?></a>
            </div>

            <?php if ($offer_detailed_tc) { ?>
                <div class="space-organization-header-button-notice relative" style="margin-top: 5px;">
                    <span class="tc-apply"><?php echo esc_html($custom_popup_title); ?></span>
                    <div class="tc-desc">
                        <?php
                        if ($offer_detailed_tc) {
                            echo wp_kses($offer_detailed_tc, $bonus_allowed_html);
                        }
                        ?>
                    </div>
                </div>
            <?php } ?>

            <?php if ($bonus_button_notice) { ?>

                <div class="space-offers-archive-item-button-notice relative" style="margin-top: 5px;">
                    <a href="<?php the_permalink(); ?>" title="<?php the_title_attribute(); ?>">Detail bonusu</a>
                </div>

            <?php } ?>

        </div>
    </div>
</div>
