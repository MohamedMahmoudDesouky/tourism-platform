<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="ts-container ts-section">
	<?php ts_breadcrumbs(); ?>
	<header class="ts-page-header">
		<h1 class="ts-page-title">
			<?php
			if ( is_home() ) {
				esc_html_e( 'Travel Journal', 'travel-starter' );
			} elseif ( is_search() ) {
				printf( esc_html__( 'Search results for “%s”', 'travel-starter' ), esc_html( get_search_query() ) );
			} elseif ( is_archive() ) {
				echo esc_html( wp_strip_all_tags( get_the_archive_title() ) );
			} else {
				esc_html_e( 'Latest posts', 'travel-starter' );
			}
			?>
		</h1>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="ts-card-grid">
			<?php while ( have_posts() ) : the_post(); ?>
				<?php get_template_part( 'parts/post-card' ); ?>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'class' => 'ts-pagination' ) ); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing found.', 'travel-starter' ); ?></p>
		<?php get_search_form(); ?>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
