<?php
namespace TourismCore\Core;

use TourismCore\Database\Schema;
use TourismCore\PostTypes;
use TourismCore\Taxonomies;
use TourismCore\Fields;
use TourismCore\Booking;
use TourismCore\Payments;
use TourismCore\API;
use TourismCore\Admin;
use TourismCore\Frontend;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static ?Plugin $instance = null;
	private bool $booted = false;

	public static function instance(): Plugin {
		return self::$instance ??= new self();
	}

	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		load_plugin_textdomain( 'tourism-core', false, dirname( plugin_basename( TOURISM_CORE_FILE ) ) . '/languages' );

		add_action( 'init', array( PostTypes\Registrar::class, 'register_post_types' ) );
		add_action( 'init', array( Taxonomies\Registrar::class, 'register_taxonomies' ) );

		new Fields\MetaFields();
		new Fields\MetaBox();
		new Booking\BookingController();
		new Frontend\ContactForm();
		new Frontend\Shortcodes();
		new Frontend\TourFilters();
		new Frontend\SchemaOrg();
		new Frontend\Assets();
		new Payments\WebhookController();

		add_action( 'rest_api_init', array( new API\ToursController(), 'register_routes' ) );
		add_action( 'rest_api_init', array( new API\BookingsController(), 'register_routes' ) );
		add_action( 'admin_init', array( Schema::class, 'maybe_upgrade' ), 5 );

		if ( is_admin() ) {
			new Admin\SettingsPage();
			new Admin\BookingsPage();
			add_filter( 'plugin_action_links_' . plugin_basename( TOURISM_CORE_FILE ), array( $this, 'action_links' ) );
		}
	}

	public function action_links( array $links ): array {
		$url     = admin_url( 'admin.php?page=tourism-core-settings' );
		$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'tourism-core' ) . '</a>';
		return $links;
	}

	public static function activate(): void {
		require_once TOURISM_CORE_DIR . 'includes/Autoloader.php';
		\TourismCore\Autoloader::register();

		Schema::install();
		Settings::add_defaults();

		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( $role ) {
				$role->add_cap( 'manage_tourism_bookings' );
			}
		}

		PostTypes\Registrar::register_post_types();
		Taxonomies\Registrar::register_taxonomies();
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
