<?php
namespace TourismCore\Booking;

final class ReferenceGenerator {

	public static function generate( ?\DateTimeImmutable $date = null ): string {
		$date ??= new \DateTimeImmutable( 'now', new \DateTimeZone( 'UTC' ) );
		return 'TB-' . $date->format( 'Ymd' ) . '-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
	}
}
