<?php defined( 'ABSPATH' ) || exit; ?>
<div class="store-locator-pagination">
	<?php if ( $current_page > 1 ) : ?>
		<a href="#" data-page="<?php echo esc_attr( $current_page - 1 ); ?>" class="store-locator-page-prev">&laquo; <?php _e( 'Prev', 'store-locator' ); ?></a>
	<?php endif; ?>

	<span class="store-locator-page-info">
		<?php printf( __( 'Page %1$d of %2$d', 'store-locator' ), $current_page, $total_pages ); ?>
	</span>

	<?php if ( $current_page < $total_pages ) : ?>
		<a href="#" data-page="<?php echo esc_attr( $current_page + 1 ); ?>" class="store-locator-page-next"><?php _e( 'Next', 'store-locator' ); ?> &raquo;</a>
	<?php endif; ?>
</div>
