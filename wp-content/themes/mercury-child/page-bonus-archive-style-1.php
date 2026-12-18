<?php
/*
Template Name: Bonusy nove
*/
?>
<?php get_header(); ?>

<!-- Title Box Start -->

<div class="space-archive-title-box box-100 relative">
    <div class="space-archive-title-box-ins space-page-wrapper relative">
        <div class="space-archive-title-box-h1 relative">
            <h1><?php the_title(); ?></h1>

            <!-- Breadcrumbs Start -->

            <?php get_template_part('/theme-parts/breadcrumbs'); ?>

            <!-- Breadcrumbs End -->
        </div>
    </div>
</div>

<!-- Title Box End -->

<!-- Archive Section Start -->


<div class="space-archive-section box-100 relative" style="transform: none;">
    <div class="space-archive-section-ins space-page-wrapper relative" style="transform: none; padding-bottom:0;">

        <div class="space-sidebar-section box-25 left relative bonuses-category-box ">

            <div class="mobile-filter-toggle">
                <button id="openFilterSidebar"><?php esc_html_e('Filtrácia', 'mercury'); ?></button>
            </div>

            <div id="mobileFilterSidebar">
                <div class="mobile-filter-header">
                    <button id="closeFilterSidebar">×</button>
                </div>
                <div class="mobile-filter-content">
                    <?php
                    $current_page_id = get_the_ID();
                    $page_data = get_page(get_the_ID());

                    if (get_theme_mod('mercury_category_navigation_bonuses')) {
                        $args = array(
                            'hide_empty' => 1,
                            'type' => 'bonus',
                            'orderby' => 'name',
                            'taxonomy' => 'bonus-category',
                            'order' => 'ASC'
                        );
                        $categories = get_categories($args);

                        if ($categories) {
                    ?>
                            <div class="space-categories-list-box relative" id="bonus-category-box">

                                <div class="space-block-title relative"> <span>Kategórie</span></div>

                                <ul class="space-categories-title">

                                    <?php
                                    $index = 0;
                                    foreach ($categories as $category) {
                                        echo '<li>
                    <a href="' . esc_url(get_term_link($category->slug, 'bonus-category')) . '" title="' . esc_attr($category->name) . '">' . esc_html($category->name) . '</a>
                  </li>';
                                        $index++;
                                    }
                                    ?>
                                </ul>
                            </div>


                    <?php }
                    }
                    ?>

                    <?php
                    $current_page_id = get_the_ID();
                    $page_data = get_page($current_page_id);

                    if (get_theme_mod('mercury_category_navigation_bonuses')) {

                        $args_vyuziti = array(
                            'hide_empty' => 1,
                            'type' => 'bonus',
                            'orderby' => 'name',
                            'taxonomy' => 'vyuziti',
                            'order' => 'ASC'
                        );
                        $vyuziti_terms = get_categories($args_vyuziti);

                        if ($vyuziti_terms) {
                    ?>
                            <div class="space-categories-list-box relative" id="vyuziti-box">
                                <div class="space-block-title relative"> <span>Využitie</span></div>

                                <ul class="space-categories-title">

                                    <?php
                                    $index = 0;
                                    foreach ($vyuziti_terms as $term) {
                                        echo '<li >';
                                        echo '<a href="' . esc_url(get_term_link($term)) . '" title="' . esc_attr($term->name) . '">';
                                        echo esc_html($term->name);
                                        echo '</a>';
                                        echo '</li>';
                                        $index++;
                                    }
                                    ?>
                                </ul>
                            </div>

                    <?php
                        }
                    }
                    ?>

                    <?php
                    if (get_theme_mod('mercury_category_navigation_bonuses')) {

                        $bonus_ids = get_posts(array(
                            'post_type'      => 'bonus',
                            'post_status'    => 'publish',
                            'fields'         => 'ids',
                            'posts_per_page' => -1,
                        ));

                        if (!empty($bonus_ids)) {
                            $terms = get_terms(array(
                                'taxonomy'    => 'casino-bonus',
                                'hide_empty'  => true,
                                'orderby'     => 'name',
                                'order'       => 'ASC',
                                'object_ids'  => $bonus_ids,
                                'pad_counts'  => false,
                            ));
                        } else {
                            $terms = array();
                        }

                        if (!is_wp_error($terms) && !empty($terms)) {
                            $casino_ids = get_posts(array(
                                'post_type'      => 'casino',
                                'post_status'    => array('publish'),
                                'fields'         => 'ids',
                                'posts_per_page' => -1,
                            ));

                            $valid_casino_slugs = array();
                            foreach ($casino_ids as $cid) {
                                $valid_casino_slugs[] = (string) get_post_field('post_name', $cid);
                            }

                            $terms = array_values(array_filter($terms, function ($t) use ($valid_casino_slugs) {
                                return in_array($t->slug, $valid_casino_slugs, true);
                            }));
                        }

                        if (!is_wp_error($terms) && !empty($terms)) :
                            $current_tax = get_queried_object();
                    ?>
                            <div class="space-categories-list-box relative">
                                <div class="space-block-title relative"><span>Kasíno</span></div>

                                <ul class="space-categories-title">
                                    <?php foreach ($terms as $term) :
                                        $is_active = (isset($current_tax->term_id) && (int)$current_tax->term_id === (int)$term->term_id);
                                        if ($is_active) : ?>
                                            <li class="active"><?php echo esc_html($term->name); ?></li>
                                        <?php else : ?>
                                            <li>
                                                <a href="<?php echo esc_url(get_term_link($term)); ?>"
                                                    title="<?php echo esc_attr($term->name); ?>">
                                                    <?php echo esc_html($term->name); ?>
                                                </a>
                                            </li>
                                    <?php endif;
                                    endforeach; ?>
                                </ul>
                            </div>
                    <?php
                        endif;
                    }
                    ?>
                </div>
            </div>


            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const openBtn = document.getElementById('openFilterSidebar');
                    const closeBtn = document.getElementById('closeFilterSidebar');
                    const sidebar = document.getElementById('mobileFilterSidebar');

                    if (openBtn && closeBtn && sidebar) {
                        openBtn.addEventListener('click', function() {
                            sidebar.classList.add('active');
                        });

                        closeBtn.addEventListener('click', function() {
                            sidebar.classList.remove('active');
                        });
                    }
                });
            </script>
        </div>

        <div class="space-content-section box-75 right relative">
            <div class="space-offers-archive-items box-100 relative ">

                <?php
                $paged = (get_query_var('paged')) ? absint(get_query_var('paged')) : 1;
                $posts_per_page = 16;

                $args = array(
                    'post_type' => 'bonus',
                    'posts_per_page' => -1,
                    'tax_query' => array(
                        array(
                            'taxonomy' => 'bonus-category',
                            'field'    => 'term_id',
                            'terms'    => array(266),
                            'operator' => 'NOT IN',
                        ),
                    ),
                );

                $all_posts = new WP_Query($args);

                $top_posts = [];
                $normal_posts = [];

                if ($all_posts->have_posts()) {
                    while ($all_posts->have_posts()) {
                        $all_posts->the_post();
                        if (get_field('top_bonus')) {
                            $top_posts[] = $post;
                        } else {
                            $normal_posts[] = $post;
                        }
                    }
                    wp_reset_postdata();
                }

                $sorted_posts = array_merge($top_posts, $normal_posts);

                $total_posts = count($sorted_posts);
                $offset = ($paged - 1) * $posts_per_page;
                $paged_posts = array_slice($sorted_posts, $offset, $posts_per_page);

                if (!empty($paged_posts)) :
                    foreach ($paged_posts as $post) {
                        setup_postdata($post);
                        get_template_part('/aces/bonus-item-new');
                    }
                    wp_reset_postdata();
                ?>

                    <!-- Archive Navigation Start -->

                    <div class="space-archive-navigation box-100 relative">
                        <nav class="navigation pagination">
                            <div class="nav-links">
                                <?php
                                $total_pages = ceil($total_posts / $posts_per_page);

                                $links = paginate_links(array(
                                    'current'   => $paged,
                                    'total'     => $total_pages,
                                    'end_size'  => 2,
                                    'prev_text' => esc_html__('&laquo;', 'mercury'),
                                    'next_text' => esc_html__('&raquo;', 'mercury'),
                                    'type'      => 'array',
                                ));

                                if (! empty($links)) {
                                    echo implode("\n", $links);
                                }
                                ?>
                            </div>
                        </nav>
                    </div>


                    <!-- Archive Navigation End -->

                <?php else : ?>


                    <!-- Posts not found Start -->

                    <div class="space-page-content-wrap relative">
                        <div class="space-page-content page-template box-100 relative">
                            <h2><?php esc_html_e('Posts not found', 'mercury'); ?></h2>
                            <p>
                                <?php esc_html_e('No posts has been found. Please return to the homepage.', 'mercury'); ?>
                            </p>
                        </div>
                    </div>

                    <!-- Posts not found End -->

                <?php
                    wp_reset_postdata();
                endif;
                ?>

            </div>

        </div>
    </div>
</div>

<div class="space-archive-section box-100 relative" style="transform: none;">
    <div class="space-archive-section-ins space-page-wrapper relative" style="transform: none;">

        <div class="space-sidebar-section box-100 left relative">
            <?php
            $page_content = $page_data->post_content;

            if (! $paged || $paged < 2) {

                $page_loop = new WP_Query(array(
                    'page_id' => $current_page_id
                ));

                if ($page_loop->have_posts()) :
                    while ($page_loop->have_posts()) : $page_loop->the_post(); ?>

                        <div class="space-taxonomy-description box-100 relative" style="margin-top: 0;">
                            <div class="space-page-content case-15 relative">

                                <?php
                                the_content();
                                wp_link_pages(array(
                                    'before'      => '<div class="clear"></div><div class="page-links">' . esc_html__('Pages:', 'mercury'),
                                    'after'       => '</div>',
                                    'link_before' => '<span class="page-number">',
                                    'link_after'  => '</span>',
                                ));
                                ?>

                            </div>
                        </div>

            <?php
                    endwhile;
                    wp_reset_postdata();
                endif;
            }
            ?>
        </div>

    </div>
</div>

<!-- Archive Section End -->

<?php get_footer(); ?>