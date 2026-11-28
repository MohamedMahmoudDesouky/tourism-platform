<?php
namespace TourismCore\Fields;

/**
 * Pure parser. Format: one day per line, "Title | Description".
 */
final class Itinerary {

	public static function parse( string $raw ): array {
		$days = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts  = explode( '|', $line, 2 );
			$days[] = array(
				'title'       => trim( $parts[0] ),
				'description' => isset( $parts[1] ) ? trim( $parts[1] ) : '',
			);
		}
		return $days;
	}

	public static function lines( string $raw ): array {
		$items = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$items[] = $line;
			}
		}
		return $items;
	}
}
