<?php
/**
 * Public template API. Themes call these guarded with function_exists().
 */
defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'tourism_core_price' ) ) {
	/**
	 * Format an amount using the platform currency (or an explicit one).
	 */
	function tourism_core_price( float $amount, ?string $currency = null ): string {
		$currency = $currency ?: \TourismCore\Core\Settings::get( 'currency', 'USD' );
		$symbols  = array( 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'EGP' => 'E£' );
		$symbol   = $symbols[ $currency ] ?? $currency . ' ';
		$decimals = ( floor( $amount ) === $amount ) ? 0 : 2;
		return $symbol . number_format( $amount, $decimals );
	}
}

if ( ! function_exists( 'tourism_core_bookings_enabled' ) ) {
	function tourism_core_bookings_enabled(): bool {
		return (bool) \TourismCore\Core\Settings::get( 'booking_enabled', true );
	}
}
