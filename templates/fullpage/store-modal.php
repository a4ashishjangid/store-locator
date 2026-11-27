<?php

defined( 'ABSPATH' ) || exit;

?>
<div class="sl-modal-overlay" id="sl-store-modal-overlay" style="display: none;" aria-hidden="true" role="dialog" aria-modal="true">
	<div class="sl-modal-container">
		<button type="button" class="sl-modal-close" id="sl-modal-close" aria-label="<?php esc_attr_e( 'Close', 'store-locator' ); ?>">&times;</button>
		
		<div class="sl-modal-content" id="sl-modal-content">
			<!-- Injected via JavaScript when Store Info is clicked -->
		</div>
	</div>
</div>
