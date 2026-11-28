<?php
defined( 'ABSPATH' ) || exit;
$tour = $args['tour'] ?? null;
if ( ! $tour ) {
	return;
}
$price = function_exists( 'tourism_core_price' ) ? tourism_core_price( (float) $tour['price_from'], $tour['currency'] ) : (string) $tour['price_from'];
?>
<article class="ts-card ts-tour-card">
	<a class="ts-card__media" href="<?php echo esc_url( $tour['link'] ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $tour['image'] ) : ?>
			<img class="ts-card__img" src="<?php echo esc_url( $tour['image'] ); ?>" alt="<?php echo esc_attr( $tour['title'] ); ?>" loading="lazy" />
		<?php else : ?>
			<?php ts_placeholder_media( $tour['destination'] ?: $tour['title'] ); ?>
		<?php endif; ?>
	</a>
	<div class="ts-card__body">
		<?php if ( $tour['categories'] ) : ?><span class="ts-card__badge"><?php echo esc_html( $tour['categories'][0] ); ?></span><?php endif; ?>
		<h3 class="ts-card__title"><a href="<?php echo esc_url( $tour['link'] ); ?>"><?php echo esc_html( $tour['title'] ); ?></a></h3>
		<p class="ts-card__meta">
			<?php printf( esc_html( _n( '%d day', '%d days', $tour['days'], 'travel-starter' ) ), (int) $tour['days'] ); ?>
			<?php if ( $tour['destination'] ) : ?> · <?php echo esc_html( $tour['destination'] ); ?><?php endif; ?>
		</p>
		<p class="ts-card__excerpt"><?php echo esc_html( wp_trim_words( $tour['excerpt'], 18 ) ); ?></p>
		<p class="ts-card__footer">
			<span class="ts-card__price"><?php esc_html_e( 'From', 'travel-starter' ); ?> <?php echo esc_html( $price ); ?></span>
			<a class="ts-btn ts-btn--ghost" href="<?php echo esc_url( $tour['link'] ); ?>"><?php esc_html_e( 'View tour', 'travel-starter' ); ?></a>
		</p>
	</div>
</article>
