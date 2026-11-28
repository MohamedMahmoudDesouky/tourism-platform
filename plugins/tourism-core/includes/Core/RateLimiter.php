<?php
namespace TourismCore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Best-effort per-IP rate limiting for public write endpoints.
 * Hard duplicate protection is enforced by the DB unique idempotency key.
 */
final class RateLimiter {

	public static function allow( string $route, int $limit = 10, int $window = 60 ): bool {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key = 'tourism_rl_' . md5( $ip . '|' . $route );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return false;
		}
		set_transient( $key, $count + 1, $window );
		return true;
	}
}
