<?php
namespace TourismCore\Payments;

use TourismCore\Core\Settings;

defined( 'ABSPATH' ) || exit;

final class PaymentManager {

	/** @return PaymentProviderInterface[] */
	public function providers(): array {
		$providers = array();
		foreach ( (array) apply_filters( 'tourism_core_payment_providers', array() ) as $provider ) {
			if ( $provider instanceof PaymentProviderInterface ) {
				$providers[ $provider->slug() ] = $provider;
			}
		}
		return $providers;
	}

	public function get( string $slug ): ?PaymentProviderInterface {
		return $this->providers()[ $slug ] ?? null;
	}

	public function active_provider(): ?PaymentProviderInterface {
		$slug = (string) Settings::get( 'payment_provider', 'none' );
		return 'none' === $slug ? null : $this->get( $slug );
	}
}
