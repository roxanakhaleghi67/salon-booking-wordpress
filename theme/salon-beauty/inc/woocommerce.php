<?php
/**
 * تنظیمات ووکامرس پوسته.
 *
 * @package Salon_Beauty
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تعداد ستون‌های محصولات.
 *
 * @return int
 */
function salon_beauty_loop_columns() {
	return 4;
}
add_filter( 'loop_shop_columns', 'salon_beauty_loop_columns', 20 );

/**
 * تعداد محصول در هر صفحه.
 *
 * @return int
 */
function salon_beauty_products_per_page() {
	return 12;
}
add_filter( 'loop_shop_per_page', 'salon_beauty_products_per_page', 20 );

/**
 * برچسب تخفیف فارسی.
 *
 * @param string     $html    خروجی.
 * @param WC_Product $product محصول.
 * @return string
 */
function salon_beauty_sale_flash( $html, $product ) {
	return '<span class="onsale">' . esc_html__( 'تخفیف', 'salon-beauty' ) . '</span>';
}
add_filter( 'woocommerce_sale_flash', 'salon_beauty_sale_flash', 10, 2 );

/**
 * متن فارسی برای دسته‌بندی بدون نتیجه.
 *
 * @return string
 */
function salon_beauty_no_products() {
	return __( 'هنوز محصولی در این بخش ثبت نشده است.', 'salon-beauty' );
}
add_filter( 'woocommerce_no_products_found_text', 'salon_beauty_no_products' );

/**
 * نمایش سریع محصولات در صفحهٔ اصلی.
 *
 * @param string $type  best|sale|new.
 * @param int    $limit تعداد.
 * @return WC_Product[]
 */
function salon_beauty_products( $type = 'new', $limit = 8 ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}
	$args = array(
		'status' => 'publish',
		'limit'  => $limit,
	);
	switch ( $type ) {
		case 'sale':
			$args['include'] = wc_get_product_ids_on_sale();
			$args['orderby'] = 'date';
			break;
		case 'best':
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['order']    = 'DESC';
			break;
		default:
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
	}
	$products = wc_get_products( $args );
	return is_array( $products ) ? $products : array();
}

/**
 * رندر یک کارت محصول ساده.
 *
 * @param WC_Product $product محصول.
 */
function salon_beauty_product_card( $product ) {
	if ( ! $product ) {
		return;
	}
	?>
	<article class="salon-product-card">
		<a class="salon-product-card__img" href="<?php echo esc_url( $product->get_permalink() ); ?>">
			<?php echo wp_kses_post( $product->get_image( 'salon-beauty-card' ) ); ?>
			<?php if ( $product->is_on_sale() ) : ?><span class="salon-badge"><?php esc_html_e( 'تخفیف', 'salon-beauty' ); ?></span><?php endif; ?>
		</a>
		<h3 class="salon-product-card__title"><a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
		<div class="salon-product-card__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
		<a class="salon-btn salon-btn--outline add_to_cart_button ajax_add_to_cart" href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" data-quantity="1" data-product_id="<?php echo esc_attr( $product->get_id() ); ?>" data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>" rel="nofollow"><?php esc_html_e( 'افزودن به سبد', 'salon-beauty' ); ?></a>
	</article>
	<?php
}
