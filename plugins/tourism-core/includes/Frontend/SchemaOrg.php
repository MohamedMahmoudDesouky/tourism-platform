<?php
namespace TourismCore\Frontend;

use TourismCore\Core\Settings;
use TourismCore\Fields\Itinerary;

defined( 'ABSPATH' ) || exit;

final class SchemaOrg {

	public function __construct() {
		add_action( 'wp_head', array( $this, 'output' ), 20 );
	}

	public function output(): void {
		if ( ! is_singular( 'tour' ) ) {
			return;
		}
		$id   = get_the_ID();
		$post = get_post( $id );
		if ( ! $post ) {
			return;
		}
		$data = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'TouristTrip',
			'name'        => $post->post_title,
			'description' => wp_strip_all_tags( get_the_excerpt( $post ) ),
			'provider'    => array( '@type' => 'Organization', 'name' => Settings::get( 'company_name', get_bloginfo( 'name' ) ) ),
			'offers'      => array(
				'@type'         => 'Offer',
				'price'         => (float) get_post_meta( $id, '_tour_price_from', true ),
				'priceCurrency' => Settings::get( 'currency', 'USD' ),
				'url'           => get_permalink( $id ),
			),
		);
		$image = get_the_post_thumbnail_url( $id, 'large' );
		if ( $image ) {
			$data['image'] = $image;
		}
		$days = Itinerary::parse( (string) get_post_meta( $id, '_tour_itinerary', true ) );
		if ( $days ) {
			$data['itinerary'] = array(
				'@type'           => 'ItemList',
				'itemListElement' => array_map( static function ( $day, $index ) {
					return array( '@type' => 'ListItem', 'position' => $index + 1, 'name' => $day['title'] );
				}, $days, array_keys( $days ) ),
			);
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}
}
