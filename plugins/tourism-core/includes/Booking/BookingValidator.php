<?php
namespace TourismCore\Booking;

/**
 * Pure input validation. Returns a clean, typed payload or throws.
 */
final class BookingValidator {

	public const MAX_TRAVELERS = 50;

	public static function validate( array $input, ?\DateTimeImmutable $today = null ): array {
		$today ??= new \DateTimeImmutable( 'today' );
		$errors  = array();

		$tour_id = (int) ( $input['tour_id'] ?? 0 );
		if ( $tour_id <= 0 ) {
			$errors['tour_id'] = 'Invalid tour.';
		}

		$date = trim( (string) ( $input['travel_date'] ?? '' ) );
		$dt   = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		if ( ! $dt || $dt->format( 'Y-m-d' ) !== $date ) {
			$errors['travel_date'] = 'Date must use the YYYY-MM-DD format.';
		} elseif ( $dt <= $today ) {
			$errors['travel_date'] = 'Travel date must be in the future.';
		}

		$travelers = (int) ( $input['travelers_count'] ?? 0 );
		if ( $travelers < 1 || $travelers > self::MAX_TRAVELERS ) {
			$errors['travelers_count'] = sprintf( 'Travelers must be between 1 and %d.', self::MAX_TRAVELERS );
		}

		$name = trim( strip_tags( (string) ( $input['customer_name'] ?? '' ) ) );
		$len  = function_exists( 'mb_strlen' ) ? mb_strlen( $name ) : strlen( $name );
		if ( $len < 2 || $len > 190 ) {
			$errors['customer_name'] = 'Please provide your full name (2–190 characters).';
		}

		$email = strtolower( trim( (string) ( $input['customer_email'] ?? '' ) ) );
		if ( strlen( $email ) > 190 || ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
			$errors['customer_email'] = 'Please provide a valid email address.';
		}

		$phone = trim( (string) ( $input['customer_phone'] ?? '' ) );
		if ( '' !== $phone && ! preg_match( '/^[0-9+\s()\-]{5,25}$/', $phone ) ) {
			$errors['customer_phone'] = 'Phone number contains invalid characters.';
		}

		$notes = trim( strip_tags( (string) ( $input['customer_notes'] ?? '' ) ) );
		if ( strlen( $notes ) > 2000 ) {
			$errors['customer_notes'] = 'Notes are too long (max 2000 characters).';
		}

		$token = (string) ( $input['submission_token'] ?? '' );
		if ( ! preg_match( '/^[a-f0-9]{32,64}$/', $token ) ) {
			$errors['submission_token'] = 'Invalid form token. Please reload the page.';
		}

		if ( '' !== trim( (string) ( $input['company_website'] ?? '' ) ) ) {
			$errors['spam'] = 'Submission rejected.';
		}

		if ( $errors ) {
			throw new ValidationException( $errors );
		}

		return array(
			'tour_id'          => $tour_id,
			'travel_date'      => $date,
			'travelers_count'  => $travelers,
			'customer_name'    => $name,
			'customer_email'   => $email,
			'customer_phone'   => $phone,
			'customer_notes'   => $notes,
			'submission_token' => $token,
		);
	}
}
