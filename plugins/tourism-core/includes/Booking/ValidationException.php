<?php
namespace TourismCore\Booking;

final class ValidationException extends \RuntimeException {

	/** @var array<string,string> */
	private array $errors;

	public function __construct( array $errors ) {
		parent::__construct( 'Validation failed.' );
		$this->errors = $errors;
	}

	public function errors(): array {
		return $this->errors;
	}
}
