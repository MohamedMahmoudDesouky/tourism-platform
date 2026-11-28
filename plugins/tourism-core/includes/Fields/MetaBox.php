<?php
namespace TourismCore\Fields;

defined( 'ABSPATH' ) || exit;

final class MetaBox {

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_boxes' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function add_boxes(): void {
		add_meta_box( 'tourism_tour_details', __( 'Tour Details', 'tourism-core' ), array( $this, 'render_tour' ), 'tour', 'normal', 'high' );
		add_meta_box( 'tourism_destination_details', __( 'Destination Details', 'tourism-core' ), array( $this, 'render_destination' ), 'destination', 'normal', 'high' );
		add_meta_box( 'tourism_testimonial_details', __( 'Testimonial Details', 'tourism-core' ), array( $this, 'render_testimonial' ), 'testimonial', 'normal', 'high' );
		if ( post_type_exists( 'hotel' ) ) {
			add_meta_box( 'tourism_hotel_details', __( 'Hotel Details', 'tourism-core' ), array( $this, 'render_hotel' ), 'hotel', 'normal', 'high' );
		}
	}

	public function assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, array( 'tour', 'destination', 'testimonial', 'hotel' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'tourism-admin', TOURISM_CORE_URL . 'admin/admin.js', array(), TOURISM_CORE_VERSION, true );
		wp_enqueue_style( 'tourism-admin', TOURISM_CORE_URL . 'admin/admin.css', array(), TOURISM_CORE_VERSION );
	}

	private function field( string $key, string $label, string $type, $value, array $extra = array() ): void {
		$id = esc_attr( $key );
		echo '<p class="tourism-field"><label for="' . $id . '"><strong>' . esc_html( $label ) . '</strong></label>';
		switch ( $type ) {
			case 'textarea':
				echo '<textarea class="widefat" rows="' . (int) ( $extra['rows'] ?? 4 ) . '" id="' . $id . '" name="' . $id . '">' . esc_textarea( (string) $value ) . '</textarea>';
				break;
			case 'select':
				echo '<select id="' . $id . '" name="' . $id . '">';
				foreach ( $extra['options'] as $opt_value => $opt_label ) {
					echo '<option value="' . esc_attr( (string) $opt_value ) . '" ' . selected( (string) $value, (string) $opt_value, false ) . '>' . esc_html( $opt_label ) . '</option>';
				}
				echo '</select>';
				break;
			case 'checkbox':
				echo '<input type="checkbox" id="' . $id . '" name="' . $id . '" value="1" ' . checked( (bool) $value, true, false ) . ' />';
				break;
			default:
				echo '<input type="' . esc_attr( $type ) . '" class="widefat" id="' . $id . '" name="' . $id . '" value="' . esc_attr( (string) $value ) . '" ' . ( 'number' === $type ? 'step="0.01" min="0"' : '' ) . ' />';
		}
		if ( ! empty( $extra['hint'] ) ) {
			echo '<span class="description">' . esc_html( $extra['hint'] ) . '</span>';
		}
		echo '</p>';
	}

	private function destinations(): array {
		$options = array( 0 => __( '— None —', 'tourism-core' ) );
		foreach ( get_posts( array( 'post_type' => 'destination', 'numberposts' => 200, 'post_status' => 'publish' ) ) as $post ) {
			$options[ $post->ID ] = $post->post_title;
		}
		return $options;
	}

	public function render_tour( \WP_Post $post ): void {
		wp_nonce_field( 'tourism_meta_tour', 'tourism_meta_nonce' );
		$g = static fn( string $k, $d = '' ) => get_post_meta( $post->ID, $k, true ) ?: $d;

		$this->field( '_tour_duration_days', __( 'Duration (days)', 'tourism-core' ), 'number', $g( '_tour_duration_days', 1 ) );
		$this->field( '_tour_duration_nights', __( 'Duration (nights)', 'tourism-core' ), 'number', $g( '_tour_duration_nights', 0 ) );
		$this->field( '_tour_price_mode', __( 'Pricing mode', 'tourism-core' ), 'select', $g( '_tour_price_mode', 'per_person' ), array(
			'options' => array( 'per_person' => __( 'Per person', 'tourism-core' ), 'per_group' => __( 'Per group (flat)', 'tourism-core' ) ),
		) );
		$this->field( '_tour_base_price', __( 'Base price per person', 'tourism-core' ), 'number', $g( '_tour_base_price', 0 ) );
		$this->field( '_tour_group_price', __( 'Group price (per_group mode)', 'tourism-core' ), 'number', $g( '_tour_group_price', 0 ) );
		$this->field( '_tour_group_size', __( 'Group size (per_group mode)', 'tourism-core' ), 'number', $g( '_tour_group_size', 1 ) );
		$this->field( '_tour_capacity', __( 'Capacity per departure (0 = unlimited)', 'tourism-core' ), 'number', $g( '_tour_capacity', 0 ) );
		$this->field( '_tour_booking_mode', __( 'Booking mode', 'tourism-core' ), 'select', $g( '_tour_booking_mode', 'inherit' ), array(
			'options' => array(
				'inherit' => __( 'Use global default', 'tourism-core' ),
				'inquiry' => __( 'Inquiry (manual confirmation)', 'tourism-core' ),
				'instant' => __( 'Instant (capacity-validated)', 'tourism-core' ),
			),
		) );
		$this->field( '_tour_destination_id', __( 'Destination', 'tourism-core' ), 'select', (int) $g( '_tour_destination_id', 0 ), array( 'options' => $this->destinations() ) );
		$this->field( '_tour_gallery_ids', __( 'Gallery image IDs (comma-separated)', 'tourism-core' ), 'text', $g( '_tour_gallery_ids' ), array( 'hint' => __( 'Use the "Select gallery images" button.', 'tourism-core' ) ) );
		echo '<p><button type="button" class="button" id="tourism-gallery-picker">' . esc_html__( 'Select gallery images', 'tourism-core' ) . '</button></p><div id="tourism-gallery-preview" class="tourism-gallery-preview"></div>';
		$this->field( '_tour_itinerary', __( 'Itinerary — one day per line: "Title | Description"', 'tourism-core' ), 'textarea', $g( '_tour_itinerary' ), array( 'rows' => 6 ) );
		$this->field( '_tour_included', __( 'Included — one item per line', 'tourism-core' ), 'textarea', $g( '_tour_included' ) );
		$this->field( '_tour_excluded', __( 'Not included — one item per line', 'tourism-core' ), 'textarea', $g( '_tour_excluded' ) );
		$this->field( '_tour_featured', __( 'Featured tour', 'tourism-core' ), 'checkbox', $g( '_tour_featured', 0 ) );
	}

	public function render_destination( \WP_Post $post ): void {
		wp_nonce_field( 'tourism_meta_destination', 'tourism_meta_nonce' );
		$this->field( '_destination_location', __( 'Location / region', 'tourism-core' ), 'text', get_post_meta( $post->ID, '_destination_location', true ) );
		$this->field( '_destination_best_time', __( 'Best time to visit', 'tourism-core' ), 'text', get_post_meta( $post->ID, '_destination_best_time', true ) );
	}

	public function render_testimonial( \WP_Post $post ): void {
		wp_nonce_field( 'tourism_meta_testimonial', 'tourism_meta_nonce' );
		$this->field( '_testimonial_author', __( 'Author name', 'tourism-core' ), 'text', get_post_meta( $post->ID, '_testimonial_author', true ) );
		$this->field( '_testimonial_location', __( 'Author location', 'tourism-core' ), 'text', get_post_meta( $post->ID, '_testimonial_location', true ) );
		$this->field( '_testimonial_rating', __( 'Rating (1–5)', 'tourism-core' ), 'number', get_post_meta( $post->ID, '_testimonial_rating', true ) ?: 5 );
	}

	public function render_hotel( \WP_Post $post ): void {
		wp_nonce_field( 'tourism_meta_hotel', 'tourism_meta_nonce' );
		$this->field( '_hotel_destination_id', __( 'Destination', 'tourism-core' ), 'select', (int) get_post_meta( $post->ID, '_hotel_destination_id', true ), array( 'options' => $this->destinations() ) );
		$this->field( '_hotel_stars', __( 'Stars (1–5)', 'tourism-core' ), 'number', get_post_meta( $post->ID, '_hotel_stars', true ) ?: 3 );
	}

	public function save( int $post_id, \WP_Post $post ): void {
		$type = $post->post_type;
		if ( ! isset( MetaFields::definitions()[ $type ] ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['tourism_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tourism_meta_nonce'] ), 'tourism_meta_' . $type ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( MetaFields::definitions()[ $type ] as $key => $data_type ) {
			if ( '_tour_price_from' === $key ) {
				continue; // Derived below.
			}
			$raw = wp_unslash( $_POST[ $key ] ?? '' );
			if ( 'integer' === $data_type ) {
				$value = max( 0, (int) $raw );
			} elseif ( 'number' === $data_type ) {
				$value = max( 0, round( (float) $raw, 2 ) );
			} elseif ( '_tour_gallery_ids' === $key ) {
				$value = implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $raw ) ) ) );
			} else {
				$value = sanitize_textarea_field( (string) $raw );
			}
			update_post_meta( $post_id, $key, $value );
		}

		if ( 'tour' === $type ) {
			$mode  = get_post_meta( $post_id, '_tour_price_mode', true ) ?: 'per_person';
			$base  = (float) get_post_meta( $post_id, '_tour_base_price', true );
			$group = (float) get_post_meta( $post_id, '_tour_group_price', true );
			$size  = max( 1, (int) get_post_meta( $post_id, '_tour_group_size', true ) );
			$from  = ( 'per_group' === $mode ) ? round( $group / $size, 2 ) : $base;
			update_post_meta( $post_id, '_tour_price_from', $from );

			$rating_mode = get_post_meta( $post_id, '_tour_booking_mode', true );
			if ( ! in_array( $rating_mode, array( 'inherit', 'inquiry', 'instant' ), true ) ) {
				update_post_meta( $post_id, '_tour_booking_mode', 'inherit' );
			}
		}
		if ( 'testimonial' === $type ) {
			$rating = (int) get_post_meta( $post_id, '_testimonial_rating', true );
			update_post_meta( $post_id, '_testimonial_rating', min( 5, max( 1, $rating ) ) );
		}
	}
}
