<?php
/**
 * Render helpers for the open source section (bd324_open_source).
 *
 * Data comes from bd-custom's bd324_get_open_source_* functions; these only
 * turn it into markup. Shared by the three single templates
 * (templates/open-source/single-{theme,plugin,contribution}.php) and the
 * archive.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Figures for a theme or plugin, as label => value. Zero and empty values
 * are left out: "0 active installs" or five empty stars says nothing useful.
 *
 * @param array  $wporg   The entry's data_wporg (state 'listed').
 * @param string $context 'panel' (single page) or 'card' (index card, fewer rows).
 * @return array<string,string>
 */
function bain_os_figures( $wporg, $context = 'panel' ) {
	if ( ! is_array( $wporg ) || 'listed' !== ( $wporg['state'] ?? '' ) ) {
		return array();
	}

	$rows = array();

	if ( $wporg['version'] ) {
		$rows['version'] = $wporg['version'];
	}
	if ( $wporg['downloaded'] > 0 ) {
		$rows['downloads'] = number_format_i18n( $wporg['downloaded'] );
	}
	// Active installs are not shown anywhere for now (Mark, 2026-11-27): the
	// numbers are too small to help. $wporg['active_installs'] is still fetched;
	// wordpress.org reports it in bands (10, 100, 1000…), shown as "10+".
	if ( $wporg['num_ratings'] > 0 ) {
		$rows['rating'] = sprintf(
			/* translators: 1: rating out of 5, 2: number of ratings. */
			_n( '%1$s / 5 from %2$s rating', '%1$s / 5 from %2$s ratings', $wporg['num_ratings'], 'bain-design-theme' ),
			number_format_i18n( $wporg['rating'], 1 ),
			number_format_i18n( $wporg['num_ratings'] )
		);
	}

	if ( 'card' === $context ) {
		return $rows;
	}

	$requires = array_filter( array(
		$wporg['requires'] ? 'WordPress ' . $wporg['requires'] : '',
		$wporg['requires_php'] ? 'PHP ' . $wporg['requires_php'] : '',
	) );
	if ( $requires ) {
		$rows['requires'] = implode( ' · ', $requires );
	}
	if ( ! empty( $wporg['tested'] ) ) {
		$rows['tested up to'] = 'WordPress ' . $wporg['tested'];
	}
	if ( $wporg['last_updated'] ) {
		$rows['updated'] = date_i18n( 'j F Y', strtotime( $wporg['last_updated'] ) );
	}
	$rows['licence'] = 'GPLv2';

	return $rows;
}

/**
 * The spec panel: the entry's live figures, or a line saying why there are none.
 */
function bain_os_spec_panel( $wporg ) {
	$state = is_array( $wporg ) ? ( $wporg['state'] ?? '' ) : '';
	if ( ! in_array( $state, array( 'listed', 'in-review', 'unavailable' ), true ) ) {
		return;
	}
	?>
	<div class="os-spec">
		<?php if ( 'listed' === $state ) : ?>
			<dl class="os-spec__list">
				<?php foreach ( bain_os_figures( $wporg ) as $label => $value ) : ?>
				<div class="os-spec__row">
					<dt class="os-spec__label"><?php bain_meta_bracket( $label ); ?></dt>
					<dd class="os-spec__value"><?php echo esc_html( $value ); ?></dd>
				</div>
				<?php endforeach; ?>
			</dl>
			<p class="os-spec__source">
				<?php esc_html_e( 'Live from wordpress.org', 'bain-design-theme' ); ?>
			</p>
		<?php elseif ( 'in-review' === $state ) : ?>
			<p class="os-spec__status">
				<?php bain_meta_bracket( __( 'in review', 'bain-design-theme' ) ); ?>
				<?php esc_html_e( 'This theme is in the wordpress.org review queue. The download goes live once it passes.', 'bain-design-theme' ); ?>
			</p>
			<a class="os-spec__ticket" href="<?php echo esc_url( $wporg['ticket_url'] ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Follow the review ticket', 'bain-design-theme' ); ?> <span aria-hidden="true">↗</span>
			</a>
		<?php elseif ( 'unavailable' === $state ) : ?>
			<p class="os-spec__status">
				<?php esc_html_e( "wordpress.org isn't answering right now, so the live figures are missing. They should be back shortly.", 'bain-design-theme' ); ?>
			</p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Download, demo and source buttons. Download appears only once the entry is
 * live on wordpress.org; a theme's demo falls back to its wordpress.org preview.
 *
 * @param array $wporg The entry's data_wporg, or null.
 * @param array $meta  The entry's data_meta.
 */
function bain_os_actions( $wporg, $meta ) {
	$listed = is_array( $wporg ) && 'listed' === ( $wporg['state'] ?? '' );
	$demo   = $meta['demo_url'] ?? '';
	if ( ! $demo && $listed ) {
		$demo = $wporg['preview_url'] ?? '';
	}
	$github = $meta['github_url'] ?? '';

	if ( ! $listed && ! $demo && ! $github ) {
		return;
	}
	?>
	<div class="os-actions">
		<?php
		if ( $listed ) {
			bain_button( __( 'Download from wordpress.org', 'bain-design-theme' ), $wporg['url'], array( 'variant' => 'terracotta', 'external' => true ) );
		}
		if ( $demo ) {
			bain_button( __( 'Live demo', 'bain-design-theme' ), $demo, array( 'external' => true ) );
		}
		if ( $github ) {
			bain_button( __( 'Source on GitHub', 'bain-design-theme' ), $github, array( 'variant' => 'ghost', 'external' => true ) );
		}
		?>
	</div>
	<?php
}

/**
 * Numbered section heading, in the same shape as the case studies'.
 */
function bain_os_section_head( $num, $label, $id = '' ) {
	?>
	<header class="os-section__head">
		<span class="os-section__num" aria-hidden="true"><?php echo esc_html( $num ); ?> /</span>
		<h2 class="os-section__label"<?php echo $id ? ' id="' . esc_attr( $id ) . '"' : ''; ?>><?php echo esc_html( $label ); ?></h2>
	</header>
	<?php
}

/**
 * Breadcrumb and title band shared by every single entry.
 *
 * @param array  $base    The entry's data_base.
 * @param string $eyebrow Bracketed label above the title.
 */
function bain_os_single_header( $base, $eyebrow ) {
	bain_breadcrumb( array(
		array( 'label' => 'open-source', 'url' => $base['breadcrumb_link'] ),
		array( 'label' => $base['title'] ),
	) );
	?>
	<header class="os-hero">
		<div class="bain-wrap">
			<?php bain_meta_bracket( $eyebrow ); ?>
			<h1 class="os-hero__title"><?php echo esc_html( $base['title'] ); ?><span class="os-hero__dot" aria-hidden="true">.</span></h1>
			<?php if ( $base['excerpt'] ) : ?>
				<p class="os-hero__tagline"><?php echo esc_html( $base['excerpt'] ); ?></p>
			<?php endif; ?>
		</div>
	</header>
	<?php
}

/**
 * The related case study card, if one is set.
 */
function bain_os_case_study( $meta, $num ) {
	$cs = $meta['case_study'] ?? null;
	if ( ! $cs ) {
		return;
	}
	?>
	<section class="os-section">
		<div class="bain-wrap">
			<?php bain_os_section_head( $num, __( 'Where it came from', 'bain-design-theme' ) ); ?>
			<a class="os-case" href="<?php echo esc_url( $cs['permalink'] ); ?>">
				<?php bain_meta_bracket( __( 'case study', 'bain-design-theme' ) ); ?>
				<span class="os-case__title"><?php echo esc_html( html_entity_decode( $cs['title'], ENT_QUOTES ) ); ?></span>
				<span class="os-case__link"><?php esc_html_e( 'read the case study', 'bain-design-theme' ); ?> <span aria-hidden="true">→</span></span>
			</a>
		</div>
	</section>
	<?php
}

/**
 * The closing call to action, shared by every open source page.
 */
function bain_os_cta() {
	$theme_dev  = home_url( '/services/development/wordpress/theme-development/' );
	$plugin_dev = home_url( '/services/development/wordpress/plugin-development/' );
	?>
	<section class="os-cta">
		<div class="bain-wrap os-cta__inner">
			<h2 class="os-cta__title"><?php esc_html_e( 'Want one made for you?', 'bain-design-theme' ); ?></h2>
			<p class="os-cta__text">
				<?php
				printf(
					/* translators: 1: theme development link, 2: plugin development link. */
					wp_kses( __( 'I build themes and plugins for clients too, designed around their own content and brand. Have a look at %1$s and %2$s.', 'bain-design-theme' ), array() ),
					'<a href="' . esc_url( $theme_dev ) . '">' . esc_html__( 'theme development', 'bain-design-theme' ) . '</a>',
					'<a href="' . esc_url( $plugin_dev ) . '">' . esc_html__( 'plugin development', 'bain-design-theme' ) . '</a>'
				);
				?>
			</p>
			<?php bain_button( __( 'Talk to me about a build', 'bain-design-theme' ), home_url( '/contact/' ) ); ?>
		</div>
	</section>
	<?php
}

/**
 * One card on the index or the themes gallery.
 *
 * @param array $entry A bd324_get_open_source_data() result.
 * @param array $args  heading: tag for the title, 'h2' or 'h3' (default).
 *                     demo: also link a theme's live demo.
 */
function bain_os_card( $entry, $args = array() ) {
	$tag   = 'h2' === ( $args['heading'] ?? '' ) ? 'h2' : 'h3';
	$base  = $entry['data_base'];
	$wporg = $entry['data_wporg'] ?? null;
	$type  = $base['type'];
	$state = is_array( $wporg ) ? ( $wporg['state'] ?? '' ) : '';

	$image_html = '';
	if ( 'theme' === $type ) {
		if ( $base['thumbnail_id'] ) {
			$image_html = wp_get_attachment_image( $base['thumbnail_id'], 'large', false, array( 'class' => 'os-card__img', 'alt' => '' ) );
		} elseif ( ! empty( $wporg['screenshot_url'] ) ) {
			$image_html = sprintf( '<img class="os-card__img" src="%s" alt="" width="1200" height="900" loading="lazy">', esc_url( $wporg['screenshot_url'] ) );
		}
	} elseif ( 'plugin' === $type && ! empty( $wporg['banner'] ) ) {
		$image_html = sprintf( '<img class="os-card__img os-card__img--banner" src="%s" alt="" width="1544" height="500" loading="lazy">', esc_url( $wporg['banner'] ) );
	}

	$demo = '';
	if ( ! empty( $args['demo'] ) ) {
		$demo = get_field( 'demo_url', $base['ID'] ) ?: ( $wporg['preview_url'] ?? '' );
	}

	$reviews = $entry['data_reviews'] ?? array();
	?>
	<article class="os-card os-card--<?php echo esc_attr( $type ); ?>">
		<?php if ( $image_html ) : ?>
			<div class="os-card__media"><?php echo $image_html; // Built and escaped above. ?></div>
		<?php endif; ?>
		<div class="os-card__body">
			<<?php echo $tag; ?> class="os-card__title">
				<a class="os-card__link" href="<?php echo esc_url( $base['permalink'] ); ?>"><?php echo esc_html( $base['title'] ); ?></a>
			</<?php echo $tag; ?>>
			<?php if ( $base['excerpt'] ) : ?>
				<p class="os-card__excerpt"><?php echo esc_html( $base['excerpt'] ); ?></p>
			<?php endif; ?>

			<?php if ( 'listed' === $state ) : ?>
				<ul class="os-card__figures" role="list">
					<?php foreach ( bain_os_figures( $wporg, 'card' ) as $label => $value ) : ?>
						<li><?php bain_meta_bracket( $label ); ?> <?php echo esc_html( $value ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php elseif ( 'in-review' === $state ) : ?>
				<p class="os-card__status"><?php bain_meta_bracket( __( 'in review on wordpress.org', 'bain-design-theme' ) ); ?></p>
			<?php elseif ( 'contribution' === $type && $reviews ) : ?>
				<p class="os-card__status">
					<?php
					bain_meta_bracket( sprintf(
						/* translators: %s: number of themes reviewed. */
						_n( '%s theme reviewed', '%s themes reviewed', count( $reviews ), 'bain-design-theme' ),
						number_format_i18n( count( $reviews ) )
					) );
					?>
				</p>
			<?php endif; ?>

			<div class="os-card__actions">
				<?php if ( 'listed' === $state ) : ?>
					<a class="os-card__download" href="<?php echo esc_url( $wporg['url'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Download', 'bain-design-theme' ); ?><span class="screen-reader-text"> <?php echo esc_html( $base['title'] ); ?> <?php esc_html_e( 'from wordpress.org', 'bain-design-theme' ); ?></span> <span aria-hidden="true">↗</span>
					</a>
				<?php endif; ?>
				<?php if ( $demo ) : ?>
					<a class="os-card__download" href="<?php echo esc_url( $demo ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Live demo', 'bain-design-theme' ); ?><span class="screen-reader-text"> <?php echo esc_html( sprintf( /* translators: %s: theme name. */ __( 'of %s', 'bain-design-theme' ), $base['title'] ) ); ?></span> <span aria-hidden="true">↗</span>
					</a>
				<?php endif; ?>
				<span class="os-card__more" aria-hidden="true"><?php esc_html_e( 'details', 'bain-design-theme' ); ?> →</span>
			</div>
		</div>
	</article>
	<?php
}
