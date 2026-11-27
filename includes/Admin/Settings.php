<?php

namespace StoreLocator\Admin;

defined( 'ABSPATH' ) || exit;

class Settings {

	private $options;

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_plugin_page' ] );
		add_action( 'admin_init', [ $this, 'page_init' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_styles' ] );
		add_action( 'admin_footer', [ $this, 'render_admin_drawer' ] );
		add_action( 'wp_ajax_store_locator_import_row', [ $this, 'ajax_import_row' ] );
		add_action( 'wp_ajax_store_locator_clear_cache', [ $this, 'ajax_clear_cache' ] );
	}

	public function ajax_import_row() {
		check_ajax_referer( 'store_locator_import_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied' );
		}

		$name     = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$address  = isset( $_POST['address'] ) ? sanitize_text_field( wp_unslash( $_POST['address'] ) ) : '';
		$phone    = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$category = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '';
		$state    = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '';
		$website  = isset( $_POST['website'] ) ? esc_url_raw( wp_unslash( $_POST['website'] ) ) : '';

		$force = isset( $_POST['force'] ) ? intval( $_POST['force'] ) : 0;

		if ( empty( $name ) || empty( $address ) ) {
			wp_send_json_error( 'Missing name or address' );
		}

		$options        = \StoreLocator\Helpers\Config::get_options();
		$provider       = $options['location_provider'];
		$google_api_key = $options['google_api_key'];

		$lat      = '';
		$lng      = '';
		$street   = $address; // fallback: raw address string
		$suburb   = '';
		$postcode = '';
		$country  = '';
		// $state is already set from CSV column above

		if ( $provider === 'google' && ! empty( $google_api_key ) ) {
			// Geocode via Google Maps
			$url      = 'https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode( $address ) . '&key=' . $google_api_key;
			$response = wp_remote_get( $url, [ 'timeout' => 15 ] );

			if ( ! is_wp_error( $response ) ) {
				$body = wp_remote_retrieve_body( $response );
				$data = json_decode( $body, true );

				if ( ! empty( $data ) && $data['status'] === 'OK' && ! empty( $data['results'] ) ) {
					$result = $data['results'][0];
					$lat    = sanitize_text_field( $result['geometry']['location']['lat'] );
					$lng    = sanitize_text_field( $result['geometry']['location']['lng'] );

					// Parse address_components into individual fields
					$street_number = '';
					$route         = '';
					foreach ( $result['address_components'] as $component ) {
						$types = $component['types'];
						if ( in_array( 'street_number', $types ) ) {
							$street_number = $component['long_name'];
						} elseif ( in_array( 'route', $types ) ) {
							$route = $component['long_name'];
						} elseif ( in_array( 'locality', $types ) || in_array( 'sublocality', $types ) ) {
							$suburb = sanitize_text_field( $component['long_name'] );
						} elseif ( in_array( 'administrative_area_level_1', $types ) ) {
							// Only override state from CSV if it's empty
							if ( empty( $state ) ) {
								$state = sanitize_text_field( $component['short_name'] );
							}
						} elseif ( in_array( 'postal_code', $types ) ) {
							$postcode = sanitize_text_field( $component['long_name'] );
						} elseif ( in_array( 'country', $types ) ) {
							$country = sanitize_text_field( $component['long_name'] );
						}
					}
					// Build clean street line
					if ( ! empty( $route ) ) {
						$street = trim( ( $street_number ? $street_number . ' ' : '' ) . $route );
					}
				}
			}
		} else {
			// Fallback: Geocode via Nominatim with addressdetails
			$site_url   = get_bloginfo( 'url' );
			$admin_mail = get_option( 'admin_email', 'admin@' . ( wp_parse_url( $site_url, PHP_URL_HOST ) ?: 'localhost' ) );
			$user_agent = 'StoreLocatorPlugin/1.1 (' . $site_url . '; ' . $admin_mail . ')';

			$query_args = [
				'format'         => 'json',
				'addressdetails' => 1,
				'q'              => $address,
			];
			if ( ! empty( $country ) ) {
				$repo = new \StoreLocator\Repository\StoreRepository();
				$code = $repo->country_name_to_iso( $country );
				if ( ! empty( $code ) ) {
					$query_args['countrycodes'] = $code;
				}
			}

			$url  = add_query_arg( $query_args, 'https://nominatim.openstreetmap.org/search' );
			$args = [
				'headers' => [ 'User-Agent' => $user_agent ],
				'timeout' => 15,
			];

			$response = wp_remote_get( $url, $args );

			if ( ! is_wp_error( $response ) ) {
				$body = wp_remote_retrieve_body( $response );
				$data = json_decode( $body, true );

				if ( ! empty( $data ) && isset( $data[0]['lat'] ) ) {
					$lat  = sanitize_text_field( $data[0]['lat'] );
					$lng  = sanitize_text_field( $data[0]['lon'] );

					// Parse Nominatim address object
					$addr = isset( $data[0]['address'] ) ? $data[0]['address'] : [];

					// Build street from house_number + road
					$house  = isset( $addr['house_number'] ) ? $addr['house_number'] : '';
					$road   = isset( $addr['road'] ) ? $addr['road'] : '';
					if ( ! empty( $road ) ) {
						$street = trim( ( $house ? $house . ' ' : '' ) . $road );
					}

					$suburb   = sanitize_text_field( isset( $addr['suburb'] ) ? $addr['suburb'] : ( isset( $addr['city'] ) ? $addr['city'] : ( isset( $addr['town'] ) ? $addr['town'] : '' ) ) );
					$postcode = sanitize_text_field( isset( $addr['postcode'] ) ? $addr['postcode'] : '' );
					$country  = sanitize_text_field( isset( $addr['country'] ) ? $addr['country'] : '' );
					// Only override state from CSV if empty
					if ( empty( $state ) ) {
						$state = sanitize_text_field( isset( $addr['state'] ) ? $addr['state'] : '' );
					}
				}
			}
		}

		if ( empty( $lat ) || empty( $lng ) ) {
			if ( ! $force ) {
				wp_send_json_error( 'Could not geocode address' );
			}
		}

		// Check for existing store by title to prevent duplicate creation
		$existing_store = get_page_by_title( $name, OBJECT, 'store' );
		if ( $existing_store && $existing_store->ID ) {
			$post_id = $existing_store->ID;
		} else {
			// Insert Post
			$post_id = wp_insert_post([
				'post_title'  => $name,
				'post_status' => 'publish',
				'post_type'   => 'store',
			]);
		}

		if ( is_wp_error( $post_id ) || empty( $post_id ) ) {
			wp_send_json_error( 'Failed to save store' );
		}

		// Update Meta — individual address components
		update_post_meta( $post_id, '_store_street', $street );
		update_post_meta( $post_id, '_store_suburb', $suburb );
		update_post_meta( $post_id, '_store_state', $state );
		update_post_meta( $post_id, '_store_postcode', $postcode );
		update_post_meta( $post_id, '_store_country', $country );
		update_post_meta( $post_id, '_store_phone', $phone );
		update_post_meta( $post_id, '_store_latitude', $lat );
		update_post_meta( $post_id, '_store_longitude', $lng );

		if ( ! empty( $website ) ) {
			update_post_meta( $post_id, '_store_website', $website );
		}

		if ( strtolower( $category ) === 'gold' || strtolower( $category ) === 'premium' ) {
			update_post_meta( $post_id, '_store_premium', '1' );
		}

		delete_transient( 'sl_frontend_countries' );

		wp_send_json_success([
			'message' => 'Imported successfully',
			'lat'     => $lat,
			'lng'     => $lng,
		]);
	}

	public function render_admin_drawer() {
		$screen = get_current_screen();
		if ( $screen && 'store_page_store-locator-settings' === $screen->id ) {
			include STORE_LOCATOR_PLUGIN_DIR . 'templates/drawer.php';
		}
	}

	public function enqueue_admin_styles( $hook ) {
		if ( 'store_page_store-locator-settings' !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'store-locator-admin-settings', STORE_LOCATOR_PLUGIN_URL . 'assets/css/admin-settings.css', [], STORE_LOCATOR_VERSION );
		
		// Enqueue frontend assets for the drawer preview
		wp_enqueue_style( 'store-locator-frontend', STORE_LOCATOR_PLUGIN_URL . 'assets/css/frontend.css', [], STORE_LOCATOR_VERSION );
		$drawer_width        = absint( \StoreLocator\Helpers\Config::get( 'drawer_width', 420 ) );
		$drawer_mobile_width = absint( \StoreLocator\Helpers\Config::get( 'drawer_mobile_width', 100 ) );
		wp_add_inline_style(
			'store-locator-frontend',
			":root { --sl-drawer-width: {$drawer_width}px; --sl-drawer-mobile-width: {$drawer_mobile_width}%; }"
		);

		wp_enqueue_script( 'store-locator-frontend', STORE_LOCATOR_PLUGIN_URL . 'assets/js/frontend.js', [ 'jquery' ], STORE_LOCATOR_VERSION, true );
		
		$trigger_class = \StoreLocator\Helpers\Config::get( 'drawer_trigger_class', '.store-locator-trigger' );
		
		wp_localize_script(
			'store-locator-frontend',
			'StoreLocatorData',
			[
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'triggerClass'   => $trigger_class,
				'defaultCountry'      => \StoreLocator\Helpers\Config::get( 'default_country', 'auto' ),
				'countrySelectorMode' => \StoreLocator\Helpers\Config::get( 'country_selector_mode', 'adaptive' ),
				'nonce'               => wp_create_nonce( 'store_locator_nonce' )
			]
		);

		// Enqueue admin settings JS
		wp_enqueue_script( 'store-locator-admin-settings', STORE_LOCATOR_PLUGIN_URL . 'assets/js/admin-settings.js', [ 'jquery' ], STORE_LOCATOR_VERSION, true );
		wp_localize_script(
			'store-locator-admin-settings',
			'slSettingsData',
			[
				'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
				'clearCacheNonce'    => wp_create_nonce( 'store_locator_clear_cache_nonce' ),
				'clearingText'       => __( 'Clearing...', 'store-locator' ),
				'cacheClearedText'   => __( 'Cache Cleared!', 'store-locator' ),
				'failedClearText'    => __( 'Failed to clear cache.', 'store-locator' ),
				'serverErrorText'    => __( 'Server error while clearing cache.', 'store-locator' ),
				'unsavedChangesText' => __( 'You have unsaved changes. Are you sure you want to leave this page?', 'store-locator' ),
				'uploadBadgeTitle'   => __( 'Select Premium Badge', 'store-locator' ),
				'uploadBadgeBtn'     => __( 'Use this image', 'store-locator' ),
			]
		);

		$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'general';
		if ( $active_tab === 'import' ) {
			wp_enqueue_script( 'store-locator-admin-import', STORE_LOCATOR_PLUGIN_URL . 'assets/js/admin-import.js', [ 'jquery' ], STORE_LOCATOR_VERSION, true );
			wp_localize_script( 'store-locator-admin-import', 'slImportData', [
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'store_locator_import_nonce' )
			]);
		}
	}

	public function add_plugin_page() {
		add_submenu_page(
			'edit.php?post_type=store',
			__( 'Store Locator Settings', 'store-locator' ),
			__( 'Settings', 'store-locator' ),
			'manage_options',
			'store-locator-settings',
			[ $this, 'create_admin_page' ]
		);
	}

	public function create_admin_page() {
		$this->options = \StoreLocator\Helpers\Config::get_options();
		$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'general';
		?>
		<div class="wrap sl-admin-wrap">
			<div class="sl-admin-header">
				<div class="sl-admin-header-title">
					<h1><?php _e( 'Store Locator Configuration', 'store-locator' ); ?></h1>
					<p><?php _e( 'Manage your global settings, map providers, and drawer behavior below.', 'store-locator' ); ?></p>
				</div>
				<div class="sl-admin-header-actions">
					<?php
					$trigger_class_raw = isset($this->options['drawer_trigger_class']) ? $this->options['drawer_trigger_class'] : '.store-locator-trigger';
					$trigger_class_attr = ltrim($trigger_class_raw, '.');
					?>
					<button type="button" class="sl-btn-secondary sl-clear-cache-trigger" style="display: inline-flex; align-items: center; gap: 6px;">
						<span class="dashicons dashicons-trash" style="font-size: 16px; width: 16px; height: 16px; line-height: 16px;"></span>
						<?php _e( 'Clear Cache', 'store-locator' ); ?>
					</button>
					<button type="button" class="sl-btn-secondary sl-frontend-view-trigger"><?php _e( 'Frontend View', 'store-locator' ); ?></button>
				</div>
			</div>

			<div class="sl-nav-tabs">
				<a href="?post_type=store&page=store-locator-settings&tab=general" class="sl-nav-tab <?php echo $active_tab === 'general' ? 'sl-nav-tab-active' : ''; ?>"><?php _e( 'General Settings', 'store-locator' ); ?></a>
				<a href="?post_type=store&page=store-locator-settings&tab=import" class="sl-nav-tab <?php echo $active_tab === 'import' ? 'sl-nav-tab-active' : ''; ?>"><?php _e( 'Import Locations', 'store-locator' ); ?></a>
			</div>
			
			<?php if ( $active_tab === 'general' ) : ?>
			<form method="post" action="options.php" id="sl-settings-form" class="sl-admin-form">
				<?php settings_fields( 'store_locator_option_group' ); ?>
				
				<div class="sl-grid-container">
					<div class="sl-col-left">
						<!-- Card 1: Map & Provider Settings -->
						<div class="sl-card sl-card-map">
							<div class="sl-card-header">
								<span class="dashicons dashicons-location"></span>
								<h2><?php _e( 'Map & Provider Settings', 'store-locator' ); ?></h2>
							</div>
							<div class="sl-card-body">
								<div class="sl-field-group">
									<label><?php _e( 'Location Provider', 'store-locator' ); ?></label>
									<?php $this->location_provider_callback(); ?>
								</div>
								<div class="sl-field-group">
									<label><?php _e( 'Default Country', 'store-locator' ); ?></label>
									<?php $this->default_country_callback(); ?>
								</div>
								<div class="sl-field-group">
									<label><?php _e( 'Frontend Country Selector', 'store-locator' ); ?></label>
									<?php $this->country_selector_mode_callback(); ?>
								</div>
								<div class="sl-field-group" id="sl-google-api-key-group">
									<label><?php _e( 'Google Maps API Key', 'store-locator' ); ?></label>
									<?php $this->google_api_key_callback(); ?>
								</div>
							</div>
						</div>

						<!-- Card 5: Shortcode Options -->
						<div class="sl-card sl-card-shortcode">
							<div class="sl-card-header">
								<span class="dashicons dashicons-shortcode"></span>
								<h2><?php _e( 'Shortcodes & Display', 'store-locator' ); ?></h2>
							</div>
							<div class="sl-card-body">
								<div class="sl-field-group" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; margin-bottom: 16px;">
									<p style="margin: 0 0 6px 0; font-weight: 600; color: #1e293b;">
										<code>[store_locator_page]</code>
									</p>
									<p style="margin: 0; font-size: 13px; color: #64748b;">
										<?php _e( 'Full-page split-screen locator with interactive map (Leaflet / Google) and scrollable store list.', 'store-locator' ); ?>
									</p>
								</div>
								<div class="sl-field-group" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; margin-bottom: 16px;">
									<p style="margin: 0 0 6px 0; font-weight: 600; color: #1e293b;">
										<code>[store_locator]</code>
									</p>
									<p style="margin: 0; font-size: 13px; color: #64748b;">
										<?php _e( 'Renders a button triggering the slide-out store locator drawer.', 'store-locator' ); ?>
									</p>
								</div>
								<div class="sl-field-row">
									<label><?php _e( 'Drawer Button Label', 'store-locator' ); ?></label>
									<div class="sl-field-control">
										<?php $this->shortcode_button_label_callback(); ?>
									</div>
								</div>
								<div class="sl-field-row">
									<label><?php _e( 'Drawer Button Class', 'store-locator' ); ?></label>
									<div class="sl-field-control">
										<?php $this->shortcode_button_class_callback(); ?>
									</div>
								</div>
							</div>
						</div>
					</div>

					<div class="sl-col-right">
						<!-- Card 2: Layout & Display -->
						<div class="sl-card sl-card-layout">
							<div class="sl-card-header">
								<span class="dashicons dashicons-admin-generic"></span>
								<h2><?php _e( 'Layout & Display', 'store-locator' ); ?></h2>
							</div>
							<div class="sl-card-body">
								<div class="sl-field-row">
									<label><?php _e( 'Search Radius (km)', 'store-locator' ); ?></label>
									<div class="sl-field-control">
										<?php $this->search_radius_callback(); ?>
									</div>
								</div>
								<div class="sl-field-row">
									<label><?php _e( 'Stores Per Page (Browse)', 'store-locator' ); ?></label>
									<div class="sl-field-control">
										<?php $this->browse_posts_per_page_callback(); ?>
									</div>
								</div>
								<div class="sl-field-row">
									<label><?php _e( 'Drawer Width (px)', 'store-locator' ); ?></label>
									<div class="sl-field-control">
										<?php $this->drawer_width_callback(); ?>
									</div>
								</div>
								<div class="sl-field-row">
									<label><?php _e( 'Drawer Mobile Width (%)', 'store-locator' ); ?></label>
									<div class="sl-field-control">
										<?php $this->drawer_mobile_width_callback(); ?>
									</div>
								</div>
								<div class="sl-field-row">
									<label><?php _e( 'Drawer Position', 'store-locator' ); ?></label>
									<div class="sl-field-control">
										<?php $this->drawer_position_callback(); ?>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- Card 3: Branding -->
					<div class="sl-card sl-card-branding sl-col-span-2">
						<div class="sl-card-header">
							<span class="dashicons dashicons-awards"></span>
							<h2><?php _e( 'Branding & Premium Features', 'store-locator' ); ?></h2>
						</div>
						<div class="sl-card-body">
							<div class="sl-field-group">
								<label><?php _e( 'Premium Badge Image', 'store-locator' ); ?></label>
								<?php $this->premium_badge_callback(); ?>
							</div>
						</div>
					</div>

					<!-- Card 4: Developer -->
					<div class="sl-card sl-card-dev sl-col-span-2">
						<div class="sl-card-header">
							<span class="dashicons dashicons-editor-code"></span>
							<h2><?php _e( 'Developer Area', 'store-locator' ); ?></h2>
						</div>
						<div class="sl-card-body">
							<div class="sl-field-row sl-field-row-dev">
								<label><?php _e( 'Drawer Trigger CSS Class', 'store-locator' ); ?></label>
								<div class="sl-field-control">
									<?php $this->drawer_trigger_class_callback(); ?>
								</div>
							</div>
							<div class="sl-field-row sl-field-row-dev" style="margin-top: 15px;">
								<label><?php _e( 'Store Name Display Selector', 'store-locator' ); ?></label>
								<div class="sl-field-control">
									<?php $this->store_name_display_selector_callback(); ?>
								</div>
							</div>
							<div class="sl-field-row sl-field-row-dev" style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e2e8f0; align-items: center;">
								<div>
									<label style="width: auto; font-weight: 600; display: block; padding-top: 0;"><?php _e( 'Plugin Transients & Cache', 'store-locator' ); ?></label>
									<span class="description" style="margin-top: 2px;"><?php _e( 'Purge all stored geocoding coordinates, location transients, and active country index.', 'store-locator' ); ?></span>
								</div>
								<div class="sl-field-control" style="text-align: right;">
									<button type="button" class="sl-btn-secondary sl-clear-cache-trigger" style="display: inline-flex; align-items: center; gap: 6px;">
										<span class="dashicons dashicons-trash" style="font-size: 16px; width: 16px; height: 16px; line-height: 16px;"></span>
										<?php _e( 'Clear Cache', 'store-locator' ); ?>
									</button>
								</div>
							</div>
						</div>
					</div>

				</div>

				<div class="sl-form-footer">
					<button type="submit" class="sl-btn-primary"><?php _e( 'Save Changes', 'store-locator' ); ?></button>
				</div>
			</form>
			<?php elseif ( $active_tab === 'import' ) : ?>
			
			<div class="sl-grid-container">
				<div class="sl-card sl-col-span-2">
					<div class="sl-card-header">
						<span class="dashicons dashicons-upload"></span>
						<h2><?php _e( 'Import Locations via CSV', 'store-locator' ); ?></h2>
					</div>
					<div class="sl-card-body">
						<p><?php _e( 'Upload a CSV file containing store locations. The importer will automatically geocode the addresses for you.', 'store-locator' ); ?></p>
						
						<div style="background: #e0f2fe; border-left: 4px solid #0ea5e9; padding: 12px; margin: 15px 0; border-radius: 0 4px 4px 0;">
							<strong style="color: #0369a1; font-size: 13px;"><?php _e( 'Important: Required CSV Columns', 'store-locator' ); ?></strong>
							<p style="color: #0c4a6e; font-size: 13px; margin: 5px 0 0 0;"><?php _e( 'Your CSV file must include exactly these header columns in the first row:', 'store-locator' ); ?><br>
								<code style="background: rgba(255,255,255,0.6); padding: 2px 6px; border-radius: 3px; font-size: 12px; margin-top: 5px; display: inline-block;">"_Name", "_Address", "_Phone", "Category", "State"</code>
							</p>
						</div>

						<div id="sl-dropzone" class="sl-dropzone">
							<div class="sl-dropzone-icon">
								<span class="dashicons dashicons-cloud-upload"></span>
							</div>
							<div class="sl-dropzone-text">
								<h3><?php _e( 'Drag and drop your CSV file here', 'store-locator' ); ?></h3>
								<p><?php _e( 'or click to browse from your computer', 'store-locator' ); ?></p>
								<div id="sl-selected-filename"></div>
							</div>
							<input type="file" id="sl-import-file" accept=".csv" style="display:none;" />
						</div>
						
						<div style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center;">
							<label style="font-size: 13px; color: #334155; line-height: 1.4; flex: 1; padding-right: 20px;">
								<input type="checkbox" id="sl-force-import" value="1" style="margin-top: -2px;" />
								<strong><?php _e( 'Force import unmapped locations', 'store-locator' ); ?></strong><br>
								<span style="color: #64748b; font-size: 12px; margin-left: 23px; display: inline-block;"><?php _e( 'If the map provider cannot find an address, import the store anyway. Note: It will not appear on the frontend map until coordinates are manually added.', 'store-locator' ); ?></span>
							</label>
							<button type="button" class="sl-btn-primary" id="sl-start-import" disabled><?php _e( 'Start Import', 'store-locator' ); ?></button>
						</div>

						<div id="sl-import-progress-wrap" style="display:none; margin-top: 30px;">
							<div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
								<strong><?php _e( 'Importing...', 'store-locator' ); ?></strong>
								<span id="sl-import-status-text">0 / 0</span>
							</div>
							<div style="width: 100%; background: #e2e8f0; border-radius: 4px; overflow: hidden; height: 10px;">
								<div id="sl-import-progress-bar" style="width: 0%; height: 100%; background: #0056b3; transition: width 0.3s;"></div>
							</div>
							<div id="sl-import-log" style="margin-top: 15px; font-size: 12px; color: #64748b; max-height: 150px; overflow-y: auto; background: #f8fafc; padding: 10px; border: 1px solid #e2e8f0; border-radius: 4px;"></div>
						</div>

						<div id="sl-failed-imports-wrap" style="display:none; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
							<h3 style="color: #ef4444; margin-top: 0; font-size: 15px;"><?php _e( 'Failed Imports', 'store-locator' ); ?></h3>
							<p style="color: #64748b; font-size: 13px; margin-bottom: 10px;"><?php _e( 'The following locations failed to import (usually due to missing fields or bad addresses). You can correct the data below and retry.', 'store-locator' ); ?></p>
							<textarea id="sl-failed-csv" rows="8" style="width: 100%; font-family: monospace; font-size: 12px; padding: 10px; border: 1px solid #cbd5e1; border-radius: 4px;"></textarea>
							<div style="margin-top: 15px; display: flex; justify-content: space-between;">
								<button type="button" class="sl-btn-secondary" id="sl-download-failed" style="color: #64748b; border-color: #cbd5e1;"><?php _e( 'Download CSV', 'store-locator' ); ?></button>
								<button type="button" class="sl-btn-primary" id="sl-retry-import" style="background: #ef4444;"><?php _e( 'Retry Failed Imports', 'store-locator' ); ?></button>
							</div>
						</div>
					</div>
				</div>
			</div>
			
			<?php endif; ?>
		</div>
		<?php
	}

	public function ajax_clear_cache() {
		check_ajax_referer( 'store_locator_clear_cache_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'store-locator' ) );
		}

		global $wpdb;
		$deleted = $wpdb->query(
			"DELETE FROM {$wpdb->options} 
			 WHERE option_name LIKE '_transient_sl_geo_%' 
			    OR option_name LIKE '_transient_timeout_sl_geo_%' 
			    OR option_name LIKE '_transient_sl_active_country_codes%' 
			    OR option_name LIKE '_transient_timeout_sl_active_country_codes%'
			    OR option_name LIKE '_transient_sl_frontend_countries%'
			    OR option_name LIKE '_transient_timeout_sl_frontend_countries%'"
		);

		wp_send_json_success( [
			'message' => sprintf( __( 'Cache cleared successfully! (%d cache entries removed)', 'store-locator' ), $deleted ),
			'deleted' => $deleted,
		] );
	}

	public function page_init() {
		register_setting(
			'store_locator_option_group',
			'store_locator_settings',
			[ $this, 'sanitize' ]
		);

		add_settings_section(
			'setting_section_id',
			__( 'General Settings', 'store-locator' ),
			[ $this, 'print_section_info' ],
			'store-locator-setting-admin'
		);

		add_settings_field(
			'drawer_trigger_class',
			__( 'Drawer Trigger CSS Class', 'store-locator' ),
			[ $this, 'drawer_trigger_class_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'store_name_display_selector',
			__( 'Store Name Display Selector', 'store-locator' ),
			[ $this, 'store_name_display_selector_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'location_provider',
			__( 'Location Provider', 'store-locator' ),
			[ $this, 'location_provider_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'default_country',
			__( 'Default Country', 'store-locator' ),
			[ $this, 'default_country_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'country_selector_mode',
			__( 'Frontend Country Selector', 'store-locator' ),
			[ $this, 'country_selector_mode_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);
        
        add_settings_field(
			'google_api_key',
			__( 'Google Maps API Key', 'store-locator' ),
			[ $this, 'google_api_key_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'search_radius',
			__( 'Search Radius (km)', 'store-locator' ),
			[ $this, 'search_radius_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'premium_badge_url',
			__( 'Premium Badge Image', 'store-locator' ),
			[ $this, 'premium_badge_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'browse_posts_per_page',
			__( 'Stores Per Page (Browse)', 'store-locator' ),
			[ $this, 'browse_posts_per_page_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'shortcode_button_label',
			__( 'Button Label', 'store-locator' ),
			[ $this, 'shortcode_button_label_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'shortcode_button_class',
			__( 'Button Class', 'store-locator' ),
			[ $this, 'shortcode_button_class_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'drawer_width',
			__( 'Drawer Width (px)', 'store-locator' ),
			[ $this, 'drawer_width_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'drawer_mobile_width',
			__( 'Drawer Mobile Width (%)', 'store-locator' ),
			[ $this, 'drawer_mobile_width_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);

		add_settings_field(
			'drawer_position',
			__( 'Drawer Position', 'store-locator' ),
			[ $this, 'drawer_position_callback' ],
			'store-locator-setting-admin',
			'setting_section_id'
		);
	}

	public function sanitize( $input ) {
		$sanitized_input = [];
		if ( isset( $input['drawer_trigger_class'] ) ) {
			$sanitized_input['drawer_trigger_class'] = sanitize_text_field( $input['drawer_trigger_class'] );
		}
		if ( isset( $input['store_name_display_selector'] ) ) {
			$sanitized_input['store_name_display_selector'] = sanitize_text_field( $input['store_name_display_selector'] );
		}
		if ( isset( $input['location_provider'] ) ) {
			$sanitized_input['location_provider'] = sanitize_text_field( $input['location_provider'] );
		}
		if ( isset( $input['default_country'] ) ) {
			$sanitized_input['default_country'] = sanitize_text_field( $input['default_country'] );
		}
		if ( isset( $input['country_selector_mode'] ) ) {
			$sanitized_input['country_selector_mode'] = sanitize_text_field( $input['country_selector_mode'] );
		}
        if ( isset( $input['google_api_key'] ) ) {
			$sanitized_input['google_api_key'] = sanitize_text_field( $input['google_api_key'] );
		}
		if ( isset( $input['search_radius'] ) ) {
			$sanitized_input['search_radius'] = absint( $input['search_radius'] );
		}
		if ( isset( $input['premium_badge_url'] ) ) {
			$sanitized_input['premium_badge_url'] = esc_url_raw( $input['premium_badge_url'] );
		}
		if ( isset( $input['browse_posts_per_page'] ) ) {
			$sanitized_input['browse_posts_per_page'] = absint( $input['browse_posts_per_page'] );
		}
		if ( isset( $input['drawer_width'] ) ) {
			$sanitized_input['drawer_width'] = absint( $input['drawer_width'] );
		}
		if ( isset( $input['drawer_mobile_width'] ) ) {
			$sanitized_input['drawer_mobile_width'] = absint( $input['drawer_mobile_width'] );
		}
		if ( isset( $input['drawer_position'] ) ) {
			$sanitized_input['drawer_position'] = sanitize_text_field( $input['drawer_position'] );
		}
		if ( isset( $input['shortcode_button_label'] ) ) {
			$sanitized_input['shortcode_button_label'] = sanitize_text_field( $input['shortcode_button_label'] );
		}
		if ( isset( $input['shortcode_button_class'] ) ) {
			$sanitized_input['shortcode_button_class'] = sanitize_text_field( $input['shortcode_button_class'] );
		}
		return $sanitized_input;
	}

	public function print_section_info() {
		print __( 'Enter your settings below:', 'store-locator' );
	}

	public function drawer_trigger_class_callback() {
		$val = isset( $this->options['drawer_trigger_class'] ) ? esc_attr( $this->options['drawer_trigger_class'] ) : '.store-locator-trigger';
		?>
		<div class="sl-input-with-icon-right">
			<input type="text" id="drawer_trigger_class" name="store_locator_settings[drawer_trigger_class]" value="<?php echo $val; ?>" />
			<span class="sl-icon-right">&lt;/&gt;</span>
		</div>
		<?php
	}

	public function store_name_display_selector_callback() {
		$val = isset( $this->options['store_name_display_selector'] ) ? esc_attr( $this->options['store_name_display_selector'] ) : '';
		?>
		<input type="text" id="store_name_display_selector" name="store_locator_settings[store_name_display_selector]" value="<?php echo $val; ?>" />
		<p class="description"><?php _e( 'CSS selector (e.g. .current-store-name) of elements whose text should be replaced with the selected store name.', 'store-locator' ); ?></p>
		<?php
	}

	public function shortcode_button_label_callback() {
		$val = isset( $this->options['shortcode_button_label'] ) ? esc_attr( $this->options['shortcode_button_label'] ) : 'Select Your Store';
		?>
		<input type="text" id="shortcode_button_label" name="store_locator_settings[shortcode_button_label]" value="<?php echo $val; ?>" />
		<p class="description"><?php _e( 'Text displayed on the button output by the [store_locator] shortcode.', 'store-locator' ); ?></p>
		<?php
	}

	public function shortcode_button_class_callback() {
		$val = isset( $this->options['shortcode_button_class'] ) ? esc_attr( $this->options['shortcode_button_class'] ) : 'store-locator-trigger';
		?>
		<input type="text" id="shortcode_button_class" name="store_locator_settings[shortcode_button_class]" value="<?php echo $val; ?>" />
		<p class="description"><?php _e( 'CSS class(es) to apply to the button for custom styling.', 'store-locator' ); ?></p>
		<?php
	}

	public function location_provider_callback() {
		$val = isset( $this->options['location_provider'] ) ? esc_attr( $this->options['location_provider'] ) : 'internal';
		?>
			<select name="store_locator_settings[location_provider]" id="store_locator_location_provider">
				<option value="internal" <?php selected( $val, 'internal' ); ?>><?php _e( 'Internal Search (No API)', 'store-locator' ); ?></option>
				<option value="osm" <?php selected( $val, 'osm' ); ?>><?php _e( 'OpenStreetMap (Free, No API Key)', 'store-locator' ); ?></option>
				<option value="google" <?php selected( $val, 'google' ); ?>><?php _e( 'Google Maps Platform', 'store-locator' ); ?></option>
			</select>
		<?php
	}

	public function default_country_callback() {
		$val = isset( $this->options['default_country'] ) ? esc_attr( $this->options['default_country'] ) : 'auto';
		$repo = new \StoreLocator\Repository\StoreRepository();
		$countries = $repo->get_active_countries();
		?>
		<select name="store_locator_settings[default_country]" id="store_locator_default_country">
			<option value="auto" <?php selected( $val, 'auto' ); ?>><?php _e( 'Auto-detect and select default country (Recommended)', 'store-locator' ); ?></option>
			<?php foreach ( $countries as $c ) : ?>
				<option value="<?php echo esc_attr( $c['code'] ); ?>" <?php selected( $val, $c['code'] ); ?>>
					<?php echo esc_html( $c['name'] ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php _e( 'Choose which country is selected by default when the drawer opens, or select Auto-detect.', 'store-locator' ); ?></p>
		<?php
	}

	public function country_selector_mode_callback() {
		$val = isset( $this->options['country_selector_mode'] ) ? esc_attr( $this->options['country_selector_mode'] ) : 'adaptive';
		?>
		<select name="store_locator_settings[country_selector_mode]" id="store_locator_country_selector_mode">
			<option value="adaptive" <?php selected( $val, 'adaptive' ); ?>><?php _e( 'Smart Adaptive (Radio buttons for 2 countries, Dropdown for 3+)', 'store-locator' ); ?></option>
			<option value="radio" <?php selected( $val, 'radio' ); ?>><?php _e( 'Always Radio Buttons', 'store-locator' ); ?></option>
			<option value="dropdown" <?php selected( $val, 'dropdown' ); ?>><?php _e( 'Always Dropdown Select Menu', 'store-locator' ); ?></option>
			<option value="hidden" <?php selected( $val, 'hidden' ); ?>><?php _e( 'Hidden (No Country Switcher)', 'store-locator' ); ?></option>
		</select>
		<p class="description"><?php _e( 'Choose how the country selector is presented to visitors above the search box. Selecting "Hidden" enables a global search across all countries.', 'store-locator' ); ?></p>
		<?php
	}
    
	public function google_api_key_callback() {
		$val = isset( $this->options['google_api_key'] ) ? esc_attr( $this->options['google_api_key'] ) : '';
		?>
		<div class="sl-input-with-icon">
			<span class="dashicons dashicons-lock"></span>
			<input type="password" id="google_api_key" name="store_locator_settings[google_api_key]" value="<?php echo $val; ?>" />
			<button type="button" class="sl-btn-icon sl-toggle-password" aria-label="Toggle Password Visibility">
				<span class="dashicons dashicons-visibility"></span> Show/Hide
			</button>
		</div>
		<p class="description"><?php _e( 'Required if using Google Maps Platform provider.', 'store-locator' ); ?></p>
		<?php
	}

	public function search_radius_callback() {
		$val = isset( $this->options['search_radius'] ) ? esc_attr( $this->options['search_radius'] ) : '50';
		?>
		<div class="sl-range-slider-wrap">
			<input type="range" id="search_radius" name="store_locator_settings[search_radius]" value="<?php echo $val; ?>" min="0" max="1000" step="1" oninput="document.getElementById('search_radius_val').innerText = this.value + ' km'" />
			<span id="search_radius_val" class="sl-range-val"><?php echo $val; ?> km</span>
		</div>
		<p class="description"><?php _e( 'Maximum distance in kilometers to search. Enter 0 for no limit.', 'store-locator' ); ?></p>
		<?php
	}

	public function premium_badge_callback() {
		$val = isset( $this->options['premium_badge_url'] ) ? esc_url( $this->options['premium_badge_url'] ) : '';
		?>
		<div class="sl-flex-input">
			<input type="text" id="premium_badge_url" name="store_locator_settings[premium_badge_url]" value="<?php echo $val; ?>" />
			<button type="button" class="sl-btn-primary store-locator-upload-badge"><?php _e( 'Upload/Choose', 'store-locator' ); ?></button>
		</div>
		<p class="description"><?php _e( 'Leave blank to use the default text badge.', 'store-locator' ); ?></p>
		<?php if ( ! empty( $val ) ) : ?>
			<div class="sl-badge-preview">
				<img src="<?php echo $val; ?>" alt="Preview" />
			</div>
		<?php endif; ?>
		<?php
	}

	public function browse_posts_per_page_callback() {
		$val = isset( $this->options['browse_posts_per_page'] ) ? esc_attr( $this->options['browse_posts_per_page'] ) : '10';
		?>
		<input type="number" id="browse_posts_per_page" name="store_locator_settings[browse_posts_per_page]" value="<?php echo $val; ?>" min="1" step="1" />
		<p class="description"><?php _e( 'Number of stores to show per page when browsing all stores.', 'store-locator' ); ?></p>
		<?php
	}

	public function drawer_width_callback() {
		$val = isset( $this->options['drawer_width'] ) ? esc_attr( $this->options['drawer_width'] ) : '420';
		?>
		<div class="sl-input-suffix">
			<input type="number" id="drawer_width" name="store_locator_settings[drawer_width]" value="<?php echo $val; ?>" min="300" max="1000" step="1" />
			<span class="sl-suffix">px</span>
		</div>
		<p class="description"><?php _e( 'Width of the store locator drawer in pixels.', 'store-locator' ); ?></p>
		<?php
	}

	public function drawer_mobile_width_callback() {
		$val = isset( $this->options['drawer_mobile_width'] ) ? esc_attr( $this->options['drawer_mobile_width'] ) : '100';
		?>
		<div class="sl-input-suffix">
			<input type="number" id="drawer_mobile_width" name="store_locator_settings[drawer_mobile_width]" value="<?php echo $val; ?>" min="10" max="100" step="1" />
			<span class="sl-suffix">%</span>
		</div>
		<p class="description"><?php _e( 'Width of the drawer on mobile devices in percentage.', 'store-locator' ); ?></p>
		<?php
	}

	public function drawer_position_callback() {
		$val = isset( $this->options['drawer_position'] ) ? $this->options['drawer_position'] : 'right';
		?>
		<div class="sl-segmented-control" id="sl-drawer-position-group">
			<label class="sl-segment <?php echo $val === 'left' ? 'active' : ''; ?>" for="sl_drawer_pos_left">
				<input type="radio" id="sl_drawer_pos_left" name="store_locator_settings[drawer_position]" value="left" <?php checked( $val, 'left' ); ?> />
				<span class="dashicons dashicons-align-left"></span> Left Side
			</label>
			<label class="sl-segment <?php echo $val === 'right' ? 'active' : ''; ?>" for="sl_drawer_pos_right">
				<input type="radio" id="sl_drawer_pos_right" name="store_locator_settings[drawer_position]" value="right" <?php checked( $val, 'right' ); ?> />
				<span class="dashicons dashicons-align-right"></span> Right Side
			</label>
		</div>
		<p class="description"><?php _e( 'Choose which side the drawer opens from.', 'store-locator' ); ?></p>
		<?php
	}
}
