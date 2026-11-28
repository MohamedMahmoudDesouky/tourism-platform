<?php
namespace TourismCore\Database;

defined( 'ABSPATH' ) || exit;

final class CustomerRepository {

	private \wpdb $db;
	private string $table;

	public function __construct() {
		global $wpdb;
		$this->db    = $wpdb;
		$this->table = Schema::table( 'customers' );
	}

	public function find_by_email( string $email ): ?array {
		$row = $this->db->get_row( $this->db->prepare( "SELECT * FROM {$this->table} WHERE email = %s", strtolower( $email ) ), ARRAY_A );
		return $row ?: null;
	}

	public function get( int $id ): ?array {
		$row = $this->db->get_row( $this->db->prepare( "SELECT * FROM {$this->table} WHERE id = %d", $id ), ARRAY_A );
		return $row ?: null;
	}

	public function upsert( string $email, string $name, string $phone ): int {
		$email    = strtolower( $email );
		$existing = $this->find_by_email( $email );
		$now      = BookingRepository::now();

		if ( $existing ) {
			$data = array( 'updated_at' => $now );
			if ( '' !== $name ) {
				$data['full_name'] = $name;
			}
			if ( '' !== $phone ) {
				$data['phone'] = $phone;
			}
			$this->db->update( $this->table, $data, array( 'id' => (int) $existing['id'] ) );
			return (int) $existing['id'];
		}

		$result = $this->db->insert( $this->table, array(
			'email'      => $email,
			'full_name'  => $name,
			'phone'      => $phone,
			'created_at' => $now,
			'updated_at' => $now,
		), array( '%s', '%s', '%s', '%s', '%s' ) );

		if ( false === $result ) {
			$existing = $this->find_by_email( $email ); // Unique-key race: re-fetch.
			if ( $existing ) {
				return (int) $existing['id'];
			}
			return 0;
		}
		return (int) $this->db->insert_id;
	}

	public function delete( int $id ): bool {
		return false !== $this->db->delete( $this->table, array( 'id' => $id ), array( '%d' ) );
	}
}
