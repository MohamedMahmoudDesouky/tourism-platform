<?php
namespace TourismCore\Database;

defined( 'ABSPATH' ) || exit;

final class Schema {

	public const DB_VERSION = '1.0.0';
	public const OPTION     = 'tourism_core_db_version';

	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'tour_' . $name;
	}

	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		$customers = self::table( 'customers' );
		$bookings  = self::table( 'bookings' );
		$payments  = self::table( 'payments' );

		dbDelta( "CREATE TABLE {$customers} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL,
			full_name varchar(190) NOT NULL,
			phone varchar(40) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email)
		) {$charset};" );

		dbDelta( "CREATE TABLE {$bookings} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			booking_reference varchar(32) NOT NULL,
			idempotency_key varchar(64) NOT NULL,
			customer_id bigint(20) unsigned NOT NULL,
			tour_id bigint(20) unsigned NOT NULL,
			travel_date date NOT NULL,
			travelers_count smallint(5) unsigned NOT NULL DEFAULT 1,
			total_price decimal(12,2) DEFAULT NULL,
			currency char(3) NOT NULL DEFAULT 'USD',
			booking_status varchar(20) NOT NULL DEFAULT 'pending',
			customer_notes text NULL,
			admin_notes text NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY booking_reference (booking_reference),
			UNIQUE KEY idempotency_key (idempotency_key),
			KEY customer_id (customer_id),
			KEY tour_date (tour_id,travel_date),
			KEY booking_status (booking_status),
			KEY created_at (created_at)
		) {$charset};" );

		dbDelta( "CREATE TABLE {$payments} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			booking_id bigint(20) unsigned NOT NULL,
			provider varchar(50) NOT NULL,
			transaction_reference varchar(190) NOT NULL,
			amount decimal(12,2) NOT NULL,
			currency char(3) NOT NULL DEFAULT 'USD',
			payment_status varchar(20) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY provider_transaction (provider,transaction_reference),
			KEY booking_id (booking_id),
			KEY payment_status (payment_status)
		) {$charset};" );

		update_option( self::OPTION, self::DB_VERSION );
	}

	/**
	 * Upgrade mechanism: dbDelta is additive-safe. Future breaking changes get
	 * sequential migration callbacks keyed by target version in $migrations.
	 */
	public static function maybe_upgrade(): void {
		$current = (string) get_option( self::OPTION, '0' );
		if ( version_compare( $current, self::DB_VERSION, '>=' ) ) {
			return;
		}
		$migrations = array(
			'1.0.0' => array( self::class, 'install' ),
		);
		foreach ( $migrations as $version => $callback ) {
			if ( version_compare( $current, $version, '<' ) ) {
				call_user_func( $callback );
				$current = $version;
			}
		}
		update_option( self::OPTION, self::DB_VERSION );
	}
}
