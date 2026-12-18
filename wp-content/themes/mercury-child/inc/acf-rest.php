<?php
add_filter('acf/load_field_groups', function ($field_groups) {
    foreach ($field_groups as &$group) {
        $group['show_in_rest'] = 1;
    }
    return $field_groups;
}, 99);

function casino_rest_post_types()
{
    return array('casino-kalendar', 'casino', 'game', 'bonus', 'post', 'page');
}

function casino_rest_switched_types($add = null)
{
    static $switched = array();
    if ($add) {
        $switched[] = $add;
    }
    return $switched;
}

add_filter('register_post_type_args', function ($args, $post_type) {
    if (in_array($post_type, casino_rest_post_types(), true) && empty($args['show_in_rest'])) {
        $args['show_in_rest'] = true;
        casino_rest_switched_types($post_type);
    }
    return $args;
}, 99, 2);

add_filter('register_taxonomy_args', function ($args, $taxonomy, $object_type) {
    if (array_intersect((array) $object_type, casino_rest_post_types()) && empty($args['show_in_rest'])) {
        $args['show_in_rest'] = true;
    }
    return $args;
}, 99, 3);

add_filter('use_block_editor_for_post_type', function ($use_block_editor, $post_type) {
    return in_array($post_type, casino_rest_switched_types(), true) ? false : $use_block_editor;
}, 99, 2);

add_action('rest_api_init', function () {
    if (! function_exists('acf_get_options_pages')) {
        return;
    }
    register_rest_route('casino/v1', '/options', array(
        'methods'             => WP_REST_Server::READABLE,
        'permission_callback' => function () {
            return current_user_can('edit_posts');
        },
        'callback'            => function (WP_REST_Request $request) {
            $format = 'standard' === $request->get_param('acf_format') ? 'standard' : 'light';
            $out    = array();

            foreach ((array) acf_get_options_pages() as $page) {
                $post_id = ! empty($page['post_id']) ? $page['post_id'] : 'options';
                $data    = array();

                foreach (acf_get_field_groups(array('options_page' => $page['menu_slug'])) as $group) {
                    foreach ((array) acf_get_fields($group) as $field) {
                        if (empty($field['name'])) {
                            continue;
                        }
                        $value = acf_get_value($post_id, $field);
                        $data[$field['name']] = function_exists('acf_format_value_for_rest')
                            ? acf_format_value_for_rest($value, $post_id, $field, $format)
                            : acf_format_value($value, $post_id, $field);
                    }
                }
                $out[$page['menu_slug']] = (object) $data;
            }

            return rest_ensure_response($out);
        },
    ));
});
