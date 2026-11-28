<?php
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$id = get_the_ID();
	?>
	<div class="ts-container ts-section">
		<?php ts_breadcrumbs(); ?>
		<header class="ts-page-header">
			<h1 class="ts-page-title"><?php the_title(); ?></h1>
			<div class="ts-chips">
				<?php if ( get_post_meta( $id, '_destination_location', true ) ) : ?><span class="ts-chip"><?php echo esc_html( (string) get_post_meta( $id, '_destination_location', true ) ); ?></span><?php endif; ?>
				<?php if ( get_post_meta( $id, '_destination_best_time', true ) ) : ?><span class="ts-chip"><?php esc_html_e( 'Best time:', 'travel-starter' ); ?> <?php echo esc_html( (string) get_post_meta( $id, '_destination_best_time', true ) ); ?></span><?php endif; ?>
			</div>
		</header>
		<?php if ( has_post_thumbnail() ) : ?><figure class="ts-destination-hero"><?php the_post_thumbnail( 'large' ); ?></figure><?php endif; ?>
		<div class="ts-entry-content"><?php the_content(); ?></div>

		<?php
		if ( class_exists( '\TourismCore\API\TourQuery' ) ) {
			$tours = \TourismCore\API\TourQuery::query( array( 'destination' => $id, 'per_page' => 6 ) );
			if ( $tours['items'] ) {
				ts_section_heading( __( 'Tours in this destination', 'travel-starter' ) );
				echo '<div class="ts-card-grid">';
				foreach ( $tours['items'] as $tour ) {
					get_template_part( 'parts/tour-card', null, array( 'tour' => $tour ) );
				}
				echo '</div>';
			}
		}
		?>
	</div>
<?php endwhile; ?>
<?php get_footer(); ?>
