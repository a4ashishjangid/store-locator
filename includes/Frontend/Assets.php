<?php

namespace StoreLocator\Frontend;

defined( 'ABSPATH' ) || exit;

use StoreLocator\Helpers\Config;

class Assets {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	public function enqueue_assets() {
		wp_enqueue_style(
			'store-locator-frontend',
			STORE_LOCATOR_PLUGIN_URL . 'assets/css/frontend.css',
			[],
			STORE_LOCATOR_VERSION
		);

		$drawer_width        = absint( Config::get( 'drawer_width', 420 ) );
		$drawer_mobile_width = absint( Config::get( 'drawer_mobile_width', 100 ) );
		wp_add_inline_style(
			'store-locator-frontend',
			":root { --sl-drawer-width: {$drawer_width}px; --sl-drawer-mobile-width: {$drawer_mobile_width}%; }"
		);

		wp_enqueue_script(
			'store-locator-frontend',
			STORE_LOCATOR_PLUGIN_URL . 'assets/js/frontend.js',
			[ 'jquery' ],
			STORE_LOCATOR_VERSION,
			true
		);

		$trigger_class    = Config::get( 'drawer_trigger_class', '.store-locator-trigger' );
		$cookie_name      = Config::get( 'cookie_name', 'selected_store' );
		$display_selector = Config::get( 'store_name_display_selector', '' );

		$selected_store_id         = isset( $_COOKIE[ $cookie_name ] ) ? intval( $_COOKIE[ $cookie_name ] ) : 0;
		$selected_store_name       = '';
		$selected_store_directions = '';

		if ( $selected_store_id > 0 ) {
			$selected_store_name = get_the_title( $selected_store_id );
			$street   = get_post_meta( $selected_store_id, '_store_street', true );
			$suburb   = get_post_meta( $selected_store_id, '_store_suburb', true );
			$state    = get_post_meta( $selected_store_id, '_store_state', true );
			$postcode = get_post_meta( $selected_store_id, '_store_postcode', true );
			$country  = get_post_meta( $selected_store_id, '_store_country', true );

			$address_parts             = array_filter( [ $street, $suburb, $state, $postcode, $country ] );
			$full_address              = implode( ', ', $address_parts );
			$selected_store_directions = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $full_address );
		}

		wp_localize_script(
			'store-locator-frontend',
			'StoreLocatorData',
			[
				'ajaxUrl'                 => admin_url( 'admin-ajax.php' ),
				'triggerClass'            => $trigger_class,
				'displaySelector'         => $display_selector,
				'cookieName'              => $cookie_name,
				'selectedStoreId'         => $selected_store_id ?: '',
				'selectedStoreName'       => $selected_store_name,
				'selectedStoreDirections' => $selected_store_directions,
				'defaultCountry'          => Config::get( 'default_country', 'auto' ),
				'countrySelectorMode'     => Config::get( 'country_selector_mode', 'adaptive' ),
				'nonce'                   => wp_create_nonce( 'store_locator_nonce' ),
			]
		);
	}
}
