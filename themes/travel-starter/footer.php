<?php defined( 'ABSPATH' ) || exit; ?>
</main>
<footer class="ts-footer">
	<div class="ts-container ts-footer__grid">
		<div>
			<p class="ts-footer__brand"><?php bloginfo( 'name' ); ?></p>
			<p><?php echo esc_html( ts_option( 'footer_about', __( 'Thoughtfully designed journeys with expert local guides.', 'travel-starter' ) ) ); ?></p>
			<?php $socials = ts_social_links(); if ( $socials ) : ?>
				<ul class="ts-social">
					<?php foreach ( $socials as $social ) : ?>
						<li><a href="<?php echo esc_url( $social['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $social['label'] ); ?>"><?php echo esc_html( $social['label'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<nav aria-label="<?php esc_attr_e( 'Footer', 'travel-starter' ); ?>">
			<p class="ts-footer__heading"><?php esc_html_e( 'Explore', 'travel-starter' ); ?></p>
			<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'ts-footer__menu', 'depth' => 1, 'fallback_cb' => false ) ); ?>
		</nav>
		<div>
			<p class="ts-footer__heading"><?php esc_html_e( 'Contact', 'travel-starter' ); ?></p>
			<?php if ( ts_option( 'contact_email' ) ) : ?><p><a href="mailto:<?php echo esc_attr( ts_option( 'contact_email' ) ); ?>"><?php echo esc_html( ts_option( 'contact_email' ) ); ?></a></p><?php endif; ?>
			<?php if ( ts_option( 'contact_phone' ) ) : ?><p><?php echo esc_html( ts_option( 'contact_phone' ) ); ?></p><?php endif; ?>
			<?php if ( ts_whatsapp_url() ) : ?><p><a class="ts-btn ts-btn--ghost" href="<?php echo esc_url( ts_whatsapp_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Chat on WhatsApp', 'travel-starter' ); ?></a></p><?php endif; ?>
		</div>
	</div>
	<div class="ts-footer__bottom">
		<div class="ts-container">
			<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'All rights reserved.', 'travel-starter' ); ?></p>
		</div>
	</div>
</footer>
<?php if ( ts_whatsapp_url() ) : ?>
	<a class="ts-whatsapp-fab" href="<?php echo esc_url( ts_whatsapp_url() ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Chat with us on WhatsApp', 'travel-starter' ); ?>">WhatsApp</a>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
