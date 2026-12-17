<?php
/**
 * Open source index: /open-source/.
 *
 * Intro (editable under Settings › BD Settings), a figures strip worked out
 * from live wordpress.org data, then themes, plugins and contributions.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

$groups = function_exists( 'bd324_get_open_source_by_type' ) ? bd324_get_open_source_by_type() : array();
$totals = $groups ? bd324_get_open_source_totals( $groups ) : array();

$intro = function_exists( 'get_field' ) ? get_field( 'open_source_intro', 'option' ) : '';
if ( ! $intro ) {
	$intro = wpautop( esc_html__( 'These are the free WordPress themes and plugins I\'ve built and published on wordpress.org, and the time I give to the WordPress project itself. Everything here is GPL, free to download, and maintained.', 'bain-design-theme' ) );
}

// Figures strip. Zeros are left out rather than shown.
$figures = array();
if ( ! empty( $totals['themes'] ) ) {
	$figures[] = array( number_format_i18n( $totals['themes'] ), _n( 'theme on wordpress.org', 'themes on wordpress.org', $totals['themes'], 'bain-design-theme' ) );
}
if ( ! empty( $totals['plugins'] ) ) {
	$figures[] = array( number_format_i18n( $totals['plugins'] ), _n( 'plugin on wordpress.org', 'plugins on wordpress.org', $totals['plugins'], 'bain-design-theme' ) );
}
if ( ! empty( $totals['downloads'] ) ) {
	$figures[] = array( number_format_i18n( $totals['downloads'] ), __( 'downloads', 'bain-design-theme' ) );
}
// Active installs are left out of the strip for now (Mark, 2026-11-27): the
// total is too small to help. $totals['active_installs'] is still computed,
// so it can come back as one more entry here.
if ( ! empty( $totals['reviews'] ) ) {
	$figures[] = array( number_format_i18n( $totals['reviews'] ), _n( 'reviewed theme published', 'reviewed themes published', $totals['reviews'], 'bain-design-theme' ) );
}

$sections = array(
	'theme'        => array( 'id' => 'themes', 'label' => __( 'Themes', 'bain-design-theme' ) ),
	'plugin'       => array( 'id' => 'plugins', 'label' => __( 'Plugins', 'bain-design-theme' ) ),
	'contribution' => array( 'id' => 'contributions', 'label' => __( 'Contributions', 'bain-design-theme' ) ),
);
$num = 0;

// The index shows the first few themes; the gallery shows them all.
$theme_limit = 3;
?>

<div class="archive-header">
	<div class="archive-header__inner">
		<?php bain_meta_bracket( 'GPL / free' ); ?>
		<h1 class="archive-header__title"><?php esc_html_e( 'Open source', 'bain-design-theme' ); ?></h1>
		<div class="archive-header__desc os-intro"><?php echo wp_kses_post( $intro ); ?></div>
	</div>
</div>

<?php if ( $figures ) : ?>
<section class="os-figures" aria-label="<?php esc_attr_e( 'Open source in figures', 'bain-design-theme' ); ?>">
	<div class="bain-wrap">
		<dl class="os-figures__list">
			<?php foreach ( $figures as list( $value, $label ) ) : ?>
			<div class="os-figures__item">
				<dt class="os-figures__label"><?php echo esc_html( $label ); ?></dt>
				<dd class="os-figures__value"><?php echo esc_html( $value ); ?></dd>
			</div>
			<?php endforeach; ?>
		</dl>
		<p class="os-figures__source"><?php esc_html_e( 'Live from wordpress.org', 'bain-design-theme' ); ?></p>
	</div>
</section>
<?php endif; ?>

<?php foreach ( $sections as $type => $section ) :
	if ( empty( $groups[ $type ] ) ) {
		continue;
	}
	$heading_id = 'os-' . $section['id'];
?>
<section class="os-section os-group os-group--<?php echo esc_attr( $type ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
	<div class="bain-wrap">
		<?php bain_os_section_head( sprintf( '%02d', ++$num ), $section['label'], $heading_id ); ?>
		<div class="os-grid os-grid--<?php echo esc_attr( $type ); ?>">
			<?php
			$entries = 'theme' === $type ? array_slice( $groups[ $type ], 0, $theme_limit ) : $groups[ $type ];
			foreach ( $entries as $entry ) {
				bain_os_card( $entry );
			} ?>
		</div>
		<?php if ( 'theme' === $type ) : ?>
			<p class="os-group__all"><a href="<?php echo esc_url( bd324_get_themes_gallery_url() ); ?>"><?php esc_html_e( 'see all themes', 'bain-design-theme' ); ?> <span aria-hidden="true">→</span></a></p>
		<?php endif; ?>
	</div>
</section>
<?php endforeach; ?>

<?php bain_os_cta(); ?>

<?php get_footer();
