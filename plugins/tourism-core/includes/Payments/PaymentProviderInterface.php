<?php
namespace TourismCore\Payments;

defined( 'ABSPATH' ) || exit;

/**
 * Contract for optional payment modules (hosted checkout only — no card data
 * ever touches this server). Register implementations via the
 * `tourism_core_payment_providers` filter.
 */
interface PaymentProviderInterface {

	public function slug(): string;

	public function label(): string;

	/**
	 * Create a hosted checkout session.
	 *
	 * @return array{url:string,transaction_reference:string}
	 * @throws \RuntimeException on provider failure.
	 */
	public function create_checkout( int $booking_id, float $amount, string $currency, string $return_url ): array;

	/** Verify webhook signature server-side. Never trust the payload otherwise. */
	public function verify_signature( string $payload, array $headers ): bool;

	/**
	 * Normalize a verified webhook payload.
	 *
	 * @return array{transaction_reference:string,status:string,amount:float,event_id:string}
	 *         status ∈ paid|failed|refunded
	 */
	public function parse_event( string $payload ): array;
}
