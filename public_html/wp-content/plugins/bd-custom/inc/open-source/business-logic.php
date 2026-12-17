<?php

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Invalid request, dude!' );
}

/**
 * Open source entries: wordpress.org themes and plugins, and contributions
 * (Theme Review Team, core). The entry's open-source-type term picks its
 * template; everything wordpress.org knows about a theme or plugin is fetched
 * from its public API rather than typed in, so a release never leaves the
 * page stale.
 */

const BD324_OPEN_SOURCE_TYPES = [ 'theme', 'plugin', 'contribution' ];

/** How long a wordpress.org answer is trusted before asking again. */
const BD324_WPORG_TTL = 12 * HOUR_IN_SECONDS;

/** How long to wait before retrying after wordpress.org failed to answer. */
const BD324_WPORG_RETRY = 30 * MINUTE_IN_SECONDS;

/**
 * Create the three type terms if they are missing. Cheap after the first
 * run: term_exists() is one cached lookup per term.
 */
function bd324_ensure_open_source_types() {
	$names = [
		'theme'        => 'Theme',
		'plugin'       => 'Plugin',
		'contribution' => 'Contribution',
	];
	foreach ( $names as $slug => $name ) {
		if ( ! term_exists( $slug, 'open-source-type' ) ) {
			wp_insert_term( $name, 'open-source-type', [ 'slug' => $slug ] );
		}
	}
}
add_action( 'admin_init', 'bd324_ensure_open_source_types' );

/**
 * The entry's type slug: theme, plugin or contribution. Empty if unset.
 */
function bd324_get_open_source_type( $post_id ) {
	$terms = get_the_terms( $post_id, 'open-source-type' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$slug = $terms[0]->slug;
	return in_array( $slug, BD324_OPEN_SOURCE_TYPES, true ) ? $slug : '';
}

function bd324_get_open_source_data( $post_id ) {
	$type = bd324_get_open_source_type( $post_id );
	$data = [
		'data_base'  => bd324_get_open_source_base_data( $post_id, $type ),
		'data_wporg' => bd324_get_open_source_wporg( $post_id, $type ),
	];
	if ( 'contribution' === $type ) {
		$data['data_reviews'] = bd324_get_open_source_reviews( $post_id );
	}
	if ( is_singular( 'bd324_open_source' ) ) {
		$data['data_meta'] = bd324_get_open_source_meta( $post_id, $type );
	}
	return $data;
}

function bd324_get_open_source_base_data( $post_id, $type = null ) {
	$type          = $type ?? bd324_get_open_source_type( $post_id );
	$post_type_obj = get_post_type_object( 'bd324_open_source' );

	return [
		'ID'                    => $post_id,
		'title'                 => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES ),
		'permalink'             => get_permalink( $post_id ),
		'excerpt'               => get_the_excerpt( $post_id ),
		'type'                  => $type,
		'thumbnail_id'          => get_post_thumbnail_id( $post_id ) ?: 0,
		'breadcrumb_link_label' => $post_type_obj ? $post_type_obj->labels->name : '',
		'breadcrumb_link'       => get_post_type_archive_link( 'bd324_open_source' ),
	];
}

/**
 * The hand-entered fields a single entry needs. Detail view only.
 */
function bd324_get_open_source_meta( $post_id, $type = null ) {
	$type = $type ?? bd324_get_open_source_type( $post_id );

	$meta = [
		'demo_url'   => (string) get_field( 'demo_url', $post_id ),
		'github_url' => (string) get_field( 'github_url', $post_id ),
		'case_study' => null,
	];

	$related = get_field( 'related_case_study', $post_id );
	$related = is_array( $related ) ? reset( $related ) : $related;
	if ( $related && 'publish' === get_post_status( $related ) ) {
		$meta['case_study'] = bd324_get_project_base_data( $related );
	}

	if ( 'theme' === $type ) {
		$variations = get_field( 'variations', $post_id );
		$meta['variations'] = is_array( $variations ) ? array_map( 'intval', $variations ) : [];
	}

	if ( 'contribution' === $type ) {
		$meta['role']             = (string) get_field( 'role', $post_id );
		$meta['contribution_url'] = (string) get_field( 'contribution_url', $post_id );
	}

	return $meta;
}

/**
 * Reviews logged on a contribution entry, newest first.
 *
 * Kept by hand in an ACF repeater: themes.trac answers every automated
 * request, CSV and RSS exports included, with a JavaScript proof-of-work
 * challenge, so the site cannot count them itself.
 */
function bd324_get_open_source_reviews( $post_id ) {
	$rows = get_field( 'reviews', $post_id );
	if ( ! is_array( $rows ) ) {
		return [];
	}

	$reviews = [];
	foreach ( $rows as $row ) {
		if ( empty( $row['theme'] ) ) {
			continue;
		}
		$reviews[] = [
			'theme'       => $row['theme'],
			'ticket_url'  => $row['ticket_url'] ?? '',
			'reviewed_on' => $row['reviewed_on'] ?? '',
		];
	}

	usort( $reviews, fn( $a, $b ) => strcmp( (string) $b['reviewed_on'], (string) $a['reviewed_on'] ) );

	return $reviews;
}

/**
 * wordpress.org data for a theme or plugin entry, plus its listing state.
 *
 * state is 'listed' (live on wordpress.org), 'in-review' (a theme with no
 * listing yet), 'unlisted' (no slug, or wordpress.org does not know it) or
 * 'unavailable' (wordpress.org did not answer and nothing is cached).
 */
function bd324_get_open_source_wporg( $post_id, $type = null ) {
	$type = $type ?? bd324_get_open_source_type( $post_id );
	if ( ! in_array( $type, [ 'theme', 'plugin' ], true ) ) {
		return null;
	}

	$slug   = sanitize_title( (string) get_field( 'wporg_slug', $post_id ) );
	$ticket = (string) get_field( 'review_ticket_url', $post_id );

	$info = $slug ? bd324_get_wporg_info( $type, $slug ) : null;

	if ( is_array( $info ) && ! empty( $info['listed'] ) ) {
		$info['state'] = 'listed';
		return $info;
	}

	if ( 'unavailable' === $info ) {
		return [ 'state' => 'unavailable' ];
	}

	if ( 'theme' === $type && $ticket ) {
		return [
			'state'      => 'in-review',
			'ticket_url' => $ticket,
		];
	}

	return [ 'state' => 'unlisted' ];
}

/**
 * Fetch, normalise and cache one theme or plugin from the wordpress.org API.
 *
 * Returns the normalised array (with listed => false when wordpress.org says
 * it has no such slug), or the string 'unavailable' when wordpress.org did not
 * answer and there is no earlier good copy to fall back on.
 *
 * Every good answer is also kept in an option, so an outage serves the last
 * known figures rather than a blank panel.
 */
function bd324_get_wporg_info( $kind, $slug ) {
	$key    = 'bd324_wporg_' . $kind . '_' . $slug;
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}

	// Once one lookup has failed, do not make the visitor wait for the rest.
	// Those are not cached, so the next page view asks for them.
	static $down = false;
	if ( $down ) {
		$last = get_option( $key . '_last' );
		return is_array( $last ) ? $last : 'unavailable';
	}

	$fresh = bd324_fetch_wporg_info( $kind, $slug );
	$down  = ! is_array( $fresh );

	if ( is_array( $fresh ) ) {
		$listed = ! empty( $fresh['listed'] );
		// Ask again sooner about a theme that may be approved at any time.
		set_transient( $key, $fresh, $listed ? BD324_WPORG_TTL : HOUR_IN_SECONDS );
		if ( $listed ) {
			update_option( $key . '_last', $fresh, false );
		}
		return $fresh;
	}

	// No answer: fall back to the last good copy, and do not ask again for a while.
	$last = get_option( $key . '_last' );
	$back = is_array( $last ) ? $last : 'unavailable';
	set_transient( $key, $back, BD324_WPORG_RETRY );
	return $back;
}

/**
 * One request to api.wordpress.org. Returns the normalised array, or null
 * when the request failed.
 */
function bd324_fetch_wporg_info( $kind, $slug ) {
	if ( 'theme' === $kind ) {
		$url    = 'https://api.wordpress.org/themes/info/1.2/';
		$action = 'theme_information';
		$fields = [
			'active_installs' => 1,
			'downloaded'      => 1,
			'sections'        => 0,
			'tags'            => 0,
		];
	} else {
		$url    = 'https://api.wordpress.org/plugins/info/1.2/';
		$action = 'plugin_information';
		$fields = [
			'active_installs' => 1,
			'downloaded'      => 1,
			'icons'           => 1,
			'banners'         => 1,
			'sections'        => 1,
			'reviews'         => 0,
			'versions'        => 0,
			'contributors'    => 0,
		];
	}

	$response = wp_remote_get(
		add_query_arg(
			[
				'action'  => $action,
				'request' => [
					'slug'   => $slug,
					'fields' => $fields,
				],
			],
			$url
		),
		[ 'timeout' => 3 ]
	);

	if ( is_wp_error( $response ) ) {
		return null;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = json_decode( wp_remote_retrieve_body( $response ), true );

	// wordpress.org answers an unknown slug with 404. Any other error is an
	// outage, not an answer, whatever its body says.
	if ( 404 === $code ) {
		return [ 'listed' => false ];
	}

	if ( 200 !== $code || ! is_array( $body ) || empty( $body['slug'] ) ) {
		return null;
	}

	return bd324_normalise_wporg_info( $kind, $body );
}

/**
 * Turn an API answer into the handful of values the templates use.
 */
function bd324_normalise_wporg_info( $kind, $body ) {
	$slug = $body['slug'];

	$info = [
		'listed'          => true,
		'kind'            => $kind,
		'slug'            => $slug,
		'name'            => wp_strip_all_tags( html_entity_decode( (string) ( $body['name'] ?? '' ), ENT_QUOTES ) ),
		'version'         => wp_strip_all_tags( (string) ( $body['version'] ?? '' ) ),
		'active_installs' => (int) ( $body['active_installs'] ?? 0 ),
		'downloaded'      => (int) ( $body['downloaded'] ?? 0 ),
		// wordpress.org rates out of 100; the site shows stars out of 5.
		'rating'          => isset( $body['rating'] ) ? round( (float) $body['rating'] / 20, 1 ) : 0,
		'num_ratings'     => (int) ( $body['num_ratings'] ?? 0 ),
		'last_updated'    => bd324_wporg_date( $body['last_updated'] ?? '' ),
		'requires'        => (string) ( $body['requires'] ?? '' ),
		'requires_php'    => (string) ( $body['requires_php'] ?? '' ),
		'download_link'   => esc_url_raw( (string) ( $body['download_link'] ?? '' ) ),
		'url'             => 'https://wordpress.org/' . $kind . 's/' . $slug . '/',
	];

	if ( 'theme' === $kind ) {
		$info['screenshot_url'] = bd324_wporg_https( (string) ( $body['screenshot_url'] ?? '' ) );
		$info['preview_url']    = esc_url_raw( (string) ( $body['preview_url'] ?? '' ) );
	} else {
		$icons   = $body['icons'] ?? [];
		$banners = $body['banners'] ?? [];

		$info['tested']    = (string) ( $body['tested'] ?? '' );
		$info['icon']      = esc_url_raw( (string) ( $icons['svg'] ?? $icons['2x'] ?? $icons['1x'] ?? '' ) );
		$info['banner']    = esc_url_raw( (string) ( is_array( $banners ) ? ( $banners['high'] ?? $banners['low'] ?? '' ) : '' ) );
		$info['changelog'] = bd324_parse_wporg_changelog( (string) ( $body['sections']['changelog'] ?? '' ) );
	}

	return $info;
}

/**
 * Split a plugin's changelog section into releases, newest first.
 *
 * wordpress.org renders the readme's "= 1.3.0 =" lines as <h4>, which would
 * sit two levels below the page's h2. Splitting on them lets the template
 * set its own heading level, and show only the latest few.
 *
 * @return array[] Each: version (string), html (sanitised body).
 */
function bd324_parse_wporg_changelog( $html ) {
	$parts = preg_split( '#<h[1-6][^>]*>(.*?)</h[1-6]>#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! $parts || count( $parts ) < 3 ) {
		return [];
	}

	$releases = [];
	// $parts: [preamble, version, body, version, body, ...]
	for ( $i = 1; $i + 1 < count( $parts ); $i += 2 ) {
		$version = trim( wp_strip_all_tags( $parts[ $i ] ) );
		$body    = trim( wp_kses_post( $parts[ $i + 1 ] ) );
		if ( '' !== $version && '' !== $body ) {
			$releases[] = [
				'version' => html_entity_decode( $version, ENT_QUOTES ),
				'html'    => $body,
			];
		}
	}

	return $releases;
}

/**
 * wordpress.org dates come as "2026-11-02" (themes) or
 * "2026-11-26 3:19pm GMT" (plugins). Both become Y-m-d.
 */
function bd324_wporg_date( $value ) {
	$time = $value ? strtotime( (string) $value ) : false;
	return $time ? gmdate( 'Y-m-d', $time ) : '';
}

/** Theme screenshots come protocol-relative ("//ts.w.org/..."). */
function bd324_wporg_https( $url ) {
	if ( str_starts_with( $url, '//' ) ) {
		$url = 'https:' . $url;
	}
	return esc_url_raw( $url );
}

/**
 * Published entries grouped by type, in the index's order: themes, plugins,
 * contributions. Within a type, menu order, then newest first. Entries with
 * no type are left out.
 */
function bd324_get_open_source_by_type() {
	$query = new WP_Query(
		[
			'post_type'      => 'bd324_open_source',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => [
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			],
			'no_found_rows'  => true,
		]
	);

	$groups = array_fill_keys( BD324_OPEN_SOURCE_TYPES, [] );
	foreach ( $query->posts as $post ) {
		$type = bd324_get_open_source_type( $post->ID );
		if ( $type ) {
			$groups[ $type ][] = bd324_get_open_source_data( $post->ID );
		}
	}
	wp_reset_postdata();

	return $groups;
}

/**
 * The figures strip on the index, worked out from grouped entries
 * (bd324_get_open_source_by_type()) so the index makes one query.
 *
 * Themes and plugins count only once they are live on wordpress.org.
 */
function bd324_get_open_source_totals( $groups ) {
	$totals = [
		'themes'          => 0,
		'plugins'         => 0,
		'active_installs' => 0,
		'downloads'       => 0,
		'reviews'         => 0,
	];

	foreach ( [ 'theme' => 'themes', 'plugin' => 'plugins' ] as $type => $count_key ) {
		foreach ( $groups[ $type ] ?? [] as $entry ) {
			$wporg = $entry['data_wporg'] ?? null;
			if ( ! is_array( $wporg ) || empty( $wporg['listed'] ) ) {
				continue;
			}
			++$totals[ $count_key ];
			$totals['active_installs'] += $wporg['active_installs'];
			$totals['downloads']       += $wporg['downloaded'];
		}
	}

	foreach ( $groups['contribution'] ?? [] as $entry ) {
		$totals['reviews'] += count( $entry['data_reviews'] ?? [] );
	}

	return $totals;
}
