<?php
/**
 * Keep empty client profiles out of search engines (BD-194).
 *
 * Most client records hold a name and an industry and nothing else. Their
 * pages stay open to visitors and linked from /clients/, but carry noindex and
 * are left out of Yoast's sitemap. Worked out on each request from the content
 * itself, so a profile becomes indexable as soon as it has something to read.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Whether a client has anything written up: a case study, a testimonial or a
 * description. single-bd324_clients.php shows its empty state on the same test.
 */
function bd324_client_has_write_up( $client_id ) {
	return '' !== trim( (string) get_post_field( 'post_content', $client_id ) )
		|| ! empty( bd324_get_client_testimonials( $client_id ) )
		|| ! empty( bd324_get_projects_by_client( $client_id ) );
}

add_filter( 'wpseo_robots_array', function ( $robots ) {
	if ( is_singular( 'bd324_clients' ) && ! bd324_client_has_write_up( get_queried_object_id() ) ) {
		$robots['index'] = 'noindex';
	}
	return $robots;
} );

add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $excluded ) {
	$clients = get_posts( array(
		'post_type'      => 'bd324_clients',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );

	foreach ( $clients as $client_id ) {
		if ( ! bd324_client_has_write_up( $client_id ) ) {
			$excluded[] = $client_id;
		}
	}
	return $excluded;
} );
