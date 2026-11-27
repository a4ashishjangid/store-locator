<?php

namespace StoreLocator\Providers;

defined( 'ABSPATH' ) || exit;

class OpenStreetMapProvider implements LocationProviderInterface {

	/**
	 * Default country code to bias searches (e.g. 'au' for Australia).
	 * Can be filtered via 'store_locator_osm_countrycode'.
	 *
	 * @var string
	 */
	private $country_code;

	public function __construct( $country_code = null ) {
		// If empty or 'all'/'auto', do not restrict by country
		$this->country_code = ( empty( $country_code ) || in_array( $country_code, [ 'all', 'auto' ], true ) ) ? '' : strtolower( trim( $country_code ) );
		$this->country_code = apply_filters( 'store_locator_osm_countrycode', $this->country_code );
	}

	/**
	 * Geocodes an address or postcode into coordinates.
	 *
	 * @param string $address Address, suburb, city, or postcode.
	 * @return array|false Array with 'lat' and 'lng' or false on failure.
	 */
	public function geocode( $address ) {
		$address = trim( $address );
		if ( empty( $address ) ) {
			return false;
		}

		$site_url   = get_bloginfo( 'url' );
		$admin_mail = get_option( 'admin_email', 'admin@' . ( wp_parse_url( $site_url, PHP_URL_HOST ) ?: 'localhost' ) );
		$user_agent = 'StoreLocatorPlugin/1.1 (' . $site_url . '; ' . $admin_mail . ')';

		// 1. If it's a numeric postal code (e.g. 4 digits like 2500, 3676, 3000, 9300), search structured postalcode
		if ( preg_match( '/^\d{3,5}$/', $address ) ) {
			$postcode_int  = (int) $address;
			$country_scope = ! empty( $this->country_code ) ? $this->country_code : $this->get_active_country_codes();

			// Check target and immediate neighbors (offsets: exact 0, then -1, +1, -2, +2 for unassigned/PO box ranges)
			$offsets = [ 0, -1, 1, -2, 2 ];
			foreach ( $offsets as $offset ) {
				$candidate  = (string) ( $postcode_int + $offset );
				$query_args = [
					'format'     => 'json',
					'postalcode' => $candidate,
					'limit'      => 1,
				];
				if ( ! empty( $country_scope ) ) {
					$query_args['countrycodes'] = $country_scope;
				}

				$url = add_query_arg( $query_args, 'https://nominatim.openstreetmap.org/search' );

				$response = wp_remote_get( $url, [
					'headers' => [ 'User-Agent' => $user_agent ],
					'timeout' => 10,
				] );

				if ( ! is_wp_error( $response ) ) {
					$data = json_decode( wp_remote_retrieve_body( $response ), true );
					if ( ! empty( $data ) && isset( $data[0]['lat'] ) && isset( $data[0]['lon'] ) ) {
						return [
							'lat' => (float) $data[0]['lat'],
							'lng' => (float) $data[0]['lon'],
						];
					}
				}
			}
		}

		// 2. Query with countrycodes bias if configured
		if ( ! empty( $this->country_code ) ) {
			$url = add_query_arg( [
				'format'       => 'json',
				'q'            => $address,
				'countrycodes' => $this->country_code,
				'limit'        => 1,
			], 'https://nominatim.openstreetmap.org/search' );

			$response = wp_remote_get( $url, [
				'headers' => [ 'User-Agent' => $user_agent ],
				'timeout' => 10,
			] );

			if ( ! is_wp_error( $response ) ) {
				$data = json_decode( wp_remote_retrieve_body( $response ), true );
				if ( ! empty( $data ) && isset( $data[0]['lat'] ) && isset( $data[0]['lon'] ) ) {
					return [
						'lat' => (float) $data[0]['lat'],
						'lng' => (float) $data[0]['lon'],
					];
				}
			}
		}

		// 3. Fallback: Freeform search without countrycode restriction
		$url_fallback = add_query_arg( [
			'format' => 'json',
			'q'      => $address,
			'limit'  => 1,
		], 'https://nominatim.openstreetmap.org/search' );

		$response_fallback = wp_remote_get( $url_fallback, [
			'headers' => [ 'User-Agent' => $user_agent ],
			'timeout' => 10,
		] );

		if ( ! is_wp_error( $response_fallback ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response_fallback ), true );
			if ( ! empty( $data ) && isset( $data[0]['lat'] ) && isset( $data[0]['lon'] ) ) {
				return [
					'lat' => (float) $data[0]['lat'],
					'lng' => (float) $data[0]['lon'],
				];
			}
		}

		return false;
	}

	/**
	 * Reverse geocodes coordinates into an address.
	 *
	 * @param float $lat Latitude.
	 * @param float $lng Longitude.
	 * @return string|false Formatted address or false.
	 */
	public function reverse_geocode( $lat, $lng ) {
		$site_url   = get_bloginfo( 'url' );
		$admin_mail = get_option( 'admin_email', 'admin@' . ( wp_parse_url( $site_url, PHP_URL_HOST ) ?: 'localhost' ) );
		$user_agent = 'StoreLocatorPlugin/1.1 (' . $site_url . '; ' . $admin_mail . ')';

		$url = add_query_arg( [
			'format' => 'json',
			'lat'    => $lat,
			'lon'    => $lng,
		], 'https://nominatim.openstreetmap.org/reverse' );

		$response = wp_remote_get( $url, [
			'headers' => [ 'User-Agent' => $user_agent ],
			'timeout' => 10,
		] );

		if ( ! is_wp_error( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! empty( $data['display_name'] ) ) {
				return $data['display_name'];
			}
		}

		return false;
	}

	/**
	 * Gets autocomplete suggestions.
	 *
	 * @param string $query
	 * @return array
	 */
	public function autocomplete( $query ) {
		return [];
	}

	/**
	 * Dynamically infers active country codes from store posts when Worldwide mode is selected.
	 *
	 * @return string Comma-separated ISO country codes, e.g. 'au,nz,gb'.
	 */
	private function get_active_country_codes() {
		if ( ! empty( $this->country_code ) ) {
			return $this->country_code;
		}

		$cached = get_transient( 'sl_active_country_codes' );
		if ( false !== $cached && ! empty( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		$countries = $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_store_country' AND meta_value != '' LIMIT 25" );
		$codes = [];

		if ( ! empty( $countries ) ) {
			foreach ( $countries as $c ) {
				$lc = strtolower( $c );
				if ( strpos( $lc, 'australia' ) !== false ) {
					$codes[] = 'au';
				} elseif ( strpos( $lc, 'zealand' ) !== false ) {
					$codes[] = 'nz';
				} elseif ( strpos( $lc, 'kingdom' ) !== false || strpos( $lc, 'uk' ) !== false ) {
					$codes[] = 'gb';
				} elseif ( strpos( $lc, 'united states' ) !== false || strpos( $lc, 'usa' ) !== false ) {
					$codes[] = 'us';
				} elseif ( strpos( $lc, 'canada' ) !== false ) {
					$codes[] = 'ca';
				}
			}
		}

		$code_str = ! empty( $codes ) ? implode( ',', array_unique( $codes ) ) : 'au,nz,gb';
		set_transient( 'sl_active_country_codes', $code_str, DAY_IN_SECONDS );
		return $code_str;
	}
}
