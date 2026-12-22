<?php
/**
 * توابع پوستهٔ فرزند سالن زیبایی رزگلد.
 *
 * @package Salon_Beauty
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SALON_BEAUTY_VERSION', (string) ( @filemtime( __DIR__ . '/assets/css/main.css' ) ?: '1.0.0' ) );
define( 'SALON_BEAUTY_DIR', get_stylesheet_directory() );
define( 'SALON_BEAUTY_URI', get_stylesheet_directory_uri() );

require_once SALON_BEAUTY_DIR . '/inc/setup.php';
require_once SALON_BEAUTY_DIR . '/inc/assets.php';
require_once SALON_BEAUTY_DIR . '/inc/hooks.php';

if ( class_exists( 'WooCommerce' ) ) {
	require_once SALON_BEAUTY_DIR . '/inc/woocommerce.php';
}

/**
 * خواندن تنظیم سالن یا مقدار پیش‌فرض.
 *
 * @param string $key     کلید.
 * @param mixed  $default پیش‌فرض.
 * @return mixed
 */
function salon_setting( $key, $default = '' ) {
	if ( class_exists( 'SL_Settings' ) ) {
		return SL_Settings::get( $key, $default );
	}
	return $default;
}

/**
 * رنگ‌های فعال پالت.
 *
 * @return array
 */
function salon_colors() {
	if ( class_exists( 'SL_Settings' ) ) {
		return SL_Settings::colors();
	}
	return array(
		'primary'  => '#c9a227',
		'deep'     => '#8a6a14',
		'accent'   => '#f6e7c4',
		'soft'     => '#fffdf8',
		'cta'      => 'linear-gradient(120deg,#b98b2e 0%,#e8c766 30%,#fff6d2 46%,#e0b954 62%,#ab7f24 100%)',
		'cta_text' => '#3a2d10',
		'label'    => 'پیش‌فرض',
	);
}
