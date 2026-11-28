<?php
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$id       = get_the_ID();
	$days     = (int) get_post_meta( $id, '_tour_duration_days', true );
	$nights   = (int) get_post_meta( $id, '_tour_duration_nights', true );
	$dest_id  = (int) get_post_meta( $id, '_tour_destination_id', true );
	$from     = (float) get_post_meta( $id, '_tour_price_from', true );
	$price    = function_exists( 'tourism_core_price' ) ? tourism_core_price( $from ) : (string) $from;
	$itinerary = class_exists( '\TourismCore\Fields\Itinerary' ) ? \TourismCore\Fields\Itinerary::parse( (string) get_post_meta( $id, '_tour_itinerary', true ) ) : array();
	$included  = class_exists( '\TourismCore\Fields\Itinerary' ) ? \TourismCore\Fields\Itinerary::lines( (string) get_post_meta( $id, '_tour_included', true ) ) : array();
	$excluded  = class_exists( '\TourismCore\Fields\Itinerary' ) ? \TourismCore\Fields\Itinerary::lines( (string) get_post_meta( $id, '_tour_excluded', true ) ) : array();
	$gallery   = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $id, '_tour_gallery_ids', true ) ) ) );
	?>
	<div class="ts-container ts-section">
		<?php ts_breadcrumbs(); ?>
		<header class="ts-tour-hero">
			<h1 class="ts-page-title"><?php the_title(); ?></h1>
			<div class="ts-chips">
				<?php if ( $days ) : ?><span class="ts-chip"><?php printf( esc_html( _n( '%d day', '%d days', $days, 'travel-starter' ) ), $days ); ?><?php if ( $nights ) : ?> / <?php printf( esc_html( _n( '%d night', '%d nights', $nights, 'travel-starter' ) ), $nights ); ?><?php endif; ?></span><?php endif; ?>
				<?php if ( $dest_id ) : ?><a class="ts-chip" href="<?php echo esc_url( get_permalink( $dest_id ) ); ?>"><?php echo esc_html( get_the_title( $dest_id ) ); ?></a><?php endif; ?>
				<?php foreach ( wp_get_post_terms( $id, 'tour_category', array( 'fields' => 'names' ) ) as $category ) : ?>
					<span class="ts-chip"><?php echo esc_html( $category ); ?></span>
				<?php endforeach; ?>
			</div>
		</header>

		<?php if ( has_post_thumbnail() || $gallery ) : ?>
			<div class="ts-tour-gallery">
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="ts-tour-gallery__main"><?php the_post_thumbnail( 'large' ); ?></figure>
				<?php endif; ?>
				<?php foreach ( $gallery as $attachment_id ) : ?>
					<figure class="ts-tour-gallery__item"><?php echo wp_get_attachment_image( $attachment_id, 'ts-card' ); ?></figure>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="ts-tour-layout">
			<div class="ts-tour-content">
				<h2><?php esc_html_e( 'Overview', 'travel-starter' ); ?></h2>
				<?php the_content(); ?>

				<?php if ( $itinerary ) : ?>
					<h2><?php esc_html_e( 'Itinerary', 'travel-starter' ); ?></h2>
					<ol class="ts-itinerary">
						<?php foreach ( $itinerary as $index => $day ) : ?>
							<li class="ts-itinerary__day">
								<span class="ts-itinerary__number"><?php echo esc_html( (string) ( $index + 1 ) ); ?></span>
								<div><h3><?php echo esc_html( $day['title'] ); ?></h3>
								<?php if ( $day['description'] ) : ?><p><?php echo esc_html( $day['description'] ); ?></p><?php endif; ?></div>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>

				<?php if ( $included || $excluded ) : ?>
					<div class="ts-includes">
						<?php if ( $included ) : ?>
							<div><h3><?php esc_html_e( 'Included', 'travel-starter' ); ?></h3>
								<ul class="ts-includes__list ts-includes__list--yes">
									<?php foreach ( $included as $item ) : ?><li><?php echo esc_html( $item ); ?></li><?php endforeach; ?>
								</ul></div>
						<?php endif; ?>
						<?php if ( $excluded ) : ?>
							<div><h3><?php esc_html_e( 'Not included', 'travel-starter' ); ?></h3>
								<ul class="ts-includes__list ts-includes__list--no">
									<?php foreach ( $excluded as $item ) : ?><li><?php echo esc_html( $item ); ?></li><?php endforeach; ?>
								</ul></div>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>

			<aside class="ts-tour-sidebar">
				<div class="ts-price-box">
					<p class="ts-price-box__label"><?php esc_html_e( 'From', 'travel-starter' ); ?></p>
					<p class="ts-price-box__amount"><?php echo esc_html( $price ); ?></p>
					<p class="ts-price-box__note"><?php esc_html_e( 'per person · final pricing confirmed by our team', 'travel-starter' ); ?></p>
				</div>
				<?php echo do_shortcode( '[tourism_booking_form]' ); ?>
			</aside>
		</div>
	</div>
<?php endwhile; ?>
<?php get_footer(); ?>
