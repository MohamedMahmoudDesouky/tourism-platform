<?php
/**
 * Data is preserved by default. Destructive cleanup runs ONLY when the
 * administrator explicitly enabled "delete data on uninstall" in settings.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$settings = get_option( 'tourism_core_settings', array() );
$purge    = ! empty( $settings['delete_data_on_uninstall'] );

if ( $purge ) {
	global $wpdb;
	foreach ( array( 'payments', 'bookings', 'customers' ) as $name ) {
		$table = $wpdb->prefix . 'tour_' . $name; // Trusted identifier, not user input.
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
	$ids = get_posts( array(
		'post_type'   => array( 'tour', 'destination', 'testimonial', 'faq', 'hotel' ),
		'post_status' => 'any',
		'numberposts' => -1,
		'fields'      => 'ids',
	) );
	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}
}

delete_option( 'tourism_core_settings' );
delete_option( 'tourism_core_db_version' );
