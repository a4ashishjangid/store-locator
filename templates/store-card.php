<?php

defined( 'ABSPATH' ) || exit;

$premium_badge_url = \StoreLocator\Helpers\Config::get( 'premium_badge_url', '' );
$cookie_name       = \StoreLocator\Helpers\Config::get( 'cookie_name', 'selected_store' );
$selected_store_id = isset( $_COOKIE[ $cookie_name ] ) ? intval( $_COOKIE[ $cookie_name ] ) : 0;
$is_current        = ( $selected_store_id === intval( $store['id'] ) );
$provider          = \StoreLocator\Helpers\Config::get( 'location_provider', 'internal' );
?>
<div class="store-locator-card" data-store-id="<?php echo esc_attr( $store['id'] ); ?>">
	<?php if ( ! empty( $store['image'] ) ) : ?>
		<div class="store-locator-thumbnail" style="margin-bottom: 12px; text-align: center;">
			<img src="<?php echo esc_url( $store['image'] ); ?>" alt="<?php echo esc_attr( $store['title'] ); ?>" style="max-width: 100%; height: auto; max-height: 120px; border-radius: 6px; object-fit: contain;" />
		</div>
	<?php endif; ?>

	<div class="store-locator-card-header">
		<h3 class="store-locator-name"><?php echo esc_html( $store['title'] ); ?></h3>
		<?php if ( ! empty( $store['premium'] ) && $store['premium'] === '1' ) : ?>
			<?php if ( $premium_badge_url ) : ?>
				<img src="<?php echo esc_url( $premium_badge_url ); ?>" alt="<?php esc_attr_e( 'Premium Dealer', 'store-locator' ); ?>" class="store-locator-badge-premium-img" style="max-height: 45px; vertical-align: middle;" />
			<?php else : ?>
				<span class="store-locator-badge-premium"><?php _e( 'PREMIUM DEALER', 'store-locator' ); ?></span>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	
	<div class="store-locator-address">
		<?php 
			$address_parts = array_filter( [ $store['street'], $store['suburb'], $store['state'], $store['postcode'], $store['country'] ] );
			echo esc_html( implode( ', ', $address_parts ) ); 
		?>
	</div>

	<?php if ( ! empty( $store['distance'] ) ) : ?>
		<div class="store-locator-distance">
			<?php echo esc_html( sprintf( __( '%.1f km away', 'store-locator' ), $store['distance'] ) ); ?>
		</div>
	<?php endif; ?>

	<div class="store-locator-contact">
		<?php if ( ! empty( $store['phone'] ) ) : ?>
			<div class="store-locator-phone" style="margin-bottom: 6px;">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
				</svg>
				<a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $store['phone'] ) ); ?>"><?php echo esc_html( $store['phone'] ); ?></a>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $store['email'] ) ) : ?>
			<div class="store-locator-email" style="margin-bottom: 6px; font-size: 13px; display: flex; align-items: center; gap: 8px;">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
					<polyline points="22,6 12,13 2,6"></polyline>
				</svg>
				<a href="mailto:<?php echo esc_attr( $store['email'] ); ?>"><?php echo esc_html( $store['email'] ); ?></a>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $store['website'] ) ) : ?>
			<div class="store-locator-website" style="font-size: 13px; display: flex; align-items: center; gap: 8px;">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<circle cx="12" cy="12" r="10"></circle>
					<line x1="2" y1="12" x2="22" y2="12"></line>
					<path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
				</svg>
				<a href="<?php echo esc_url( $store['website'] ); ?>" target="_blank" rel="noopener noreferrer"><?php _e( 'Visit Website', 'store-locator' ); ?> &rarr;</a>
			</div>
		<?php endif; ?>
	</div>

	<div class="store-locator-actions">
		<?php
			$full_address = implode( ', ', $address_parts );
			if ( $provider === 'osm' && ! empty( $store['lat'] ) && ! empty( $store['lng'] ) ) {
				$directions_url = 'https://www.openstreetmap.org/?mlat=' . rawurlencode( $store['lat'] ) . '&mlon=' . rawurlencode( $store['lng'] ) . '#map=16/' . rawurlencode( $store['lat'] ) . '/' . rawurlencode( $store['lng'] );
			} elseif ( ! empty( $store['lat'] ) && ! empty( $store['lng'] ) ) {
				$directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $store['lat'] . ',' . $store['lng'] );
			} else {
				$directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $full_address );
			}
		?>
		<a href="<?php echo esc_url( $directions_url ); ?>" target="_blank" rel="noopener noreferrer" class="store-locator-btn-directions">
			<?php _e( 'Get Directions >', 'store-locator' ); ?>
		</a>
		<button class="store-locator-btn-select<?php echo $is_current ? ' selected' : ''; ?>" data-store-id="<?php echo esc_attr( $store['id'] ); ?>"<?php echo $is_current ? ' disabled' : ''; ?>>
			<?php echo $is_current ? __( 'Selected Store', 'store-locator' ) : __( 'Choose Store', 'store-locator' ); ?>
		</button>
	</div>
</div>
