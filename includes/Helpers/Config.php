<?php

namespace StoreLocator\Helpers;

defined( 'ABSPATH' ) || exit;

class Config {

	/**
	 * Default settings for the plugin.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return [
			'location_provider'           => 'internal',
			'default_country'             => 'auto',
			'google_api_key'              => '',
			'search_radius'               => 50,
			'browse_posts_per_page'       => 10,
			'drawer_width'                => 420,
			'drawer_mobile_width'         => 100,
			'drawer_position'             => 'right',
			'drawer_trigger_class'        => '.store-locator-trigger',
			'store_name_display_selector' => '',
			'shortcode_button_label'      => __( 'Select Your Store', 'store-locator' ),
			'shortcode_button_class'      => 'store-locator-trigger',
			'premium_badge_url'           => '',
			'cookie_name'                 => 'selected_store',
			'country_selector_mode'       => 'adaptive',
		];
	}

	/**
	 * Returns sanitized plugin options merged with default fallbacks.
	 * Prevents PHP 8.x boolean offset errors.
	 *
	 * @return array
	 */
	public static function get_options() {
		$saved = get_option( 'store_locator_settings' );
		if ( ! is_array( $saved ) ) {
			$saved = [];
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Get a specific option key with fallback.
	 *
	 * @param string $key
	 * @param mixed  $default
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$options = self::get_options();
		if ( array_key_exists( $key, $options ) ) {
			return $options[ $key ];
		}
		return $default;
	}
}
