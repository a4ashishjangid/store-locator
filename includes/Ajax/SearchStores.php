<?php

namespace StoreLocator\Ajax;

defined( 'ABSPATH' ) || exit;

use StoreLocator\Repository\StoreRepository;
use StoreLocator\Providers\GoogleProvider;
use StoreLocator\Providers\OpenStreetMapProvider;
use StoreLocator\Helpers\Config;

class SearchStores {

	private $repository;

	public function __construct( StoreRepository $repository ) {
		$this->repository = $repository;
		add_action( 'wp_ajax_store_locator_search', [ $this, 'handle_request' ] );
		add_action( 'wp_ajax_nopriv_store_locator_search', [ $this, 'handle_request' ] );
	}

	public function handle_request() {
		check_ajax_referer( 'store_locator_nonce', 'nonce' );

		$query = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
		$query = trim( $query );

		$country = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '';
		$country = trim( $country );

		if ( Config::get( 'country_selector_mode', 'adaptive' ) === 'hidden' ) {
			$country = '';
		}

		if ( empty( $query ) ) {
			wp_send_json_error( 'Empty search query' );
		}

		$layout        = isset( $_POST['layout'] ) ? sanitize_key( $_POST['layout'] ) : '';
		$limit         = (int) Config::get( 'browse_posts_per_page', 10 );
		$provider_type = Config::get( 'location_provider', 'internal' );

		$stores = [];
		$coords = null;

		// 1. Direct Keyword / Database Search First
		// This guarantees that store titles, suburbs, postcodes,
		// and states are found immediately without geocoding delays or external API failures.
		$direct_stores = $this->repository->search_stores( $query, $limit, $country );

		if ( ! empty( $direct_stores ) ) {
			$stores = $direct_stores;
		} elseif ( $provider_type !== 'internal' ) {
			// 2. Geocoding Fallback for addresses/suburbs not directly matched in the database text
			$coords = $this->resolve_coordinates( $query, $country );

			if ( $coords && isset( $coords['lat'], $coords['lng'] ) ) {
				$stores = $this->repository->get_nearest_stores( (float) $coords['lat'], (float) $coords['lng'], $limit, $country );
			}
		}

		ob_start();
		if ( empty( $stores ) ) {
			include STORE_LOCATOR_PLUGIN_DIR . 'templates/empty-results.php';
		} else {
			foreach ( $stores as $store ) {
				if ( $layout === 'fullpage' ) {
					\StoreLocator\Helpers\Template::render( 'fullpage/card', [ 'store' => $store ] );
				} else {
					include STORE_LOCATOR_PLUGIN_DIR . 'templates/store-card.php';
				}
			}
		}
		$html = ob_get_clean();

		wp_send_json_success( [
			'html'        => $html,
			'stores'      => $stores,
			'coordinates' => $coords,
		] );
	}

	/**
	 * Resolves search text into coordinates with transient caching.
	 *
	 * @param string $query
	 * @param string $country
	 * @return array|false Array with 'lat' and 'lng' or false on failure.
	 */
	private function resolve_coordinates( $query, $country = '' ) {
		$country_code = ! empty( $country ) ? strtolower( trim( $country ) ) : '';
		$cache_key    = 'sl_geo_' . ( $country_code ?: 'global' ) . '_' . md5( strtolower( $query ) );
		$cached       = get_transient( $cache_key );

		if ( false !== $cached && is_array( $cached ) && isset( $cached['lat'], $cached['lng'] ) ) {
			return $cached;
		}

		$provider_type  = Config::get( 'location_provider', 'internal' );
		$google_api_key = Config::get( 'google_api_key', '' );

		$coords = false;

		if ( $provider_type === 'google' && ! empty( $google_api_key ) ) {
			$provider = new GoogleProvider( $google_api_key, $country_code );
			$coords   = $provider->geocode( $query );
		} elseif ( $provider_type === 'osm' ) {
			$provider = new OpenStreetMapProvider( $country_code );
			$coords   = $provider->geocode( $query );
		}

		if ( $coords && isset( $coords['lat'], $coords['lng'] ) ) {
			set_transient( $cache_key, $coords, 7 * DAY_IN_SECONDS );
			return $coords;
		}

		return false;
	}
}
