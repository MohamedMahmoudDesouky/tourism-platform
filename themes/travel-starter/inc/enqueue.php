<?php
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	$css = get_template_directory() . '/assets/css/main.css';
	$js  = get_template_directory() . '/assets/js/main.js';
	wp_enqueue_style( 'travel-starter', get_template_directory_uri() . '/assets/css/main.css', array(), (string) filemtime( $css ) );
	wp_enqueue_script( 'travel-starter', get_template_directory_uri() . '/assets/js/main.js', array(), (string) filemtime( $js ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	if ( is_singular() && comments_open() ) {
		wp_enqueue_script( 'comment-reply' );
	}
} );
