<?php

namespace StoreLocator\Admin;

defined( 'ABSPATH' ) || exit;

class StorePostType {

	public function __construct() {
		add_action( 'init', [ $this, 'register_post_type' ] );
		add_action( 'trashed_post', [ $this, 'on_store_status_changed' ] );
		add_action( 'untrashed_post', [ $this, 'on_store_status_changed' ] );
		add_action( 'deleted_post', [ $this, 'on_store_status_changed' ] );
	}

	public function on_store_status_changed( $post_id ) {
		if ( get_post_type( $post_id ) === 'store' ) {
			delete_transient( 'sl_frontend_countries' );
		}
	}

	public function register_post_type() {
		$labels = [
			'name'                  => _x( 'Stores', 'Post Type General Name', 'store-locator' ),
			'singular_name'         => _x( 'Store', 'Post Type Singular Name', 'store-locator' ),
			'menu_name'             => __( 'Stores', 'store-locator' ),
			'name_admin_bar'        => __( 'Store', 'store-locator' ),
			'archives'              => __( 'Store Archives', 'store-locator' ),
			'attributes'            => __( 'Store Attributes', 'store-locator' ),
			'parent_item_colon'     => __( 'Parent Store:', 'store-locator' ),
			'all_items'             => __( 'All Stores', 'store-locator' ),
			'add_new_item'          => __( 'Add New Store', 'store-locator' ),
			'add_new'               => __( 'Add New', 'store-locator' ),
			'new_item'              => __( 'New Store', 'store-locator' ),
			'edit_item'             => __( 'Edit Store', 'store-locator' ),
			'update_item'           => __( 'Update Store', 'store-locator' ),
			'view_item'             => __( 'View Store', 'store-locator' ),
			'view_items'            => __( 'View Stores', 'store-locator' ),
			'search_items'          => __( 'Search Store', 'store-locator' ),
			'not_found'             => __( 'Not found', 'store-locator' ),
			'not_found_in_trash'    => __( 'Not found in Trash', 'store-locator' ),
			'featured_image'        => __( 'Featured Image', 'store-locator' ),
			'set_featured_image'    => __( 'Set featured image', 'store-locator' ),
			'remove_featured_image' => __( 'Remove featured image', 'store-locator' ),
			'use_featured_image'    => __( 'Use as featured image', 'store-locator' ),
			'insert_into_item'      => __( 'Insert into store', 'store-locator' ),
			'uploaded_to_this_item' => __( 'Uploaded to this store', 'store-locator' ),
			'items_list'            => __( 'Stores list', 'store-locator' ),
			'items_list_navigation' => __( 'Stores list navigation', 'store-locator' ),
			'filter_items_list'     => __( 'Filter stores list', 'store-locator' ),
		];
		$args = [
			'label'                 => __( 'Store', 'store-locator' ),
			'description'           => __( 'Store Locations', 'store-locator' ),
			'labels'                => $labels,
			'supports'              => [ 'title', 'thumbnail' ], // We'll use custom meta boxes for the rest
			'hierarchical'          => false,
			'public'                => false, // Don't need a single page for it on frontend for now, maybe true later
			'show_ui'               => true,
			'show_in_menu'          => true,
			'menu_position'         => 25,
			'menu_icon'             => 'dashicons-location-alt',
			'show_in_admin_bar'     => true,
			'show_in_nav_menus'     => false,
			'can_export'            => true,
			'has_archive'           => false,
			'exclude_from_search'   => true,
			'publicly_queryable'    => false,
			'capability_type'       => 'post',
			'show_in_rest'          => false, // We'll build our own AJAX/API logic
		];
		register_post_type( 'store', $args );
	}
}
