<?php
/**
 * Single open source entry. The entry's open-source-type term picks the
 * template: templates/open-source/single-{theme,plugin,contribution}.php.
 * An entry with no type renders as a contribution, which needs no
 * wordpress.org data.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

while ( have_posts() ) :
	the_post();

	$entry = function_exists( 'bd324_get_open_source_data' ) ? bd324_get_open_source_data( get_the_ID() ) : null;
	if ( $entry ) {
		$type = $entry['data_base']['type'] ?: 'contribution';
		get_template_part( 'templates/open-source/single', $type, array( 'entry' => $entry ) );
	}

endwhile;

get_footer();
