<?php
/**
 * Lightweight PSR-4 autoloader. The plugin has zero runtime Composer dependency;
 * Composer is used for development tooling only.
 */
namespace TourismCore;

defined( 'ABSPATH' ) || exit;

final class Autoloader {

	public static function register(): void {
		spl_autoload_register( static function ( string $class ): void {
			$prefix = 'TourismCore\\';
			if ( ! str_starts_with( $class, $prefix ) ) {
				return;
			}
			$relative = substr( $class, strlen( $prefix ) );
			$file     = __DIR__ . '/' . str_replace( '\\', '/', $relative ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		} );
	}
}
