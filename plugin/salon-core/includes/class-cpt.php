<?php
/**
 * نوع‌های محتوا: خدمات، کارمندان و نوبت‌ها.
 *
 * @package Salon_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس ثبت نوع‌های محتوا.
 */
class SL_CPT {

	const SERVICE     = 'sl_service';
	const STAFF       = 'sl_staff';
	const APPOINTMENT = 'sl_appointment';
	const SERVICE_CAT = 'sl_service_cat';

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register_all' ), 5 );
	}

	/**
	 * وضعیت‌های سفارشی نوبت.
	 *
	 * @return array
	 */
	public static function appointment_statuses() {
		return array(
			'pending'   => __( 'در انتظار تأیید', 'salon-core' ),
			'confirmed' => __( 'تأییدشده', 'salon-core' ),
			'cancelled' => __( 'لغوشده', 'salon-core' ),
			'done'      => __( 'انجام‌شده', 'salon-core' ),
		);
	}

	/**
	 * نام وضعیت نمایشی.
	 *
	 * @param string $slug اسلاگ وضعیت.
	 * @return string
	 */
	public static function status_label( $slug ) {
		$all = self::appointment_statuses();
		return isset( $all[ $slug ] ) ? $all[ $slug ] : $slug;
	}

	/**
	 * ثبت همهٔ نوع‌های محتوا.
	 */
	public static function register_all() {
		self::register_services();
		self::register_staff();
		self::register_appointments();
		self::register_statuses();
	}

	/**
	 * خدمات.
	 */
	protected static function register_services() {
		register_post_type(
			self::SERVICE,
			array(
				'labels'       => array(
					'name'          => __( 'خدمات', 'salon-core' ),
					'singular_name' => __( 'خدمت', 'salon-core' ),
					'add_new_item'  => __( 'افزودن خدمت تازه', 'salon-core' ),
					'edit_item'     => __( 'ویرایش خدمت', 'salon-core' ),
					'search_items'  => __( 'جست‌وجوی خدمات', 'salon-core' ),
					'menu_name'     => __( 'خدمات', 'salon-core' ),
				),
				'public'       => true,
				'has_archive'  => false,
				'show_ui'      => true,
				'show_in_menu' => false,
				'menu_icon'    => 'dashicons-heart',
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
				'rewrite'      => array( 'slug' => 'services' ),
			)
		);

		register_taxonomy(
			self::SERVICE_CAT,
			self::SERVICE,
			array(
				'labels'       => array(
					'name'          => __( 'دسته‌های خدمات', 'salon-core' ),
					'singular_name' => __( 'دستهٔ خدمت', 'salon-core' ),
				),
				'public'       => true,
				'hierarchical' => true,
				'show_in_rest' => true,
			)
		);
	}

	/**
	 * کارمندان.
	 */
	protected static function register_staff() {
		register_post_type(
			self::STAFF,
			array(
				'labels'       => array(
					'name'          => __( 'کارمندان', 'salon-core' ),
					'singular_name' => __( 'کارمند', 'salon-core' ),
					'add_new_item'  => __( 'افزودن کارمند', 'salon-core' ),
					'edit_item'     => __( 'ویرایش کارمند', 'salon-core' ),
					'menu_name'     => __( 'کارمندان', 'salon-core' ),
				),
				'public'       => true,
				'has_archive'  => false,
				'show_ui'      => true,
				'show_in_menu' => false,
				'menu_icon'    => 'dashicons-groups',
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
				'rewrite'      => array( 'slug' => 'team' ),
			)
		);
	}

	/**
	 * نوبت‌ها.
	 */
	protected static function register_appointments() {
		register_post_type(
			self::APPOINTMENT,
			array(
				'labels'          => array(
					'name'          => __( 'نوبت‌ها', 'salon-core' ),
					'singular_name' => __( 'نوبت', 'salon-core' ),
					'add_new_item'  => __( 'افزودن نوبت', 'salon-core' ),
					'edit_item'     => __( 'ویرایش نوبت', 'salon-core' ),
					'menu_name'     => __( 'نوبت‌ها', 'salon-core' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false,
				'show_in_rest'    => false,
				'menu_icon'       => 'dashicons-calendar-alt',
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
			)
		);
	}

	/**
	 * وضعیت‌های سفارشی نوبت.
	 */
	protected static function register_statuses() {
		foreach ( self::appointment_statuses() as $slug => $label ) {
			register_post_status(
				'sl-' . $slug,
				array(
					'label'                     => $label,
					'public'                    => false,
					'internal'                  => true,
					'protected'                 => true,
					'exclude_from_search'       => true,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: %s: count */
					'label_count'               => _n_noop( $label . ' <span class="count">(%s)</span>', $label . ' <span class="count">(%s)</span>', 'salon-core' ),
				)
			);
		}
	}
}
