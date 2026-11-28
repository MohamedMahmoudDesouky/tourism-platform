<?php
namespace TourismCore\Admin;

use TourismCore\Core\Settings;
use TourismCore\Payments\PaymentManager;

defined( 'ABSPATH' ) || exit;

final class SettingsPage {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
	}

	public function menu(): void {
		add_options_page( __( 'Tourism Core', 'tourism-core' ), __( 'Tourism Core', 'tourism-core' ), 'manage_options', 'tourism-core-settings', array( $this, 'render' ) );
	}

	public function register(): void {
		register_setting( 'tourism_core', Settings::OPTION, array( 'sanitize_callback' => array( Settings::class, 'sanitize' ) ) );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tourism-core' ) );
		}
		$s         = Settings::all();
		$providers = ( new PaymentManager() )->providers();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Tourism Core Settings', 'tourism-core' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'tourism_core' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><label for="company_name"><?php esc_html_e( 'Company name', 'tourism-core' ); ?></label></th>
						<td><input class="regular-text" type="text" id="company_name" name="<?php echo esc_attr( Settings::OPTION ); ?>[company_name]" value="<?php echo esc_attr( $s['company_name'] ); ?>" /></td></tr>
					<tr><th scope="row"><label for="notify_email"><?php esc_html_e( 'Booking notification email', 'tourism-core' ); ?></label></th>
						<td><input class="regular-text" type="email" id="notify_email" name="<?php echo esc_attr( Settings::OPTION ); ?>[notify_email]" value="<?php echo esc_attr( $s['notify_email'] ); ?>" /></td></tr>
					<tr><th scope="row"><label for="currency"><?php esc_html_e( 'Currency (ISO 4217)', 'tourism-core' ); ?></label></th>
						<td><input class="small-text" type="text" id="currency" maxlength="3" name="<?php echo esc_attr( Settings::OPTION ); ?>[currency]" value="<?php echo esc_attr( $s['currency'] ); ?>" /></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Booking engine', 'tourism-core' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[booking_enabled]" value="1" <?php checked( $s['booking_enabled'], 1 ); ?> /> <?php esc_html_e( 'Enable bookings', 'tourism-core' ); ?></label></td></tr>
					<tr><th scope="row"><label for="default_booking_mode"><?php esc_html_e( 'Default booking mode', 'tourism-core' ); ?></label></th>
						<td><select id="default_booking_mode" name="<?php echo esc_attr( Settings::OPTION ); ?>[default_booking_mode]">
							<option value="inquiry" <?php selected( $s['default_booking_mode'], 'inquiry' ); ?>><?php esc_html_e( 'Inquiry (manual confirmation)', 'tourism-core' ); ?></option>
							<option value="instant" <?php selected( $s['default_booking_mode'], 'instant' ); ?>><?php esc_html_e( 'Instant (capacity-validated)', 'tourism-core' ); ?></option>
						</select></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Modules', 'tourism-core' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[enable_hotels]" value="1" <?php checked( $s['enable_hotels'], 1 ); ?> /> <?php esc_html_e( 'Enable Hotels module', 'tourism-core' ); ?></label></td></tr>
					<tr><th scope="row"><label for="payment_provider"><?php esc_html_e( 'Payment provider', 'tourism-core' ); ?></label></th>
						<td><select id="payment_provider" name="<?php echo esc_attr( Settings::OPTION ); ?>[payment_provider]">
							<option value="none"><?php esc_html_e( 'None (no online payments)', 'tourism-core' ); ?></option>
							<?php foreach ( $providers as $provider ) : ?>
								<option value="<?php echo esc_attr( $provider->slug() ); ?>" <?php selected( $s['payment_provider'], $provider->slug() ); ?>><?php echo esc_html( $provider->label() ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php if ( ! $providers ) : ?>
							<p class="description"><?php esc_html_e( 'No payment modules installed. The platform works fully without online payments.', 'tourism-core' ); ?></p>
						<?php endif; ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Uninstall', 'tourism-core' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[delete_data_on_uninstall]" value="1" <?php checked( $s['delete_data_on_uninstall'], 1 ); ?> /> <?php esc_html_e( 'Delete ALL tourism data (bookings, customers, payments, content) when the plugin is deleted', 'tourism-core' ); ?></label>
						<p class="description"><?php esc_html_e( 'Off by default. Data is preserved on uninstall unless this is enabled.', 'tourism-core' ); ?></p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
