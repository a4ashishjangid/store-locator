<?php

namespace StoreLocator;

defined( 'ABSPATH' ) || exit;

use StoreLocator\Helpers\Config;

// Hooks file for custom actions and filters

function store_locator_custom_log( $message ) {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( '[Store Locator] ' . $message );
	}
}

/**
 * Action: store_locator_geocode_address
 * Fired when a store is saved and the address coordinates need geocoding.
 */
add_action( 'store_locator_geocode_address', function( $post_id ) {
	$provider_type  = Config::get( 'location_provider', 'internal' );
	$google_api_key = Config::get( 'google_api_key', '' );
	store_locator_custom_log( 'Geocoding started for post ID: ' . $post_id );
	
	$street   = get_post_meta( $post_id, '_store_street', true );
	$suburb   = get_post_meta( $post_id, '_store_suburb', true );
	$state    = get_post_meta( $post_id, '_store_state', true );
	$postcode = get_post_meta( $post_id, '_store_postcode', true );
	$country  = get_post_meta( $post_id, '_store_country', true );

	$address_parts = array_filter( [ $street, $suburb, $state, $postcode, $country ] );
	$full_address  = implode( ', ', $address_parts );

	if ( empty( $full_address ) ) {
		store_locator_custom_log( 'Geocoding aborted: Full address is empty.' );
		return;
	}

	$repo         = new \StoreLocator\Repository\StoreRepository();
	$country_code = ! empty( $country ) ? $repo->country_name_to_iso( $country ) : '';

	$coords = false;

	if ( $provider_type === 'google' && ! empty( $google_api_key ) ) {
		$provider = new \StoreLocator\Providers\GoogleProvider( $google_api_key, $country_code );
		$coords   = $provider->geocode( $full_address );
	} elseif ( $provider_type === 'osm' || $provider_type === 'internal' ) {
		$provider = new \StoreLocator\Providers\OpenStreetMapProvider( $country_code );
		$coords   = $provider->geocode( $full_address );
	}

	if ( $coords && isset( $coords['lat'], $coords['lng'] ) ) {
		store_locator_custom_log( 'Geocoding successful. Lat: ' . $coords['lat'] . ', Lng: ' . $coords['lng'] );
		update_post_meta( $post_id, '_store_latitude', $coords['lat'] );
		update_post_meta( $post_id, '_store_longitude', $coords['lng'] );
	} else {
		store_locator_custom_log( 'Geocoding failed for: ' . $full_address );
	}
} );
