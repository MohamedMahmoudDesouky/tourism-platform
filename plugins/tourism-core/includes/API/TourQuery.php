<?php
namespace TourismCore\API;

use TourismCore\Core\Settings;
use TourismCore\Booking\Pricing;

defined( 'ABSPATH' ) || exit;

/**
 * Shared tour query + normalization. Used by REST, shortcodes, and templates.
 */
final class TourQuery {

	public static function query( array $args ): array {
		$defaults = array(
			'page' => 1, 'per_page' => 12, 'search' => '', 'category' => '',
			'destination' => 0, 'min_price' => null, 'max_price' => null,
			'max_days' => null, 'featured' => false, 'orderby' => 'date',
		);
		$args = wp_parse_args( $args, $defaults );

		$query_args = array(
			'post_type'      => 'tour',
			'post_status'    => 'publish',
			'paged'          => max( 1, (int) $args['page'] ),
			'posts_per_page' => min( 50, max( 1, (int) $args['per_page'] ) ),
			'no_found_rows'  => false,
		);
		if ( '' !== $args['search'] ) {
			$query_args['s'] = sanitize_text_field( $args['search'] );
		}
		if ( '' !== $args['category'] ) {
			$query_args['tax_query'] = array( array(
				'taxonomy' => 'tour_category',
				'field'    => 'slug',
				'terms'    => sanitize_title( $args['category'] ),
			) );
		}

		$meta = array();
		if ( (int) $args['destination'] > 0 ) {
			$meta[] = array( 'key' => '_tour_destination_id', 'value' => (int) $args['destination'], 'compare' => '=', 'type' => 'NUMERIC' );
		}
		if ( null !== $args['min_price'] ) {
			$meta[] = array( 'key' => '_tour_price_from', 'value' => (float) $args['min_price'], 'compare' => '>=', 'type' => 'DECIMAL(12,2)' );
		}
		if ( null !== $args['max_price'] ) {
			$meta[] = array( 'key' => '_tour_price_from', 'value' => (float) $args['max_price'], 'compare' => '<=', 'type' => 'DECIMAL(12,2)' );
		}
		if ( null !== $args['max_days'] ) {
			$meta[] = array( 'key' => '_tour_duration_days', 'value' => (int) $args['max_days'], 'compare' => '<=', 'type' => 'NUMERIC' );
		}
		if ( $args['featured'] ) {
			$meta[] = array( 'key' => '_tour_featured', 'value' => 1, 'compare' => '=', 'type' => 'NUMERIC' );
		}
		if ( $meta ) {
			$query_args['meta_query'] = array_merge( array( 'relation' => 'AND' ), $meta );
		}

		if ( 'price' === $args['orderby'] ) {
			$query_args['meta_key'] = '_tour_price_from';
			$query_args['orderby']  = 'meta_value_num';
			$query_args['order']    = 'ASC';
		} elseif ( 'title' === $args['orderby'] ) {
			$query_args['orderby'] = 'title';
			$query_args['order']   = 'ASC';
		}

		$query = new \WP_Query( $query_args );
		$items = array();
		foreach ( $query->posts as $post ) {
			$items[] = self::normalize( $post->ID );
		}
		return array(
			'items' => $items,
			'total' => (int) $query->found_posts,
			'pages' => (int) $query->max_num_pages,
		);
	}

	public static function normalize( int $tour_id ): array {
		$post          = get_post( $tour_id );
		$destination_id = (int) get_post_meta( $tour_id, '_tour_destination_id', true );
		$categories    = wp_get_post_terms( $tour_id, 'tour_category', array( 'fields' => 'names' ) );
		return array(
			'id'             => $tour_id,
			'title'          => $post ? $post->post_title : '',
			'link'           => get_permalink( $tour_id ),
			'excerpt'        => $post ? get_the_excerpt( $post ) : '',
			'image'          => get_the_post_thumbnail_url( $tour_id, 'ts-card' ) ?: '',
			'days'           => (int) get_post_meta( $tour_id, '_tour_duration_days', true ),
			'nights'         => (int) get_post_meta( $tour_id, '_tour_duration_nights', true ),
			'price_from'     => (float) get_post_meta( $tour_id, '_tour_price_from', true ),
			'currency'       => Settings::get( 'currency', 'USD' ),
			'booking_mode'   => Pricing::booking_mode( $tour_id ),
			'destination_id' => $destination_id,
			'destination'    => $destination_id ? get_the_title( $destination_id ) : '',
			'categories'     => is_array( $categories ) ? $categories : array(),
			'featured'       => (bool) get_post_meta( $tour_id, '_tour_featured', true ),
		);
	}
}
