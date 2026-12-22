<?php
/**
 * Plugin Name: Salon Core — هستهٔ سالن زیبایی رزگلد
 * Plugin URI:  
 * Description: هستهٔ سالن زیبایی و فروشگاه لوازم آرایشی: نوبت‌دهی آنلاین (خدمت/کارمند/تاریخ/ساعت آزاد)، پنل مدیریت کامل، کیف پول و بیعانه، درگاه زیبال، محتوای قابل ویرایش و نسخهٔ سبک PWA.
 * Version:     1.0.0
 * Author:      Roxana Khaleghi
 * Text Domain: salon-core
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 * License:     GPL-2.0-or-later
 *
 * @package Salon_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SL_CORE_VERSION', (string) ( @filemtime( __DIR__ . '/assets/salon-core.css' ) ?: '1.0.0' ) );
define( 'SL_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'SL_CORE_URI', plugin_dir_url( __FILE__ ) );
define( 'SL_CORE_FILE', __FILE__ );
define( 'SL_CORE_SLUG', 'salon-core' );

/**
 * بارگذاری کلاس‌ها.
 */
function sl_core_bootstrap() {
	require_once SL_CORE_DIR . 'includes/class-settings.php';
	require_once SL_CORE_DIR . 'includes/class-cpt.php';
	require_once SL_CORE_DIR . 'includes/class-appointments.php';
	require_once SL_CORE_DIR . 'includes/class-wallet.php';
	require_once SL_CORE_DIR . 'includes/class-pwa.php';
	require_once SL_CORE_DIR . 'includes/class-seo.php';
	require_once SL_CORE_DIR . 'includes/class-admin.php';
	require_once SL_CORE_DIR . 'includes/class-demo-importer.php';

	new SL_CPT();
	new SL_Appointments();
	new SL_Wallet();
	new SL_PWA();
	new SL_SEO();
	new SL_Admin();

	if ( class_exists( 'WooCommerce' ) && class_exists( 'WC_Payment_Gateway' ) ) {
		require_once SL_CORE_DIR . 'includes/class-gateway-zibal.php';
		require_once SL_CORE_DIR . 'includes/class-gateway-wallet.php';
		add_filter( 'woocommerce_payment_gateways', 'sl_core_register_gateways' );
	}

	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		SL_Demo_Importer::register_cli();
	}
}
add_action( 'plugins_loaded', 'sl_core_bootstrap', 20 );

/**
 * افزودن واحد پول «تومان» به ووکامرس.
 *
 * @param array $currencies واحدهای پول.
 * @return array
 */
function sl_core_currencies( $currencies ) {
	$currencies['IRT'] = 'تومان ایران';
	return $currencies;
}
add_filter( 'woocommerce_currencies', 'sl_core_currencies' );

/**
 * نماد واحد پول تومان.
 *
 * @param string $symbol   نماد.
 * @param string $currency واحد پول.
 * @return string
 */
function sl_core_currency_symbol( $symbol, $currency ) {
	if ( 'IRT' === $currency ) {
		return 'تومان';
	}
	return $symbol;
}
add_filter( 'woocommerce_currency_symbol', 'sl_core_currency_symbol', 10, 2 );

/**
 * ثبت درگاه‌های پرداخت (زیبال + کیف پول).
 *
 * @param array $gateways درگاه‌های ووکامرس.
 * @return array
 */
function sl_core_register_gateways( $gateways ) {
	$gateways[] = 'SL_Gateway_Zibal';
	$gateways[] = 'SL_Gateway_Wallet';
	return $gateways;
}

/**
 * فعال‌سازی افزونه.
 */
function sl_core_activate() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die( esc_html__( 'برای فعال‌سازی این افزونه ابتدا ووکامرس را نصب و فعال کنید.', 'salon-core' ) );
	}
	require_once SL_CORE_DIR . 'includes/class-cpt.php';
	require_once SL_CORE_DIR . 'includes/class-settings.php';
	require_once SL_CORE_DIR . 'includes/class-demo-importer.php';
	require_once SL_CORE_DIR . 'includes/class-pwa.php';

	SL_CPT::register_all();
	SL_Settings::install_defaults();
	SL_Demo_Importer::create_pages();
	SL_Demo_Importer::polish_store();
	SL_PWA::install_icons();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'sl_core_activate' );

/**
 * غیرفعال‌سازی افزونه.
 */
function sl_core_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'sl_core_deactivate' );
