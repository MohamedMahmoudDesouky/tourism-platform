<?php
namespace TourismCore\Booking;

/**
 * Pure state machine. No WordPress dependencies — unit-testable.
 */
enum BookingStatus: string {

	case Pending        = 'pending';
	case PendingPayment = 'pending_payment';
	case Confirmed      = 'confirmed';
	case Cancelled      = 'cancelled';
	case Completed      = 'completed';
	case Rejected       = 'rejected';

	public function label(): string {
		return match ( $this ) {
			self::Pending        => 'Pending review',
			self::PendingPayment => 'Awaiting payment',
			self::Confirmed      => 'Confirmed',
			self::Cancelled      => 'Cancelled',
			self::Completed      => 'Completed',
			self::Rejected       => 'Rejected',
		};
	}

	/** @return self[] */
	public function allowed_transitions(): array {
		return match ( $this ) {
			self::Pending        => array( self::Confirmed, self::PendingPayment, self::Rejected, self::Cancelled ),
			self::PendingPayment => array( self::Confirmed, self::Cancelled ),
			self::Confirmed      => array( self::Completed, self::Cancelled ),
			self::Cancelled, self::Completed, self::Rejected => array(),
		};
	}

	public function can_transition_to( self $target ): bool {
		return in_array( $target, $this->allowed_transitions(), true );
	}

	public function is_terminal(): bool {
		return array() === $this->allowed_transitions();
	}
}
