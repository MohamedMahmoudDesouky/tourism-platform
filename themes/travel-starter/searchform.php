<?php defined( 'ABSPATH' ) || exit; ?>
<form role="search" method="get" class="ts-searchform" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="ts-search-<?php echo esc_attr( (string) wp_rand( 1, 9999 ) ); ?>"><?php esc_html_e( 'Search', 'travel-starter' ); ?></label>
	<input class="ts-input" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search…', 'travel-starter' ); ?>" />
	<button class="ts-btn ts-btn--primary" type="submit"><?php esc_html_e( 'Search', 'travel-starter' ); ?></button>
</form>
