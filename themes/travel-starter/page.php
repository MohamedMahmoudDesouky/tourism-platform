<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="ts-container ts-section">
		<?php ts_breadcrumbs(); ?>
		<header class="ts-page-header"><h1 class="ts-page-title"><?php the_title(); ?></h1></header>
		<div class="ts-entry-content"><?php the_content(); ?></div>
	</div>
<?php endwhile; ?>
<?php get_footer(); ?>
