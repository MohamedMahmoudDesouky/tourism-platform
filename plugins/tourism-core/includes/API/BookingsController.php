<?php
namespace TourismCore\API;

use TourismCore\Core\RateLimiter;
use TourismCore\Booking\BookingService;
use TourismCore\Booking\PriceCalculator;
use TourismCore\Booking\Pricing;
use TourismCore\Database\BookingRepository;
use TourismCore\Database\CustomerRepository;

defined( 'ABSPATH' ) || exit;

final class BookingsController {

	public function register_routes(): void {
		register_rest_route( 'tourism-core/v1', '/bookings', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'create' ),
			'permission_callback' => array( $this, 'check_nonce' ),
		) );

		register_rest_route( 'tourism-core/v1', '/bookings/quote', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'quote' ),
			'permission_callback' => array( $this, 'check_nonce' ),
		) );

		register_rest_route( 'tourism-core/v1', '/bookings/lookup', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'lookup' ),
			'permission_callback' => '__return_true',
			'args'                => array(
				'reference' => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
				'email'     => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_email' ),
			),
		) );
	}

	public function check_nonce( \WP_REST_Request $request ): bool {
		$nonce = $request->get_header( 'x_wp_nonce' );
		return is_string( $nonce ) && wp_verify_nonce( $nonce, 'wp_rest' ) !== false;
	}

	private function error( \WP_Error $error ): \WP_REST_Response {
		$data   = $error->get_error_data();
		$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 400;
		return new \WP_REST_Response( array(
			'error'   => $error->get_error_code(),
			'message' => $error->get_error_message(),
			'fields'  => is_array( $data ) && isset( $data['fields'] ) ? $data['fields'] : null,
		), $status );
	}

	public function create( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! RateLimiter::allow( 'rest_booking', 8, 60 ) ) {
			return new \WP_REST_Response( array( 'error' => 'rate_limited', 'message' => 'Too many requests.' ), 429 );
		}
		$result = ( new BookingService() )->create_booking( $request->get_params() );
		if ( is_wp_error( $result ) ) {
			return $this->error( $result );
		}
		unset( $result['booking'] );
		return new \WP_REST_Response( $result, $result['duplicate'] ? 200 : 201 );
	}

	public function quote( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! RateLimiter::allow( 'rest_quote', 30, 60 ) ) {
			return new \WP_REST_Response( array( 'error' => 'rate_limited' ), 429 );
		}
		$tour_id   = absint( $request->get_param( 'tour_id' ) );
		$travelers = absint( $request->get_param( 'travelers_count' ) );
		$post      = get_post( $tour_id );
		if ( ! $post || 'tour' !== $post->post_type || 'publish' !== $post->post_status || $travelers < 1 || $travelers > 50 ) {
			return new \WP_REST_Response( array( 'error' => 'validation', 'message' => 'Invalid tour or travelers.' ), 400 );
		}
		$quote = PriceCalculator::calculate( Pricing::for_tour( $tour_id ), $travelers );
		$quote['currency'] = \TourismCore\Core\Settings::get( 'currency', 'USD' );
		$quote['formatted'] = tourism_core_price( $quote['total'], $quote['currency'] );
		return new \WP_REST_Response( $quote, 200 );
	}

	public function lookup( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! RateLimiter::allow( 'rest_lookup', 10, 60 ) ) {
			return new \WP_REST_Response( array( 'error' => 'rate_limited' ), 429 );
		}
		$booking  = ( new BookingRepository() )->find_by_reference( (string) $request['reference'] );
		$customer = $booking ? ( new CustomerRepository() )->get( (int) $booking['customer_id'] ) : null;
		// Generic 404 on any mismatch: prevents reference enumeration.
		if ( ! $booking || ! $customer || strtolower( (string) $request['email'] ) !== strtolower( $customer['email'] ) ) {
			return new \WP_REST_Response( array( 'error' => 'not_found' ), 404 );
		}
		return new \WP_REST_Response( array(
			'reference'   => $booking['booking_reference'],
			'status'      => $booking['booking_status'],
			'tour'        => get_the_title( (int) $booking['tour_id'] ),
			'travel_date' => $booking['travel_date'],
			'travelers'   => (int) $booking['travelers_count'],
		), 200 );
	}
}
