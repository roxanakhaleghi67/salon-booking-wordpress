<?php
/**
 * نوبت‌دهی آنلاین: خدمات، کارمندان، ساعت‌های آزاد، رزرو، تأیید، لغو و بیعانه.
 *
 * @package Salon_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس نوبت‌دهی.
 */
class SL_Appointments {

	const META_SERVICE   = '_sl_service_id';
	const META_STAFF     = '_sl_staff_id';
	const META_DATE      = '_sl_date';
	const META_TIME      = '_sl_time';
	const META_NAME      = '_sl_customer_name';
	const META_PHONE     = '_sl_customer_phone';
	const META_EMAIL     = '_sl_customer_email';
	const META_NOTE      = '_sl_note';
	const META_TOKEN     = '_sl_token';
	const META_DEPOSIT_ORDER = '_sl_deposit_order';
	const META_PAID      = '_sl_deposit_paid';

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_shortcode( 'salon_booking', array( $this, 'shortcode_booking' ) );
		add_shortcode( 'salon_track', array( $this, 'shortcode_track' ) );
		add_shortcode( 'salon_services', array( $this, 'shortcode_services' ) );
		add_shortcode( 'salon_staff', array( $this, 'shortcode_staff' ) );

		add_action( 'wp_ajax_sl_slots', array( $this, 'ajax_slots' ) );
		add_action( 'wp_ajax_nopriv_sl_slots', array( $this, 'ajax_slots' ) );
		add_action( 'wp_ajax_sl_book', array( $this, 'ajax_book' ) );
		add_action( 'wp_ajax_nopriv_sl_book', array( $this, 'ajax_book' ) );
		add_action( 'admin_post_sl_book', array( $this, 'handle_book_form' ) );
		add_action( 'admin_post_nopriv_sl_book', array( $this, 'handle_book_form' ) );
		add_action( 'admin_post_sl_cancel', array( $this, 'handle_cancel' ) );
		add_action( 'admin_post_nopriv_sl_cancel', array( $this, 'handle_cancel' ) );

		add_action( 'woocommerce_order_status_processing', array( $this, 'confirm_on_paid' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'confirm_on_paid' ) );

		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * بارگذاری دارایی‌های نوبت‌دهی.
	 */
	public function assets() {
		wp_register_style( 'salon-core', SL_CORE_URI . 'assets/salon-core.css', array(), SL_CORE_VERSION );
		wp_register_script( 'salon-core', SL_CORE_URI . 'assets/salon-core.js', array(), SL_CORE_VERSION, true );
		wp_enqueue_style( 'salon-core' );
		wp_enqueue_script( 'salon-core' );
		wp_localize_script(
			'salon-core',
			'SL_BOOK',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'sl_booking' ),
				'i18n'  => array(
					'pick'      => __( 'ابتدا خدمت، کارمند و تاریخ را انتخاب کنید.', 'salon-core' ),
					'loading'   => __( 'در حال بررسی ساعت‌های آزاد…', 'salon-core' ),
					'none'      => __( 'برای این روز ساعت آزادی نیست. روز دیگری را امتحان کنید.', 'salon-core' ),
					'free'      => __( 'ساعت آزاد', 'salon-core' ),
					'error'     => __( 'خطایی رخ داد. دوباره تلاش کنید.', 'salon-core' ),
					'name'      => __( 'نام و نام خانوادگی را وارد کنید.', 'salon-core' ),
					'phone'     => __( 'شمارهٔ تماس درست را وارد کنید.', 'salon-core' ),
					'time'      => __( 'یک ساعت را انتخاب کنید.', 'salon-core' ),
				),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * کمک‌ابزارها
	 * ------------------------------------------------------------------ */

	/**
	 * تبدیل ارقام فارسی/عربی به لاتین.
	 *
	 * @param string $value ورودی.
	 * @return string
	 */
	public static function to_latin_digits( $value ) {
		$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$ar = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		return str_replace( array_merge( $fa, $ar ), array_merge( $en, $en ), (string) $value );
	}

	/**
	 * نرمال‌سازی شمارهٔ تماس.
	 *
	 * @param string $phone شماره.
	 * @return string
	 */
	public static function normalize_phone( $phone ) {
		$phone = self::to_latin_digits( $phone );
		$phone = preg_replace( '/[^0-9+]/', '', $phone );
		return trim( (string) $phone );
	}

	/**
	 * دقیقه از نیمه‌شب.
	 *
	 * @param string $time ساعت HH:MM.
	 * @return int
	 */
	protected static function to_min( $time ) {
		$parts = explode( ':', (string) $time );
		$h     = isset( $parts[0] ) ? (int) $parts[0] : 0;
		$m     = isset( $parts[1] ) ? (int) $parts[1] : 0;
		return $h * 60 + $m;
	}

	/**
	 * از دقیقه به ساعت HH:MM.
	 *
	 * @param int $min دقیقه.
	 * @return string
	 */
	protected static function to_time( $min ) {
		return sprintf( '%02d:%02d', (int) ( $min / 60 ), $min % 60 );
	}

	/**
	 * اطلاعات خدمت.
	 *
	 * @param int $id شناسه.
	 * @return array
	 */
	public static function service( $id ) {
		$id = absint( $id );
		return array(
			'id'       => $id,
			'title'    => get_the_title( $id ),
			'price'    => (float) get_post_meta( $id, '_sl_price', true ),
			'duration' => max( 5, (int) get_post_meta( $id, '_sl_duration', true ) ? (int) get_post_meta( $id, '_sl_duration', true ) : 30 ),
			'desc'     => get_post_meta( $id, '_sl_short', true ),
		);
	}

	/**
	 * فهرست خدمات فعال.
	 *
	 * @return int[]
	 */
	public static function service_ids() {
		$ids = get_posts(
			array(
				'post_type'      => SL_CPT::SERVICE,
				'post_status'    => 'publish',
				'numberposts'    => 100,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		return array_map( 'absint', $ids );
	}

	/**
	 * فهرست کارمندان فعال.
	 *
	 * @return int[]
	 */
	public static function staff_ids() {
		$ids = get_posts(
			array(
				'post_type'     => SL_CPT::STAFF,
				'post_status'   => 'publish',
				'numberposts'   => 100,
				'orderby'       => 'menu_order title',
				'order'         => 'ASC',
				'fields'        => 'ids',
				'no_found_rows' => true,
			)
		);
		$active = array();
		foreach ( $ids as $id ) {
			if ( 'no' !== get_post_meta( $id, '_sl_staff_active', true ) ) {
				$active[] = absint( $id );
			}
		}
		return $active;
	}

	/**
	 * روزهای کاری کارمند.
	 *
	 * @param int $staff_id شناسهٔ کارمند.
	 * @return int[]
	 */
	protected static function staff_days( $staff_id ) {
		$days = get_post_meta( $staff_id, '_sl_staff_days', true );
		if ( ! is_array( $days ) ) {
			return array( 0, 1, 2, 3, 4, 5, 6 );
		}
		return array_map( 'intval', $days );
	}

	/**
	 * آیا کارمند این خدمت را انجام می‌دهد؟
	 *
	 * @param int $staff_id   کارمند.
	 * @param int $service_id خدمت.
	 * @return bool
	 */
	protected static function staff_supports( $staff_id, $service_id ) {
		$services = get_post_meta( $staff_id, '_sl_staff_services', true );
		if ( ! is_array( $services ) || empty( $services ) ) {
			return true;
		}
		return in_array( (int) $service_id, array_map( 'intval', $services ), true );
	}

	/**
	 * نوبت‌های اشغال‌کننده در یک تاریخ.
	 *
	 * @param string $date تاریخ Y-m-d.
	 * @return array
	 */
	protected static function booked_map( $date ) {
		$posts = get_posts(
			array(
				'post_type'     => SL_CPT::APPOINTMENT,
				'post_status'   => array( 'sl-pending', 'sl-confirmed', 'sl-done' ),
				'numberposts'   => 500,
				'fields'        => 'ids',
				'no_found_rows' => true,
				'meta_query'    => array(
					array(
						'key'   => self::META_DATE,
						'value' => $date,
					),
				),
			)
		);
		$map = array();
		foreach ( $posts as $id ) {
			$staff = (int) get_post_meta( $id, self::META_STAFF, true );
			$time  = (string) get_post_meta( $id, self::META_TIME, true );
			$key   = $staff . '|' . $time;
			$map[ $key ] = ( isset( $map[ $key ] ) ? $map[ $key ] + 1 : 1 );
		}
		return $map;
	}

	/**
	 * ساعت‌های آزاد.
	 *
	 * @param string $date       تاریخ.
	 * @param int    $service_id خدمت.
	 * @param int    $staff_id   کارمند (۰ = هر کارمند).
	 * @return array
	 */
	public static function available_slots( $date, $service_id, $staff_id = 0 ) {
		$s    = SL_Settings::all();
		$date = self::to_latin_digits( $date );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return array();
		}
		$weekday = (int) gmdate( 'w', strtotime( $date ) );
		if ( ! in_array( $weekday, array_map( 'intval', (array) $s['work_days'] ), true ) ) {
			return array();
		}

		$service = self::service( $service_id );
		$dur     = max( 5, (int) $service['duration'] );
		$step    = max( 5, (int) $s['slot_interval'] );
		$open    = self::to_min( $s['open_time'] );
		$close   = self::to_min( $s['close_time'] );

		$staff_ids = $staff_id ? array( absint( $staff_id ) ) : self::staff_ids();
		$staff_ids = array_values(
			array_filter(
				$staff_ids,
				static function ( $id ) use ( $weekday, $service_id ) {
					return in_array( $weekday, self::staff_days( $id ), true ) && self::staff_supports( $id, $service_id );
				}
			)
		);
		if ( empty( $staff_ids ) ) {
			return array();
		}

		$booked     = self::booked_map( $date );
		$now        = current_time( 'timestamp' );
		$is_today   = ( current_time( 'Y-m-d' ) === $date );
		$slots      = array();

		for ( $t = $open; $t + $dur <= $close; $t += $step ) {
			$time = self::to_time( $t );
			if ( $is_today && $t <= ( (int) gmdate( 'G', $now ) * 60 + (int) gmdate( 'i', $now ) ) ) {
				continue;
			}
			$free_staff = array();
			foreach ( $staff_ids as $sid ) {
				if ( empty( $booked[ $sid . '|' . $time ] ) ) {
					$free_staff[] = $sid;
				}
			}
			if ( $free_staff ) {
				$slots[] = array(
					'time'  => $time,
					'staff' => $free_staff,
				);
			}
		}
		return $slots;
	}

	/* ---------------------------------------------------------------------
	 * رزرو
	 * ------------------------------------------------------------------ */

	/**
	 * ساخت نوبت.
	 *
	 * @param array $data دادهٔ نوبت.
	 * @return array|WP_Error
	 */
	public static function create( $data ) {
		$service_id = absint( $data['service_id'] ?? 0 );
		$staff_id   = absint( $data['staff_id'] ?? 0 );
		$date       = self::to_latin_digits( $data['date'] ?? '' );
		$time       = self::to_latin_digits( $data['time'] ?? '' );
		$name       = sanitize_text_field( $data['name'] ?? '' );
		$phone      = self::normalize_phone( $data['phone'] ?? '' );
		$email      = sanitize_email( $data['email'] ?? '' );
		$note       = sanitize_textarea_field( $data['note'] ?? '' );

		if ( ! get_post( $service_id ) || SL_CPT::SERVICE !== get_post_type( $service_id ) ) {
			return new WP_Error( 'service', __( 'خدمت انتخاب‌شده معتبر نیست.', 'salon-core' ) );
		}
		if ( '' === $name ) {
			return new WP_Error( 'name', __( 'نام و نام خانوادگی را وارد کنید.', 'salon-core' ) );
		}
		if ( strlen( preg_replace( '/\D/', '', $phone ) ) < 10 ) {
			return new WP_Error( 'phone', __( 'شمارهٔ تماس معتبر وارد کنید.', 'salon-core' ) );
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! preg_match( '/^\d{2}:\d{2}$/', $time ) ) {
			return new WP_Error( 'datetime', __( 'تاریخ یا ساعت نامعتبر است.', 'salon-core' ) );
		}

		$slots = self::available_slots( $date, $service_id, $staff_id );
		$valid = false;
		foreach ( $slots as $slot ) {
			if ( $slot['time'] === $time ) {
				$valid = true;
				if ( ! $staff_id ) {
					$staff_id = (int) $slot['staff'][0];
				}
				break;
			}
		}
		if ( ! $valid ) {
			return new WP_Error( 'taken', __( 'این ساعت آزاد نیست. لطفاً ساعت دیگری انتخاب کنید.', 'salon-core' ) );
		}

		$token = wp_generate_password( 12, false, false );
		$title = $name;
		$id    = wp_insert_post(
			array(
				'post_type'   => SL_CPT::APPOINTMENT,
				'post_status' => 'sl-pending',
				'post_title'  => $title,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		update_post_meta( $id, self::META_SERVICE, $service_id );
		update_post_meta( $id, self::META_STAFF, $staff_id );
		update_post_meta( $id, self::META_DATE, $date );
		update_post_meta( $id, self::META_TIME, $time );
		update_post_meta( $id, self::META_NAME, $name );
		update_post_meta( $id, self::META_PHONE, $phone );
		update_post_meta( $id, self::META_EMAIL, $email );
		update_post_meta( $id, self::META_NOTE, $note );
		update_post_meta( $id, self::META_TOKEN, $token );
		update_post_meta( $id, '_sl_user_id', get_current_user_id() );

		$s       = SL_Settings::all();
		$deposit = ( 'yes' === $s['deposit_enabled'] ) ? (float) $s['deposit_amount'] : 0;

		if ( $deposit > 0 && function_exists( 'wc_create_order' ) ) {
			$order = self::create_deposit_order( $id, $deposit );
			if ( ! is_wp_error( $order ) ) {
				do_action( 'sl_appointment_created', $id );
				return array(
					'id'       => $id,
					'token'    => $token,
					'deposit'  => $deposit,
					'pay_url'  => $order->get_checkout_payment_url(),
					'status'   => 'sl-pending',
					'message'  => __( 'نوبت ثبت شد. برای نهایی‌شدن، بیعانه را پرداخت کنید.', 'salon-core' ),
				);
			}
		}

		do_action( 'sl_appointment_created', $id );
		return array(
			'id'      => $id,
			'token'   => $token,
			'deposit' => 0,
			'pay_url' => '',
			'status'  => 'sl-pending',
			'message' => __( 'درخواست نوبت شما ثبت شد و پس از تأیید سالن نهایی می‌شود.', 'salon-core' ),
		);
	}

	/**
	 * ساخت سفارش بیعانه.
	 *
	 * @param int   $appointment_id شناسهٔ نوبت.
	 * @param float $amount         مبلغ بیعانه.
	 * @return WC_Order|WP_Error
	 */
	public static function create_deposit_order( $appointment_id, $amount ) {
		if ( ! function_exists( 'wc_create_order' ) ) {
			return new WP_Error( 'wc', __( 'ووکامرس فعال نیست.', 'salon-core' ) );
		}
		$order = wc_create_order( array( 'customer_id' => get_current_user_id() ) );
		if ( is_wp_error( $order ) ) {
			return $order;
		}
		$fee = new WC_Order_Item_Fee();
		$fee->set_name( __( 'بیعانهٔ نوبت سالن', 'salon-core' ) );
		$fee->set_amount( $amount );
		$fee->set_total( $amount );
		$order->add_item( $fee );
		$order->set_created_via( 'salon-deposit' );
		$order->update_meta_data( '_sl_appointment_id', $appointment_id );
		$order->update_meta_data( '_sl_deposit_amount', $amount );
		$order->calculate_totals();
		$order->save();
		update_post_meta( $appointment_id, self::META_DEPOSIT_ORDER, $order->get_id() );
		return $order;
	}

	/**
	 * تأیید نوبت پس از پرداخت بیعانه.
	 *
	 * @param int $order_id شناسهٔ سفارش.
	 */
	public function confirm_on_paid( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$appt_id = (int) $order->get_meta( '_sl_appointment_id' );
		if ( ! $appt_id || get_post_meta( $appt_id, self::META_PAID, true ) ) {
			return;
		}
		update_post_meta( $appt_id, self::META_PAID, 'yes' );
		$post = get_post( $appt_id );
		if ( $post && 'sl-cancelled' !== $post->post_status ) {
			wp_update_post(
				array(
					'ID'          => $appt_id,
					'post_status' => 'sl-confirmed',
				)
			);
		}
	}

	/* ---------------------------------------------------------------------
	 * فرم و ایجکس
	 * ------------------------------------------------------------------ */

	/**
	 * ایجکس ساعت‌های آزاد.
	 */
	public function ajax_slots() {
		check_ajax_referer( 'sl_booking', 'nonce' );
		$date       = sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) );
		$service_id = absint( $_POST['service_id'] ?? 0 );
		$staff_id   = absint( $_POST['staff_id'] ?? 0 );
		$slots      = self::available_slots( $date, $service_id, $staff_id );
		wp_send_json_success( array( 'slots' => $slots ) );
	}

	/**
	 * ایجکس ثبت نوبت.
	 */
	public function ajax_book() {
		check_ajax_referer( 'sl_booking', 'nonce' );
		$data = array(
			'service_id' => absint( $_POST['service_id'] ?? 0 ),
			'staff_id'   => absint( $_POST['staff_id'] ?? 0 ),
			'date'       => sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ),
			'time'       => sanitize_text_field( wp_unslash( $_POST['time'] ?? '' ) ),
			'name'       => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'phone'      => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
			'email'      => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
			'note'       => sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ),
		);
		$result = self::create( $data );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( $result );
	}

	/**
	 * ثبت نوبت از فرم بدون جاوااسکریپت.
	 */
	public function handle_book_form() {
		check_admin_referer( 'sl_booking_form' );
		$data   = array(
			'service_id' => absint( $_POST['service_id'] ?? 0 ),
			'staff_id'   => absint( $_POST['staff_id'] ?? 0 ),
			'date'       => sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ),
			'time'       => sanitize_text_field( wp_unslash( $_POST['time'] ?? '' ) ),
			'name'       => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'phone'      => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
			'email'      => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
			'note'       => sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ),
		);
		$result = self::create( $data );
		$back   = wp_get_referer() ? wp_get_referer() : home_url( '/' );
		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( 'sl_error', rawurlencode( $result->get_error_message() ), $back ) );
			exit;
		}
		$args = array(
			'sl_booked' => $result['id'],
			'sl_token'  => $result['token'],
		);
		if ( ! empty( $result['pay_url'] ) ) {
			$args['sl_pay'] = rawurlencode( $result['pay_url'] );
		}
		wp_safe_redirect( add_query_arg( $args, $back ) );
		exit;
	}

	/**
	 * لغو نوبت.
	 */
	public function handle_cancel() {
		$id    = absint( $_REQUEST['appointment'] ?? 0 );
		$token = sanitize_text_field( wp_unslash( $_REQUEST['token'] ?? '' ) );
		$post  = $id ? get_post( $id ) : null;
		$back  = wp_get_referer() ? wp_get_referer() : home_url( '/' );
		if ( ! $post || SL_CPT::APPOINTMENT !== $post->post_type ) {
			wp_safe_redirect( add_query_arg( 'sl_cancel', 'notfound', $back ) );
			exit;
		}
		$stored = (string) get_post_meta( $id, self::META_TOKEN, true );
		$owner  = (int) get_post_meta( $id, '_sl_user_id', true );
		$allowed = ( $token && hash_equals( $stored, $token ) ) || ( is_user_logged_in() && get_current_user_id() === $owner ) || current_user_can( 'edit_post', $id );
		if ( ! $allowed ) {
			wp_safe_redirect( add_query_arg( 'sl_cancel', 'denied', $back ) );
			exit;
		}
		if ( ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'sl_cancel_' . $id ) ) {
			wp_safe_redirect( add_query_arg( 'sl_cancel', 'nonce', $back ) );
			exit;
		}
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => 'sl-cancelled',
			)
		);
		wp_safe_redirect( add_query_arg( 'sl_cancel', 'ok', $back ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * شورت‌کدها
	 * ------------------------------------------------------------------ */

	/**
	 * شورت‌کد فرم نوبت‌دهی.
	 *
	 * @return string
	 */
	public function shortcode_booking() {
		wp_enqueue_style( 'salon-core' );
		wp_enqueue_script( 'salon-core' );

		$services = self::service_ids();
		$staff    = self::staff_ids();
		$s        = SL_Settings::all();
		$deposit  = ( 'yes' === $s['deposit_enabled'] ) ? (float) $s['deposit_amount'] : 0;
		$today    = current_time( 'Y-m-d' );

		ob_start();
		?>
		<div class="sl-booking" id="sl-booking">
			<?php if ( isset( $_GET['sl_error'] ) ) : ?>
				<p class="sl-alert sl-alert--error"><?php echo esc_html( wp_unslash( $_GET['sl_error'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></p>
			<?php endif; ?>
			<?php if ( isset( $_GET['sl_booked'] ) ) : ?>
				<div class="sl-alert sl-alert--ok">
					<p><?php esc_html_e( 'درخواست نوبت شما ثبت شد. کد پیگیری:', 'salon-core' ); ?> <strong><?php echo absint( $_GET['sl_booked'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></strong></p>
					<?php if ( ! empty( $_GET['sl_pay'] ) ) : ?>
						<p><a class="sl-btn sl-btn--primary" href="<?php echo esc_url( rawurldecode( wp_unslash( $_GET['sl_pay'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>"><?php esc_html_e( 'پرداخت بیعانه', 'salon-core' ); ?></a></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<form class="sl-booking__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-ajax="1">
				<input type="hidden" name="action" value="sl_book">
				<?php wp_nonce_field( 'sl_booking_form' ); ?>
				<input type="hidden" name="time" value="">

				<div class="sl-field">
					<label for="sl-service"><?php esc_html_e( '۱. انتخاب خدمت', 'salon-core' ); ?></label>
					<select id="sl-service" name="service_id" required>
						<option value=""><?php esc_html_e( 'یک خدمت انتخاب کنید', 'salon-core' ); ?></option>
						<?php foreach ( $services as $sid ) : $svc = self::service( $sid ); ?>
							<option value="<?php echo esc_attr( $sid ); ?>" data-duration="<?php echo esc_attr( $svc['duration'] ); ?>">
								<?php echo esc_html( $svc['title'] ); ?>
								<?php if ( $svc['price'] > 0 ) : ?> — <?php echo esc_html( number_format_i18n( $svc['price'] ) ); ?> <?php esc_html_e( 'تومان', 'salon-core' ); ?><?php endif; ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="sl-field">
					<label for="sl-staff"><?php esc_html_e( '۲. انتخاب کارمند', 'salon-core' ); ?></label>
					<select id="sl-staff" name="staff_id">
						<option value="0"><?php esc_html_e( 'اولین کارمند آزاد', 'salon-core' ); ?></option>
						<?php foreach ( $staff as $sid ) : ?>
							<option value="<?php echo esc_attr( $sid ); ?>"><?php echo esc_html( get_the_title( $sid ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="sl-field">
					<label for="sl-date"><?php esc_html_e( '۳. انتخاب تاریخ', 'salon-core' ); ?></label>
					<input type="date" id="sl-date" name="date" min="<?php echo esc_attr( $today ); ?>" required>
				</div>

				<div class="sl-field sl-field--wide">
					<label><?php esc_html_e( '۴. انتخاب ساعت آزاد', 'salon-core' ); ?></label>
					<div class="sl-slots" id="sl-slots"><p class="sl-slots__hint"><?php esc_html_e( 'ابتدا خدمت، کارمند و تاریخ را انتخاب کنید.', 'salon-core' ); ?></p></div>
				</div>

				<div class="sl-field">
					<label for="sl-name"><?php esc_html_e( 'نام و نام خانوادگی', 'salon-core' ); ?></label>
					<input type="text" id="sl-name" name="name" required>
				</div>
				<div class="sl-field">
					<label for="sl-phone"><?php esc_html_e( 'شمارهٔ تماس', 'salon-core' ); ?></label>
					<input type="tel" id="sl-phone" name="phone" inputmode="numeric" required>
				</div>
				<div class="sl-field sl-field--wide">
					<label for="sl-note"><?php esc_html_e( 'توضیح (اختیاری)', 'salon-core' ); ?></label>
					<textarea id="sl-note" name="note" rows="2"></textarea>
				</div>

				<div class="sl-field sl-field--wide sl-field--submit">
					<?php if ( $deposit > 0 ) : ?>
						<p class="sl-deposit"><?php echo esc_html( sprintf( __( 'بیعانه: %s تومان (پس از تأیید، به‌صورت علی‌الحساب از مبلغ خدمت کم می‌شود).', 'salon-core' ), number_format_i18n( $deposit ) ) ); ?></p>
					<?php endif; ?>
					<button type="submit" class="sl-btn sl-btn--primary sl-btn--lg"><?php esc_html_e( 'ثبت نوبت', 'salon-core' ); ?></button>
				</div>
			</form>
			<div class="sl-booking__result" id="sl-booking-result" hidden></div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * شورت‌کد پیگیری/لغو نوبت.
	 *
	 * @return string
	 */
	public function shortcode_track() {
		wp_enqueue_style( 'salon-core' );
		$notice = isset( $_GET['sl_cancel'] ) ? sanitize_text_field( wp_unslash( $_GET['sl_cancel'] ) ) : '';
		$key    = absint( $_GET['ref'] ?? 0 );
		$token  = sanitize_text_field( wp_unslash( $_GET['token'] ?? '' ) );
		ob_start();
		?>
		<div class="sl-track">
			<?php if ( 'ok' === $notice ) : ?>
				<p class="sl-alert sl-alert--ok"><?php esc_html_e( 'نوبت شما لغو شد.', 'salon-core' ); ?></p>
			<?php elseif ( 'denied' === $notice || 'nonce' === $notice ) : ?>
				<p class="sl-alert sl-alert--error"><?php esc_html_e( 'امکان لغو این نوبت وجود ندارد.', 'salon-core' ); ?></p>
			<?php elseif ( 'notfound' === $notice ) : ?>
				<p class="sl-alert sl-alert--error"><?php esc_html_e( 'نوبتی با این کد پیدا نشد.', 'salon-core' ); ?></p>
			<?php endif; ?>

			<form method="get" class="sl-track__form">
				<div class="sl-field">
					<label for="sl-ref"><?php esc_html_e( 'کد پیگیری نوبت', 'salon-core' ); ?></label>
					<input type="text" id="sl-ref" name="ref" value="<?php echo esc_attr( $key ? $key : '' ); ?>" required>
				</div>
				<div class="sl-field">
					<label for="sl-ref-token"><?php esc_html_e( 'کد امنیتی (لینک پیگیری)', 'salon-core' ); ?></label>
					<input type="text" id="sl-ref-token" name="token" value="<?php echo esc_attr( $token ); ?>">
				</div>
				<button class="sl-btn" type="submit"><?php esc_html_e( 'پیگیری', 'salon-core' ); ?></button>
			</form>

			<?php
			if ( $key ) :
				$post = get_post( $key );
				if ( $post && SL_CPT::APPOINTMENT === $post->post_type ) :
					$stored = (string) get_post_meta( $key, self::META_TOKEN, true );
					if ( $token && hash_equals( $stored, $token ) ) :
						$svc   = self::service( (int) get_post_meta( $key, self::META_SERVICE, true ) );
						$staff = (int) get_post_meta( $key, self::META_STAFF, true );
						?>
						<div class="sl-track__card">
							<h3><?php esc_html_e( 'نوبت شما', 'salon-core' ); ?></h3>
							<ul>
								<li><?php esc_html_e( 'خدمت:', 'salon-core' ); ?> <?php echo esc_html( $svc['title'] ); ?></li>
								<li><?php esc_html_e( 'کارمند:', 'salon-core' ); ?> <?php echo esc_html( $staff ? get_the_title( $staff ) : '-' ); ?></li>
								<li><?php esc_html_e( 'تاریخ و ساعت:', 'salon-core' ); ?> <?php echo esc_html( get_post_meta( $key, self::META_DATE, true ) . ' - ' . get_post_meta( $key, self::META_TIME, true ) ); ?></li>
								<li><?php esc_html_e( 'وضعیت:', 'salon-core' ); ?> <?php echo esc_html( SL_CPT::status_label( str_replace( 'sl-', '', $post->post_status ) ) ); ?></li>
							</ul>
							<?php if ( 'sl-cancelled' !== $post->post_status ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="sl_cancel">
									<input type="hidden" name="appointment" value="<?php echo esc_attr( $key ); ?>">
									<input type="hidden" name="token" value="<?php echo esc_attr( $token ); ?>">
									<?php wp_nonce_field( 'sl_cancel_' . $key ); ?>
									<button class="sl-btn sl-btn--danger" type="submit"><?php esc_html_e( 'لغو نوبت', 'salon-core' ); ?></button>
								</form>
							<?php endif; ?>
						</div>
						<?php
					else :
						echo '<p class="sl-alert sl-alert--error">' . esc_html__( 'کد امنیتی درست نیست.', 'salon-core' ) . '</p>';
					endif;
				endif;
			endif;
			?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * شورت‌کد فهرست خدمات.
	 *
	 * @return string
	 */
	public function shortcode_services() {
		$ids = self::service_ids();
		$book = get_page_by_path( 'booking' );
		$book_u = $book ? get_permalink( $book->ID ) : home_url( '/booking/' );
		ob_start();
		?>
		<div class="sl-services-grid">
			<?php foreach ( $ids as $sid ) : $svc = self::service( $sid ); ?>
				<?php
				$img = get_the_post_thumbnail_url( $sid, 'large' );
				if ( ! $img ) {
					$img = self::fallback_service_image( $svc['title'] );
				}
				?>
				<article class="sl-service-card">
					<a class="sl-service-card__media" href="<?php echo esc_url( $book_u ); ?>">
						<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $svc['title'] ); ?>" loading="lazy">
						<?php if ( $svc['duration'] ) : ?><span class="sl-service-card__time"><?php echo esc_html( $svc['duration'] ); ?> <?php esc_html_e( 'دقیقه', 'salon-core' ); ?></span><?php endif; ?>
					</a>
					<div class="sl-service-card__body">
						<h3 class="sl-service-card__title"><?php echo esc_html( $svc['title'] ); ?></h3>
						<?php if ( $svc['desc'] ) : ?><p class="sl-service-card__desc"><?php echo esc_html( $svc['desc'] ); ?></p><?php endif; ?>
						<div class="sl-service-card__meta">
							<?php if ( $svc['price'] > 0 ) : ?><strong class="sl-service-card__price"><?php echo esc_html( number_format_i18n( $svc['price'] ) ); ?> <small><?php esc_html_e( 'تومان', 'salon-core' ); ?></small></strong><?php endif; ?>
							<a class="salon-btn salon-btn--primary sl-service-card__cta" href="<?php echo esc_url( $book_u ); ?>"><?php esc_html_e( 'رزرو نوبت', 'salon-core' ); ?></a>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * تصویر پیش‌فرض کارت خدمت، وقتی عکس اختصاصی ندارد.
	 *
	 * @param string $title عنوان خدمت.
	 * @return string
	 */
	public static function fallback_service_image( $title ) {
		$img = 'hero.jpg';
		if ( false !== mb_strpos( $title, 'میکاپ' ) || false !== mb_strpos( $title, 'مژه' ) || false !== mb_strpos( $title, 'ابرو' ) ) {
			$img = 'makeup.jpg';
		} elseif ( false !== mb_strpos( $title, 'ناخن' ) ) {
			$img = 'nails.jpg';
		}
		return get_theme_file_uri( 'assets/img/' . $img );
	}

	/**
	 * شورت‌کد معرفی کارمندان.
	 *
	 * @return string
	 */
	public function shortcode_staff() {
		$ids = self::staff_ids();
		ob_start();
		?>
		<div class="sl-staff-grid">
			<?php foreach ( $ids as $sid ) : $role = get_post_meta( $sid, '_sl_staff_role', true ); ?>
				<article class="sl-staff-card">
					<div class="sl-staff-card__media">
						<?php if ( has_post_thumbnail( $sid ) ) : ?>
							<?php echo get_the_post_thumbnail( $sid, 'medium' ); ?>
						<?php else : ?>
							<span class="sl-staff-card__initials"><?php echo esc_html( mb_substr( get_the_title( $sid ), 0, 1 ) ); ?></span>
						<?php endif; ?>
					</div>
					<h3><?php echo esc_html( get_the_title( $sid ) ); ?></h3>
					<?php if ( $role ) : ?><p class="sl-staff-card__role"><?php echo esc_html( $role ); ?></p><?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
