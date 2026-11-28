<?php
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}
	register_block_pattern_category( 'travel-starter', array( 'label' => __( 'Travel Starter', 'travel-starter' ) ) );

	$patterns = array(
		'hero'         => array( __( 'Travel Hero', 'travel-starter' ), 'patterns/hero.php' ),
		'cta-band'     => array( __( 'Call to Action Band', 'travel-starter' ), 'patterns/cta-band.php' ),
		'tours-section'=> array( __( 'Featured Tours Section', 'travel-starter' ), 'patterns/tours-section.php' ),
	);
	foreach ( $patterns as $slug => $config ) {
		ob_start();
		include get_template_directory() . '/' . $config[1];
		$content = (string) ob_get_clean();
		register_block_pattern( 'travel-starter/' . $slug, array(
			'title'      => $config[0],
			'categories' => array( 'travel-starter' ),
			'content'    => $content,
		) );
	}
} );
