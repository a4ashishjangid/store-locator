<?php
/**
 * Plugin Name: Store Locator
 * Plugin URI: https://github.com/a4ashishjangid/store-locator
 * Description: A standalone, reusable WordPress Store Locator plugin featuring interactive maps, slide-out drawer UI, and AJAX search.
 * Version: 1.0.0
 * Author: Aashish Kumar Jangid
 * Author URI: https://linkedin.com/in/aashish-kumar-jangid-289b22115
 * Text Domain: store-locator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'STORE_LOCATOR_VERSION', '1.0.1' );
define( 'STORE_LOCATOR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'STORE_LOCATOR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Autoloader for Store Locator classes.
 */
spl_autoload_register( function ( $class ) {
	$prefix   = 'StoreLocator\\';
	$base_dir = STORE_LOCATOR_PLUGIN_DIR . 'includes/';
	$len      = strlen( $prefix );

	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	$relative_class = substr( $class, $len );
	$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

	if ( file_exists( $file ) ) {
		require $file;
	}
} );

/**
 * Initialize the plugin.
 */
function store_locator_init() {
	// Load text domain for translations
	load_plugin_textdomain( 'store-locator', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	// Initialize Repository
	$store_repository = new \StoreLocator\Repository\StoreRepository();

	// Initialize Custom Post Type (must run on both frontend and backend for WP init)
	new \StoreLocator\Admin\StorePostType();

	// Initialize Admin Components
	if ( is_admin() ) {
		new \StoreLocator\Admin\MetaBoxes();
		new \StoreLocator\Admin\Settings();
		new \StoreLocator\Admin\AdminColumns();
	}

	// Initialize Frontend Components
	new \StoreLocator\Frontend\Assets();
	new \StoreLocator\Frontend\Drawer();
	new \StoreLocator\Frontend\Shortcode();
	new \StoreLocator\Frontend\PageShortcode();

	// Initialize AJAX Endpoints
	new \StoreLocator\Ajax\SearchStores( $store_repository );
	new \StoreLocator\Ajax\BrowseStores( $store_repository );
	new \StoreLocator\Ajax\NearestStores( $store_repository );
	new \StoreLocator\Ajax\SelectStore();
    
    // Load Hooks
    require_once STORE_LOCATOR_PLUGIN_DIR . 'includes/Hooks.php';
}

add_action( 'plugins_loaded', 'store_locator_init' );
