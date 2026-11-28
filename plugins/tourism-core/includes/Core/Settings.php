<?php
namespace TourismCore\Core;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'tourism_core_settings';

	public static function defaults(): array {
		return array(
			'company_name'              => get_bloginfo( 'name' ),
			'notify_email'              => get_bloginfo( 'admin_email' ),
			'currency'                  => 'USD',
			'booking_enabled'           => 1,
			'default_booking_mode'      => 'inquiry',
			'enable_hotels'             => 0,
			'payment_provider'          => 'none',
			'delete_data_on_uninstall'  => 0,
		);
	}

	public static function all(): array {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	public static function get( string $key, $fallback = null ) {
		$all = self::all();
		return $all[ $key ] ?? $fallback;
	}

	public static function add_defaults(): void {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}

	public static function sanitize( $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$mode     = in_array( $input['default_booking_mode'] ?? '', array( 'inquiry', 'instant' ), true )
			? $input['default_booking_mode'] : 'inquiry';

		$providers = array( 'none' );
		foreach ( (array) apply_filters( 'tourism_core_payment_providers', array() ) as $provider ) {
			if ( $provider instanceof \TourismCore\Payments\PaymentProviderInterface ) {
				$providers[] = $provider->slug();
			}
		}

		return array(
			'company_name'             => sanitize_text_field( $input['company_name'] ?? $defaults['company_name'] ),
			'notify_email'             => sanitize_email( $input['notify_email'] ?? $defaults['notify_email'] ),
			'currency'                 => strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $input['currency'] ?? 'USD' ), 0, 3 ) ) ?: 'USD',
			'booking_enabled'          => empty( $input['booking_enabled'] ) ? 0 : 1,
			'default_booking_mode'     => $mode,
			'enable_hotels'            => empty( $input['enable_hotels'] ) ? 0 : 1,
			'payment_provider'         => in_array( $input['payment_provider'] ?? 'none', $providers, true ) ? $input['payment_provider'] : 'none',
			'delete_data_on_uninstall' => empty( $input['delete_data_on_uninstall'] ) ? 0 : 1,
		);
	}
}
