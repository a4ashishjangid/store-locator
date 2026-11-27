<?php

namespace StoreLocator\Frontend;

defined( 'ABSPATH' ) || exit;

use StoreLocator\Helpers\Config;
use StoreLocator\Helpers\Template;

class PageShortcode {

	public function __construct() {
		add_shortcode( 'store_locator_page', [ $this, 'render_shortcode' ] );
	}

	public function render_shortcode( $atts = [] ) {
		$atts = shortcode_atts( [
			'country' => '',
			'zoom'    => 5,
		], $atts, 'store_locator_page' );

		$this->enqueue_assets( $atts );

		return Template::render( 'fullpage/layout', [
			'initial_country' => $atts['country'],
		], false );
	}

	private function enqueue_assets( $atts ) {
		$provider       = Config::get( 'location_provider', 'osm' );
		$google_api_key = Config::get( 'google_api_key', '' );
		$use_google     = ( $provider === 'google' && ! empty( $google_api_key ) );

		// 1. Enqueue Map Libraries
		if ( $use_google ) {
			wp_enqueue_script(
				'sl-google-maps-api',
				'https://maps.googleapis.com/maps/api/js?key=' . esc_attr( $google_api_key ) . '&libraries=places',
				[],
				null,
				true
			);
		} else {
			// Leaflet CSS & JS (free, open source)
			wp_enqueue_style(
				'leaflet-css',
				'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
				[],
				'1.9.4'
			);
			wp_enqueue_script(
				'leaflet-js',
				'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
				[],
				'1.9.4',
				true
			);
		}

		// 2. Full-Page Stylesheet
		wp_enqueue_style(
			'store-locator-fullpage',
			STORE_LOCATOR_PLUGIN_URL . 'assets/css/fullpage-locator.css',
			[],
			STORE_LOCATOR_VERSION
		);

		// 3. Full-Page JavaScript Controller
		$deps = [ 'jquery' ];
		if ( $use_google ) {
			$deps[] = 'sl-google-maps-api';
		} else {
			$deps[] = 'leaflet-js';
		}

		wp_enqueue_script(
			'store-locator-fullpage',
			STORE_LOCATOR_PLUGIN_URL . 'assets/js/fullpage-locator.js',
			$deps,
			STORE_LOCATOR_VERSION,
			true
		);

		$cookie_name      = Config::get( 'cookie_name', 'selected_store' );
		$display_selector = Config::get( 'store_name_display_selector', '' );

		wp_localize_script(
			'store-locator-fullpage',
			'StoreLocatorPageData',
			[
				'ajaxUrl'             => admin_url( 'admin-ajax.php' ),
				'nonce'               => wp_create_nonce( 'store_locator_nonce' ),
				'mapEngine'           => $use_google ? 'google' : 'leaflet',
				'defaultCountry'      => ! empty( $atts['country'] ) ? $atts['country'] : Config::get( 'default_country', 'auto' ),
				'countrySelectorMode' => Config::get( 'country_selector_mode', 'adaptive' ),
				'cookieName'          => $cookie_name,
				'displaySelector'     => $display_selector,
				'perPage'             => (int) Config::get( 'browse_posts_per_page', 10 ),
				'initialZoom'         => absint( $atts['zoom'] ),
				'pluginUrl'           => STORE_LOCATOR_PLUGIN_URL,
				'i18n'                => [
					'loading'         => __( 'Loading stores...', 'store-locator' ),
					'searching'       => __( 'Searching for stores...', 'store-locator' ),
					'noStoresFound'   => __( 'No Stores Found', 'store-locator' ),
					'tryAnother'      => __( 'Try another suburb or postcode.', 'store-locator' ),
					'selectedStore'   => __( 'Selected Store', 'store-locator' ),
					'chooseStore'     => __( 'Choose Store', 'store-locator' ),
					'showingInView'   => __( 'Showing %1$d of %2$d locations in view', 'store-locator' ),
					'showingLocations'=> __( 'Showing %1$d locations in view', 'store-locator' ),
					'networkError'    => __( 'Network error. Please try again.', 'store-locator' ),
					'geoFailed'       => __( 'Unable to retrieve your location.', 'store-locator' ),
					'geoUnsupported'  => __( 'Geolocation is not supported by your browser.', 'store-locator' ),
					'today'           => __( 'Today', 'store-locator' ),
					'storeInfo'       => __( 'Store Information', 'store-locator' ),
					'getDirections'   => __( 'Get Directions', 'store-locator' ),
					'callStore'       => __( 'Call Store', 'store-locator' ),
					'visitWebsite'    => __( 'Visit Website', 'store-locator' ),
				],
			]
		);
	}
}
