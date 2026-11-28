<?php
namespace TourismCore\Booking;

/**
 * Pure server-side price calculation. The client NEVER supplies prices.
 */
final class PriceCalculator {

	/**
	 * @param array{mode?:string,base_price?:float,group_price?:float,group_size?:int} $pricing
	 * @return array{total:float,mode:string,travelers:int,units:int}
	 */
	public static function calculate( array $pricing, int $travelers ): array {
		if ( $travelers < 1 ) {
			throw new \InvalidArgumentException( 'Travelers must be at least 1.' );
		}
		$mode = $pricing['mode'] ?? 'per_person';

		if ( 'per_group' === $mode ) {
			$price = (float) ( $pricing['group_price'] ?? 0 );
			$size  = max( 1, (int) ( $pricing['group_size'] ?? 1 ) );
			if ( $price < 0 ) {
				throw new \InvalidArgumentException( 'Price cannot be negative.' );
			}
			$units = (int) ceil( $travelers / $size );
			$total = $price * $units;
		} else {
			$mode  = 'per_person';
			$price = (float) ( $pricing['base_price'] ?? 0 );
			if ( $price < 0 ) {
				throw new \InvalidArgumentException( 'Price cannot be negative.' );
			}
			$units = $travelers;
			$total = $price * $travelers;
		}

		return array(
			'total'     => round( $total, 2 ),
			'mode'      => $mode,
			'travelers' => $travelers,
			'units'     => $units,
		);
	}
}
