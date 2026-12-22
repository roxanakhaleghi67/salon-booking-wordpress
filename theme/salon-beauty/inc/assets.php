<?php
/**
 * بارگذاری استایل و اسکریپت پوسته و متغیرهای رنگ پالت.
 *
 * @package Salon_Beauty
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * بارگذاری دارایی‌ها.
 */
function salon_beauty_assets() {
	$parent = get_template_directory_uri() . '/style.css';

	wp_enqueue_style( 'astra-parent', $parent, array(), SALON_BEAUTY_VERSION );
	wp_enqueue_style( 'salon-beauty', SALON_BEAUTY_URI . '/assets/css/main.css', array( 'astra-parent' ), SALON_BEAUTY_VERSION );
	wp_enqueue_script( 'salon-beauty', SALON_BEAUTY_URI . '/assets/js/main.js', array(), SALON_BEAUTY_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'salon_beauty_assets', 20 );

/**
 * متغیرهای رنگ پالت را درست بعد از استایل اصلی چاپ می‌کند تا بر رنگ‌های پیش‌فرض غلبه کند.
 */
function salon_beauty_inline_css() {
	if ( ! wp_style_is( 'salon-beauty', 'enqueued' ) ) {
		return;
	}
	$css = class_exists( 'SL_Settings' ) ? SL_Settings::css_variables() : '';
	if ( $css ) {
		wp_add_inline_style( 'salon-beauty', wp_strip_all_tags( $css ) );
	}
}
add_action( 'wp_enqueue_scripts', 'salon_beauty_inline_css', 25 );
