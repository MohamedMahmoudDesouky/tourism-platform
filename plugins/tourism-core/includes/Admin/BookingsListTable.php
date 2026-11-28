<?php
namespace TourismCore\Admin;

use TourismCore\Database\BookingRepository;
use TourismCore\Booking\BookingStatus;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

final class BookingsListTable extends \WP_List_Table {

	private BookingRepository $repo;

	public function __construct() {
		parent::__construct( array( 'singular' => 'booking', 'plural' => 'bookings', 'ajax' => false ) );
		$this->repo = new BookingRepository();
	}

	public function get_columns(): array {
		return array(
			'booking_reference' => __( 'Reference', 'tourism-core' ),
			'tour_title'        => __( 'Tour', 'tourism-core' ),
			'full_name'         => __( 'Customer', 'tourism-core' ),
			'travel_date'       => __( 'Travel date', 'tourism-core' ),
			'travelers_count'   => __( 'Travelers', 'tourism-core' ),
			'total_price'       => __( 'Total', 'tourism-core' ),
			'booking_status'    => __( 'Status', 'tourism-core' ),
			'created_at'        => __( 'Created (UTC)', 'tourism-core' ),
		);
	}

	public function get_sortable_columns(): array {
		return array(
			'created_at'  => array( 'created_at', true ),
			'travel_date' => array( 'travel_date', false ),
		);
	}

	public function get_views(): array {
		$counts  = $this->repo->count_by_status();
		$current = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
		$base    = admin_url( 'admin.php?page=tourism-bookings' );
		$total   = array_sum( $counts );
		$views   = array( 'all' => sprintf( '<a href="%s"%s>%s (%d)</a>', esc_url( $base ), '' === $current ? ' class="current"' : '', esc_html__( 'All', 'tourism-core' ), $total ) );
		foreach ( BookingStatus::cases() as $status ) {
			$n = $counts[ $status->value ] ?? 0;
			if ( ! $n ) {
				continue;
			}
			$url     = add_query_arg( 'status', $status->value, $base );
			$views[ $status->value ] = sprintf( '<a href="%s"%s>%s (%d)</a>', esc_url( $url ), $current === $status->value ? ' class="current"' : '', esc_html__( $status->label(), 'tourism-core' ), $n );
		}
		return $views;
	}

	public function prepare_items(): void {
		$per_page = 20;
		$result   = $this->repo->listing( array(
			'status'   => isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '',
			'search'   => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			'orderby'  => isset( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : 'created_at',
			'order'    => isset( $_GET['order'] ) ? sanitize_key( $_GET['order'] ) : 'DESC',
			'page'     => $this->get_pagenum(),
			'per_page' => $per_page,
		) );
		$this->items = $result['items'];
		$this->set_pagination_args( array( 'total_items' => $result['total'], 'per_page' => $per_page ) );
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
	}

	public function column_default( $item, $column_name ) {
		return esc_html( (string) ( $item[ $column_name ] ?? '' ) );
	}

	public function column_booking_reference( $item ): string {
		$view_url = admin_url( 'admin.php?page=tourism-bookings&action=view&id=' . (int) $item['id'] );
		$ref      = '<a href="' . esc_url( $view_url ) . '"><strong>' . esc_html( $item['booking_reference'] ) . '</strong></a>';
		$actions  = array();
		$status   = BookingStatus::tryFrom( $item['booking_status'] );
		if ( $status ) {
			foreach ( $status->allowed_transitions() as $target ) {
				$url = wp_nonce_url(
					admin_url( 'admin-post.php?action=tourism_booking_action&id=' . (int) $item['id'] . '&new_status=' . $target->value ),
					'tourism_booking_action_' . (int) $item['id']
				);
				$actions[ $target->value ] = '<a href="' . esc_url( $url ) . '">' . esc_html__( $target->label(), 'tourism-core' ) . '</a>';
			}
		}
		return $ref . $this->row_actions( $actions );
	}

	public function column_full_name( $item ): string {
		return esc_html( (string) $item['full_name'] ) . '<br /><small>' . esc_html( (string) $item['email'] ) . '</small>';
	}

	public function column_total_price( $item ): string {
		return null !== $item['total_price'] ? esc_html( tourism_core_price( (float) $item['total_price'], $item['currency'] ) ) : '—';
	}

	public function column_booking_status( $item ): string {
		$status = BookingStatus::tryFrom( $item['booking_status'] );
		return '<span class="tourism-status tourism-status--' . esc_attr( $item['booking_status'] ) . '">'
			. esc_html( $status ? __( $status->label(), 'tourism-core' ) : $item['booking_status'] ) . '</span>';
	}

	public function no_items(): void {
		esc_html_e( 'No bookings found.', 'tourism-core' );
	}
}
