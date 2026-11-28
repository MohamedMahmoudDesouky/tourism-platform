<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="ts-skip-link" href="#ts-main"><?php esc_html_e( 'Skip to content', 'travel-starter' ); ?></a>

<div class="ts-topbar">
	<div class="ts-container ts-topbar__inner">
		<?php if ( ts_option( 'contact_phone' ) ) : ?>
			<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', ts_option( 'contact_phone' ) ) ); ?>"><?php echo esc_html( ts_option( 'contact_phone' ) ); ?></a>
		<?php endif; ?>
		<?php if ( ts_whatsapp_url() ) : ?>
			<a href="<?php echo esc_url( ts_whatsapp_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WhatsApp', 'travel-starter' ); ?></a>
		<?php endif; ?>
		<?php if ( ts_option( 'contact_email' ) ) : ?>
			<a href="mailto:<?php echo esc_attr( ts_option( 'contact_email' ) ); ?>"><?php echo esc_html( ts_option( 'contact_email' ) ); ?></a>
		<?php endif; ?>
	</div>
</div>

<header class="ts-header">
	<div class="ts-container ts-header__inner">
		<div class="ts-brand">
			<?php if ( has_custom_logo() ) { the_custom_logo(); } else : ?>
				<a class="ts-brand__name" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a>
			<?php endif; ?>
		</div>
		<button class="ts-nav__toggle" aria-expanded="false" aria-controls="ts-primary-nav">
			<span class="ts-nav__toggle-bar"></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'travel-starter' ); ?></span>
		</button>
		<nav id="ts-primary-nav" class="ts-nav" aria-label="<?php esc_attr_e( 'Primary', 'travel-starter' ); ?>">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'ts-nav__list',
				'fallback_cb'    => static function () {
					echo '<ul class="ts-nav__list">';
					wp_list_pages( array( 'title_li' => '', 'depth' => 1 ) );
					echo '</ul>';
				},
			) );
			?>
		</nav>
		<?php $tours_link = post_type_exists( 'tour' ) ? get_post_type_archive_link( 'tour' ) : ''; ?>
		<?php if ( $tours_link ) : ?>
			<a class="ts-btn ts-btn--accent ts-header__cta" href="<?php echo esc_url( $tours_link ); ?>"><?php esc_html_e( 'Find a tour', 'travel-starter' ); ?></a>
		<?php endif; ?>
	</div>
</header>
<main id="ts-main" class="ts-main">
