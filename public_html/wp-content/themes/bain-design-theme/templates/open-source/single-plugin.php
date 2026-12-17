<?php
/**
 * Open source entry: plugin. Leads with what it does.
 *
 * @var array $args { entry: bd324_get_open_source_data() result }
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$entry = $args['entry'];
$base  = $entry['data_base'];
$wporg = $entry['data_wporg'];
$meta  = $entry['data_meta'];

$listed    = is_array( $wporg ) && 'listed' === ( $wporg['state'] ?? '' );
$changelog = ( $listed && is_array( $wporg['changelog'] ?? null ) ) ? array_slice( $wporg['changelog'], 0, 3 ) : array();
$num       = 0;
$next_num  = function () use ( &$num ) { return sprintf( '%02d', ++$num ); };
?>

<article id="post-<?php the_ID(); ?>" <?php post_class( 'os-entry os-entry--plugin' ); ?>>

	<?php bain_os_single_header( $base, __( 'free WordPress plugin', 'bain-design-theme' ) ); ?>

	<section class="os-showcase os-showcase--plugin">
		<div class="bain-wrap os-showcase__grid">
			<div class="os-showcase__media">
				<?php if ( $listed && $wporg['banner'] ) : ?>
					<img class="os-showcase__img os-showcase__img--banner" src="<?php echo esc_url( $wporg['banner'] ); ?>" alt="" width="1544" height="500">
				<?php elseif ( $base['thumbnail_id'] ) : ?>
					<?php echo wp_get_attachment_image( $base['thumbnail_id'], 'full', false, array( 'class' => 'os-showcase__img' ) ); ?>
				<?php endif; ?>
			</div>
			<aside class="os-showcase__side" aria-label="<?php esc_attr_e( 'Plugin details', 'bain-design-theme' ); ?>">
				<?php if ( $listed && $wporg['icon'] ) : ?>
					<img class="os-showcase__icon" src="<?php echo esc_url( $wporg['icon'] ); ?>" alt="" width="64" height="64">
				<?php endif; ?>
				<?php bain_os_spec_panel( $wporg ); ?>
				<?php bain_os_actions( $wporg, $meta ); ?>
			</aside>
		</div>
	</section>

	<?php if ( get_the_content() ) : ?>
	<section class="os-section">
		<div class="bain-wrap">
			<?php bain_os_section_head( $next_num(), __( 'About the plugin', 'bain-design-theme' ) ); ?>
			<div class="os-story entry-content bain-content">
				<?php the_content(); ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $changelog ) : ?>
	<section class="os-section">
		<div class="bain-wrap">
			<?php bain_os_section_head( $next_num(), __( 'Recent releases', 'bain-design-theme' ) ); ?>
			<ol class="os-changelog" role="list">
				<?php foreach ( $changelog as $release ) : ?>
				<li class="os-changelog__release">
					<h3 class="os-changelog__version"><?php echo esc_html( $release['version'] ); ?></h3>
					<div class="os-changelog__notes"><?php echo wp_kses_post( $release['html'] ); ?></div>
				</li>
				<?php endforeach; ?>
			</ol>
			<a class="os-changelog__all" href="<?php echo esc_url( $wporg['url'] . '#developers' ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Full changelog on wordpress.org', 'bain-design-theme' ); ?> <span aria-hidden="true">↗</span>
			</a>
		</div>
	</section>
	<?php endif; ?>

	<?php bain_os_case_study( $meta, $next_num() ); ?>

	<?php bain_os_cta(); ?>

</article>
