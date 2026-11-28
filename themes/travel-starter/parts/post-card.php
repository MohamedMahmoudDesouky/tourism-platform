<?php defined( 'ABSPATH' ) || exit; ?>
<article <?php post_class( 'ts-card ts-post-card' ); ?>>
	<a class="ts-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'ts-card', array( 'class' => 'ts-card__img' ) ); } else { ts_placeholder_media( get_the_title() ); } ?>
	</a>
	<div class="ts-card__body">
		<h3 class="ts-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="ts-card__meta"><?php ts_posted_on(); ?></p>
		<p class="ts-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
	</div>
</article>
