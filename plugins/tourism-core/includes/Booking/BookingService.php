<?php
namespace TourismCore\Booking;

use TourismCore\Core\Settings;
use TourismCore\Database\BookingRepository;
use TourismCore\Database\PaymentRepository;
use TourismCore\Customers\CustomerService;
use TourismCore\Notifications\Mailer;
use TourismCore\Payments\PaymentManager;

defined( 'ABSPATH' ) || exit;

final class BookingService {

	private BookingRepository $bookings;
	private CustomerService $customers;
	private Mailer $mailer;

	public function __construct() {
		$this->bookings  = new BookingRepository();
		$this->customers = new CustomerService();
		$this->mailer    = new Mailer();
	}

	/**
	 * @return array|\WP_Error {reference,status,mode,total,currency,payment_url,duplicate}
	 */
	public function create_booking( array $input ): array|\WP_Error {
		if ( ! Settings::get( 'booking_enabled', 1 ) ) {
			return new \WP_Error( 'disabled', __( 'Bookings are currently disabled.', 'tourism-core' ), array( 'status' => 403 ) );
		}

		try {
			$clean = BookingValidator::validate( $input );
		} catch ( ValidationException $e ) {
			return new \WP_Error( 'validation', implode( ' ', $e->errors() ), array( 'status' => 400, 'fields' => $e->errors() ) );
		}

		$tour = get_post( $clean['tour_id'] );
		if ( ! $tour || 'tour' !== $tour->post_type || 'publish' !== $tour->post_status ) {
			return new \WP_Error( 'not_found', __( 'Tour not found.', 'tourism-core' ), array( 'status' => 404 ) );
		}

		// Idempotency: the same form token always maps to the same booking.
		$existing = $this->bookings->find_by_idempotency_key( $clean['submission_token'] );
		if ( $existing ) {
			return $this->result( $existing, true );
		}

		$customer_id = $this->customers->upsert( $clean['customer_email'], $clean['customer_name'], $clean['customer_phone'] );
		if ( 0 === $customer_id ) {
			return new \WP_Error( 'db_error', __( 'Could not save customer details.', 'tourism-core' ), array( 'status' => 500 ) );
		}

		$mode     = Pricing::booking_mode( $clean['tour_id'] );
		$quote    = PriceCalculator::calculate( Pricing::for_tour( $clean['tour_id'] ), $clean['travelers_count'] );
		$currency = Settings::get( 'currency', 'USD' );

		$data = array(
			'booking_reference' => $this->unique_reference(),
			'idempotency_key'   => $clean['submission_token'],
			'customer_id'       => $customer_id,
			'tour_id'           => $clean['tour_id'],
			'travel_date'       => $clean['travel_date'],
			'travelers_count'   => $clean['travelers_count'],
			'total_price'       => $quote['total'],
			'currency'          => $currency,
			'booking_status'    => 'inquiry' === $mode ? BookingStatus::Pending->value : BookingStatus::Confirmed->value,
			'customer_notes'    => $clean['customer_notes'],
		);

		$payment_url = null;

		if ( 'instant' === $mode ) {
			$provider = ( new PaymentManager() )->active_provider();
			if ( $provider ) {
				$data['booking_status'] = BookingStatus::PendingPayment->value;
			}
			$capacity = (int) get_post_meta( $clean['tour_id'], '_tour_capacity', true );
			$id       = $this->bookings->create_with_capacity( $data, $capacity );
			if ( is_wp_error( $id ) ) {
				return $id;
			}

			if ( $provider ) {
				$payments = new PaymentRepository();
				try {
					$checkout    = $provider->create_checkout( $id, $quote['total'], $currency, $this->return_url( $tour ) );
					$payment_id  = $payments->create( $id, $provider->slug(), $checkout['transaction_reference'], $quote['total'], $currency );
					if ( 0 === $payment_id ) {
						throw new \RuntimeException( 'Payment row could not be created.' );
					}
					$payment_url = $checkout['url'];
				} catch ( \Throwable $e ) {
					error_log( '[tourism-core] payment init failed: ' . $e->getMessage() );
					$this->bookings->update_status( $id, BookingStatus::Cancelled->value, 'Payment initialization failed.' );
					return new \WP_Error( 'payment_init', __( 'Payment could not be initialized. Please contact us.', 'tourism-core' ), array( 'status' => 502 ) );
				}
			}
		} else {
			$id = $this->bookings->insert( $data );
			if ( 0 === $id ) {
				if ( $this->bookings->is_duplicate_error() ) {
					$existing = $this->bookings->find_by_idempotency_key( $clean['submission_token'] );
					if ( $existing ) {
						return $this->result( $existing, true );
					}
				}
				return new \WP_Error( 'db_error', __( 'Could not save the booking. Please try again.', 'tourism-core' ), array( 'status' => 500 ) );
			}
		}

		$booking = $this->bookings->get( $id );
		$this->mailer->new_booking_admin( $booking, $tour->post_title );
		$this->mailer->booking_receipt( $booking, $tour->post_title );

		do_action( 'tourism_core_booking_created', $id, $booking );

		$result                = $this->result( $booking, false );
		$result['payment_url'] = $payment_url;
		return $result;
	}

	public function transition_status( int $id, string $target, string $admin_notes = '' ): array|\WP_Error {
		$booking = $this->bookings->get( $id );
		if ( ! $booking ) {
			return new \WP_Error( 'not_found', __( 'Booking not found.', 'tourism-core' ), array( 'status' => 404 ) );
		}
		$current = BookingStatus::tryFrom( $booking['booking_status'] );
		$new     = BookingStatus::tryFrom( $target );
		if ( ! $current || ! $new ) {
			return new \WP_Error( 'invalid_status', __( 'Unknown booking status.', 'tourism-core' ), array( 'status' => 400 ) );
		}
		if ( ! $current->can_transition_to( $new ) ) {
			return new \WP_Error(
				'invalid_transition',
				sprintf( 'Cannot move booking from "%s" to "%s".', $current->label(), $new->label() ),
				array( 'status' => 409 )
			);
		}
		if ( ! $this->bookings->update_status( $id, $new->value, sanitize_textarea_field( $admin_notes ) ) ) {
			return new \WP_Error( 'db_error', __( 'Could not update the booking.', 'tourism-core' ), array( 'status' => 500 ) );
		}

		$booking = $this->bookings->get( $id );
		$tour    = get_post( (int) $booking['tour_id'] );
		$title   = $tour ? $tour->post_title : '#' . $booking['tour_id'];

		if ( in_array( $new, array( BookingStatus::Confirmed, BookingStatus::Cancelled, BookingStatus::Rejected ), true ) ) {
			$this->mailer->status_update( $booking, $title );
		}
		do_action( 'tourism_core_booking_status_changed', $id, $current->value, $new->value );

		return $booking;
	}

	private function unique_reference(): string {
		for ( $i = 0; $i < 5; $i++ ) {
			$reference = ReferenceGenerator::generate();
			if ( ! $this->bookings->find_by_reference( $reference ) ) {
				return $reference;
			}
		}
		return ReferenceGenerator::generate() . wp_rand( 10, 99 );
	}

	private function return_url( \WP_Post $tour ): string {
		return add_query_arg( 'tourism_payment', 'return', get_permalink( $tour ) );
	}

	private function result( array $booking, bool $duplicate ): array {
		return array(
			'reference' => $booking['booking_reference'],
			'status'    => $booking['booking_status'],
			'mode'      => Pricing::booking_mode( (int) $booking['tour_id'] ),
			'total'     => null !== $booking['total_price'] ? (float) $booking['total_price'] : null,
			'currency'  => $booking['currency'],
			'duplicate' => $duplicate,
			'booking'   => $booking,
		);
	}
}
