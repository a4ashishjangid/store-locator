<?php

namespace StoreLocator\Providers;

defined( 'ABSPATH' ) || exit;

interface LocationProviderInterface {
	/**
	 * Geocodes a text address into coordinates.
	 *
	 * @param string $address The address string.
	 * @return array|false Returns array with 'lat' and 'lng' or false on failure.
	 */
	public function geocode( $address );

	/**
	 * Reverse geocodes coordinates into an address.
	 *
	 * @param float $lat Latitude.
	 * @param float $lng Longitude.
	 * @return string|false Returns address string or false on failure.
	 */
	public function reverse_geocode( $lat, $lng );

	/**
	 * Gets autocomplete suggestions for an address query.
	 *
	 * @param string $query The search query.
	 * @return array Returns an array of suggestions.
	 */
	public function autocomplete( $query );
}
