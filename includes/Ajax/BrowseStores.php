<?php

namespace StoreLocator\Ajax;

defined( 'ABSPATH' ) || exit;

use StoreLocator\Repository\StoreRepository;
use StoreLocator\Helpers\Config;

class BrowseStores {

	private $repository;

	public function __construct( StoreRepository $repository ) {
		$this->repository = $repository;
		add_action( 'wp_ajax_store_locator_browse', [ $this, 'handle_request' ] );
		add_action( 'wp_ajax_nopriv_store_locator_browse', [ $this, 'handle_request' ] );
	}

	public function handle_request() {
		check_ajax_referer( 'store_locator_nonce', 'nonce' );

		$page     = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;
		$country  = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '';

		if ( Config::get( 'country_selector_mode', 'adaptive' ) === 'hidden' ) {
			$country = '';
		}

		$layout   = isset( $_POST['layout'] ) ? sanitize_key( $_POST['layout'] ) : '';
		$per_page = (int) Config::get( 'browse_posts_per_page', 10 );

		$results     = $this->repository->get_paginated_stores( $page, $per_page, $country );
		$stores      = $results['stores'];
		$total_pages = $results['total_pages'];
		$total_posts = $results['total_posts'];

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

			if ( $layout !== 'fullpage' && $total_pages > 1 ) {
				$current_page = $page;
				include STORE_LOCATOR_PLUGIN_DIR . 'templates/pagination.php';
			}
		}
		$html = ob_get_clean();

		wp_send_json_success( [
			'html'        => $html,
			'stores'      => $stores,
			'total_pages' => $total_pages,
			'total_posts' => $total_posts,
			'current_page'=> $page,
			'has_more'    => ( $page < $total_pages ),
		] );
	}
}
