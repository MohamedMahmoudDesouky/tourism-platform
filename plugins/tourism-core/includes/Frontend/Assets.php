<?php
namespace TourismCore\Frontend;

defined( 'ABSPATH' ) || exit;

final class Assets {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register' ) );
	}

	public function register(): void {
		wp_register_style( 'tourism-booking', TOURISM_CORE_URL . 'public/css/booking.css', array(), TOURISM_CORE_VERSION );
		wp_register_script( 'tourism-booking', TOURISM_CORE_URL . 'public/js/booking.js', array(), TOURISM_CORE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}

	public static function enqueue_form( int $tour_id ): void {
		wp_enqueue_style( 'tourism-booking' );
		wp_enqueue_script( 'tourism-booking' );
		wp_localize_script( 'tourism-booking', 'TourismCoreBooking', array(
			'restUrl' => esc_url_raw( rest_url( 'tourism-core/v1/' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'tourId'  => $tour_id,
			'strings' => array(
				'submitting' => __( 'Submitting…', 'tourism-core' ),
				'quoteError' => __( 'Could not refresh the price. It will be confirmed by our team.', 'tourism-core' ),
			),
		) );
	}
}
