<?php

if (!defined('ABSPATH')) {
    die('Invalid request, dude!');
}

/**
 * If ACF not installed, return
 */
if (!class_exists('ACF')) {
    return;
}

/**
 * Local JSON
 */

/**
 * Custom Save Point for ACF Local JSON
 */
function BD092_acf_json_save_point($path)
{
    return BD092__PLUGIN_DIR . '/acf-json/';
}
add_filter('acf/settings/save_json/key=group_5be07d58217fd', 'BD092_acf_json_save_point'); // "Projects"
add_filter('acf/settings/save_json/key=group_68fa5cdda7847', 'BD092_acf_json_save_point'); // "Clients"
add_filter('acf/settings/save_json/key=group_68fb299ce1b4a', 'BD092_acf_json_save_point'); // "Testimonials"
add_filter('acf/settings/save_json/key=group_portfolio_order', 'BD092_acf_json_save_point'); // "Portfolio Ordering"
add_filter('acf/settings/save_json/key=group_bd324_open_source', 'BD092_acf_json_save_point'); // "Open source entry"
add_filter('acf/settings/save_json/key=group_bd324_open_source_index', 'BD092_acf_json_save_point'); // "Open source index"
/**
 * Custom Load Point for ACF Local JSON
 */
function BD092_acf_json_load_point($paths)
{
    // Remove the original path (optional).
    // unset($paths[0]);

    // Append the new path and return it.
    $paths[] = BD092__PLUGIN_DIR . '/acf-json/';

    return $paths;
}
add_filter('acf/settings/load_json', 'BD092_acf_json_load_point');

add_action('acf/init', 'my_acf_op_init');
function my_acf_op_init()
{

    // Check function exists.
    if (function_exists('acf_add_options_page')) {

        // Register options page.
        $option_page = acf_add_options_page(array(
           'page_title'      => __('BD Settings'),
           'menu_title'      => __('BD Settings'),
           'menu_slug'       => 'bd-settings',
           'capability'      => 'edit_posts',
           'parent_slug'     => 'options-general.php',
           'redirect'        => false
        ));
    }
}

/**
 * Drop the project being edited from its own "Related projects" chooser.
 *
 * Targeted by field key, not name: "related_projects" is also the name of a
 * field on the Clients and Testimonials groups, and those point at a different
 * post type, so the post being edited can never appear in them anyway.
 *
 * @param array      $args    WP_Query args for the chooser's results.
 * @param array      $field   The field being queried.
 * @param int|string $post_id The post the field is attached to. ACF passes
 *                            strings such as "options" or "term_42" for
 *                            non-post contexts, hence the numeric check.
 * @return array
 */
function BD092_acf_exclude_self_from_related_projects($args, $field, $post_id)
{
    if (is_numeric($post_id)) {
        $excluded             = isset($args['post__not_in']) ? (array) $args['post__not_in'] : array();
        $excluded[]           = (int) $post_id;
        $args['post__not_in'] = $excluded;
    }

    return $args;
}
add_filter('acf/fields/relationship/query/key=field_bain_proj_related', 'BD092_acf_exclude_self_from_related_projects', 10, 3);

/**
 * Hand ACF a Google Maps API key, if one has been defined.
 *
 * The Clients group's "Client Location" field is an ACF google_map, and that
 * field cannot render its map or geocode an address without a Maps JavaScript
 * API key. Nothing registered one, which is why the field has never worked and
 * why no client has a location stored (BD-191).
 *
 * Define BD092__GOOGLE_MAPS_API_KEY in wp-config.php on each environment. It
 * deliberately is not committed: the key belongs in config, not in the repo,
 * and it should be restricted by HTTP referrer in the Google Cloud console.
 */
function BD092_acf_google_map_api_key($api)
{
    if (defined('BD092__GOOGLE_MAPS_API_KEY') && BD092__GOOGLE_MAPS_API_KEY) {
        $api['key'] = BD092__GOOGLE_MAPS_API_KEY;
    }

    return $api;
}
add_filter('acf/fields/google_map/api', 'BD092_acf_google_map_api_key');

/**
 * Tell an editor why the map is blank, rather than leaving them guessing.
 */
function BD092_acf_google_map_notice()
{
    if (defined('BD092__GOOGLE_MAPS_API_KEY') && BD092__GOOGLE_MAPS_API_KEY) {
        return;
    }

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || 'bd324_clients' !== $screen->post_type) {
        return;
    }

    echo '<div class="notice notice-warning"><p>'
        . esc_html__('Client Location needs a Google Maps API key. Define BD092__GOOGLE_MAPS_API_KEY in wp-config.php.', 'bd-custom')
        . '</p></div>';
}
add_action('admin_notices', 'BD092_acf_google_map_notice');
