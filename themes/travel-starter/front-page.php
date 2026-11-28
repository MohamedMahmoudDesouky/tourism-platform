<?php
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$hero_image = get_the_post_thumbnail_url( get_the_ID(), 'full' );
	?>
	<section class="ts-hero" <?php if ( $hero_image ) : ?>style="background-image:linear-gradient(rgba(22,35,46,.55),rgba(22,35,46,.65)),url('<?php echo esc_url( $hero_image ); ?>')"<?php endif; ?>>
		<div class="ts-container ts-hero__content">
			<h1 class="ts-hero__title"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?><p class="ts-hero__subtitle"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
			<div class="ts-hero__actions">
				<?php $tours = post_type_exists( 'tour' ) ? get_post_type_archive_link( 'tour' ) : ''; ?>
				<?php if ( $tours ) : ?><a class="ts-btn ts-btn--accent" href="<?php echo esc_url( $tours ); ?>"><?php esc_html_e( 'Explore tours', 'travel-starter' ); ?></a><?php endif; ?>
				<a class="ts-btn ts-btn--outline-light" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Plan with an expert', 'travel-starter' ); ?></a>
			</div>
		</div>
	</section>

	<?php if ( trim( get_the_content() ) ) : ?>
		<div class="ts-container ts-section ts-front-content"><?php the_content(); ?></div>
	<?php else : ?>
		<section class="ts-section"><div class="ts-container">
			<?php
			ts_section_heading( __( 'Featured tours', 'travel-starter' ), __( 'Hand-picked journeys our travelers love.', 'travel-starter' ), post_type_exists( 'tour' ) ? (string) get_post_type_archive_link( 'tour' ) : '', __( 'All tours', 'travel-starter' ) );
			echo do_shortcode( '[tourism_tours limit="3" featured="1"]' );
			?>
		</div></section>
		<section class="ts-section ts-section--mist"><div class="ts-container">
			<?php
			ts_section_heading( __( 'Destinations', 'travel-starter' ), __( 'Places worth the journey.', 'travel-starter' ), post_type_exists( 'destination' ) ? (string) get_post_type_archive_link( 'destination' ) : '', __( 'All destinations', 'travel-starter' ) );
			echo do_shortcode( '[tourism_destinations limit="4"]' );
			?>
		</div></section>
		<section class="ts-section"><div class="ts-container">
			<?php
			ts_section_heading( __( 'What travelers say', 'travel-starter' ) );
			echo do_shortcode( '[tourism_testimonials limit="3"]' );
			?>
		</div></section>
		<section class="ts-cta-band"><div class="ts-container">
			<h2><?php esc_html_e( 'Ready to plan your next journey?', 'travel-starter' ); ?></h2>
			<p><?php esc_html_e( 'Tell us where you dream of going — we handle every detail.', 'travel-starter' ); ?></p>
			<a class="ts-btn ts-btn--accent" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact us', 'travel-starter' ); ?></a>
		</div></section>
	<?php endif; ?>
<?php endwhile; ?>
<?php get_footer(); ?>
