<?php

defined( 'ABSPATH' ) || exit;

$cookie_name       = \StoreLocator\Helpers\Config::get( 'cookie_name', 'selected_store' );
$selected_store_id = isset( $_COOKIE[ $cookie_name ] ) ? intval( $_COOKIE[ $cookie_name ] ) : 0;
$is_current        = ( $selected_store_id === intval( $store['id'] ) );
$hours_today       = ! empty( $store['hours_today'] ) ? $store['hours_today'] : __( 'Closed', 'store-locator' );
$weekly_hours      = ! empty( $store['hours'] ) ? $store['hours'] : [];
$current_day_key   = \StoreLocator\Helpers\Hours::get_current_day_key();

$address_parts = array_filter( [ 
	$store['street'], 
	$store['suburb'], 
	$store['state'], 
	$store['postcode'] 
] );
$display_address = implode( ', ', $address_parts );
?>

<div class="sl-fp-card" data-store-id="<?php echo esc_attr( $store['id'] ); ?>" data-lat="<?php echo esc_attr( $store['lat'] ); ?>" data-lng="<?php echo esc_attr( $store['lng'] ); ?>" data-title="<?php echo esc_attr( $store['title'] ); ?>">
	
	<!-- Store Image Column -->
	<div class="sl-fp-card-image">
		<?php if ( ! empty( $store['image'] ) ) : ?>
			<img src="<?php echo esc_url( $store['image'] ); ?>" alt="<?php echo esc_attr( $store['title'] ); ?>" loading="lazy" />
		<?php else : ?>
			<div class="sl-fp-image-placeholder">
				<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5">
					<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
					<polyline points="9 22 9 12 15 12 15 22"></polyline>
				</svg>
			</div>
		<?php endif; ?>
	</div>

	<!-- Store Info Column -->
	<div class="sl-fp-card-body">
		
		<!-- Title Header -->
		<div class="sl-fp-card-header">
			<h3 class="sl-fp-store-title"><?php echo esc_html( $store['title'] ); ?></h3>
			<?php if ( ! empty( $store['premium'] ) && $store['premium'] === '1' ) : ?>
				<?php 
				$premium_badge_url = \StoreLocator\Helpers\Config::get( 'premium_badge_url', '' );
				if ( $premium_badge_url ) : ?>
					<img src="<?php echo esc_url( $premium_badge_url ); ?>" alt="<?php esc_attr_e( 'Premium Store', 'store-locator' ); ?>" style="max-height: 24px; vertical-align: middle;" />
				<?php endif; ?>
			<?php endif; ?>
		</div>

		<!-- Address -->
		<div class="sl-fp-meta-row sl-fp-address">
			<span class="sl-fp-icon" aria-hidden="true">
				<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
			</span>
			<span class="sl-fp-meta-text"><?php echo esc_html( $display_address ); ?></span>
		</div>

		<!-- Phone -->
		<?php if ( ! empty( $store['phone'] ) ) : ?>
			<div class="sl-fp-meta-row sl-fp-phone">
				<span class="sl-fp-icon" aria-hidden="true">
					<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
				</span>
				<a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $store['phone'] ) ); ?>" class="sl-fp-meta-text sl-fp-link"><?php echo esc_html( $store['phone'] ); ?></a>
			</div>
		<?php endif; ?>

		<!-- Operating Hours Accordion (Today 8:00am - 5:00pm ▾) -->
		<?php if ( ! empty( $weekly_hours ) ) : ?>
			<div class="sl-fp-hours-wrap">
				<button type="button" class="sl-fp-hours-toggle" aria-expanded="false">
					<span class="sl-fp-hours-today-label"><?php _e( 'Today', 'store-locator' ); ?></span>
					<span class="sl-fp-hours-today-val"><?php echo esc_html( $hours_today ); ?></span>
					<span class="sl-fp-hours-arrow" aria-hidden="true">▾</span>
				</button>
				<div class="sl-fp-hours-dropdown" style="display: none;">
					<?php foreach ( $weekly_hours as $d_key => $d_data ) : ?>
						<div class="sl-fp-hours-line<?php echo ( $d_key === $current_day_key ) ? ' is-today' : ''; ?>">
							<span class="sl-fp-day-name"><?php echo esc_html( $d_data['label'] ); ?></span>
							<span class="sl-fp-day-hours"><?php echo esc_html( $d_data['formatted'] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<!-- Action Buttons -->
		<div class="sl-fp-actions">
			<button type="button" class="sl-fp-btn-select store-locator-btn-select<?php echo $is_current ? ' selected' : ''; ?>" data-store-id="<?php echo esc_attr( $store['id'] ); ?>"<?php echo $is_current ? ' disabled' : ''; ?>>
				<?php echo $is_current ? __( 'Selected Store', 'store-locator' ) : __( 'Choose Store', 'store-locator' ); ?>
			</button>
			<button type="button" class="sl-fp-btn-info" data-store-id="<?php echo esc_attr( $store['id'] ); ?>">
				<?php _e( 'Store Info', 'store-locator' ); ?>
			</button>
		</div>

	</div>

</div>
