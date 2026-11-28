<?php
namespace TourismCore\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TourismCore\Booking\BookingValidator;
use TourismCore\Booking\ValidationException;

final class BookingValidatorTest extends TestCase {

	private function valid_input(): array {
		return array(
			'tour_id'          => 12,
			'travel_date'      => '2026-08-15',
			'travelers_count'  => 2,
			'customer_name'    => 'Sara Ahmed',
			'customer_email'   => 'SARA@example.com',
			'customer_phone'   => '+20 100 000 0000',
			'customer_notes'   => 'Window seats please.',
			'submission_token' => str_repeat( 'ab12', 8 ),
			'company_website'  => '',
		);
	}

	private function today(): \DateTimeImmutable {
		return new \DateTimeImmutable( '2026-07-01' );
	}

	public function test_valid_payload_normalized(): void {
		$clean = BookingValidator::validate( $this->valid_input(), $this->today() );
		$this->assertSame( 12, $clean['tour_id'] );
		$this->assertSame( 'sara@example.com', $clean['customer_email'] );
		$this->assertSame( '2026-08-15', $clean['travel_date'] );
	}

	public function test_past_date_rejected(): void {
		$input = $this->valid_input();
		$input['travel_date'] = '2026-06-30';
		$this->expectException( ValidationException::class );
		BookingValidator::validate( $input, $this->today() );
	}

	public function test_today_rejected(): void {
		$input = $this->valid_input();
		$input['travel_date'] = '2026-07-01';
		$this->expectException( ValidationException::class );
		BookingValidator::validate( $input, $this->today() );
	}

	public function test_malformed_date_rejected(): void {
		$input = $this->valid_input();
		$input['travel_date'] = '2026-8-5';
		$this->expectException( ValidationException::class );
		BookingValidator::validate( $input, $this->today() );
	}

	public function test_travelers_bounds(): void {
		$input = $this->valid_input();
		$input['travelers_count'] = 51;
		try {
			BookingValidator::validate( $input, $this->today() );
			$this->fail( 'Expected validation failure.' );
		} catch ( ValidationException $e ) {
			$this->assertArrayHasKey( 'travelers_count', $e->errors() );
		}
	}

	public function test_bad_email_rejected(): void {
		$input = $this->valid_input();
		$input['customer_email'] = 'not-an-email';
		$this->expectException( ValidationException::class );
		BookingValidator::validate( $input, $this->today() );
	}

	public function test_honeypot_rejected(): void {
		$input = $this->valid_input();
		$input['company_website'] = 'http://spam.example';
		try {
			BookingValidator::validate( $input, $this->today() );
			$this->fail( 'Expected spam rejection.' );
		} catch ( ValidationException $e ) {
			$this->assertArrayHasKey( 'spam', $e->errors() );
		}
	}

	public function test_notes_strip_tags(): void {
		$input = $this->valid_input();
		$input['customer_notes'] = '<script>alert(1)</script>Hello';
		$clean = BookingValidator::validate( $input, $this->today() );
		$this->assertSame( 'alert(1)Hello', $clean['customer_notes'] );
	}

	public function test_bad_token_rejected(): void {
		$input = $this->valid_input();
		$input['submission_token'] = 'zzz';
		$this->expectException( ValidationException::class );
		BookingValidator::validate( $input, $this->today() );
	}
}
