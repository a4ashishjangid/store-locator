<?php

namespace StoreLocator\Providers;

defined( 'ABSPATH' ) || exit;

class GoogleProvider implements LocationProviderInterface {

	private $api_key;
	private $country_code;

	public function __construct( $api_key, $country_code = null ) {
		$this->api_key      = $api_key;
		$this->country_code = ( $country_code === 'all' || empty( $country_code ) ) ? '' : strtolower( trim( $country_code ) );
	}

	public function geocode( $address ) {
		if ( empty( $this->api_key ) ) {
			return false;
		}

		$url = 'https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode( $address ) . '&key=' . $this->api_key;
		if ( ! empty( $this->country_code ) ) {
			$url .= '&components=country:' . urlencode( $this->country_code );
		}
		
		$response = wp_remote_get( $url, [ 'timeout' => 10 ] );
		if ( is_wp_error( $response ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( '[Store Locator] Google Geocode API error: ' . $response->get_error_message() );
			}
			return false;
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( ! empty( $data['status'] ) && $data['status'] === 'OK' ) {
			$location = $data['results'][0]['geometry']['location'];
			return [
				'lat' => $location['lat'],
				'lng' => $location['lng']
			];
		} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[Store Locator] Google Geocode API returned non-OK status: ' . ( $data['status'] ?? 'UNKNOWN' ) );
		}

		return false;
	}

	public function reverse_geocode( $lat, $lng ) {
		if ( empty( $this->api_key ) ) {
			return false;
		}

		$url = 'https://maps.googleapis.com/maps/api/geocode/json?latlng=' . $lat . ',' . $lng . '&key=' . $this->api_key;
		
		$response = wp_remote_get( $url );
		if ( is_wp_error( $response ) ) {
			return false;
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( ! empty( $data['status'] ) && $data['status'] === 'OK' ) {
			return $data['results'][0]['formatted_address'];
		}

		return false;
	}

	public function autocomplete( $query ) {
		// Places API Autocomplete implementation could go here.
		return [];
	}
}
