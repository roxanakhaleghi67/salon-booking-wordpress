<?php
/**
 * قلاب‌ها و بخش‌های سربرگ/پابرگ سایت سالن.
 *
 * @package Salon_Beauty
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نوار اعلان بالای سایت.
 */
function salon_beauty_announcement() {
	$s    = salon_setting( 'announcement', '' );
	$text = $s ? $s : 'سالن زیبایی رزگلد — نوبت آنلاین و فروشگاه لوازم آرایشی';
	?>
	<div class="salon-announce"><div class="salon-wrap"><?php echo esc_html( $text ); ?></div></div>
	<?php
}
add_action( 'wp_body_open', 'salon_beauty_announcement', 5 );

/**
 * اطلاعات تماس در هدر.
 */
function salon_beauty_header_contact() {
	$phone     = salon_setting( 'phone', '' );
	$instagram = salon_setting( 'instagram', '' );
	$whatsapp  = salon_setting( 'whatsapp', '' );
	if ( ! $phone && ! $instagram && ! $whatsapp ) {
		return;
	}
	?>
	<div class="salon-header-contact">
		<?php if ( $phone ) : ?>
			<a class="salon-header-contact__item" href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $phone ) ); ?>">☎ <?php echo esc_html( $phone ); ?></a>
		<?php endif; ?>
		<?php if ( $whatsapp ) : ?>
			<a class="salon-header-contact__item" href="https://wa.me/<?php echo esc_attr( preg_replace( '/\D/', '', $whatsapp ) ); ?>" target="_blank" rel="noopener">واتساپ</a>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'astra_header_right_section', 'salon_beauty_header_contact' );

/**
 * فوتر اختصاصی سالن.
 */
function salon_beauty_footer() {
	$s = array(
		'brand'     => salon_setting( 'brand_name', get_bloginfo( 'name' ) ),
		'phone'     => salon_setting( 'phone', '' ),
		'address'   => salon_setting( 'address', '' ),
		'instagram' => salon_setting( 'instagram', '' ),
		'whatsapp'  => salon_setting( 'whatsapp', '' ),
	);
	$logo_id = (int) salon_setting( 'logo_id', 0 );
	?>
	<footer class="salon-footer">
		<div class="salon-wrap salon-footer__grid">
			<div class="salon-footer__col">
				<?php if ( $logo_id ) : ?>
					<div class="salon-footer__logo"><?php echo wp_get_attachment_image( $logo_id, 'medium' ); ?></div>
				<?php endif; ?>
				<h3><?php echo esc_html( $s['brand'] ); ?></h3>
				<p><?php echo esc_html( salon_setting( 'hero_text', '' ) ); ?></p>
			</div>
			<div class="salon-footer__col">
				<h4><?php esc_html_e( 'دسترسی سریع', 'salon-beauty' ); ?></h4>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => false,
						'menu_class'     => 'salon-footer__menu',
						'fallback_cb'    => 'salon_beauty_footer_menu_fallback',
						'depth'          => 1,
					)
				);
				?>
			</div>
			<div class="salon-footer__col">
				<h4><?php esc_html_e( 'تماس با ما', 'salon-beauty' ); ?></h4>
				<p><?php echo esc_html( $s['address'] ); ?></p>
				<?php if ( $s['phone'] ) : ?>
					<p><a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $s['phone'] ) ); ?>"><?php echo esc_html( $s['phone'] ); ?></a></p>
				<?php endif; ?>
				<?php if ( $s['instagram'] ) : ?>
					<p><a href="<?php echo esc_url( $s['instagram'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'اینستاگرام', 'salon-beauty' ); ?></a></p>
				<?php endif; ?>
			</div>
		</div>
		<div class="salon-footer__bottom">
			<div class="salon-wrap">
				<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( $s['brand'] ); ?> — <?php esc_html_e( 'همهٔ حقوق محفوظ است.', 'salon-beauty' ); ?></span>
			</div>
		</div>
	</footer>
	<?php
}
add_action( 'wp_footer', 'salon_beauty_footer' );

/**
 * منوی جایگزین فوتر.
 */
function salon_beauty_footer_menu_fallback() {
	echo '<ul class="salon-footer__menu">';
	wp_list_pages( array( 'title_li' => '', 'depth' => 1 ) );
	echo '</ul>';
}

/**
 * حذف متن‌های انگلیسی پیش‌فرض فوتر آسترا.
 */
function salon_beauty_remove_astra_footer() {
	if ( function_exists( 'astra_get_option' ) ) {
		remove_action( 'astra_footer_after', 'astra_footer_copyright' );
	}
}
add_action( 'wp', 'salon_beauty_remove_astra_footer' );

/**
 * افزودن متن فارسی به دکمهٔ «افزودن به سبد».
 *
 * @param string $text    متن.
 * @param object $product محصول.
 * @return string
 */
function salon_beauty_add_to_cart_text( $text, $product ) {
	if ( $product && $product->is_in_stock() ) {
		return __( 'افزودن به سبد', 'salon-beauty' );
	}
	return $text;
}
add_filter( 'woocommerce_product_add_to_cart_text', 'salon_beauty_add_to_cart_text', 10, 2 );
add_filter( 'woocommerce_product_single_add_to_cart_text', 'salon_beauty_add_to_cart_text', 10, 2 );
