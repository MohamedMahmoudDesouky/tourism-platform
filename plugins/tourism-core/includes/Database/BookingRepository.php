<?php
namespace TourismCore\Database;

use TourismCore\Booking\Availability;

defined( 'ABSPATH' ) || exit;

final class BookingRepository {

	private \wpdb $db;
	private string $table;

	public function __construct() {
		global $wpdb;
		$this->db    = $wpdb;
		$this->table = Schema::table( 'bookings' );
	}

	public static function now(): string {
		return current_time( 'mysql', true ); // UTC, audit-friendly.
	}

	public function insert( array $data ): int {
		$now = self::now();
		$row = array(
			'booking_reference' => $data['booking_reference'],
			'idempotency_key'   => $data['idempotency_key'],
			'customer_id'       => (int) $data['customer_id'],
			'tour_id'           => (int) $data['tour_id'],
			'travel_date'       => $data['travel_date'],
			'travelers_count'   => (int) $data['travelers_count'],
			'total_price'       => isset( $data['total_price'] ) ? (float) $data['total_price'] : null,
			'currency'          => $data['currency'],
			'booking_status'    => $data['booking_status'],
			'customer_notes'    => $data['customer_notes'] ?? '',
			'admin_notes'       => '',
			'created_at'        => $now,
			'updated_at'        => $now,
		);
		$formats = array( '%s', '%s', '%d', '%d', '%s', '%d', '%f', '%s', '%s', '%s', '%s', '%s', '%s' );
		$result  = $this->db->insert( $this->table, $row, $formats );
		return false === $result ? 0 : (int) $this->db->insert_id;
	}

	public function is_duplicate_error(): bool {
		return false !== stripos( (string) $this->db->last_error, 'Duplicate entry' );
	}

	public function get( int $id ): ?array {
		$row = $this->db->get_row( $this->db->prepare( "SELECT * FROM {$this->table} WHERE id = %d", $id ), ARRAY_A );
		return $row ?: null;
	}

	public function find_by_reference( string $reference ): ?array {
		$row = $this->db->get_row( $this->db->prepare( "SELECT * FROM {$this->table} WHERE booking_reference = %s", $reference ), ARRAY_A );
		return $row ?: null;
	}

	public function find_by_idempotency_key( string $key ): ?array {
		$row = $this->db->get_row( $this->db->prepare( "SELECT * FROM {$this->table} WHERE idempotency_key = %s", $key ), ARRAY_A );
		return $row ?: null;
	}

	public function update_status( int $id, string $status, ?string $admin_notes = null ): bool {
		$data    = array( 'booking_status' => $status, 'updated_at' => self::now() );
		$formats = array( '%s', '%s' );
		if ( null !== $admin_notes ) {
			$data['admin_notes'] = $admin_notes;
			$formats[]           = '%s';
		}
		return false !== $this->db->update( $this->table, $data, array( 'id' => $id ), $formats, array( '%d' ) );
	}

	public function delete( int $id ): bool {
		return false !== $this->db->delete( $this->table, array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Capacity-protected insert for instant bookings.
	 * The composite index (tour_id, travel_date) + FOR UPDATE under InnoDB
	 * REPEATABLE READ locks the range, preventing concurrent overselling.
	 */
	public function create_with_capacity( array $data, int $capacity ): int|\WP_Error {
		$this->db->query( 'START TRANSACTION' );

		$statuses     = Availability::CONSUMING_STATUSES;
		$placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
		$booked       = (int) $this->db->get_var( $this->db->prepare(
			"SELECT COALESCE(SUM(travelers_count),0) FROM {$this->table}
			 WHERE tour_id = %d AND travel_date = %s AND booking_status IN ($placeholders) FOR UPDATE",
			array_merge( array( (int) $data['tour_id'], $data['travel_date'] ), $statuses )
		) );

		if ( ! Availability::has_capacity( $capacity, $booked, (int) $data['travelers_count'] ) ) {
			$this->db->query( 'ROLLBACK' );
			return new \WP_Error( 'capacity_full', __( 'Not enough places left for this departure.', 'tourism-core' ), array( 'status' => 409 ) );
		}

		$id = $this->insert( $data );
		if ( 0 === $id ) {
			$duplicate = $this->is_duplicate_error();
			$this->db->query( 'ROLLBACK' );
			if ( $duplicate ) {
				$existing = $this->find_by_idempotency_key( $data['idempotency_key'] );
				if ( $existing ) {
					return (int) $existing['id'];
				}
			}
			return new \WP_Error( 'db_error', __( 'Could not save the booking. Please try again.', 'tourism-core' ), array( 'status' => 500 ) );
		}

		$this->db->query( 'COMMIT' );
		return $id;
	}

	public function listing( array $args ): array {
		$defaults = array( 'status' => '', 'search' => '', 'orderby' => 'created_at', 'order' => 'DESC', 'page' => 1, 'per_page' => 20 );
		$args     = wp_parse_args( $args, $defaults );
		$orderby  = in_array( $args['orderby'], array( 'created_at', 'travel_date', 'id' ), true ) ? $args['orderby'] : 'created_at';
		$order    = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';
		$per_page = min( 100, max( 1, (int) $args['per_page'] ) );
		$offset   = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

		$customers = Schema::table( 'customers' );
		$where     = 'WHERE 1=1';
		$params    = array();

		if ( '' !== $args['status'] ) {
			$where   .= ' AND b.booking_status = %s';
			$params[] = $args['status'];
		}
		if ( '' !== $args['search'] ) {
			$like     = '%' . $this->db->esc_like( $args['search'] ) . '%';
			$where   .= ' AND (b.booking_reference LIKE %s OR c.email LIKE %s OR c.full_name LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$join = "FROM {$this->table} b
			LEFT JOIN {$customers} c ON c.id = b.customer_id
			LEFT JOIN {$this->db->posts} p ON p.ID = b.tour_id";

		$count_sql = "SELECT COUNT(*) {$join} {$where}";
		$total     = (int) ( $params ? $this->db->get_var( $this->db->prepare( $count_sql, $params ) ) : $this->db->get_var( $count_sql ) );

		$list_params   = array_merge( $params, array( $per_page, $offset ) );
		$rows          = $this->db->get_results( $this->db->prepare(
			"SELECT b.*, c.full_name, c.email, p.post_title AS tour_title {$join} {$where}
			 ORDER BY b.{$orderby} {$order} LIMIT %d OFFSET %d",
			$list_params
		), ARRAY_A );

		return array( 'items' => $rows ?: array(), 'total' => $total );
	}

	public function count_by_status(): array {
		$rows   = $this->db->get_results( "SELECT booking_status, COUNT(*) AS n FROM {$this->table} GROUP BY booking_status", ARRAY_A );
		$counts = array();
		foreach ( (array) $rows as $row ) {
			$counts[ $row['booking_status'] ] = (int) $row['n'];
		}
		return $counts;
	}
}
