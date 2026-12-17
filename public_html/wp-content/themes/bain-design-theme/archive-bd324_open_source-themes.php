<?php
/**
 * Themes gallery: /open-source/themes/. Every published theme, shown large.
 *
 * Routed by bd-custom's inc/open-source/themes-gallery.php. The intro is
 * editable under Settings › BD Settings.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

$groups = bd324_get_open_source_by_type();
$themes = $groups['theme'];

$intro = function_exists( 'get_field' ) ? get_field( 'open_source_themes_intro', 'option' ) : '';
if ( ! $intro ) {
	$intro = wpautop( esc_html__( 'These are the free WordPress block themes I design and build, each around one strong idea. They\'re all GPL, and you can change everything in the Site Editor.', 'bain-design-theme' ) );
}

bain_breadcrumb( array(
	array( 'label' => 'open-source', 'url' => get_post_type_archive_link( 'bd324_open_source' ) ),
	array( 'label' => 'themes' ),
) );
?>

<div class="archive-header">
	<div class="archive-header__inner">
		<?php bain_meta_bracket( 'GPL / free' ); ?>
		<h1 class="archive-header__title"><?php esc_html_e( 'Themes', 'bain-design-theme' ); ?></h1>
		<div class="archive-header__desc os-intro"><?php echo wp_kses_post( $intro ); ?></div>
	</div>
</div>

<section class="os-section" aria-label="<?php esc_attr_e( 'All themes', 'bain-design-theme' ); ?>">
	<div class="bain-wrap">
		<?php if ( $themes ) : ?>
		<div class="os-grid os-grid--gallery">
			<?php foreach ( $themes as $entry ) {
				bain_os_card( $entry, array( 'heading' => 'h2', 'demo' => true ) );
			} ?>
		</div>
		<?php else : ?>
		<p><?php esc_html_e( 'There are no themes here yet.', 'bain-design-theme' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php bain_os_cta(); ?>

<?php get_footer();
