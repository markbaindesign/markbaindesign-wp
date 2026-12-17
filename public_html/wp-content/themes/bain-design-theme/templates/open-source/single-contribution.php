<?php
/**
 * Open source entry: contribution (Theme Review Team, core). No download,
 * no wordpress.org figures; the work itself is the evidence.
 *
 * @var array $args { entry: bd324_get_open_source_data() result }
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$entry   = $args['entry'];
$base    = $entry['data_base'];
$meta    = $entry['data_meta'];
$reviews = $entry['data_reviews'] ?? array();

$role     = $meta['role'] ?? '';
$team_url = $meta['contribution_url'] ?? '';
$profile  = 'https://profiles.wordpress.org/markcbain/';
$num      = 0;
$next_num = function () use ( &$num ) { return sprintf( '%02d', ++$num ); };
?>

<article id="post-<?php the_ID(); ?>" <?php post_class( 'os-entry os-entry--contribution' ); ?>>

	<?php bain_os_single_header( $base, $role ?: __( 'contribution', 'bain-design-theme' ) ); ?>

	<section class="os-showcase os-showcase--contribution">
		<div class="bain-wrap">
			<div class="os-actions">
				<?php
				if ( $team_url ) {
					bain_button( __( 'Visit the team', 'bain-design-theme' ), $team_url, array( 'external' => true ) );
				}
				bain_button( __( 'My wordpress.org profile', 'bain-design-theme' ), $profile, array( 'variant' => 'ghost', 'external' => true ) );
				?>
			</div>
		</div>
	</section>

	<?php if ( get_the_content() ) : ?>
	<section class="os-section">
		<div class="bain-wrap">
			<?php bain_os_section_head( $next_num(), __( 'What I do', 'bain-design-theme' ) ); ?>
			<div class="os-story entry-content bain-content">
				<?php the_content(); ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $reviews ) : ?>
	<section class="os-section">
		<div class="bain-wrap">
			<?php
			bain_os_section_head(
				$next_num(),
				sprintf(
					/* translators: %s: number of reviewed themes now on wordpress.org. */
					_n( '%s published theme', '%s published themes', count( $reviews ), 'bain-design-theme' ),
					number_format_i18n( count( $reviews ) )
				)
			);
			?>
			<ol class="os-reviews" role="list">
				<?php foreach ( $reviews as $review ) : ?>
				<li class="os-reviews__item">
					<span class="os-reviews__theme">
						<?php if ( $review['ticket_url'] ) : ?>
							<a href="<?php echo esc_url( $review['ticket_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $review['theme'] ); ?> <span aria-hidden="true">↗</span></a>
						<?php else : ?>
							<?php echo esc_html( $review['theme'] ); ?>
						<?php endif; ?>
					</span>
					<?php if ( $review['reviewed_on'] ) : ?>
						<time class="os-reviews__date" datetime="<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( $review['reviewed_on'] ) ) ); ?>">
							<?php echo esc_html( date_i18n( 'j F Y', strtotime( $review['reviewed_on'] ) ) ); ?>
						</time>
					<?php endif; ?>
				</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>
	<?php endif; ?>

	<?php bain_os_cta(); ?>

</article>
