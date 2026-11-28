<?php
namespace TourismCore\Frontend;

use TourismCore\API\TourQuery;
use TourismCore\Fields\Itinerary;

defined( 'ABSPATH' ) || exit;

/**
 * Content-embedding shortcodes. Markup is semantic and uses the shared `ts-`
 * design-system classes; ALL visual styling belongs to the active theme.
 */
final class Shortcodes {

	public function __construct() {
		add_shortcode( 'tourism_booking_form', array( BookingForm::class, 'render' ) );
		add_shortcode( 'tourism_tours', array( $this, 'tours' ) );
		add_shortcode( 'tourism_destinations', array( $this, 'destinations' ) );
		add_shortcode( 'tourism_testimonials', array( $this, 'testimonials' ) );
		add_shortcode( 'tourism_faqs', array( $this, 'faqs' ) );
	}

	public function tours( $atts ): string {
		$atts = shortcode_atts( array(
			'limit' => 3, 'category' => '', 'destination' => 0,
			'featured' => 0, 'orderby' => 'date',
		), $atts, 'tourism_tours' );

		$result = TourQuery::query( array(
			'per_page'    => min( 12, max( 1, (int) $atts['limit'] ) ),
			'category'    => $atts['category'],
			'destination' => (int) $atts['destination'],
			'featured'    => (bool) $atts['featured'],
			'orderby'     => $atts['orderby'],
		) );
		if ( ! $result['items'] ) {
			return '';
		}
		$out = '<div class="ts-card-grid">';
		foreach ( $result['items'] as $tour ) {
			$media = $tour['image']
				? '<img class="ts-card__img" src="' . esc_url( $tour['image'] ) . '" alt="' . esc_attr( $tour['title'] ) . '" loading="lazy" />'
				: '<div class="ts-placeholder" aria-hidden="true"><span>' . esc_html( $tour['destination'] ?: $tour['title'] ) . '</span></div>';
			$out .= '<article class="ts-card ts-tour-card">'
				. '<a class="ts-card__media" href="' . esc_url( $tour['link'] ) . '" tabindex="-1" aria-hidden="true">' . $media . '</a>'
				. '<div class="ts-card__body">'
				. ( $tour['categories'] ? '<span class="ts-card__badge">' . esc_html( $tour['categories'][0] ) . '</span>' : '' )
				. '<h3 class="ts-card__title"><a href="' . esc_url( $tour['link'] ) . '">' . esc_html( $tour['title'] ) . '</a></h3>'
				. '<p class="ts-card__meta">' . esc_html( sprintf( '%d days', $tour['days'] ) )
				. ( $tour['destination'] ? ' · ' . esc_html( $tour['destination'] ) : '' ) . '</p>'
				. '<p class="ts-card__footer"><span class="ts-card__price">'
				. esc_html__( 'From', 'tourism-core' ) . ' ' . esc_html( tourism_core_price( $tour['price_from'], $tour['currency'] ) )
				. '</span><a class="ts-btn ts-btn--ghost" href="' . esc_url( $tour['link'] ) . '">' . esc_html__( 'View tour', 'tourism-core' ) . '</a></p>'
				. '</div></article>';
		}
		return $out . '</div>';
	}

	public function destinations( $atts ): string {
		$atts  = shortcode_atts( array( 'limit' => 4 ), $atts, 'tourism_destinations' );
		$posts = get_posts( array( 'post_type' => 'destination', 'numberposts' => min( 12, max( 1, (int) $atts['limit'] ) ), 'post_status' => 'publish' ) );
		if ( ! $posts ) {
			return '';
		}
		$out = '<div class="ts-card-grid">';
		foreach ( $posts as $post ) {
			$image = get_the_post_thumbnail_url( $post, 'ts-card' );
			$media = $image
				? '<img class="ts-card__img" src="' . esc_url( $image ) . '" alt="' . esc_attr( $post->post_title ) . '" loading="lazy" />'
				: '<div class="ts-placeholder" aria-hidden="true"><span>' . esc_html( $post->post_title ) . '</span></div>';
			$count = ( new \WP_Query( array(
				'post_type' => 'tour', 'posts_per_page' => 1, 'fields' => 'ids',
				'meta_query' => array( array( 'key' => '_tour_destination_id', 'value' => $post->ID, 'type' => 'NUMERIC' ) ),
			) ) )->found_posts;
			$out .= '<article class="ts-card ts-destination-card">'
				. '<a class="ts-card__media" href="' . esc_url( get_permalink( $post ) ) . '" tabindex="-1" aria-hidden="true">' . $media . '</a>'
				. '<div class="ts-card__body"><h3 class="ts-card__title"><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( $post->post_title ) . '</a></h3>'
				. '<p class="ts-card__meta">' . esc_html( sprintf( _n( '%d tour', '%d tours', $count, 'tourism-core' ), $count ) ) . '</p>'
				. '</div></article>';
		}
		return $out . '</div>';
	}

	public function testimonials( $atts ): string {
		$atts  = shortcode_atts( array( 'limit' => 3 ), $atts, 'tourism_testimonials' );
		$posts = get_posts( array( 'post_type' => 'testimonial', 'numberposts' => min( 12, max( 1, (int) $atts['limit'] ) ), 'post_status' => 'publish' ) );
		if ( ! $posts ) {
			return '';
		}
		$out = '<div class="ts-card-grid">';
		foreach ( $posts as $post ) {
			$rating = min( 5, max( 1, (int) get_post_meta( $post->ID, '_testimonial_rating', true ) ) );
			$author = get_post_meta( $post->ID, '_testimonial_author', true ) ?: $post->post_title;
			$out .= '<figure class="ts-card ts-testimonial">'
				. '<p class="ts-stars" aria-label="' . esc_attr( sprintf( __( 'Rated %d out of 5', 'tourism-core' ), $rating ) ) . '">'
				. str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) . '</p>'
				. '<blockquote class="ts-testimonial__quote">' . wp_kses_post( wpautop( $post->post_content ) ) . '</blockquote>'
				. '<figcaption class="ts-testimonial__author">' . esc_html( $author )
				. ( get_post_meta( $post->ID, '_testimonial_location', true ) ? ' — ' . esc_html( get_post_meta( $post->ID, '_testimonial_location', true ) ) : '' )
				. '</figcaption></figure>';
		}
		return $out . '</div>';
	}

	public function faqs(): string {
		$posts = get_posts( array( 'post_type' => 'faq', 'numberposts' => 30, 'post_status' => 'publish', 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
		if ( ! $posts ) {
			return '';
		}
		$out = '<div class="ts-faq-list">';
		foreach ( $posts as $post ) {
			$out .= '<details class="ts-faq"><summary class="ts-faq__question">' . esc_html( $post->post_title ) . '</summary>'
				. '<div class="ts-faq__answer">' . wp_kses_post( wpautop( $post->post_content ) ) . '</div></details>';
		}
		return $out . '</div>';
	}
}
