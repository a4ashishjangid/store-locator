<?php

defined( 'ABSPATH' ) || exit;

$drawer_position = \StoreLocator\Helpers\Config::get( 'drawer_position', 'right' );
$drawer_position = in_array( $drawer_position, [ 'left', 'right' ], true ) ? $drawer_position : 'right';
?>
<div class="store-locator-overlay" id="store-locator-overlay"></div>
<div class="store-locator-drawer store-locator-position-<?php echo esc_attr( $drawer_position ); ?>" id="store-locator-drawer" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="store-locator-title">
	<div class="store-locator-drawer-header">
		<h2 id="store-locator-title"><?php _e( 'Select Your Store', 'store-locator' ); ?></h2>
		<button class="store-locator-close" aria-label="<?php esc_attr_e( 'Close', 'store-locator' ); ?>">
			<span aria-hidden="true">&times;</span>
		</button>
	</div>
	
	<div class="store-locator-drawer-body">
		<div class="store-locator-intro">
			<p><?php _e( 'Enter your location to find your nearest store and show product prices.', 'store-locator' ); ?></p>
		</div>
		
		<?php include STORE_LOCATOR_PLUGIN_DIR . 'templates/search.php'; ?>
		
		<div class="store-locator-results" id="store-locator-results">
			<!-- Results injected here via AJAX -->
		</div>
	</div>

	<div class="store-locator-drawer-footer">
		<button class="store-locator-btn-browse" id="store-locator-browse-all">
			<?php _e( 'Browse all stores and stockists', 'store-locator' ); ?>
		</button>
	</div>
</div>
