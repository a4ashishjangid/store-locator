<?php

namespace StoreLocator\Ajax;

defined( 'ABSPATH' ) || exit;

use StoreLocator\Helpers\Config;

class SelectStore {

	public function __construct() {
		add_action( 'wp_ajax_store_locator_select', [ $this, 'handle_request' ] );
		add_action( 'wp_ajax_nopriv_store_locator_select', [ $this, 'handle_request' ] );
	}

	public function handle_request() {
		check_ajax_referer( 'store_locator_nonce', 'nonce' );

		$store_id = isset( $_POST['store_id'] ) ? absint( $_POST['store_id'] ) : 0;

		// Validate that the post exists, is published, and is a store CPT
		if ( empty( $store_id ) || get_post_type( $store_id ) !== 'store' || get_post_status( $store_id ) !== 'publish' ) {
			wp_send_json_error( 'Invalid store ID' );
		}

		$cookie_name = Config::get( 'cookie_name', 'selected_store' );
		$provider    = Config::get( 'location_provider', 'internal' );

		$store_name = get_the_title( $store_id );
		$street     = get_post_meta( $store_id, '_store_street', true );
		$suburb     = get_post_meta( $store_id, '_store_suburb', true );
		$state      = get_post_meta( $store_id, '_store_state', true );
		$postcode   = get_post_meta( $store_id, '_store_postcode', true );
		$country    = get_post_meta( $store_id, '_store_country', true );
		$lat        = get_post_meta( $store_id, '_store_latitude', true );
		$lng        = get_post_meta( $store_id, '_store_longitude', true );

		$address_parts = array_filter( [ $street, $suburb, $state, $postcode, $country ] );
		$full_address  = implode( ', ', $address_parts );

		if ( $provider === 'osm' && ! empty( $lat ) && ! empty( $lng ) ) {
			$directions_url = 'https://www.openstreetmap.org/?mlat=' . rawurlencode( $lat ) . '&mlon=' . rawurlencode( $lng ) . '#map=16/' . rawurlencode( $lat ) . '/' . rawurlencode( $lng );
		} elseif ( ! empty( $lat ) && ! empty( $lng ) ) {
			$directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $lat . ',' . $lng );
		} else {
			$directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $full_address );
		}

		wp_send_json_success( [
			'message'        => 'Store selected',
			'store_id'       => $store_id,
			'cookie'         => $cookie_name,
			'store_name'     => $store_name,
			'directions_url' => $directions_url,
		] );
	}
}
