<?php
namespace TourismCore\Database;

defined( 'ABSPATH' ) || exit;

final class PaymentRepository {

	private \wpdb $db;
	private string $table;

	public function __construct() {
		global $wpdb;
		$this->db    = $wpdb;
		$this->table = Schema::table( 'payments' );
	}

	public function create( int $booking_id, string $provider, string $reference, float $amount, string $currency, string $status = 'pending' ): int {
		$now    = BookingRepository::now();
		$result = $this->db->insert( $this->table, array(
			'booking_id'            => $booking_id,
			'provider'              => $provider,
			'transaction_reference' => $reference,
			'amount'                => $amount,
			'currency'              => $currency,
			'payment_status'        => $status,
			'created_at'            => $now,
			'updated_at'            => $now,
		), array( '%d', '%s', '%s', '%f', '%s', '%s', '%s', '%s' ) );
		return false === $result ? 0 : (int) $this->db->insert_id;
	}

	public function find_by_provider_reference( string $provider, string $reference ): ?array {
		$row = $this->db->get_row( $this->db->prepare(
			"SELECT * FROM {$this->table} WHERE provider = %s AND transaction_reference = %s",
			$provider, $reference
		), ARRAY_A );
		return $row ?: null;
	}

	public function update_status( int $id, string $status ): bool {
		return false !== $this->db->update(
			$this->table,
			array( 'payment_status' => $status, 'updated_at' => BookingRepository::now() ),
			array( 'id' => $id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
	}

	public function list_for_booking( int $booking_id ): array {
		$rows = $this->db->get_results( $this->db->prepare(
			"SELECT * FROM {$this->table} WHERE booking_id = %d ORDER BY id DESC", $booking_id
		), ARRAY_A );
		return $rows ?: array();
	}

	public function delete_for_booking( int $booking_id ): void {
		$this->db->delete( $this->table, array( 'booking_id' => $booking_id ), array( '%d' ) );
	}
}
