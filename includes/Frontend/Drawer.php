<?php

namespace StoreLocator\Frontend;

defined( 'ABSPATH' ) || exit;

class Drawer {

	public function __construct() {
		add_action( 'wp_footer', [ $this, 'render_drawer' ] );
	}

	public function render_drawer() {
		// Only render the drawer if the frontend stylesheet was explicitly enqueued
		// by the shortcode or another intentional call. This prevents the drawer
		// (and its position:fixed CSS) from injecting into every page and breaking
		// WordPress admin footer positioning.
		if ( ! wp_style_is( 'store-locator-frontend', 'enqueued' ) ) {
			return;
		}

		include STORE_LOCATOR_PLUGIN_DIR . 'templates/drawer.php';
	}
}
