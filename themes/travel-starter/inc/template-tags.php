<?php
defined( 'ABSPATH' ) || exit;

function ts_option( string $key, string $default = '' ): string {
	return (string) get_theme_mod( 'ts_' . $key, $default );
}

function ts_whatsapp_url(): string {
	$number = preg_replace( '/[^0-9]/', '', ts_option( 'whatsapp' ) );
	return $number ? 'https://wa.me/' . $number : '';
}

function ts_social_links(): array {
	$networks = array(
		'facebook'  => __( 'Facebook', 'travel-starter' ),
		'instagram' => __( 'Instagram', 'travel-starter' ),
		'x'         => __( 'X', 'travel-starter' ),
		'youtube'   => __( 'YouTube', 'travel-starter' ),
	);
	$links = array();
	foreach ( $networks as $key => $label ) {
		$url = ts_option( 'social_' . $key );
		if ( $url ) {
			$links[] = array( 'label' => $label, 'url' => $url, 'key' => $key );
		}
	}
	return $links;
}

function ts_breadcrumbs(): void {
	if ( is_front_page() ) {
		return;
	}
	echo '<nav class="ts-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'travel-starter' ) . '"><ol>';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'travel-starter' ) . '</a></li>';
	if ( is_singular( 'tour' ) ) {
		$archive = get_post_type_archive_link( 'tour' );
		if ( $archive ) {
			echo '<li><a href="' . esc_url( $archive ) . '">' . esc_html__( 'Tours', 'travel-starter' ) . '</a></li>';
		}
		echo '<li aria-current="page">' . esc_html( get_the_title() ) . '</li>';
	} elseif ( is_singular( 'destination' ) ) {
		$archive = get_post_type_archive_link( 'destination' );
		if ( $archive ) {
			echo '<li><a href="' . esc_url( $archive ) . '">' . esc_html__( 'Destinations', 'travel-starter' ) . '</a></li>';
		}
		echo '<li aria-current="page">' . esc_html( get_the_title() ) . '</li>';
	} elseif ( is_post_type_archive( 'tour' ) ) {
		echo '<li aria-current="page">' . esc_html__( 'Tours', 'travel-starter' ) . '</li>';
	} elseif ( is_post_type_archive( 'destination' ) ) {
		echo '<li aria-current="page">' . esc_html__( 'Destinations', 'travel-starter' ) . '</li>';
	} elseif ( is_home() ) {
		echo '<li aria-current="page">' . esc_html__( 'Journal', 'travel-starter' ) . '</li>';
	} elseif ( is_singular() ) {
		echo '<li aria-current="page">' . esc_html( get_the_title() ) . '</li>';
	} elseif ( is_archive() ) {
		echo '<li aria-current="page">' . esc_html( wp_strip_all_tags( get_the_archive_title() ) ) . '</li>';
	} elseif ( is_search() ) {
		echo '<li aria-current="page">' . esc_html__( 'Search', 'travel-starter' ) . '</li>';
	} elseif ( is_404() ) {
		echo '<li aria-current="page">' . esc_html__( 'Not found', 'travel-starter' ) . '</li>';
	}
	echo '</ol></nav>';
}

function ts_placeholder_media( string $label ): void {
	echo '<div class="ts-placeholder" aria-hidden="true"><span>' . esc_html( $label ) . '</span></div>';
}

function ts_section_heading( string $title, string $subtitle = '', string $link = '', string $link_label = '' ): void {
	echo '<div class="ts-section-heading"><div>';
	echo '<h2 class="ts-section-title">' . esc_html( $title ) . '</h2>';
	if ( $subtitle ) {
		echo '<p class="ts-section-subtitle">' . esc_html( $subtitle ) . '</p>';
	}
	echo '</div>';
	if ( $link && $link_label ) {
		echo '<a class="ts-btn ts-btn--ghost" href="' . esc_url( $link ) . '">' . esc_html( $link_label ) . '</a>';
	}
	echo '</div>';
}

function ts_posted_on(): void {
	echo '<time class="ts-post-date" datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . esc_html( get_the_date() ) . '</time>';
}
