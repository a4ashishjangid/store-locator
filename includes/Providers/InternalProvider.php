<?php

namespace StoreLocator\Providers;

defined( 'ABSPATH' ) || exit;

class InternalProvider implements LocationProviderInterface {

	public function geocode( $address ) {
		// Internal provider doesn't have an external API to geocode.
		// Returns false to signify failure or no-op.
		return false;
	}

	public function reverse_geocode( $lat, $lng ) {
		// No reverse geocoding for internal provider
		return false;
	}

	public function autocomplete( $query ) {
		// Simple mock autocomplete, or rely on WP search
		return [];
	}
}
