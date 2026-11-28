<?php
namespace TourismCore\Fields;

defined( 'ABSPATH' ) || exit;

final class MetaFields {

	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
	}

	public static function definitions(): array {
		return array(
			'tour'        => array(
				'_tour_duration_days'  => 'integer',
				'_tour_duration_nights'=> 'integer',
				'_tour_price_mode'     => 'string',
				'_tour_base_price'     => 'number',
				'_tour_group_price'    => 'number',
				'_tour_group_size'     => 'integer',
				'_tour_price_from'     => 'number',
				'_tour_capacity'       => 'integer',
				'_tour_booking_mode'   => 'string',
				'_tour_destination_id' => 'integer',
				'_tour_gallery_ids'    => 'string',
				'_tour_itinerary'      => 'string',
				'_tour_included'       => 'string',
				'_tour_excluded'       => 'string',
				'_tour_featured'       => 'integer',
			),
			'destination' => array(
				'_destination_location'  => 'string',
				'_destination_best_time' => 'string',
			),
			'testimonial' => array(
				'_testimonial_author'   => 'string',
				'_testimonial_location' => 'string',
				'_testimonial_rating'   => 'integer',
			),
			'hotel'       => array(
				'_hotel_destination_id' => 'integer',
				'_hotel_stars'          => 'integer',
			),
		);
	}

	public function register(): void {
		foreach ( self::definitions() as $post_type => $fields ) {
			foreach ( $fields as $key => $type ) {
				register_meta( 'post', $key, array(
					'object_subtype'    => $post_type,
					'type'              => $type,
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => array( $this, 'sanitize_by_type' ),
					'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', (int) $post_id );
					},
				) );
			}
		}
	}

	public function sanitize_by_type( $value ) {
		if ( is_numeric( $value ) && ! is_string( $value ) ) {
			return $value;
		}
		return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
	}
}
