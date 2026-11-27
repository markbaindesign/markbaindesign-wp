<?php
/**
 * Open source entry: theme. Leads with how it looks.
 *
 * @var array $args { entry: bd324_get_open_source_data() result }
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$entry = $args['entry'];
$base  = $entry['data_base'];
$wporg = $entry['data_wporg'];
$meta  = $entry['data_meta'];

$variations = $meta['variations'] ?? array();
$num        = 0;
$next_num   = function () use ( &$num ) { return sprintf( '%02d', ++$num ); };
?>

<article id="post-<?php the_ID(); ?>" <?php post_class( 'os-entry os-entry--theme' ); ?>>

	<?php bain_os_single_header( $base, __( 'free WordPress block theme', 'bain-design-theme' ) ); ?>

	<section class="os-showcase">
		<div class="bain-wrap os-showcase__grid">
			<div class="os-showcase__media">
				<?php
				if ( $base['thumbnail_id'] ) {
					echo wp_get_attachment_image( $base['thumbnail_id'], 'full', false, array( 'class' => 'os-showcase__img' ) );
				} elseif ( ! empty( $wporg['screenshot_url'] ) ) {
					printf(
						'<img class="os-showcase__img" src="%s" alt="%s" width="1200" height="900">',
						esc_url( $wporg['screenshot_url'] ),
						/* translators: %s: theme name. */
						esc_attr( sprintf( __( 'The %s theme', 'bain-design-theme' ), $base['title'] ) )
					);
				}
				?>
			</div>
			<aside class="os-showcase__side" aria-label="<?php esc_attr_e( 'Theme details', 'bain-design-theme' ); ?>">
				<?php bain_os_spec_panel( $wporg ); ?>
				<?php bain_os_actions( $wporg, $meta ); ?>
			</aside>
		</div>
	</section>

	<?php if ( $variations ) : ?>
	<section class="os-section">
		<div class="bain-wrap">
			<?php bain_os_section_head( $next_num(), __( 'Style variations', 'bain-design-theme' ) ); ?>
			<ul class="os-variations" role="list">
				<?php foreach ( $variations as $image_id ) :
					$caption = wp_get_attachment_caption( $image_id );
				?>
				<li class="os-variations__item">
					<figure class="os-variations__figure">
						<?php echo wp_get_attachment_image( $image_id, 'large', false, array( 'class' => 'os-variations__img' ) ); ?>
						<?php if ( $caption ) : ?>
							<figcaption class="os-variations__caption"><?php bain_meta_bracket( $caption ); ?></figcaption>
						<?php endif; ?>
					</figure>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( get_the_content() ) : ?>
	<section class="os-section">
		<div class="bain-wrap">
			<?php bain_os_section_head( $next_num(), __( 'About the theme', 'bain-design-theme' ) ); ?>
			<div class="os-story entry-content bain-content">
				<?php the_content(); ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php bain_os_case_study( $meta, $next_num() ); ?>

	<?php bain_os_cta(); ?>

</article>
