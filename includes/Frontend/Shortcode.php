<?php

namespace StoreLocator\Frontend;

defined( 'ABSPATH' ) || exit;

use StoreLocator\Helpers\Config;

class Shortcode {

	public function __construct() {
		add_shortcode( 'store_locator', [ $this, 'render_shortcode' ] );
	}

	public function render_shortcode( $atts ) {
		wp_enqueue_style( 'store-locator-frontend' );
		wp_enqueue_script( 'store-locator-frontend' );

		$trigger_class_raw = Config::get( 'drawer_trigger_class', '.store-locator-trigger' );
		// Parse out bare class name (strip leading dot, handle commas if multiple)
		$first_selector    = trim( explode( ',', $trigger_class_raw )[0] );
		$trigger_class     = ltrim( $first_selector, '.#' );
		if ( empty( $trigger_class ) ) {
			$trigger_class = 'store-locator-trigger';
		}

		$button_label = Config::get( 'shortcode_button_label', __( 'Select Your Store', 'store-locator' ) );
		$custom_class = Config::get( 'shortcode_button_class', '' );

		ob_start();
		?>
		<button class="<?php echo esc_attr( trim( $trigger_class . ' store-locator-btn ' . $custom_class ) ); ?>">
			<?php echo esc_html( $button_label ); ?>
		</button>
		<?php
		return ob_get_clean();
	}
}
