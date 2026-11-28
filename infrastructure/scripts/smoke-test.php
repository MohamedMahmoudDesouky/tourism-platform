<?php
/**
 * Integration smoke test. Run inside WordPress:
 *   docker compose run --rm wpcli wp eval-file /scripts/smoke-test.php
 * Creates its own test data and removes ONLY that data afterwards.
 */
defined( 'ABSPATH' ) || exit;

$failures = array();
$check = static function ( bool $condition, string $label ) use ( &$failures ) {
	if ( $condition ) {
		WP_CLI::log( 'PASS: ' . $label );
	} else {
		$failures[] = $label;
		WP_CLI::warning( 'FAIL: ' . $label );
	}
};

global $wpdb;
foreach ( array( 'bookings', 'customers', 'payments' ) as $name ) {
	$table = $wpdb->prefix . 'tour_' . $name;
	$check( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table, "table {$table} exists" );
}
foreach ( array( 'tour', 'destination', 'testimonial', 'faq' ) as $type ) {
	$check( post_type_exists( $type ), "CPT {$type} registered" );
}
foreach ( array( 'tour_category', 'tour_tag', 'destination_type' ) as $tax ) {
	$check( taxonomy_exists( $tax ), "taxonomy {$tax} registered" );
}

// Create an isolated test tour.
$tour_id = wp_insert_post( array( 'post_type' => 'tour', 'post_status' => 'publish', 'post_title' => 'SMOKE TEST TOUR (auto)' ) );
update_post_meta( $tour_id, '_tour_price_mode', 'per_person' );
update_post_meta( $tour_id, '_tour_base_price', 100 );
update_post_meta( $tour_id, '_tour_booking_mode', 'instant' );
update_post_meta( $tour_id, '_tour_capacity', 4 );

$service = new \TourismCore\Booking\BookingService();
$repo = new \TourismCore\Database\BookingRepository();
$customer_repo = new \TourismCore\Database\CustomerRepository();
$email = 'smoke-' . wp_rand( 10000, 99999 ) . '@example.test';
$base_input = array(
	'tour_id' => $tour_id,
	'travel_date' => gmdate( 'Y-m-d', strtotime( '+30 days' ) ),
	'travelers_count' => 3,
	'customer_name' => 'Smoke Tester',
	'customer_email' => $email,
	'customer_phone' => '',
	'customer_notes' => 'integration test',
	'company_website' => '',
);

// 1. Instant booking within capacity → confirmed, server-priced.
$result = $service->create_booking( array_merge( $base_input, array( 'submission_token' => bin2hex( random_bytes( 16 ) ) ) ) );
$check( ! is_wp_error( $result ), 'instant booking created' );
$check( ! is_wp_error( $result ) && 'confirmed' === $result['status'], 'instant booking auto-confirmed (capacity validated)' );
$check( ! is_wp_error( $result ) && 300.0 === $result['total'], 'server-side price = 3 x 100' );

// 2. Idempotency: same token → same booking.
$token = bin2hex( random_bytes( 16 ) );
$first = $service->create_booking( array_merge( $base_input, array( 'travelers_count' => 1, 'submission_token' => $token ) ) );
$second = $service->create_booking( array_merge( $base_input, array( 'travelers_count' => 1, 'submission_token' => $token ) ) );
$check( ! is_wp_error( $first ) && ! is_wp_error( $second ) && $first['reference'] === $second['reference'], 'duplicate submission returns same reference' );

// 3. Capacity overflow → rejected (3 + 1 booked of 4; request 2 more).
$overflow = $service->create_booking( array_merge( $base_input, array( 'travelers_count' => 2, 'submission_token' => bin2hex( random_bytes( 16 ) ) ) ) );
$check( is_wp_error( $overflow ) && 'capacity_full' === $overflow->get_error_code(), 'capacity overflow rejected with 409' );

// 4. Status machine: confirmed → completed allowed; completed → confirmed denied.
$booking = $repo->find_by_reference( $result['reference'] );
$done = $service->transition_status( (int) $booking['id'], 'completed' );
$check( ! is_wp_error( $done ), 'confirmed → completed allowed' );
$bad = $service->transition_status( (int) $booking['id'], 'confirmed' );
$check( is_wp_error( $bad ) && 'invalid_transition' === $bad->get_error_code(), 'terminal state cannot reopen' );

// 5. Validation: past date rejected.
$past = $service->create_booking( array_merge( $base_input, array( 'travel_date' => '2000-01-01', 'submission_token' => bin2hex( random_bytes( 16 ) ) ) ) );
$check( is_wp_error( $past ) && 'validation' === $past->get_error_code(), 'past date rejected' );

// Cleanup: only rows created by this test.
foreach ( array( $result, $first ) as $created ) {
	if ( ! is_wp_error( $created ) ) {
		$row = $repo->find_by_reference( $created['reference'] );
		if ( $row ) {
			( new \TourismCore\Database\PaymentRepository() )->delete_for_booking( (int) $row['id'] );
			$repo->delete( (int) $row['id'] );
		}
	}
}
$customer = $customer_repo->find_by_email( $email );
if ( $customer ) {
	$customer_repo->delete( (int) $customer['id'] );
}
wp_delete_post( $tour_id, true );

if ( $failures ) {
	WP_CLI::error( count( $failures ) . ' smoke check(s) FAILED.' );
} else {
	WP_CLI::success( 'All smoke checks passed. Test data cleaned up.' );
}
