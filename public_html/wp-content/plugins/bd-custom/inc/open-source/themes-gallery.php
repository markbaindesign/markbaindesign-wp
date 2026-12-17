<?php

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Invalid request, dude!' );
}

/**
 * The themes gallery: /open-source/themes/.
 *
 * A second view of the open source archive that lists only the themes. Single
 * entries stay at /open-source/{slug}/, so "themes" is reserved as a slug.
 */

const BD324_THEMES_GALLERY_VAR = 'bd324_themes_gallery';

function bd324_get_themes_gallery_url() {
	return home_url( '/open-source/themes/' );
}

function bd324_is_themes_gallery() {
	return is_post_type_archive( 'bd324_open_source' ) && (bool) get_query_var( BD324_THEMES_GALLERY_VAR );
}

/** 'top' puts the rule above the post type's own /open-source/{slug}/ rule. */
function bd324_add_themes_gallery_rule() {
	add_rewrite_rule(
		'^open-source/themes/?$',
		'index.php?post_type=bd324_open_source&' . BD324_THEMES_GALLERY_VAR . '=1',
		'top'
	);
}
add_action( 'init', 'bd324_add_themes_gallery_rule' );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = BD324_THEMES_GALLERY_VAR;
	return $vars;
} );

/** Use archive-bd324_open_source-themes.php, falling back to the index. */
add_filter( 'archive_template_hierarchy', function ( $templates ) {
	if ( bd324_is_themes_gallery() ) {
		array_unshift( $templates, 'archive-bd324_open_source-themes.php' );
	}
	return $templates;
} );

/** An entry with the slug "themes" would be hidden behind the gallery. */
add_filter( 'wp_unique_post_slug_is_bad_flat_slug', function ( $bad, $slug, $post_type ) {
	return $bad || ( 'bd324_open_source' === $post_type && 'themes' === $slug );
}, 10, 3 );

/**
 * Yoast sees the gallery as the open source archive and would give it that
 * page's canonical, telling search engines to ignore it.
 */
function bd324_themes_gallery_seo_url( $url ) {
	return bd324_is_themes_gallery() ? bd324_get_themes_gallery_url() : $url;
}
add_filter( 'wpseo_canonical', 'bd324_themes_gallery_seo_url' );
add_filter( 'wpseo_opengraph_url', 'bd324_themes_gallery_seo_url' );

function bd324_themes_gallery_seo_title( $title ) {
	return bd324_is_themes_gallery() ? 'Free WordPress themes - ' . get_bloginfo( 'name' ) : $title;
}
add_filter( 'wpseo_title', 'bd324_themes_gallery_seo_title' );
add_filter( 'wpseo_opengraph_title', 'bd324_themes_gallery_seo_title' );

function bd324_themes_gallery_seo_desc( $desc ) {
	return bd324_is_themes_gallery()
		? 'These free WordPress block themes are designed and built by Bain Design. They\'re all GPL, and all made to be changed in the Site Editor.'
		: $desc;
}
add_filter( 'wpseo_metadesc', 'bd324_themes_gallery_seo_desc' );
add_filter( 'wpseo_opengraph_desc', 'bd324_themes_gallery_seo_desc' );

/** Give the gallery its own page and breadcrumb in Yoast's graph. */
add_filter( 'wpseo_schema_webpage', function ( $data ) {
	if ( bd324_is_themes_gallery() ) {
		$url                = bd324_get_themes_gallery_url();
		$data['@id']        = $url;
		$data['url']        = $url;
		$data['name']       = bd324_themes_gallery_seo_title( '' );
		$data['breadcrumb'] = [ '@id' => $url . '#breadcrumb' ];
	}
	return $data;
} );
add_filter( 'wpseo_schema_breadcrumb', function ( $data ) {
	if ( bd324_is_themes_gallery() ) {
		$data['@id'] = bd324_get_themes_gallery_url() . '#breadcrumb';
	}
	return $data;
} );
add_filter( 'wpseo_breadcrumb_links', function ( $links ) {
	if ( bd324_is_themes_gallery() ) {
		$links[] = [
			'url'  => bd324_get_themes_gallery_url(),
			'text' => 'Themes',
		];
	}
	return $links;
} );

/**
 * Add the gallery to the open source sitemap once it has a theme to show;
 * Yoast only lists the index.
 */
add_filter( 'wpseo_sitemap_bd324_open_source_content', function ( $content ) {
	$themes = get_posts( [
		'post_type'      => 'bd324_open_source',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'tax_query'      => [ [ 'taxonomy' => 'open-source-type', 'field' => 'slug', 'terms' => 'theme' ] ],
	] );
	if ( ! $themes ) {
		return $content;
	}
	return $content . sprintf( "<url>\n<loc>%s</loc>\n</url>\n", esc_url( bd324_get_themes_gallery_url() ) );
} );
