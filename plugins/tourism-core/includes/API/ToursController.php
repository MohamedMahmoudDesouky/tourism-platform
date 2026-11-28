<?php
namespace TourismCore\API;

use TourismCore\Fields\Itinerary;

defined( 'ABSPATH' ) || exit;

final class ToursController {

	public function register_routes(): void {
		register_rest_route( 'tourism-core/v1', '/tours', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'list' ),
			'permission_callback' => '__return_true',
			'args'                => array(
				'page'        => array( 'type' => 'integer', 'default' => 1, 'sanitize_callback' => 'absint' ),
				'per_page'    => array( 'type' => 'integer', 'default' => 12, 'sanitize_callback' => 'absint' ),
				'search'      => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				'category'    => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_title' ),
				'destination' => array( 'type' => 'integer', 'default' => 0, 'sanitize_callback' => 'absint' ),
				'min_price'   => array( 'type' => 'number', 'default' => null ),
				'max_price'   => array( 'type' => 'number', 'default' => null ),
				'max_days'    => array( 'type' => 'integer', 'default' => null ),
				'featured'    => array( 'type' => 'boolean', 'default' => false ),
				'orderby'     => array( 'type' => 'string', 'default' => 'date', 'enum' => array( 'date', 'price', 'title' ) ),
			),
		) );

		register_rest_route( 'tourism-core/v1', '/tours/(?P<id>\d+)', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get' ),
			'permission_callback' => '__return_true',
			'args'                => array( 'id' => array( 'type' => 'integer', 'sanitize_callback' => 'absint' ) ),
		) );
	}

	public function list( \WP_REST_Request $request ): \WP_REST_Response {
		$result = TourQuery::query( $request->get_params() );
		return new \WP_REST_Response( $result, 200 );
	}

	public function get( \WP_REST_Request $request ): \WP_REST_Response {
		$id   = (int) $request['id'];
		$post = get_post( $id );
		if ( ! $post || 'tour' !== $post->post_type || 'publish' !== $post->post_status ) {
			return new \WP_REST_Response( array( 'error' => 'not_found' ), 404 );
		}
		$data              = TourQuery::normalize( $id );
		$data['content']   = apply_filters( 'the_content', $post->post_content );
		$data['itinerary'] = Itinerary::parse( (string) get_post_meta( $id, '_tour_itinerary', true ) );
		$data['included']  = Itinerary::lines( (string) get_post_meta( $id, '_tour_included', true ) );
		$data['excluded']  = Itinerary::lines( (string) get_post_meta( $id, '_tour_excluded', true ) );
		$data['capacity']  = (int) get_post_meta( $id, '_tour_capacity', true );
		$gallery           = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $id, '_tour_gallery_ids', true ) ) ) );
		$data['gallery']   = array_values( array_map( static fn( $aid ) => wp_get_attachment_image_url( $aid, 'large' ), $gallery ) );
		return new \WP_REST_Response( $data, 200 );
	}
}
