<?php
/**
 * Template Name: Contact Page
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="ts-container ts-section">
		<?php ts_breadcrumbs(); ?>
		<header class="ts-page-header"><h1 class="ts-page-title"><?php the_title(); ?></h1></header>
		<div class="ts-contact-layout">
			<div>
				<div class="ts-entry-content"><?php the_content(); ?></div>
				<div class="ts-contact-cards">
					<?php if ( ts_option( 'contact_email' ) ) : ?>
						<p class="ts-contact-card"><strong><?php esc_html_e( 'Email', 'travel-starter' ); ?></strong><br /><a href="mailto:<?php echo esc_attr( ts_option( 'contact_email' ) ); ?>"><?php echo esc_html( ts_option( 'contact_email' ) ); ?></a></p>
					<?php endif; ?>
					<?php if ( ts_option( 'contact_phone' ) ) : ?>
						<p class="ts-contact-card"><strong><?php esc_html_e( 'Phone', 'travel-starter' ); ?></strong><br /><?php echo esc_html( ts_option( 'contact_phone' ) ); ?></p>
					<?php endif; ?>
					<?php if ( ts_whatsapp_url() ) : ?>
						<p class="ts-contact-card"><strong><?php esc_html_e( 'WhatsApp', 'travel-starter' ); ?></strong><br /><a href="<?php echo esc_url( ts_whatsapp_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Start a chat', 'travel-starter' ); ?></a></p>
					<?php endif; ?>
				</div>
			</div>
			<div><?php echo do_shortcode( '[tourism_contact_form]' ); ?></div>
		</div>
	</div>
<?php endwhile; ?>
<?php get_footer(); ?>
