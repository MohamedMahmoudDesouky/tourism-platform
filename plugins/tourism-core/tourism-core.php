<?php
/**
 * Plugin Name:       Tourism Core
 * Description:       Tourism business logic: tours, destinations, bookings, payments. Theme-independent.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            Tourism Platform
 * License:           GPL-2.0-or-later
 * Text Domain:       tourism-core
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'TOURISM_CORE_VERSION', '1.0.0' );
define( 'TOURISM_CORE_FILE', __FILE__ );
define( 'TOURISM_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'TOURISM_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once TOURISM_CORE_DIR . 'includes/Autoloader.php';
\TourismCore\Autoloader::register();
require_once TOURISM_CORE_DIR . 'includes/functions.php';

register_activation_hook( __FILE__, array( '\TourismCore\Core\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\TourismCore\Core\Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', static function () {
	\TourismCore\Core\Plugin::instance()->boot();
} );
