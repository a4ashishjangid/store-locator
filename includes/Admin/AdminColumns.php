<?php

namespace StoreLocator\Admin;

defined( 'ABSPATH' ) || exit;

class AdminColumns {

	public function __construct() {
		add_filter( 'manage_store_posts_columns', [ $this, 'set_custom_columns' ] );
		add_action( 'manage_store_posts_custom_column', [ $this, 'custom_column_content' ], 10, 2 );
	}

	public function set_custom_columns( $columns ) {
		$new_columns = [];
		foreach ( $columns as $key => $title ) {
			if ( $key === 'date' ) {
				$new_columns['address'] = __( 'Address', 'store-locator' );
				$new_columns['premium'] = __( 'Premium', 'store-locator' );
			}
			$new_columns[ $key ] = $title;
		}
		return $new_columns;
	}

	public function custom_column_content( $column, $post_id ) {
		switch ( $column ) {
			case 'address':
				$street  = get_post_meta( $post_id, '_store_street', true );
				$suburb  = get_post_meta( $post_id, '_store_suburb', true );
				$state   = get_post_meta( $post_id, '_store_state', true );
				
				$address_parts = array_filter( [ $street, $suburb, $state ] );
				echo esc_html( implode( ', ', $address_parts ) );
				break;

			case 'premium':
				$premium = get_post_meta( $post_id, '_store_premium', true );
				if ( $premium === '1' ) {
					echo '<span class="dashicons dashicons-star-filled" style="color: #f5b914;"></span>';
				} else {
					echo '<span class="dashicons dashicons-star-empty" style="color: #ccc;"></span>';
				}
				break;
		}
	}
}
