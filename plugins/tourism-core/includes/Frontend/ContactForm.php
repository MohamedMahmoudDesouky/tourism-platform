<?php
namespace TourismCore\Frontend;

use TourismCore\Core\RateLimiter;
use TourismCore\Notifications\Mailer;

defined( 'ABSPATH' ) || exit;

final class ContactForm {

	public function __construct() {
		add_shortcode( 'tourism_contact_form', array( $this, 'shortcode' ) );
		add_action( 'admin_post_tourism_submit_contact', array( $this, 'handle' ) );
		add_action( 'admin_post_nopriv_tourism_submit_contact', array( $this, 'handle' ) );
	}

	public function shortcode(): string {
		$state  = isset( $_GET['tourism_contact'] ) ? sanitize_key( $_GET['tourism_contact'] ) : '';
		$notice = '';
		if ( 'success' === $state ) {
			$notice = '<div class="ts-notice ts-notice--success" role="status">' . esc_html__( 'Message sent. We will reply shortly.', 'tourism-core' ) . '</div>';
		} elseif ( 'error' === $state ) {
			$notice = '<div class="ts-notice ts-notice--error" role="alert">' . esc_html__( 'Could not send the message. Please check the fields or try again later.', 'tourism-core' ) . '</div>';
		}
		ob_start();
		?>
		<section class="ts-contact-form" id="tourism-contact" aria-label="<?php esc_attr_e( 'Contact form', 'tourism-core' ); ?>">
			<?php echo $notice; ?>
			<form class="ts-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tourism_submit_contact" />
				<input type="hidden" name="redirect" value="<?php echo esc_url( get_permalink() ?: home_url( '/' ) ); ?>" />
				<?php wp_nonce_field( 'tourism_submit_contact', 'tourism_contact_nonce' ); ?>
				<p class="ts-field ts-hp" aria-hidden="true">
					<label for="ts-contact-website"><?php esc_html_e( 'Leave this field empty', 'tourism-core' ); ?></label>
					<input type="text" id="ts-contact-website" name="company_website" tabindex="-1" autocomplete="off" />
				</p>
				<div class="ts-form__row">
					<p class="ts-field">
						<label class="ts-label" for="ts-contact-name"><?php esc_html_e( 'Name', 'tourism-core' ); ?> *</label>
						<input class="ts-input" type="text" id="ts-contact-name" name="contact_name" required maxlength="190" autocomplete="name" />
					</p>
					<p class="ts-field">
						<label class="ts-label" for="ts-contact-email"><?php esc_html_e( 'Email', 'tourism-core' ); ?> *</label>
						<input class="ts-input" type="email" id="ts-contact-email" name="contact_email" required maxlength="190" autocomplete="email" />
					</p>
				</div>
				<p class="ts-field">
					<label class="ts-label" for="ts-contact-message"><?php esc_html_e( 'Message', 'tourism-core' ); ?> *</label>
					<textarea class="ts-textarea" id="ts-contact-message" name="contact_message" rows="5" required maxlength="4000"></textarea>
				</p>
				<p class="ts-field"><button class="ts-btn ts-btn--primary" type="submit"><?php esc_html_e( 'Send message', 'tourism-core' ); ?></button></p>
			</form>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	public function handle(): void {
		check_admin_referer( 'tourism_submit_contact', 'tourism_contact_nonce' );
		$back = isset( $_POST['redirect'] ) ? esc_url_raw( wp_unslash( $_POST['redirect'] ) ) : home_url( '/' );

		$name    = sanitize_text_field( wp_unslash( $_POST['contact_name'] ?? '' ) );
		$email   = sanitize_email( wp_unslash( $_POST['contact_email'] ?? '' ) );
		$message = sanitize_textarea_field( wp_unslash( $_POST['contact_message'] ?? '' ) );
		$hp      = trim( (string) ( $_POST['company_website'] ?? '' ) );

		$ok = '' === $hp
			&& RateLimiter::allow( 'contact_form', 5, 60 )
			&& strlen( $name ) >= 2
			&& is_email( $email )
			&& strlen( $message ) >= 5
			&& ( new Mailer() )->contact_message( $name, $email, $message );

		wp_safe_redirect( add_query_arg( 'tourism_contact', $ok ? 'success' : 'error', $back ) . '#tourism-contact' );
		exit;
	}
}
