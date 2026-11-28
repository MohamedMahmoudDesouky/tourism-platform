<?php
defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {
	$wp_customize->add_section( 'ts_contact', array(
		'title'    => __( 'Contact & Social', 'travel-starter' ),
		'priority' => 30,
	) );

	$fields = array(
		'ts_contact_email'    => array( __( 'Contact email', 'travel-starter' ), 'sanitize_email' ),
		'ts_contact_phone'    => array( __( 'Phone number', 'travel-starter' ), 'sanitize_text_field' ),
		'ts_whatsapp'         => array( __( 'WhatsApp number (international format, digits only)', 'travel-starter' ), 'sanitize_text_field' ),
		'ts_social_facebook'  => array( __( 'Facebook URL', 'travel-starter' ), 'esc_url_raw' ),
		'ts_social_instagram' => array( __( 'Instagram URL', 'travel-starter' ), 'esc_url_raw' ),
		'ts_social_x'         => array( __( 'X (Twitter) URL', 'travel-starter' ), 'esc_url_raw' ),
		'ts_social_youtube'   => array( __( 'YouTube URL', 'travel-starter' ), 'esc_url_raw' ),
		'ts_footer_about'     => array( __( 'Footer about text', 'travel-starter' ), 'sanitize_textarea_field' ),
	);
	foreach ( $fields as $key => $config ) {
		$wp_customize->add_setting( $key, array( 'default' => '', 'sanitize_callback' => $config[1], 'transport' => 'refresh' ) );
		$wp_customize->add_control( $key, array( 'label' => $config[0], 'section' => 'ts_contact', 'type' => 'ts_footer_about' === $key ? 'textarea' : 'text' ) );
	}
} );
