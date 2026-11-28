<?php
/**
 * DEV-ONLY mu-plugin: routes wp_mail() to Mailpit when MAIL_HOST is set.
 * Never deploy this file to production.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'phpmailer_init', function ( $phpmailer ) {
	$host = getenv( 'MAIL_HOST' );
	if ( ! $host ) {
		return;
	}
	$phpmailer->isSMTP();
	$phpmailer->Host       = $host;
	$phpmailer->Port       = (int) ( getenv( 'MAIL_PORT' ) ?: 1025 );
	$phpmailer->SMTPAuth   = false;
	$phpmailer->SMTPAutoTLS = false;
} );
