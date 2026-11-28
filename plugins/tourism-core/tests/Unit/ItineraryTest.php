<?php
namespace TourismCore\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TourismCore\Fields\Itinerary;

final class ItineraryTest extends TestCase {

	public function test_parse_days(): void {
		$raw = "Arrival in Luxor | Transfer and evening temple visit.\n\nValley of the Kings | Full-day guided tour.\nDeparture";
		$days = Itinerary::parse( $raw );
		$this->assertCount( 3, $days );
		$this->assertSame( 'Arrival in Luxor', $days[0]['title'] );
		$this->assertSame( 'Transfer and evening temple visit.', $days[0]['description'] );
		$this->assertSame( '', $days[2]['description'] );
	}

	public function test_lines(): void {
		$this->assertSame( array( 'Guide', 'Transfers' ), Itinerary::lines( "Guide\n\nTransfers\n" ) );
	}

	public function test_empty(): void {
		$this->assertSame( array(), Itinerary::parse( '' ) );
	}
}
