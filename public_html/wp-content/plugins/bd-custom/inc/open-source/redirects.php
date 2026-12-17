<?php

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Invalid request, dude!' );
}

/**
 * 301s from the pages that came before the open source section.
 *
 * Shipped themes carry these addresses as their Theme URI, so each redirect
 * starts only once its new page is published. Until then the old page keeps
 * answering, whichever order the code and the content arrive in.
 */

/** Old path => entry slug, or '' for the open source index. */
const BD324_OPEN_SOURCE_REDIRECTS = [
	'ink-slip'            => 'ink-slip',
	'contents-may-differ' => 'contents-may-differ',
	'hidden-income'       => 'hidden-income',
	'work/wordpress-plugin-development/open-source-contributions' => '',
];

/**
 * A published entry's address by slug, or '' if it is not published.
 */
function bd324_get_open_source_url( $slug ) {
	$entry = get_page_by_path( $slug, OBJECT, 'bd324_open_source' );
	return $entry && 'publish' === $entry->post_status ? get_permalink( $entry ) : '';
}

/**
 * Where an old path goes now, or '' to leave it alone.
 */
function bd324_get_open_source_redirect( $path ) {
	$path = strtolower( trim( $path, '/' ) );
	if ( ! isset( BD324_OPEN_SOURCE_REDIRECTS[ $path ] ) ) {
		return '';
	}

	$slug = BD324_OPEN_SOURCE_REDIRECTS[ $path ];
	if ( $slug ) {
		return bd324_get_open_source_url( $slug );
	}

	// The index replaces the old contributions page once it has something on it.
	$published = wp_count_posts( 'bd324_open_source' )->publish ?? 0;
	return $published ? get_post_type_archive_link( 'bd324_open_source' ) : '';
}

/** Priority 1: ahead of redirect_canonical(), which guesses at 404s. */
function bd324_redirect_old_open_source_pages() {
	if ( is_preview() ) {
		return;
	}

	global $wp;
	$target = bd324_get_open_source_redirect( (string) $wp->request );
	if ( $target ) {
		wp_safe_redirect( $target, 301, 'bd324_open_source' );
		exit;
	}
}
add_action( 'template_redirect', 'bd324_redirect_old_open_source_pages', 1 );
