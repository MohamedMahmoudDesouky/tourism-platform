<?php
namespace TourismCore\Taxonomies;

defined( 'ABSPATH' ) || exit;

final class Registrar {

	public static function register_taxonomies(): void {
		register_taxonomy( 'tour_category', 'tour', array(
			'labels'       => array(
				'name'          => __( 'Tour Categories', 'tourism-core' ),
				'singular_name' => __( 'Tour Category', 'tourism-core' ),
			),
			'hierarchical' => true,
			'public'       => true,
			'rewrite'      => array( 'slug' => 'tour-category' ),
			'show_in_rest' => true,
		) );

		register_taxonomy( 'tour_tag', 'tour', array(
			'labels'       => array(
				'name'          => __( 'Tour Tags', 'tourism-core' ),
				'singular_name' => __( 'Tour Tag', 'tourism-core' ),
			),
			'hierarchical' => false,
			'public'       => true,
			'rewrite'      => array( 'slug' => 'tour-tag' ),
			'show_in_rest' => true,
		) );

		register_taxonomy( 'destination_type', 'destination', array(
			'labels'       => array(
				'name'          => __( 'Destination Types', 'tourism-core' ),
				'singular_name' => __( 'Destination Type', 'tourism-core' ),
			),
			'hierarchical' => true,
			'public'       => true,
			'rewrite'      => array( 'slug' => 'destination-type' ),
			'show_in_rest' => true,
		) );
	}
}
