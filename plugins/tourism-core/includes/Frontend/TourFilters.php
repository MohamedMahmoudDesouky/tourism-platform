<?php
namespace TourismCore\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Archive filtering = query/business logic → lives in the plugin.
 * The theme only renders the filter form (GET parameters).
 */
final class TourFilters {

	public function __construct() {
		add_action( 'pre_get_posts', array( $this, 'apply' ) );
	}

	public function apply( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'tour' ) ) {
			return;
		}

		$search   = isset( $_GET['tour_s'] ) ? sanitize_text_field( wp_unslash( $_GET['tour_s'] ) ) : '';
		$category = isset( $_GET['tour_category'] ) ? sanitize_title( wp_unslash( $_GET['tour_category'] ) ) : '';
		$dest     = isset( $_GET['tour_destination'] ) ? absint( $_GET['tour_destination'] ) : 0;
		$max_days = isset( $_GET['tour_max_days'] ) && '' !== $_GET['tour_max_days'] ? absint( $_GET['tour_max_days'] ) : 0;
		$min      = isset( $_GET['tour_min_price'] ) && '' !== $_GET['tour_min_price'] ? (float) $_GET['tour_min_price'] : null;
		$max      = isset( $_GET['tour_max_price'] ) && '' !== $_GET['tour_max_price'] ? (float) $_GET['tour_max_price'] : null;

		if ( '' !== $search ) {
			$query->set( 's', $search );
		}
		if ( '' !== $category ) {
			$query->set( 'tax_query', array( array( 'taxonomy' => 'tour_category', 'field' => 'slug', 'terms' => $category ) ) );
		}

		$meta = array();
		if ( $dest ) {
			$meta[] = array( 'key' => '_tour_destination_id', 'value' => $dest, 'type' => 'NUMERIC' );
		}
		if ( $max_days ) {
			$meta[] = array( 'key' => '_tour_duration_days', 'value' => $max_days, 'compare' => '<=', 'type' => 'NUMERIC' );
		}
		if ( null !== $min && $min >= 0 ) {
			$meta[] = array( 'key' => '_tour_price_from', 'value' => $min, 'compare' => '>=', 'type' => 'DECIMAL(12,2)' );
		}
		if ( null !== $max && $max >= 0 ) {
			$meta[] = array( 'key' => '_tour_price_from', 'value' => $max, 'compare' => '<=', 'type' => 'DECIMAL(12,2)' );
		}
		if ( $meta ) {
			$query->set( 'meta_query', array_merge( array( 'relation' => 'AND' ), $meta ) );
		}
	}
}
