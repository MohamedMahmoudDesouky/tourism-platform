<?php
namespace TourismCore\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TourismCore\Booking\BookingStatus;

final class BookingStatusTest extends TestCase {

	public function test_inquiry_can_be_confirmed(): void {
		$this->assertTrue( BookingStatus::Pending->can_transition_to( BookingStatus::Confirmed ) );
	}

	public function test_inquiry_cannot_skip_to_completed(): void {
		$this->assertFalse( BookingStatus::Pending->can_transition_to( BookingStatus::Completed ) );
	}

	public function test_pending_payment_confirms_or_cancels_only(): void {
		$this->assertTrue( BookingStatus::PendingPayment->can_transition_to( BookingStatus::Confirmed ) );
		$this->assertTrue( BookingStatus::PendingPayment->can_transition_to( BookingStatus::Cancelled ) );
		$this->assertFalse( BookingStatus::PendingPayment->can_transition_to( BookingStatus::Completed ) );
	}

	public function test_confirmed_completes_or_cancels(): void {
		$this->assertTrue( BookingStatus::Confirmed->can_transition_to( BookingStatus::Completed ) );
		$this->assertTrue( BookingStatus::Confirmed->can_transition_to( BookingStatus::Cancelled ) );
		$this->assertFalse( BookingStatus::Confirmed->can_transition_to( BookingStatus::Pending ) );
	}

	public function test_terminal_states(): void {
		foreach ( array( BookingStatus::Cancelled, BookingStatus::Completed, BookingStatus::Rejected ) as $status ) {
			$this->assertTrue( $status->is_terminal() );
			$this->assertSame( array(), $status->allowed_transitions() );
		}
	}
}
