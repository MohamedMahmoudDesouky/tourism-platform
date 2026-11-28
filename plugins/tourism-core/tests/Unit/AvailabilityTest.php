<?php
namespace TourismCore\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TourismCore\Booking\Availability;

final class AvailabilityTest extends TestCase {

	public function test_unlimited(): void {
		$this->assertTrue( Availability::has_capacity( 0, 1000, 50 ) );
	}

	public function test_exact_fit(): void {
		$this->assertTrue( Availability::has_capacity( 12, 10, 2 ) );
	}

	public function test_overflow(): void {
		$this->assertFalse( Availability::has_capacity( 12, 10, 3 ) );
	}

	public function test_empty_departure(): void {
		$this->assertTrue( Availability::has_capacity( 12, 0, 12 ) );
	}

	public function test_consuming_statuses_exclude_pending_inquiries(): void {
		$this->assertContains( 'confirmed', Availability::CONSUMING_STATUSES );
		$this->assertContains( 'pending_payment', Availability::CONSUMING_STATUSES );
		$this->assertNotContains( 'pending', Availability::CONSUMING_STATUSES );
		$this->assertNotContains( 'cancelled', Availability::CONSUMING_STATUSES );
	}
}
