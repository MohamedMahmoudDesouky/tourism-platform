<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="ts-container ts-section ts-404">
	<h1 class="ts-page-title"><?php esc_html_e( 'This trail does not exist', 'travel-starter' ); ?></h1>
	<p><?php esc_html_e( 'The page you are looking for was moved or never existed.', 'travel-starter' ); ?></p>
	<?php get_search_form(); ?>
	<p><a class="ts-btn ts-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'travel-starter' ); ?></a></p>
</div>
<?php get_footer(); ?>
