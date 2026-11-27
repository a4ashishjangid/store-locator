<?php

namespace StoreLocator\Helpers;

defined( 'ABSPATH' ) || exit;

class Template {

	/**
	 * Locate and render a template part with theme override support.
	 *
	 * Checks in:
	 * 1. {child_theme}/store-locator/{template}.php
	 * 2. {parent_theme}/store-locator/{template}.php
	 * 3. {plugin}/templates/{template}.php
	 *
	 * @param string $template_name Relative template path without .php extension.
	 * @param array  $args          Variables to extract into template scope.
	 * @param bool   $echo          Whether to echo or return the rendered HTML.
	 * @return string|void
	 */
	public static function render( $template_name, array $args = [], $echo = true ) {
		$template_file = self::locate( $template_name );

		if ( ! $template_file || ! file_exists( $template_file ) ) {
			return '';
		}

		if ( ! empty( $args ) ) {
			extract( $args, EXTR_SKIP );
		}

		ob_start();
		include $template_file;
		$output = ob_get_clean();

		if ( $echo ) {
			echo $output;
		} else {
			return $output;
		}
	}

	/**
	 * Locate template file with hierarchy fallbacks.
	 *
	 * @param string $template_name
	 * @return string
	 */
	public static function locate( $template_name ) {
		$template_name = ltrim( $template_name, '/' );
		if ( substr( $template_name, -4 ) !== '.php' ) {
			$template_name .= '.php';
		}

		// 1. Theme overrides
		$theme_file = locate_template( [
			'store-locator/' . $template_name,
			$template_name,
		] );

		if ( ! empty( $theme_file ) ) {
			return $theme_file;
		}

		// 2. Plugin default template
		$plugin_file = STORE_LOCATOR_PLUGIN_DIR . 'templates/' . $template_name;
		if ( file_exists( $plugin_file ) ) {
			return $plugin_file;
		}

		return '';
	}
}
