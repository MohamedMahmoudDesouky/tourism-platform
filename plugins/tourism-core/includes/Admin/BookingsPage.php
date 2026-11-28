<?php
namespace TourismCore\Admin;

use TourismCore\Database\BookingRepository;
use TourismCore\Database\CustomerRepository;
use TourismCore\Database\PaymentRepository;
use TourismCore\Booking\BookingService;
use TourismCore\Booking\BookingStatus;

defined( 'ABSPATH' ) || exit;

final class BookingsPage {

	public const CAP = 'manage_tourism_bookings';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_tourism_booking_action', array( $this, 'handle_action' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function assets( string $hook ): void {
		if ( false !== strpos( $hook, 'tourism-bookings' ) ) {
			wp_enqueue_style( 'tourism-admin', TOURISM_CORE_URL . 'admin/admin.css', array(), TOURISM_CORE_VERSION );
		}
	}

	public function menu(): void {
		add_menu_page( __( 'Tour Bookings', 'tourism-core' ), __( 'Tour Bookings', 'tourism-core' ), self::CAP, 'tourism-bookings', array( $this, 'render' ), 'dashicons-calendar-alt', 26 );
	}

	public function handle_action(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tourism-core' ) );
		}
		$id = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;
		check_admin_referer( 'tourism_booking_action_' . $id );

		$new_status = isset( $_REQUEST['new_status'] ) ? sanitize_key( $_REQUEST['new_status'] ) : '';
		$notes      = isset( $_POST['admin_notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['admin_notes'] ) ) : '';

		$result = ( new BookingService() )->transition_status( $id, $new_status, $notes );
		$notice = is_wp_error( $result ) ? 'error' : 'updated';

		$back = wp_get_referer() ?: admin_url( 'admin.php?page=tourism-bookings' );
		wp_safe_redirect( add_query_arg( 'tourism_notice', $notice, remove_query_arg( array( '_wpnonce', 'new_status' ), $back ) ) );
		exit;
	}

	public function render(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tourism-core' ) );
		}
		$notice = isset( $_GET['tourism_notice'] ) ? sanitize_key( $_GET['tourism_notice'] ) : '';
		echo '<div class="wrap"><h1>' . esc_html__( 'Tour Bookings', 'tourism-core' ) . '</h1>';
		if ( 'updated' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Booking updated.', 'tourism-core' ) . '</p></div>';
		} elseif ( 'error' === $notice ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'The status change was not allowed or failed.', 'tourism-core' ) . '</p></div>';
		}

		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : '';
		if ( 'view' === $action ) {
			$this->render_detail( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 );
		} else {
			$this->render_list();
		}
		echo '</div>';
	}

	private function render_list(): void {
		$table = new BookingsListTable();
		$table->prepare_items();
		echo '<form method="get"><input type="hidden" name="page" value="tourism-bookings" />';
		$table->views();
		$table->search_box( __( 'Search reference / customer', 'tourism-core' ), 'booking' );
		$table->display();
		echo '</form>';
	}

	private function render_detail( int $id ): void {
		$bookings = new BookingRepository();
		$booking  = $bookings->get( $id );
		if ( ! $booking ) {
			echo '<p>' . esc_html__( 'Booking not found.', 'tourism-core' ) . '</p>';
			return;
		}
		$customer = ( new CustomerRepository() )->get( (int) $booking['customer_id'] );
		$payments = ( new PaymentRepository() )->list_for_booking( $id );
		$status   = BookingStatus::tryFrom( $booking['booking_status'] );
		$back     = admin_url( 'admin.php?page=tourism-bookings' );

		echo '<p><a href="' . esc_url( $back ) . '">&larr; ' . esc_html__( 'Back to bookings', 'tourism-core' ) . '</a></p>';
		echo '<h2>' . esc_html( $booking['booking_reference'] ) . ' <span class="tourism-status tourism-status--' . esc_attr( $booking['booking_status'] ) . '">' . esc_html( $status ? __( $status->label(), 'tourism-core' ) : '' ) . '</span></h2>';
		echo '<table class="widefat striped" style="max-width:720px"><tbody>';
		$rows = array(
			__( 'Tour', 'tourism-core' )        => get_the_title( (int) $booking['tour_id'] ),
			__( 'Customer', 'tourism-core' )    => $customer ? $customer['full_name'] . ' <' . $customer['email'] . '>' : '—',
			__( 'Phone', 'tourism-core' )       => $customer ? $customer['phone'] : '—',
			__( 'Travel date', 'tourism-core' ) => $booking['travel_date'],
			__( 'Travelers', 'tourism-core' )   => $booking['travelers_count'],
			__( 'Total', 'tourism-core' )       => null !== $booking['total_price'] ? tourism_core_price( (float) $booking['total_price'], $booking['currency'] ) : '—',
			__( 'Customer notes', 'tourism-core' ) => $booking['customer_notes'],
			__( 'Admin notes', 'tourism-core' ) => $booking['admin_notes'],
			__( 'Created (UTC)', 'tourism-core' )  => $booking['created_at'],
			__( 'Updated (UTC)', 'tourism-core' )  => $booking['updated_at'],
		);
		foreach ( $rows as $label => $value ) {
			echo '<tr><th style="width:180px">' . esc_html( $label ) . '</th><td>' . esc_html( (string) $value ) . '</td></tr>';
		}
		echo '</tbody></table>';

		if ( $status && ! $status->is_terminal() ) {
			echo '<h3>' . esc_html__( 'Update status', 'tourism-core' ) . '</h3>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'tourism_booking_action_' . $id );
			echo '<input type="hidden" name="action" value="tourism_booking_action" /><input type="hidden" name="id" value="' . esc_attr( (string) $id ) . '" />';
			echo '<select name="new_status">';
			foreach ( $status->allowed_transitions() as $target ) {
				echo '<option value="' . esc_attr( $target->value ) . '">' . esc_html__( $target->label(), 'tourism-core' ) . '</option>';
			}
			echo '</select> ';
			echo '<p><label for="admin_notes">' . esc_html__( 'Admin notes', 'tourism-core' ) . '</label><br /><textarea id="admin_notes" name="admin_notes" rows="3" class="large-text">' . esc_textarea( (string) $booking['admin_notes'] ) . '</textarea></p>';
			submit_button( __( 'Apply', 'tourism-core' ), 'primary', 'submit', false );
			echo '</form>';
		}

		if ( $payments ) {
			echo '<h3>' . esc_html__( 'Payments', 'tourism-core' ) . '</h3><table class="widefat striped" style="max-width:720px"><thead><tr><th>' . esc_html__( 'Provider', 'tourism-core' ) . '</th><th>' . esc_html__( 'Reference', 'tourism-core' ) . '</th><th>' . esc_html__( 'Amount', 'tourism-core' ) . '</th><th>' . esc_html__( 'Status', 'tourism-core' ) . '</th></tr></thead><tbody>';
			foreach ( $payments as $payment ) {
				echo '<tr><td>' . esc_html( $payment['provider'] ) . '</td><td>' . esc_html( $payment['transaction_reference'] ) . '</td><td>' . esc_html( tourism_core_price( (float) $payment['amount'], $payment['currency'] ) ) . '</td><td>' . esc_html( $payment['payment_status'] ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
	}
}
