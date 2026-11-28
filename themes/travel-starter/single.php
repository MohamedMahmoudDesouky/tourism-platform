<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'ts-container ts-section ts-article' ); ?>>
		<?php ts_breadcrumbs(); ?>
		<header class="ts-page-header">
			<h1 class="ts-page-title"><?php the_title(); ?></h1>
			<p class="ts-post-meta"><?php ts_posted_on(); ?> · <?php the_author(); ?></p>
		</header>
		<?php if ( has_post_thumbnail() ) : ?><figure class="ts-article__image"><?php the_post_thumbnail( 'large' ); ?></figure><?php endif; ?>
		<div class="ts-entry-content"><?php the_content(); ?></div>
		<?php if ( comments_open() || get_comments_number() ) { comments_template(); } ?>
	</article>
<?php endwhile; ?>
<?php get_footer(); ?>
