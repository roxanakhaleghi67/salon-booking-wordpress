<?php
/**
 * تنظیمات سالن: مقادیر پیش‌فرض، خواندن/نوشتن و پالت‌های رنگ.
 *
 * @package Salon_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس تنظیمات.
 */
class SL_Settings {

	const OPTION = 'sl_settings';

	/**
	 * پایهٔ مشترک همهٔ پالت‌ها: طلایی براق و شفاف.
	 *
	 * گرادیان طلایی با درخشش ملایم، رنگ‌های طلایی و کارت‌های شفاف (گلاس)
	 * در همهٔ پالت‌ها یکسان است تا با تعویض پالت، پایهٔ لوکس حفظ شود.
	 *
	 * @return array
	 */
	public static function base() {
		return array(
			'gold'          => '#c9a227',
			'gold_light'    => '#f3dc9c',
			'gold_deep'     => '#a8801f',
			'gold_ink'      => '#3a2d10',
			'gold_gradient' => 'linear-gradient(120deg,#b98b2e 0%,#e8c766 30%,#fff6d2 46%,#e0b954 62%,#ab7f24 100%)',
			'gold_glow'     => 'rgba(190,150,50,.35)',
			'glass_bg'      => 'rgba(255,255,255,.66)',
			'glass_border'  => 'rgba(180,150,70,.28)',
		);
	}

	/**
	 * پالت‌های رنگ آماده.
	 *
	 * چهار پالت با پایهٔ طلایی براق (کورال+طلایی، طلایی+مشکی، طلایی+صدفی،
	 * طلایی+ارغوانی) و دو پالت جانبی (لایلک، آبی آسمانی) که همه از یک
	 * ساختار متغیر تغذیه می‌کنند؛ برای تعویض فقط همین مقدارها عوض می‌شود.
	 *
	 * @return array
	 */
	public static function palettes() {
		$gold = 'linear-gradient(120deg,#b98b2e 0%,#e8c766 30%,#fff6d2 46%,#e0b954 62%,#ab7f24 100%)';
		return array(
			'coral'      => array(
				'label'    => __( 'کورال و طلایی (صورتی شاد + طلایی ملایم)', 'salon-core' ),
				'primary'  => '#ff7a8a',
				'deep'     => '#c43a56',
				'accent'   => '#f3c96b',
				'soft'     => '#fff0f2',
				'cta'      => '#c43a56',
				'cta_text' => '#ffffff',
			),
			'gold_black' => array(
				'label'    => __( 'طلایی براق و مشکی نرم (لوکس)', 'salon-core' ),
				'primary'  => '#c9a227',
				'deep'     => '#241f19',
				'accent'   => '#f3dc9c',
				'soft'     => '#f7efdf',
				'cta'      => $gold,
				'cta_text' => '#3a2d10',
			),
			'gold_pearl' => array(
				'label'    => __( 'طلایی براق و سفید صدفی (روشن و ظریف)', 'salon-core' ),
				'primary'  => '#c9a227',
				'deep'     => '#8a6a14',
				'accent'   => '#f6e7c4',
				'soft'     => '#fffdf8',
				'cta'      => $gold,
				'cta_text' => '#3a2d10',
			),
			'gold_plum'  => array(
				'label'    => __( 'طلایی براق و ارغوانی مخملی (شاد و زنانه)', 'salon-core' ),
				'primary'  => '#a8588f',
				'deep'     => '#6f3560',
				'accent'   => '#c9a227',
				'soft'     => '#f3e2ee',
				'cta'      => $gold,
				'cta_text' => '#3a2d10',
			),
			'lilac'      => array(
				'label'    => __( 'لایلک و مینتی (بنفش روشن + سبز نعنایی)', 'salon-core' ),
				'primary'  => '#9b7ff0',
				'deep'     => '#6d4fd0',
				'accent'   => '#5fd8b8',
				'soft'     => '#f1ecff',
				'cta'      => '#6d4fd0',
				'cta_text' => '#ffffff',
			),
			'sky'        => array(
				'label'    => __( 'آبی آسمانی و کرم (آبی روشن + کرم)', 'salon-core' ),
				'primary'  => '#4aa8e0',
				'deep'     => '#2b6fa8',
				'accent'   => '#f4e3c1',
				'soft'     => '#eef7fd',
				'cta'      => '#2b6fa8',
				'cta_text' => '#ffffff',
			),
		);
	}

	/**
	 * مقادیر پیش‌فرض تنظیمات.
	 *
	 * @return array
	 */
	public static function defaults() {
		$home = get_page_by_path( 'salon-home' );
		return array(
			'brand_name'      => 'سالن زیبایی رزگلد',
			'app_name'        => 'رزگلد بیوتی',
			'palette'         => 'gold_pearl',
			'custom_colors'   => array(
				'primary'  => '',
				'deep'     => '',
				'accent'   => '',
				'soft'     => '',
				'cta'      => '',
				'cta_text' => '',
			),
			'logo_id'         => 0,
			'hero_title'      => 'زیبایی شما، تخصص ما',
			'hero_text'       => 'نوبت آنلاین خدمات زیبایی بگیرید و لوازم آرایشی و بهداشتی اصل را با ارسال سریع خریداری کنید.',
			'hero_cta'        => 'رزرو نوبت',
			'phone'           => '۰۲۱-۰۰۰۰۰۰۰۰',
			'address'         => 'تهران، نشانی سالن',
			'instagram'       => '',
			'whatsapp'        => '',
			'open_time'       => '09:00',
			'close_time'      => '21:00',
			'slot_interval'   => 30,
			'work_days'       => array( 0, 1, 2, 3, 4, 5, 6 ),
			'deposit_enabled' => 'yes',
			'deposit_amount'  => 100000,
			'announcement'    => 'پرداخت امن، نوبت آنلاین و پشتیبانی ۶ ماهه',
		);
	}

	/**
	 * نصب پیش‌فرض‌ها (بدون بازنویسی مقادیر موجود).
	 */
	public static function install_defaults() {
		$current = get_option( self::OPTION, array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}
		$merged = array_merge( self::defaults(), $current );
		update_option( self::OPTION, $merged );
	}

	/**
	 * خواندن همهٔ تنظیمات.
	 *
	 * @return array
	 */
	public static function all() {
		$current = get_option( self::OPTION, array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}
		return array_merge( self::defaults(), $current );
	}

	/**
	 * خواندن یک تنظیم.
	 *
	 * @param string $key     کلید.
	 * @param mixed  $default پیش‌فرض.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::all();
		if ( array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		return $default;
	}

	/**
	 * ذخیرهٔ یک تنظیم.
	 *
	 * @param string $key   کلید.
	 * @param mixed  $value مقدار.
	 */
	public static function set( $key, $value ) {
		$all         = self::all();
		$all[ $key ] = $value;
		update_option( self::OPTION, $all );
	}

	/**
	 * کلیدهای رنگ قابل سفارشی‌سازی از پنل.
	 *
	 * @return array
	 */
	public static function custom_keys() {
		return array( 'primary', 'deep', 'accent', 'soft', 'cta', 'cta_text' );
	}

	/**
	 * رنگ‌های فعال = پالت انتخابی + رنگ‌های سفارشی پنل.
	 *
	 * هر کلید سفارشی که خالی باشد از پالت گرفته می‌شود؛ پس با تعویض پالت،
	 * رنگ‌های سفارشی‌نشده خودکار عوض می‌شوند و رنگ‌های سفارشی‌شده دست‌نخورده می‌مانند.
	 *
	 * @return array
	 */
	public static function colors() {
		$palettes = self::palettes();
		$selected = self::get( 'palette', 'gold_pearl' );
		if ( ! isset( $palettes[ $selected ] ) ) {
			$selected = 'gold_pearl';
		}
		$colors = $palettes[ $selected ];

		$custom = self::get( 'custom_colors', array() );
		if ( is_array( $custom ) ) {
			foreach ( self::custom_keys() as $key ) {
				if ( ! empty( $custom[ $key ] ) ) {
					$colors[ $key ] = $custom[ $key ];
				}
			}
		}
		return $colors;
	}

	/**
	 * متغیرهای CSS پالت فعال + پایهٔ طلایی مشترک.
	 *
	 * تنها نقطهٔ تولید رنگ است؛ هم پوسته و هم پنل مدیریت از همین رشته تغذیه
	 * می‌کنند تا با تغییر پالت در «تنظیمات سالن» هیچ کدی دست نخورد.
	 *
	 * @return string
	 */
	public static function css_variables() {
		$c    = self::colors();
		$b    = self::base();
		$vars = array(
			'--sl-primary'      => $c['primary'],
			'--sl-deep'         => $c['deep'],
			'--sl-accent'       => $c['accent'],
			'--sl-soft'         => $c['soft'],
			'--sl-cta'          => isset( $c['cta'] ) ? $c['cta'] : $c['deep'],
			'--sl-cta-text'     => isset( $c['cta_text'] ) ? $c['cta_text'] : '#ffffff',
			'--sl-gold'         => $b['gold'],
			'--sl-gold-light'   => $b['gold_light'],
			'--sl-gold-deep'    => $b['gold_deep'],
			'--sl-gold-ink'     => $b['gold_ink'],
			'--sl-gold-gradient' => $b['gold_gradient'],
			'--sl-gold-glow'    => $b['gold_glow'],
			'--sl-glass-bg'     => $b['glass_bg'],
			'--sl-glass-border' => $b['glass_border'],
		);
		$css = ':root{';
		foreach ( $vars as $key => $value ) {
			$css .= $key . ':' . $value . ';';
		}
		$css .= '}';
		return $css;
	}
}
