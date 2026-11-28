<?php
namespace TourismCore\Booking;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress adapter: loads pricing configuration from tour meta.
 */
final class Pricing {

	public static function for_tour( int $tour_id ): array {
		return array(
			'mode'        => get_post_meta( $tour_id, '_tour_price_mode', true ) ?: 'per_person',
			'base_price'  => (float) get_post_meta( $tour_id, '_tour_base_price', true ),
			'group_price' => (float) get_post_meta( $tour_id, '_tour_group_price', true ),
			'group_size'  => max( 1, (int) get_post_meta( $tour_id, '_tour_group_size', true ) ),
		);
	}

	public static function booking_mode( int $tour_id ): string {
		$mode = get_post_meta( $tour_id, '_tour_booking_mode', true ) ?: 'inherit';
		if ( 'inherit' === $mode ) {
			$mode = \TourismCore\Core\Settings::get( 'default_booking_mode', 'inquiry' );
		}
		return in_array( $mode, array( 'inquiry', 'instant' ), true ) ? $mode : 'inquiry';
	}
}
