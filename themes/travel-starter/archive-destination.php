<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="ts-container ts-section">
	<?php ts_breadcrumbs(); ?>
	<header class="ts-page-header">
		<h1 class="ts-page-title"><?php esc_html_e( 'Destinations', 'travel-starter' ); ?></h1>
		<p class="ts-page-subtitle"><?php esc_html_e( 'Places worth the journey.', 'travel-starter' ); ?></p>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="ts-card-grid">
			<?php while ( have_posts() ) : the_post(); ?>
				<?php get_template_part( 'parts/destination-card' ); ?>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'class' => 'ts-pagination' ) ); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'No destinations yet.', 'travel-starter' ); ?></p>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
