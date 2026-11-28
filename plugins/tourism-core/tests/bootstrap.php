<?php
// Pure unit tests: no WordPress bootstrap required.
require_once dirname( __DIR__ ) . '/includes/Autoloader.php';
// Autoloader guards ABSPATH; define a sentinel for CLI test context.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
\TourismCore\Autoloader::register();
