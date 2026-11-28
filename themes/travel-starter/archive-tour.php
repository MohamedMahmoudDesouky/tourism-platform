<?php
defined( 'ABSPATH' ) || exit;
get_header();

$get = static fn( string $key ) => isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
?>
<div class="ts-container ts-section">
	<?php ts_breadcrumbs(); ?>
	<header class="ts-page-header">
		<h1 class="ts-page-title"><?php esc_html_e( 'Tours & Travel Packages', 'travel-starter' ); ?></h1>
		<p class="ts-page-subtitle"><?php esc_html_e( 'Filter by destination, category, duration, and budget.', 'travel-starter' ); ?></p>
	</header>

	<form class="ts-filters" method="get" action="<?php echo esc_url( get_post_type_archive_link( 'tour' ) ); ?>" role="search" aria-label="<?php esc_attr_e( 'Tour filters', 'travel-starter' ); ?>">
		<p class="ts-field"><label class="ts-label" for="tour_s"><?php esc_html_e( 'Search', 'travel-starter' ); ?></label>
			<input class="ts-input" type="search" id="tour_s" name="tour_s" value="<?php echo esc_attr( $get( 'tour_s' ) ); ?>" /></p>
		<p class="ts-field"><label class="ts-label" for="tour_category"><?php esc_html_e( 'Category', 'travel-starter' ); ?></label>
			<?php wp_dropdown_categories( array(
				'taxonomy' => 'tour_category', 'name' => 'tour_category', 'id' => 'tour_category',
				'value_field' => 'slug', 'show_option_none' => __( 'Any', 'travel-starter' ),
				'option_none_value' => '', 'selected' => $get( 'tour_category' ), 'class' => 'ts-select', 'hide_empty' => true,
			) ); ?></p>
		<p class="ts-field"><label class="ts-label" for="tour_destination"><?php esc_html_e( 'Destination', 'travel-starter' ); ?></label>
			<select class="ts-select" id="tour_destination" name="tour_destination">
				<option value="0"><?php esc_html_e( 'Any', 'travel-starter' ); ?></option>
				<?php foreach ( get_posts( array( 'post_type' => 'destination', 'numberposts' => 100 ) ) as $destination ) : ?>
					<option value="<?php echo esc_attr( (string) $destination->ID ); ?>" <?php selected( (int) $get( 'tour_destination' ), $destination->ID ); ?>><?php echo esc_html( $destination->post_title ); ?></option>
				<?php endforeach; ?>
			</select></p>
		<p class="ts-field"><label class="ts-label" for="tour_max_days"><?php esc_html_e( 'Max days', 'travel-starter' ); ?></label>
			<input class="ts-input" type="number" min="1" id="tour_max_days" name="tour_max_days" value="<?php echo esc_attr( $get( 'tour_max_days' ) ); ?>" /></p>
		<p class="ts-field"><label class="ts-label" for="tour_min_price"><?php esc_html_e( 'Min price', 'travel-starter' ); ?></label>
			<input class="ts-input" type="number" min="0" step="0.01" id="tour_min_price" name="tour_min_price" value="<?php echo esc_attr( $get( 'tour_min_price' ) ); ?>" /></p>
		<p class="ts-field"><label class="ts-label" for="tour_max_price"><?php esc_html_e( 'Max price', 'travel-starter' ); ?></label>
			<input class="ts-input" type="number" min="0" step="0.01" id="tour_max_price" name="tour_max_price" value="<?php echo esc_attr( $get( 'tour_max_price' ) ); ?>" /></p>
		<p class="ts-field ts-field--action"><button class="ts-btn ts-btn--primary" type="submit"><?php esc_html_e( 'Filter', 'travel-starter' ); ?></button></p>
	</form>

	<?php if ( have_posts() ) : ?>
		<div class="ts-card-grid">
			<?php while ( have_posts() ) : the_post(); ?>
				<?php
				$tour = class_exists( '\TourismCore\API\TourQuery' ) ? \TourismCore\API\TourQuery::normalize( get_the_ID() ) : null;
				if ( $tour ) {
					get_template_part( 'parts/tour-card', null, array( 'tour' => $tour ) );
				}
				?>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'class' => 'ts-pagination' ) ); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'No tours match your filters. Try widening your search.', 'travel-starter' ); ?></p>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
