<?php

defined( 'ABSPATH' ) || exit;

$repo            = new \StoreLocator\Repository\StoreRepository();
$countries       = $repo->get_active_countries();
$country_count   = count( $countries );
$selector_mode   = \StoreLocator\Helpers\Config::get( 'country_selector_mode', 'adaptive' );
$default_country = \StoreLocator\Helpers\Config::get( 'default_country', 'auto' );

// Determine initial selected country
$default_code = '';
if ( $default_country !== 'auto' ) {
	foreach ( $countries as $c ) {
		if ( $c['code'] === $default_country ) {
			$default_code = $c['code'];
			break;
		}
	}
}
if ( empty( $default_code ) && ! empty( $countries ) ) {
	$default_code = $countries[0]['code'];
}
?>

<div class="sl-fullpage-locator" id="sl-fullpage-locator" data-default-country="<?php echo esc_attr( $default_country ); ?>" data-country-mode="<?php echo esc_attr( $selector_mode ); ?>">

	<!-- Mobile View Switcher (List vs Map) -->
	<div class="sl-mobile-view-tabs" role="tablist">
		<button type="button" class="sl-mobile-tab active" data-view="list" role="tab" aria-selected="true">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
			<?php _e( 'List View', 'store-locator' ); ?>
		</button>
		<button type="button" class="sl-mobile-tab" data-view="map" role="tab" aria-selected="false">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon><line x1="8" y1="2" x2="8" y2="18"></line><line x1="16" y1="6" x2="16" y2="22"></line></svg>
			<?php _e( 'Map View', 'store-locator' ); ?>
		</button>
	</div>

	<!-- Left Sidebar: Search, Count, Store Cards -->
	<div class="sl-fullpage-sidebar" id="sl-fullpage-sidebar">
		
		<div class="sl-sidebar-header">
			<p class="sl-intro-text">
				<?php _e( 'Enter your location to find a store near you.', 'store-locator' ); ?>
			</p>

			<?php if ( $country_count > 1 && $selector_mode !== 'hidden' ) : ?>
				<div class="sl-country-select-wrap">
					<select id="sl-fullpage-country-select" class="sl-fullpage-country-select">
						<?php foreach ( $countries as $c ) : ?>
							<option value="<?php echo esc_attr( $c['code'] ); ?>" <?php selected( $c['code'], $default_code ); ?>>
								<?php echo esc_html( $c['name'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>

			<!-- Search Input -->
			<div class="sl-search-input-wrap">
				<input type="text" id="sl-fullpage-search-input" placeholder="<?php esc_attr_e( 'Search Location', 'store-locator' ); ?>" autocomplete="off" />
				<span class="sl-search-icon" aria-hidden="true">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<circle cx="11" cy="11" r="8"></circle>
						<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
					</svg>
				</span>
			</div>

			<!-- Use My Location Button -->
			<button type="button" class="sl-btn-location" id="sl-fullpage-use-location">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<circle cx="12" cy="12" r="10"></circle>
					<circle cx="12" cy="12" r="3"></circle>
					<line x1="12" y1="2" x2="12" y2="5"></line>
					<line x1="12" y1="19" x2="12" y2="22"></line>
					<line x1="2" y1="12" x2="5" y2="12"></line>
					<line x1="19" y1="12" x2="22" y2="12"></line>
				</svg>
				<?php _e( 'Use My Location', 'store-locator' ); ?>
			</button>

			<!-- Result Counter -->
			<div class="sl-result-counter-bar">
				<span id="sl-counter-text"><?php _e( 'Showing 0 locations in view', 'store-locator' ); ?></span>
			</div>
		</div>

		<!-- Store Cards List -->
		<div class="sl-fullpage-results" id="sl-fullpage-results">
			<!-- Stores injected via AJAX -->
			<div class="sl-fullpage-loading">
				<div class="sl-fullpage-spinner"></div>
				<p><?php _e( 'Loading stores...', 'store-locator' ); ?></p>
			</div>
		</div>

		<!-- Show More / Pagination -->
		<div class="sl-load-more-wrap" id="sl-load-more-wrap" style="display: none;">
			<button type="button" class="sl-btn-load-more" id="sl-fullpage-load-more">
				<?php _e( 'Show More', 'store-locator' ); ?>
			</button>
		</div>

	</div>

	<!-- Right Side: Interactive Map Container -->
	<div class="sl-fullpage-map-wrap" id="sl-fullpage-map-wrap">
		<div id="sl-fullpage-map" class="sl-map-canvas"></div>
	</div>

	<!-- Store Info Modal Template -->
	<?php include STORE_LOCATOR_PLUGIN_DIR . 'templates/fullpage/store-modal.php'; ?>

</div>
