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
<div class="store-locator-search-container" data-default-country="<?php echo esc_attr( $default_country ); ?>" data-country-mode="<?php echo esc_attr( $selector_mode ); ?>">
	<?php if ( $country_count > 1 ) : ?>
		<?php
		$show_radio = ( $selector_mode === 'radio' || ( $selector_mode === 'adaptive' && $country_count <= 2 ) );
		$show_drop  = ( $selector_mode === 'dropdown' || ( $selector_mode === 'adaptive' && $country_count > 2 ) );
		$is_hidden  = ( $selector_mode === 'hidden' );
		?>
		<div class="store-locator-country-selector" role="radiogroup" aria-label="<?php esc_attr_e( 'Select Country', 'store-locator' ); ?>" style="<?php echo ( $show_radio && ! $is_hidden ) ? '' : 'display: none;'; ?>">
			<?php foreach ( $countries as $c ) : ?>
				<label class="store-locator-country-option">
					<input type="radio" name="store_locator_country" value="<?php echo esc_attr( $c['code'] ); ?>" <?php checked( $c['code'], $default_code ); ?>>
					<span class="store-locator-radio-custom"></span>
					<span class="store-locator-country-label"><?php echo esc_html( $c['name'] ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>

		<div class="store-locator-country-dropdown-wrap" style="<?php echo ( $show_drop && ! $is_hidden ) ? '' : 'display: none;'; ?>">
			<label for="store-locator-country-select" class="store-locator-search-label">
				<?php _e( 'Country', 'store-locator' ); ?>
			</label>
			<div class="store-locator-select-wrapper">
				<select id="store-locator-country-select" name="store_locator_country" class="store-locator-country-select">
					<?php foreach ( $countries as $c ) : ?>
						<option value="<?php echo esc_attr( $c['code'] ); ?>" <?php selected( $c['code'], $default_code ); ?>>
							<?php echo esc_html( $c['name'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<span class="store-locator-select-arrow" aria-hidden="true">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<polyline points="6 9 12 15 18 9"></polyline>
					</svg>
				</span>
			</div>
		</div>
	<?php endif; ?>

	<label for="store-locator-search-input" class="store-locator-search-label"><?php _e( 'Suburb or Postcode', 'store-locator' ); ?></label>
	<div class="store-locator-search-input-wrapper">
		<input type="text" id="store-locator-search-input" placeholder="<?php esc_attr_e( 'Enter your location', 'store-locator' ); ?>" autocomplete="off">
		<span class="store-locator-search-icon">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
				<circle cx="11" cy="11" r="8"></circle>
				<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
			</svg>
		</span>
	</div>
	
	<button class="store-locator-btn-location" id="store-locator-use-location">
		<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
			<circle cx="12" cy="12" r="10"></circle>
			<circle cx="12" cy="12" r="3"></circle>
			<line x1="12" y1="2" x2="12" y2="5"></line>
			<line x1="12" y1="19" x2="12" y2="22"></line>
			<line x1="2" y1="12" x2="5" y2="12"></line>
			<line x1="19" y1="12" x2="22" y2="12"></line>
		</svg>
		<?php _e( 'Use my location', 'store-locator' ); ?>
	</button>
</div>
