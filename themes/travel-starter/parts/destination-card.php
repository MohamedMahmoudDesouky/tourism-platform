<?php defined( 'ABSPATH' ) || exit; ?>
<article class="ts-card ts-destination-card">
	<a class="ts-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'ts-card', array( 'class' => 'ts-card__img' ) ); } else { ts_placeholder_media( get_the_title() ); } ?>
	</a>
	<div class="ts-card__body">
		<h3 class="ts-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="ts-card__meta"><?php echo esc_html( (string) get_post_meta( get_the_ID(), '_destination_location', true ) ); ?></p>
		<p class="ts-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18 ) ); ?></p>
	</div>
</article>
