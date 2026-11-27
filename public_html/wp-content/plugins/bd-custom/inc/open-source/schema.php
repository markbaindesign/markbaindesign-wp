<?php

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Invalid request, dude!' );
}

/**
 * SoftwareApplication markup for theme and plugin entries, added to Yoast's
 * graph so the page carries one JSON-LD block, not two. Yoast already
 * supplies the WebPage and BreadcrumbList pieces.
 *
 * Only for entries live on wordpress.org: a theme in review has no version,
 * price or download to describe. aggregateRating appears only once someone
 * has rated it. Google needs it (or a review) for a rich result, but a
 * zero rating would be false.
 */
function bd324_open_source_schema_graph( $graph, $context = null ) {
	if ( ! is_singular( 'bd324_open_source' ) ) {
		return $graph;
	}

	$post_id = get_queried_object_id();
	$type    = bd324_get_open_source_type( $post_id );
	$wporg   = bd324_get_open_source_wporg( $post_id, $type );
	if ( ! is_array( $wporg ) || 'listed' !== ( $wporg['state'] ?? '' ) ) {
		return $graph;
	}

	$permalink = get_permalink( $post_id );

	$piece = [
		'@type'               => 'SoftwareApplication',
		'@id'                 => $permalink . '#software',
		'name'                => $wporg['name'] ?: get_the_title( $post_id ),
		'description'         => wp_strip_all_tags( get_the_excerpt( $post_id ) ),
		'url'                 => $permalink,
		'mainEntityOfPage'    => [ '@id' => $permalink ],
		'applicationCategory' => 'theme' === $type ? 'DesignApplication' : 'UtilitiesApplication',
		'operatingSystem'     => 'WordPress',
		'softwareVersion'     => $wporg['version'],
		'downloadUrl'         => $wporg['url'],
		'license'             => 'https://www.gnu.org/licenses/gpl-2.0.html',
		'author'              => [
			'@type' => 'Organization',
			'name'  => 'Bain Design',
			'url'   => home_url( '/' ),
		],
		'offers'              => [
			'@type'         => 'Offer',
			'price'         => '0',
			'priceCurrency' => 'EUR',
		],
	];

	if ( $wporg['last_updated'] ) {
		$piece['dateModified'] = $wporg['last_updated'];
	}

	$image = get_the_post_thumbnail_url( $post_id, 'full' ) ?: ( $wporg['screenshot_url'] ?? '' );
	if ( $image ) {
		$piece['image'] = $image;
	}

	if ( $wporg['num_ratings'] > 0 ) {
		$piece['aggregateRating'] = [
			'@type'       => 'AggregateRating',
			'ratingValue' => $wporg['rating'],
			'ratingCount' => $wporg['num_ratings'],
			'bestRating'  => 5,
			'worstRating' => 1,
		];
	}

	$graph[] = $piece;
	return $graph;
}
add_filter( 'wpseo_schema_graph', 'bd324_open_source_schema_graph', 10, 2 );
