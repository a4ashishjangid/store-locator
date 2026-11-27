<?php

namespace StoreLocator\Ajax;

defined( 'ABSPATH' ) || exit;

use StoreLocator\Repository\StoreRepository;
use StoreLocator\Helpers\Config;

class NearestStores {

	private $repository;

	public function __construct( StoreRepository $repository ) {
		$this->repository = $repository;
		add_action( 'wp_ajax_store_locator_nearest', [ $this, 'handle_request' ] );
		add_action( 'wp_ajax_nopriv_store_locator_nearest', [ $this, 'handle_request' ] );
	}

	public function handle_request() {
		check_ajax_referer( 'store_locator_nonce', 'nonce' );

		$lat     = isset( $_POST['lat'] ) ? (float) $_POST['lat'] : 0.0;
		$lng     = isset( $_POST['lng'] ) ? (float) $_POST['lng'] : 0.0;
		$country = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '';

		if ( Config::get( 'country_selector_mode', 'adaptive' ) === 'hidden' ) {
			$country = '';
		}

		if ( empty( $lat ) || empty( $lng ) || $lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0 ) {
			wp_send_json_error( 'Invalid coordinates' );
		}

		$layout = isset( $_POST['layout'] ) ? sanitize_key( $_POST['layout'] ) : '';
		$limit  = (int) Config::get( 'browse_posts_per_page', 10 );
		$stores = $this->repository->get_nearest_stores( $lat, $lng, $limit, $country );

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
			'html'   => $html,
			'stores' => $stores,
		] );
	}
}
