<?php
namespace TourismCore\Payments;

use TourismCore\Database\PaymentRepository;
use TourismCore\Database\BookingRepository;
use TourismCore\Booking\BookingService;
use TourismCore\Booking\BookingStatus;

defined( 'ABSPATH' ) || exit;

/**
 * Generic, idempotent webhook endpoint. Signature verification is delegated
 * to the provider module; a redirect from checkout NEVER confirms a payment.
 */
final class WebhookController {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		register_rest_route( 'tourism-core/v1', '/payments/webhook/(?P<provider>[a-z0-9\-]+)', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'handle' ),
			'permission_callback' => '__return_true', // Authenticated by provider signature.
			'args'                => array(
				'provider' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
			),
		) );
	}

	public function handle( \WP_REST_Request $request ): \WP_REST_Response {
		$provider = ( new PaymentManager() )->get( (string) $request['provider'] );
		if ( ! $provider ) {
			return new \WP_REST_Response( array( 'error' => 'unknown_provider' ), 400 );
		}

		$payload = $request->get_body();
		$headers = array();
		foreach ( $request->get_headers() as $key => $values ) {
			$headers[ strtolower( $key ) ] = is_array( $values ) ? implode( ',', $values ) : (string) $values;
		}

		if ( ! $provider->verify_signature( $payload, $headers ) ) {
			return new \WP_REST_Response( array( 'error' => 'invalid_signature' ), 403 );
		}

		try {
			$event = $provider->parse_event( $payload );
		} catch ( \Throwable $e ) {
			error_log( '[tourism-core] webhook parse error: ' . $e->getMessage() );
			return new \WP_REST_Response( array( 'error' => 'invalid_payload' ), 400 );
		}

		if ( ! in_array( $event['status'], array( 'paid', 'failed', 'refunded' ), true ) || '' === $event['transaction_reference'] ) {
			return new \WP_REST_Response( array( 'error' => 'unsupported_event' ), 400 );
		}

		$payments = new PaymentRepository();
		$payment  = $payments->find_by_provider_reference( $provider->slug(), $event['transaction_reference'] );
		if ( ! $payment ) {
			return new \WP_REST_Response( array( 'error' => 'unknown_transaction' ), 404 );
		}

		if ( $payment['payment_status'] === $event['status'] ) {
			return new \WP_REST_Response( array( 'ok' => true, 'duplicate' => true ), 200 ); // Idempotent replay.
		}

		if ( 'paid' === $event['status'] && abs( (float) $payment['amount'] - (float) $event['amount'] ) > 0.009 ) {
			error_log( '[tourism-core] webhook amount mismatch for payment ' . $payment['id'] );
			return new \WP_REST_Response( array( 'error' => 'amount_mismatch' ), 400 );
		}

		$payments->update_status( (int) $payment['id'], $event['status'] );

		$bookings = new BookingRepository();
		$booking  = $bookings->get( (int) $payment['booking_id'] );
		if ( $booking ) {
			$service = new BookingService();
			$current = BookingStatus::tryFrom( $booking['booking_status'] );
			if ( 'paid' === $event['status'] && BookingStatus::PendingPayment === $current ) {
				$service->transition_status( (int) $booking['id'], 'confirmed', 'Payment verified via webhook.' );
			} elseif ( 'refunded' === $event['status'] && $current && $current->can_transition_to( BookingStatus::Cancelled ) ) {
				$service->transition_status( (int) $booking['id'], 'cancelled', 'Payment refunded.' );
			}
			// 'failed' leaves the booking in pending_payment so the customer can retry.
		}

		do_action( 'tourism_core_payment_processed', (int) $payment['id'], $event );
		return new \WP_REST_Response( array( 'ok' => true ), 200 );
	}
}
