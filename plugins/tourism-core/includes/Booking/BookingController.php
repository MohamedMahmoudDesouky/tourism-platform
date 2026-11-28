<?php
namespace TourismCore\Booking;

use TourismCore\Core\RateLimiter;

defined( 'ABSPATH' ) || exit;

/**
 * No-JS form handler via admin-post.php. Works with JavaScript disabled.
 */
final class BookingController {

	public function __construct() {
		add_action( 'admin_post_tourism_submit_booking', array( $this, 'handle' ) );
		add_action( 'admin_post_nopriv_tourism_submit_booking', array( $this, 'handle' ) );
	}

	public function handle(): void {
		check_admin_referer( 'tourism_submit_booking', 'tourism_booking_nonce' );

		$input   = wp_unslash( $_POST );
		$tour_id = (int) ( $input['tour_id'] ?? 0 );
		$back    = $tour_id ? get_permalink( $tour_id ) : home_url( '/' );
		$back    = $back ? $back : home_url( '/' );

		if ( ! RateLimiter::allow( 'booking_form', 8, 60 ) ) {
			$this->redirect( $back, 'error', 'rate_limited' );
		}

		$service = new BookingService();
		$result  = $service->create_booking( $input );

		if ( is_wp_error( $result ) ) {
			$this->redirect( $back, 'error', $result->get_error_code() );
		}

		if ( ! empty( $result['payment_url'] ) ) {
			wp_redirect( esc_url_raw( $result['payment_url'] ) ); // Hosted checkout only.
			exit;
		}

		wp_safe_redirect( add_query_arg(
			array( 'tourism_booking' => 'success', 'tourism_ref' => rawurlencode( $result['reference'] ) ),
			$back
		) . '#tourism-booking' );
		exit;
	}

	private function redirect( string $back, string $state, string $reason = '' ): void {
		wp_safe_redirect( add_query_arg(
			array( 'tourism_booking' => $state, 'tourism_reason' => $reason ),
			$back
		) . '#tourism-booking' );
		exit;
	}
}
