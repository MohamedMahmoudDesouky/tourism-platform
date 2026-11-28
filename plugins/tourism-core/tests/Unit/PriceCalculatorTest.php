<?php
namespace TourismCore\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TourismCore\Booking\PriceCalculator;

final class PriceCalculatorTest extends TestCase {

	public function test_per_person(): void {
		$result = PriceCalculator::calculate( array( 'mode' => 'per_person', 'base_price' => 4500.0 ), 3 );
		$this->assertSame( 13500.0, $result['total'] );
		$this->assertSame( 3, $result['units'] );
	}

	public function test_per_group_rounds_up(): void {
		$result = PriceCalculator::calculate( array( 'mode' => 'per_group', 'group_price' => 15000.0, 'group_size' => 6 ), 7 );
		$this->assertSame( 30000.0, $result['total'] ); // 2 groups.
		$this->assertSame( 2, $result['units'] );
	}

	public function test_per_group_exact_fit(): void {
		$result = PriceCalculator::calculate( array( 'mode' => 'per_group', 'group_price' => 15000.0, 'group_size' => 6 ), 6 );
		$this->assertSame( 15000.0, $result['total'] );
	}

	public function test_rounding(): void {
		$result = PriceCalculator::calculate( array( 'mode' => 'per_person', 'base_price' => 19.99 ), 3 );
		$this->assertSame( 59.97, $result['total'] );
	}

	public function test_free_tour(): void {
		$result = PriceCalculator::calculate( array( 'mode' => 'per_person', 'base_price' => 0 ), 5 );
		$this->assertSame( 0.0, $result['total'] );
	}

	public function test_zero_travelers_rejected(): void {
		$this->expectException( \InvalidArgumentException::class );
		PriceCalculator::calculate( array( 'base_price' => 10 ), 0 );
	}

	public function test_negative_price_rejected(): void {
		$this->expectException( \InvalidArgumentException::class );
		PriceCalculator::calculate( array( 'base_price' => -5 ), 2 );
	}
}
