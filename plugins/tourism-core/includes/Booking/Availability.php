<?php
namespace TourismCore\Booking;

/**
 * Pure capacity rules. Inquiry bookings (pending) do NOT consume capacity;
 * only validated commitments do.
 */
final class Availability {

	public const CONSUMING_STATUSES = array( 'confirmed', 'pending_payment' );

	public static function has_capacity( int $capacity, int $booked, int $requested ): bool {
		if ( $capacity <= 0 ) {
			return true; // Unlimited.
		}
		return ( $booked + $requested ) <= $capacity;
	}
}
