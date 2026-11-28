<?php
namespace TourismCore\Customers;

use TourismCore\Database\CustomerRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Customers live in a dedicated table, NOT in wp_users:
 * buyers are not site accounts (smaller attack surface, minimal PII).
 */
final class CustomerService {

	private CustomerRepository $repo;

	public function __construct() {
		$this->repo = new CustomerRepository();
	}

	public function upsert( string $email, string $name, string $phone ): int {
		return $this->repo->upsert( $email, $name, $phone );
	}

	public function get( int $id ): ?array {
		return $this->repo->get( $id );
	}
}
