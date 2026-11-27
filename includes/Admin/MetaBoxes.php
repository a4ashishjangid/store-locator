<?php

namespace StoreLocator\Admin;

defined( 'ABSPATH' ) || exit;

class MetaBoxes {

	public function __construct() {
		add_action( 'add_meta_boxes', [ $this, 'add_meta_boxes' ] );
		add_action( 'save_post', [ $this, 'save_meta_boxes' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_scripts' ] );
	}

	public function enqueue_admin_scripts( $hook ) {
		global $post;
		
		if ( $hook !== 'post.php' && $hook !== 'post-new.php' ) {
			return;
		}

		if ( ! $post || $post->post_type !== 'store' ) {
			return;
		}

		$provider       = \StoreLocator\Helpers\Config::get( 'location_provider', 'internal' );
		$google_api_key = \StoreLocator\Helpers\Config::get( 'google_api_key', '' );
		
		if ( $provider === 'google' && ! empty( $google_api_key ) ) {
			wp_enqueue_script(
				'google-maps-api',
				'https://maps.googleapis.com/maps/api/js?key=' . esc_attr( $google_api_key ) . '&libraries=places',
				[],
				null,
				true
			);
		}

		wp_enqueue_style(
			'store-locator-admin',
			STORE_LOCATOR_PLUGIN_URL . 'assets/css/admin.css',
			[],
			STORE_LOCATOR_VERSION
		);

		wp_enqueue_script(
			'store-locator-admin',
			STORE_LOCATOR_PLUGIN_URL . 'assets/js/admin.js',
			[ 'jquery' ],
			STORE_LOCATOR_VERSION,
			true
		);

		wp_localize_script( 'store-locator-admin', 'StoreLocatorAdminConfig', [
			'provider' => $provider,
		] );
	}

	public function add_meta_boxes() {
		add_meta_box(
			'store_locator_details',
			__( 'Store Details', 'store-locator' ),
			[ $this, 'render_meta_box' ],
			'store',
			'normal',
			'high'
		);
	}

	public function render_meta_box( $post ) {
		wp_nonce_field( 'store_locator_meta_box', 'store_locator_meta_box_nonce' );

		// Retrieve existing values
		$street      = get_post_meta( $post->ID, '_store_street', true );
		$suburb      = get_post_meta( $post->ID, '_store_suburb', true );
		$state       = get_post_meta( $post->ID, '_store_state', true );
		$postcode    = get_post_meta( $post->ID, '_store_postcode', true );
		$country     = get_post_meta( $post->ID, '_store_country', true );
		$latitude    = get_post_meta( $post->ID, '_store_latitude', true );
		$longitude   = get_post_meta( $post->ID, '_store_longitude', true );
		$phone       = get_post_meta( $post->ID, '_store_phone', true );
		$email       = get_post_meta( $post->ID, '_store_email', true );
		$website     = get_post_meta( $post->ID, '_store_website', true );
		$premium     = get_post_meta( $post->ID, '_store_premium', true );

		?>
		<div class="store-meta-group">
			<h4><?php _e( 'Address', 'store-locator' ); ?></h4>
			<div class="store-meta-row">
				<label for="store_street"><?php _e( 'Street Address', 'store-locator' ); ?></label>
				<input type="text" id="store_street" name="store_street" value="<?php echo esc_attr( $street ); ?>" />
			</div>
			<div class="store-meta-row">
				<label for="store_suburb"><?php _e( 'Suburb / City', 'store-locator' ); ?></label>
				<input type="text" id="store_suburb" name="store_suburb" value="<?php echo esc_attr( $suburb ); ?>" />
			</div>
			<div class="store-meta-row">
				<label for="store_state"><?php _e( 'State', 'store-locator' ); ?></label>
				<input type="text" id="store_state" name="store_state" value="<?php echo esc_attr( $state ); ?>" />
			</div>
			<div class="store-meta-row">
				<label for="store_postcode"><?php _e( 'Postcode', 'store-locator' ); ?></label>
				<input type="text" id="store_postcode" name="store_postcode" value="<?php echo esc_attr( $postcode ); ?>" />
			</div>
			<div class="store-meta-row">
				<label for="store_country"><?php _e( 'Country', 'store-locator' ); ?></label>
				<input type="text" id="store_country" name="store_country" value="<?php echo esc_attr( $country ); ?>" />
			</div>
		</div>

		<div class="store-meta-group">
			<h4><?php _e( 'Location (Coordinates)', 'store-locator' ); ?></h4>
			<p class="description">
				<?php _e( 'Latitude and Longitude will automatically generate when you finish typing the address.', 'store-locator' ); ?>
				<span id="store-locator-geocode-status" style="margin-left: 10px; font-weight: bold; color: #2271b1;"></span>
			</p>
			<div class="store-meta-row">
				<label for="store_latitude"><?php _e( 'Latitude', 'store-locator' ); ?></label>
				<input type="text" id="store_latitude" name="store_latitude" value="<?php echo esc_attr( $latitude ); ?>" />
			</div>
			<div class="store-meta-row">
				<label for="store_longitude"><?php _e( 'Longitude', 'store-locator' ); ?></label>
				<input type="text" id="store_longitude" name="store_longitude" value="<?php echo esc_attr( $longitude ); ?>" />
			</div>
		</div>

		<div class="store-meta-group">
			<h4><?php _e( 'Contact Information', 'store-locator' ); ?></h4>
			<div class="store-meta-row">
				<label for="store_phone"><?php _e( 'Phone', 'store-locator' ); ?></label>
				<input type="text" id="store_phone" name="store_phone" value="<?php echo esc_attr( $phone ); ?>" />
			</div>
			<div class="store-meta-row">
				<label for="store_email"><?php _e( 'Email', 'store-locator' ); ?></label>
				<input type="email" id="store_email" name="store_email" value="<?php echo esc_attr( $email ); ?>" />
			</div>
			<div class="store-meta-row">
				<label for="store_website"><?php _e( 'Website', 'store-locator' ); ?></label>
				<input type="text" id="store_website" name="store_website" value="<?php echo esc_url( $website ); ?>" />
			</div>
		</div>

		<div class="store-meta-group">
			<h4><?php _e( 'Operating Hours', 'store-locator' ); ?></h4>
			<p class="description" style="margin-bottom: 12px;">
				<?php _e( 'Set the standard opening and closing hours for each day of the week.', 'store-locator' ); ?>
			</p>
			<?php
			$raw_hours = get_post_meta( $post->ID, '_store_hours', true );
			if ( is_string( $raw_hours ) && ! empty( $raw_hours ) ) {
				$decoded_hours = json_decode( $raw_hours, true );
				if ( is_array( $decoded_hours ) ) {
					$raw_hours = $decoded_hours;
				}
			}
			if ( ! is_array( $raw_hours ) ) {
				$raw_hours = [];
			}
			$days = \StoreLocator\Helpers\Hours::get_days();
			?>
			<table class="widefat striped" style="max-width: 650px; border-radius: 4px; border-color: #e2e8f0;">
				<thead>
					<tr>
						<th style="width: 120px; font-weight: 600;"><?php _e( 'Day', 'store-locator' ); ?></th>
						<th style="width: 150px; font-weight: 600;"><?php _e( 'Open Time', 'store-locator' ); ?></th>
						<th style="width: 150px; font-weight: 600;"><?php _e( 'Close Time', 'store-locator' ); ?></th>
						<th style="width: 100px; font-weight: 600;"><?php _e( 'Closed?', 'store-locator' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $days as $day_key => $day_label ) : 
						$day_data = isset( $raw_hours[ $day_key ] ) ? $raw_hours[ $day_key ] : [];
						$open_val  = isset( $day_data['open'] ) ? $day_data['open'] : ( in_array( $day_key, [ 'saturday', 'sunday' ], true ) ? '' : '08:00' );
						$close_val = isset( $day_data['close'] ) ? $day_data['close'] : ( in_array( $day_key, [ 'saturday', 'sunday' ], true ) ? '' : '17:00' );
						$closed_val = ! empty( $day_data['closed'] ) || ( empty( $raw_hours ) && $day_key === 'sunday' );
					?>
						<tr>
							<td style="vertical-align: middle; font-weight: 500;">
								<?php echo esc_html( $day_label ); ?>
							</td>
							<td>
								<input type="time" name="store_hours[<?php echo esc_attr( $day_key ); ?>][open]" value="<?php echo esc_attr( $open_val ); ?>" style="width: 100%;" <?php disabled( $closed_val, true ); ?> />
							</td>
							<td>
								<input type="time" name="store_hours[<?php echo esc_attr( $day_key ); ?>][close]" value="<?php echo esc_attr( $close_val ); ?>" style="width: 100%;" <?php disabled( $closed_val, true ); ?> />
							</td>
							<td style="vertical-align: middle; text-align: center;">
								<input type="checkbox" name="store_hours[<?php echo esc_attr( $day_key ); ?>][closed]" value="1" <?php checked( $closed_val, true ); ?> onchange="const row = this.closest('tr'); row.querySelectorAll('input[type=time]').forEach(el => el.disabled = this.checked);" />
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="store-meta-group" style="border-bottom: none;">
			<h4><?php _e( 'Options', 'store-locator' ); ?></h4>
			<div class="store-meta-row" style="align-items: center; display: flex;">
				<label for="store_premium" style="margin-right: 15px; font-weight: 500; min-width: 120px;"><?php _e( 'Premium Dealer', 'store-locator' ); ?></label>
				<label class="sl-acf-switch">
					<input type="checkbox" id="store_premium" name="store_premium" value="1" <?php checked( $premium, '1' ); ?> />
					<div class="sl-acf-switch-track">
						<span class="sl-acf-switch-on">Yes</span>
						<span class="sl-acf-switch-off">No</span>
						<span class="sl-acf-switch-slider"></span>
					</div>
				</label>
			</div>
		</div>
		<?php
	}

	public function save_meta_boxes( $post_id ) {
		if ( ! isset( $_POST['store_locator_meta_box_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( $_POST['store_locator_meta_box_nonce'], 'store_locator_meta_box' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = [
			'store_street',
			'store_suburb',
			'store_state',
			'store_postcode',
			'store_country',
			'store_latitude',
			'store_longitude',
			'store_phone',
			'store_email',
			'store_website',
		];

		$address_changed = false;

		foreach ( $fields as $field ) {
			if ( isset( $_POST[ $field ] ) ) {
				$old_value = get_post_meta( $post_id, '_' . $field, true );
				$raw_value = wp_unslash( $_POST[ $field ] );

				if ( $field === 'store_email' ) {
					$new_value = sanitize_email( $raw_value );
				} elseif ( $field === 'store_website' ) {
					$new_value = esc_url_raw( $raw_value );
				} elseif ( $field === 'store_latitude' || $field === 'store_longitude' ) {
					$clean_val = sanitize_text_field( $raw_value );
					$new_value = is_numeric( $clean_val ) ? (string) floatval( $clean_val ) : '';
				} else {
					$new_value = sanitize_text_field( $raw_value );
				}
				
				if ( strpos( $field, 'store_street' ) !== false || strpos( $field, 'store_suburb' ) !== false || 
				     strpos( $field, 'store_state' ) !== false || strpos( $field, 'store_postcode' ) !== false || 
					 strpos( $field, 'store_country' ) !== false ) {
					if ( $old_value !== $new_value ) {
						$address_changed = true;
					}
				}

				update_post_meta( $post_id, '_' . $field, $new_value );
			}
		}

		if ( isset( $_POST['store_premium'] ) ) {
			update_post_meta( $post_id, '_store_premium', '1' );
		} else {
			update_post_meta( $post_id, '_store_premium', '0' );
		}

		if ( isset( $_POST['store_hours'] ) && is_array( $_POST['store_hours'] ) ) {
			$clean_hours = [];
			$valid_days  = [ 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' ];
			foreach ( $valid_days as $day ) {
				if ( isset( $_POST['store_hours'][ $day ] ) && is_array( $_POST['store_hours'][ $day ] ) ) {
					$day_data = $_POST['store_hours'][ $day ];
					$clean_hours[ $day ] = [
						'open'   => isset( $day_data['open'] ) ? sanitize_text_field( wp_unslash( $day_data['open'] ) ) : '',
						'close'  => isset( $day_data['close'] ) ? sanitize_text_field( wp_unslash( $day_data['close'] ) ) : '',
						'closed' => ! empty( $day_data['closed'] ) ? 1 : 0,
					];
				}
			}
			update_post_meta( $post_id, '_store_hours', wp_json_encode( $clean_hours ) );
		}

		// Clear frontend country cache so newly added countries immediately appear
		delete_transient( 'sl_frontend_countries' );

		// Fallback geocoding if coordinates are empty
		$lat = get_post_meta( $post_id, '_store_latitude', true );
		$lng = get_post_meta( $post_id, '_store_longitude', true );

		if ( empty( $lat ) || empty( $lng ) ) {
			do_action( 'store_locator_geocode_address', $post_id );
		}
	}
}
