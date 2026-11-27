<?php

if (!defined('ABSPATH')) {
    die('Invalid request.');
}

function bd324_register_all_post_types_and_taxonomies()
{
    // Register Post Types
    bd324_register_post_type('bd324_clients', [
        'name' => 'Clients',
        'singular_name' => 'Client',
        'plural_name' => 'Clients',
        'menu_icon' => 'dashicons-businessperson',
        'menu_name' => 'Clients',
        'rewrite_slug' => 'clients',
        'menu_position' => 5
    ]);

    bd324_register_post_type('bd324_projects', [
        'name' => 'Projects',
        'singular_name' => 'Case Study',
        'plural_name' => 'Case Studies',
        'menu_name' => 'Projects',
        'menu_icon' => 'dashicons-portfolio',
        'menu_position' => 5,
        'rewrite_slug' => 'case-studies'
    ]);

    bd324_register_post_type('bd324_testimonials', [
        'name' => 'Client Testimonials',
        'singular_name' => 'Client Testimonial',
        'plural_name' => 'Client Testimonials',
        'menu_icon' => 'dashicons-format-quote',
        'menu_name' => 'Testimonials',
        'rewrite_slug' => 'testimonials',
        'menu_position' => 5
    ]);

    bd324_register_post_type('bd324_services', [
        'name'          => 'Services',
        'singular_name' => 'Service',
        'plural_name'   => 'Services',
        'menu_name'     => 'Services',
        'menu_icon'     => 'dashicons-hammer',
        'menu_position' => 5,
        'rewrite_slug'  => 'services',
        'hierarchical'  => true,
        'has_archive'   => true,
    ]);

    bd324_register_post_type('bd324_tools', [
        'name'          => 'Tools',
        'singular_name' => 'Tool',
        'plural_name'   => 'Tools',
        'menu_name'     => 'Tools Timeline',
        'menu_icon'     => 'dashicons-admin-tools',
        'menu_position' => 5,
        'rewrite_slug'  => 'tools',
        'has_archive'   => true,
    ]);

    bd324_register_post_type('bd324_open_source', [
        'name'          => 'Open Source',
        'singular_name' => 'Open Source Entry',
        'plural_name'   => 'Open Source',
        'menu_name'     => 'Open Source',
        'menu_icon'     => 'dashicons-wordpress',
        'menu_position' => 5,
        'rewrite_slug'  => 'open-source',
        'has_archive'   => true,
        'supports'      => ['title', 'editor', 'thumbnail', 'excerpt', 'page-attributes'],
    ]);

    // Register Taxonomies

    // Picks an open source entry's single template. Not public: the index
    // groups by type itself, so there are no type archives to serve.
    bd324_register_taxonomy('open-source-type', ['bd324_open_source'], [
        'singular_name'     => 'Type',
        'plural_name'       => 'Types',
        'menu_name'         => 'Types',
        'rewrite_slug'      => 'open-source-type',
        'public'            => false,
        'show_tagcloud'     => false,
        'show_in_nav_menus' => false,
    ]);

    bd324_register_taxonomy('client-industry', ['bd324_clients'], [
        'singular_name' => 'Client Industry',
        'plural_name' => 'Client Industries',
        'menu_name' => 'Client Industries'
    ]);

    bd324_register_taxonomy('project-category-service', ['bd324_projects'], [
        'singular_name' => 'Service',
        'plural_name' => 'Services',
        'menu_name' => 'Services',
        'rewrite_slug' => 'project-category/service'
    ]);

    bd324_register_taxonomy('project-category-tool', ['bd324_projects'], [
        'singular_name' => 'Tool or Library',
        'plural_name' => 'Tools & Libraries',
        'menu_name' => 'Tools & Libraries',
        'rewrite_slug' => 'project-category/tool'
    ]);

    bd324_register_taxonomy('project-category-tech-stack', ['bd324_projects'], [
        'singular_name' => 'Tech Stack',
        'plural_name' => 'Tech Stack',
        'menu_name' => 'Tech Stack',
        'rewrite_slug' => 'project-category/tech-stack'
    ]);

    bd324_register_taxonomy('project-category-profile', ['bd324_projects'], [
        'singular_name' => 'Profile',
        'plural_name' => 'Profiles',
        'menu_name' => 'Profiles',
        'rewrite_slug' => 'project-category/profile'
    ]);

    bd324_register_taxonomy('tool-category', ['bd324_tools'], [
        'singular_name' => 'Tool Category',
        'plural_name' => 'Tool Categories',
        'menu_name' => 'Categories',
        'rewrite_slug' => 'tool-category'
    ]);
}

add_action('init', 'bd324_register_all_post_types_and_taxonomies', 0);
