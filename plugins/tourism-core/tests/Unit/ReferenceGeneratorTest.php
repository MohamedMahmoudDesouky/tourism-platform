<?php
namespace TourismCore\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TourismCore\Booking\ReferenceGenerator;

final class ReferenceGeneratorTest extends TestCase {

	public function test_format(): void {
		$date = new \DateTimeImmutable( '2026-07-01', new \DateTimeZone( 'UTC' ) );
		$this->assertMatchesRegularExpression( '/^TB-20260701-[A-F0-9]{6}$/', ReferenceGenerator::generate( $date ) );
	}

	public function test_uniqueness(): void {
		$seen = array();
		for ( $i = 0; $i < 2000; $i++ ) {
			$seen[ ReferenceGenerator::generate() ] = true;
		}
		// 24 bits of entropy: collisions possible but astronomically unlikely at 2000.
		$this->assertGreaterThan( 1995, count( $seen ) );
	}
}
