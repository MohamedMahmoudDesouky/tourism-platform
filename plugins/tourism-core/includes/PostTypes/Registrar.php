<?php
namespace TourismCore\PostTypes;

use TourismCore\Core\Settings;

defined( 'ABSPATH' ) || exit;

final class Registrar {

	public const TYPES = array( 'tour', 'destination', 'testimonial', 'faq', 'hotel' );

	public static function register_post_types(): void {
		register_post_type( 'tour', array(
			'labels'       => array(
				'name'          => __( 'Tours', 'tourism-core' ),
				'singular_name' => __( 'Tour', 'tourism-core' ),
				'add_new_item'  => __( 'Add New Tour', 'tourism-core' ),
				'edit_item'     => __( 'Edit Tour', 'tourism-core' ),
			),
			'public'       => true,
			'has_archive'  => 'tours',
			'rewrite'      => array( 'slug' => 'tours' ),
			'menu_icon'    => 'dashicons-palmtree',
			'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			'show_in_rest' => true,
		) );

		register_post_type( 'destination', array(
			'labels'       => array(
				'name'          => __( 'Destinations', 'tourism-core' ),
				'singular_name' => __( 'Destination', 'tourism-core' ),
			),
			'public'       => true,
			'has_archive'  => 'destinations',
			'rewrite'      => array( 'slug' => 'destinations' ),
			'menu_icon'    => 'dashicons-location-alt',
			'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			'show_in_rest' => true,
		) );

		register_post_type( 'testimonial', array(
			'labels'              => array(
				'name'          => __( 'Testimonials', 'tourism-core' ),
				'singular_name' => __( 'Testimonial', 'tourism-core' ),
			),
			'public'              => true,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'rewrite'             => false,
			'menu_icon'           => 'dashicons-format-quote',
			'supports'            => array( 'title', 'editor' ),
			'show_in_rest'        => true,
		) );

		register_post_type( 'faq', array(
			'labels'              => array(
				'name'          => __( 'FAQs', 'tourism-core' ),
				'singular_name' => __( 'FAQ', 'tourism-core' ),
			),
			'public'              => true,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'rewrite'             => false,
			'menu_icon'           => 'dashicons-editor-help',
			'supports'            => array( 'title', 'editor' ),
			'show_in_rest'        => true,
		) );

		if ( Settings::get( 'enable_hotels', 0 ) ) {
			register_post_type( 'hotel', array(
				'labels'       => array(
					'name'          => __( 'Hotels', 'tourism-core' ),
					'singular_name' => __( 'Hotel', 'tourism-core' ),
				),
				'public'       => true,
				'has_archive'  => 'hotels',
				'rewrite'      => array( 'slug' => 'hotels' ),
				'menu_icon'    => 'dashicons-building',
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
				'show_in_rest' => true,
			) );
		}
	}
}
