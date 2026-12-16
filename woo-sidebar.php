<?php
/**
 * The sidebar containing the WooCommerce filter widget area.
 *
 * @package TechnoShop
 */

$best_shop_sidebar = best_shop_sidebar_layout();

if ( 'full-width' === $best_shop_sidebar || 'no-sidebar' === $best_shop_sidebar ) {
	return;
}

$reset_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
if ( is_product_category() ) {
	$term_link = get_term_link( get_queried_object() );
	if ( ! is_wp_error( $term_link ) ) {
		$reset_url = $term_link;
	}
}
?>

<aside id="secondary" class="widget-area technoshop-filter-sidebar" role="complementary" itemscope itemtype="http://schema.org/WPSideBar">
	<div class="technoshop-filters-header">
		<h2 class="technoshop-filters-title"><?php esc_html_e( 'Фильтры', 'technoshop' ); ?></h2>
		<a class="technoshop-filters-reset" href="<?php echo esc_url( $reset_url ); ?>"><?php esc_html_e( 'Очистить', 'technoshop' ); ?></a>
	</div>
	<?php dynamic_sidebar( 'woo-sidebar' ); ?>
</aside><!-- #secondary -->