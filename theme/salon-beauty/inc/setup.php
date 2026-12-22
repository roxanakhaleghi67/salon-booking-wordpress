<?php
/**
 * راه‌اندازی پوسته: پشتیبانی‌ها، اندازه‌های تصویر و کلاس‌های بدنه.
 *
 * @package Salon_Beauty
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پشتیبانی‌های پوسته.
 */
function salon_beauty_setup() {
	load_child_theme_textdomain( 'salon-beauty', SALON_BEAUTY_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'gallery', 'caption', 'style', 'script' ) );

	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 1200,
			'product_grid'          => array(
				'default_columns' => 4,
				'min_columns'     => 2,
				'max_columns'     => 5,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus(
		array(
			'primary' => __( 'منوی اصلی (هدر)', 'salon-beauty' ),
			'footer'  => __( 'منوی فوتر', 'salon-beauty' ),
		)
	);
}
add_action( 'after_setup_theme', 'salon_beauty_setup', 20 );

/**
 * اندازه‌های تصویر اختصاصی.
 */
function salon_beauty_image_sizes() {
	add_image_size( 'salon-beauty-card', 600, 600, true );
	add_image_size( 'salon-beauty-hero', 1600, 700, true );
}
add_action( 'after_setup_theme', 'salon_beauty_image_sizes' );

/**
 * کلاس‌های بدنه.
 *
 * @param array $classes کلاس‌ها.
 * @return array
 */
function salon_beauty_body_class( $classes ) {
	$classes[] = 'salon-beauty';
	$classes[] = is_rtl() ? 'salon-rtl' : 'salon-ltr';
	$classes[] = 'salon-palette-' . salon_setting( 'palette', 'coral' );
	if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
		$classes[] = 'salon-shop';
	}
	return $classes;
}
add_filter( 'body_class', 'salon_beauty_body_class' );
