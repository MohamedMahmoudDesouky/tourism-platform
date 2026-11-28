<?php
namespace TourismCore\Frontend;

use TourismCore\Core\Settings;
use TourismCore\Booking\Pricing;

defined( 'ABSPATH' ) || exit;

/**
 * Semantic, accessible booking form. All visual design lives in the theme;
 * plugin CSS only guarantees baseline usability without a theme.
 */
final class BookingForm {

	public static function render( array $atts = array() ): string {
		if ( ! Settings::get( 'booking_enabled', 1 ) ) {
			return '';
		}
		$tour_id = ! empty( $atts['tour_id'] ) ? absint( $atts['tour_id'] ) : ( is_singular( 'tour' ) ? get_the_ID() : 0 );
		$post    = $tour_id ? get_post( $tour_id ) : null;
		if ( ! $post || 'tour' !== $post->post_type || 'publish' !== $post->post_status ) {
			return '';
		}

		Assets::enqueue_form( $tour_id );

		$mode   = Pricing::booking_mode( $tour_id );
		$token  = bin2hex( random_bytes( 16 ) );
		$min    = gmdate( 'Y-m-d', strtotime( '+1 day' ) );
		$notice = self::notice();
		$label  = 'instant' === $mode ? __( 'Book now', 'tourism-core' ) : __( 'Request to book', 'tourism-core' );
		$intro  = 'instant' === $mode
			? __( 'Places are validated against live capacity when you submit.', 'tourism-core' )
			: __( 'Send a request — our team confirms availability and final pricing by email. Nothing is charged now.', 'tourism-core' );

		ob_start();
		?>
		<section id="tourism-booking" class="ts-booking" aria-label="<?php esc_attr_e( 'Booking form', 'tourism-core' ); ?>">
			<h3 class="ts-booking__title"><?php echo esc_html( $label ); ?></h3>
			<p class="ts-booking__intro"><?php echo esc_html( $intro ); ?></p>
			<?php echo $notice; // Already escaped internally. ?>
			<form class="ts-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tourism_submit_booking" />
				<input type="hidden" name="tour_id" value="<?php echo esc_attr( (string) $tour_id ); ?>" />
				<input type="hidden" name="submission_token" value="<?php echo esc_attr( $token ); ?>" />
				<?php wp_nonce_field( 'tourism_submit_booking', 'tourism_booking_nonce' ); ?>

				<p class="ts-field ts-hp" aria-hidden="true">
					<label for="ts-company-website"><?php esc_html_e( 'Leave this field empty', 'tourism-core' ); ?></label>
					<input type="text" id="ts-company-website" name="company_website" tabindex="-1" autocomplete="off" />
				</p>

				<div class="ts-form__row">
					<p class="ts-field">
						<label class="ts-label" for="ts-name"><?php esc_html_e( 'Full name', 'tourism-core' ); ?> *</label>
						<input class="ts-input" type="text" id="ts-name" name="customer_name" required minlength="2" maxlength="190" autocomplete="name" />
					</p>
					<p class="ts-field">
						<label class="ts-label" for="ts-email"><?php esc_html_e( 'Email', 'tourism-core' ); ?> *</label>
						<input class="ts-input" type="email" id="ts-email" name="customer_email" required maxlength="190" autocomplete="email" />
					</p>
				</div>
				<div class="ts-form__row">
					<p class="ts-field">
						<label class="ts-label" for="ts-phone"><?php esc_html_e( 'Phone (optional)', 'tourism-core' ); ?></label>
						<input class="ts-input" type="tel" id="ts-phone" name="customer_phone" maxlength="25" autocomplete="tel" />
					</p>
					<p class="ts-field">
						<label class="ts-label" for="ts-date"><?php esc_html_e( 'Travel date', 'tourism-core' ); ?> *</label>
						<input class="ts-input" type="date" id="ts-date" name="travel_date" required min="<?php echo esc_attr( $min ); ?>" />
					</p>
					<p class="ts-field">
						<label class="ts-label" for="ts-travelers"><?php esc_html_e( 'Travelers', 'tourism-core' ); ?> *</label>
						<input class="ts-input" type="number" id="ts-travelers" name="travelers_count" required min="1" max="50" value="2" />
					</p>
				</div>
				<p class="ts-field">
					<label class="ts-label" for="ts-notes"><?php esc_html_e( 'Notes (optional)', 'tourism-core' ); ?></label>
					<textarea class="ts-textarea" id="ts-notes" name="customer_notes" rows="3" maxlength="2000"></textarea>
				</p>
				<p class="ts-quote" aria-live="polite" data-tour="<?php echo esc_attr( (string) $tour_id ); ?>"></p>
				<p class="ts-field">
					<button class="ts-btn ts-btn--primary" type="submit"><?php echo esc_html( $label ); ?></button>
				</p>
			</form>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	private static function notice(): string {
		$state = isset( $_GET['tourism_booking'] ) ? sanitize_key( $_GET['tourism_booking'] ) : '';
		if ( 'success' === $state ) {
			$ref = isset( $_GET['tourism_ref'] ) ? sanitize_text_field( wp_unslash( $_GET['tourism_ref'] ) ) : '';
			return '<div class="ts-notice ts-notice--success" role="status">'
				. esc_html__( 'Thank you! Your request was received. Your reference:', 'tourism-core' )
				. ' <strong>' . esc_html( $ref ) . '</strong></div>';
		}
		if ( 'error' === $state ) {
			$reason   = isset( $_GET['tourism_reason'] ) ? sanitize_key( $_GET['tourism_reason'] ) : '';
			$messages = array(
				'validation'   => __( 'Please check the form fields and try again.', 'tourism-core' ),
				'disabled'     => __( 'Bookings are currently disabled.', 'tourism-core' ),
				'capacity_full'=> __( 'This departure is fully booked. Please choose another date.', 'tourism-core' ),
				'rate_limited' => __( 'Too many attempts. Please wait a minute and try again.', 'tourism-core' ),
				'not_found'    => __( 'Tour not found.', 'tourism-core' ),
				'spam'         => __( 'Submission rejected.', 'tourism-core' ),
				'payment_init' => __( 'Payment could not be initialized. Please contact us.', 'tourism-core' ),
				'db_error'     => __( 'Something went wrong. Please try again.', 'tourism-core' ),
			);
			$message = $messages[ $reason ] ?? __( 'Something went wrong. Please try again.', 'tourism-core' );
			return '<div class="ts-notice ts-notice--error" role="alert">' . esc_html( $message ) . '</div>';
		}
		return '';
	}
}
