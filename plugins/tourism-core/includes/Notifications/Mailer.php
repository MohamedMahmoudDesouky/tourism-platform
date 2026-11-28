<?php
namespace TourismCore\Notifications;

use TourismCore\Core\Settings;
use TourismCore\Booking\BookingStatus;

defined( 'ABSPATH' ) || exit;

final class Mailer {

	private function send( string $to, string $subject, string $body ): void {
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$sent    = wp_mail( $to, $subject, $body, $headers );
		if ( ! $sent ) {
			error_log( '[tourism-core] mail failure to ' . $to . ' subject: ' . $subject );
		}
	}

	private function wrap( string $title, string $html ): string {
		$company = esc_html( Settings::get( 'company_name', get_bloginfo( 'name' ) ) );
		return '<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto">'
			. '<h2 style="color:#0F6E6B">' . $company . '</h2>'
			. '<h3>' . esc_html( $title ) . '</h3>' . $html
			. '<p style="color:#667;font-size:12px">' . esc_html__( 'This is an automated message.', 'tourism-core' ) . '</p></div>';
	}

	private function summary( array $booking, string $tour_title ): string {
		$status = BookingStatus::tryFrom( $booking['booking_status'] );
		$rows   = array(
			__( 'Reference', 'tourism-core' )  => $booking['booking_reference'],
			__( 'Tour', 'tourism-core' )       => $tour_title,
			__( 'Travel date', 'tourism-core' )=> $booking['travel_date'],
			__( 'Travelers', 'tourism-core' )  => (string) $booking['travelers_count'],
			__( 'Status', 'tourism-core' )     => $status ? $status->label() : $booking['booking_status'],
		);
		if ( null !== $booking['total_price'] ) {
			$rows[ __( 'Estimated total', 'tourism-core' ) ] = tourism_core_price( (float) $booking['total_price'], $booking['currency'] );
		}
		$html = '<table cellpadding="6" style="border-collapse:collapse">';
		foreach ( $rows as $label => $value ) {
			$html .= '<tr><td><strong>' . esc_html( $label ) . '</strong></td><td>' . esc_html( $value ) . '</td></tr>';
		}
		return $html . '</table>';
	}

	public function new_booking_admin( array $booking, string $tour_title ): void {
		$to = Settings::get( 'notify_email', get_bloginfo( 'admin_email' ) );
		$this->send(
			$to,
			sprintf( '[%s] New booking %s', Settings::get( 'company_name', '' ), $booking['booking_reference'] ),
			$this->wrap( __( 'New booking received', 'tourism-core' ), $this->summary( $booking, $tour_title )
				. '<p>' . esc_html__( 'Review it in the WordPress admin under Tour Bookings.', 'tourism-core' ) . '</p>' )
		);
	}

	public function booking_receipt( array $booking, string $tour_title ): void {
		$customer = ( new \TourismCore\Database\CustomerRepository() )->get( (int) $booking['customer_id'] );
		if ( ! $customer ) {
			return;
		}
		$inquiry = 'pending' === $booking['booking_status'];
		$message = $inquiry
			? __( 'We received your request. Our team will confirm availability and final pricing by email.', 'tourism-core' )
			: __( 'Your reservation has been recorded with the status below.', 'tourism-core' );
		$this->send(
			$customer['email'],
			sprintf( __( 'Your booking request %s', 'tourism-core' ), $booking['booking_reference'] ),
			$this->wrap( __( 'Thank you for your request', 'tourism-core' ), '<p>' . esc_html( $message ) . '</p>' . $this->summary( $booking, $tour_title ) )
		);
	}

	public function status_update( array $booking, string $tour_title ): void {
		$customer = ( new \TourismCore\Database\CustomerRepository() )->get( (int) $booking['customer_id'] );
		if ( ! $customer ) {
			return;
		}
		$status = BookingStatus::tryFrom( $booking['booking_status'] );
		$this->send(
			$customer['email'],
			sprintf( __( 'Booking %s — %s', 'tourism-core' ), $booking['booking_reference'], $status ? $status->label() : '' ),
			$this->wrap( __( 'Your booking status changed', 'tourism-core' ), $this->summary( $booking, $tour_title ) )
		);
	}

	public function contact_message( string $name, string $email, string $message ): bool {
		$to   = Settings::get( 'notify_email', get_bloginfo( 'admin_email' ) );
		$body = $this->wrap( __( 'New contact message', 'tourism-core' ),
			'<p><strong>' . esc_html( $name ) . '</strong> (' . esc_html( $email ) . ')</p>'
			. '<p>' . nl2br( esc_html( $message ) ) . '</p>' );
		$headers = array( 'Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . sanitize_email( $email ) );
		$sent    = wp_mail( $to, sprintf( '[%s] Contact message', Settings::get( 'company_name', '' ) ), $body, $headers );
		if ( ! $sent ) {
			error_log( '[tourism-core] contact mail failure' );
		}
		return $sent;
	}
}
