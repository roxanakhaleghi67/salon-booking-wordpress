<?php
/**
 * پنل مدیریت سالن: خدمات، کارمندان، نوبت‌ها، کیف پول، تنظیمات و محتوای قابل ویرایش.
 *
 * @package Salon_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس مدیریت.
 */
class SL_Admin {

	const CAP = 'manage_woocommerce';

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'meta_boxes' ) );
		add_action( 'save_post_' . SL_CPT::SERVICE, array( $this, 'save_service' ) );
		add_action( 'save_post_' . SL_CPT::STAFF, array( $this, 'save_staff' ) );
		add_action( 'add_meta_boxes', array( $this, 'appointment_box' ) );
		add_action( 'admin_post_sl_save_settings', array( $this, 'save_settings' ) );
		add_action( 'admin_post_sl_run_seed', array( $this, 'run_seed' ) );
		add_action( 'admin_post_sl_appt_status', array( $this, 'appt_status' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );

		add_filter( 'manage_' . SL_CPT::APPOINTMENT . '_posts_columns', array( $this, 'appt_columns' ) );
		add_action( 'manage_' . SL_CPT::APPOINTMENT . '_posts_custom_column', array( $this, 'appt_column_content' ), 10, 2 );
		add_filter( 'manage_' . SL_CPT::SERVICE . '_posts_columns', array( $this, 'service_columns' ) );
		add_action( 'manage_' . SL_CPT::SERVICE . '_posts_custom_column', array( $this, 'service_column_content' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'notices' ) );
	}

	/**
	 * منو.
	 */
	public function menu() {
		add_menu_page(
			__( 'سالن زیبایی رزگلد', 'salon-core' ),
			__( 'سالن زیبایی', 'salon-core' ),
			self::CAP,
			'salon-panel',
			array( $this, 'dashboard_page' ),
			'dashicons-heart',
			26
		);
		add_submenu_page( 'salon-panel', __( 'داشبورد', 'salon-core' ), __( 'داشبورد', 'salon-core' ), self::CAP, 'salon-panel', array( $this, 'dashboard_page' ) );
		add_submenu_page( 'salon-panel', __( 'نوبت‌ها', 'salon-core' ), __( 'نوبت‌ها', 'salon-core' ), self::CAP, 'edit.php?post_type=' . SL_CPT::APPOINTMENT );
		add_submenu_page( 'salon-panel', __( 'خدمات', 'salon-core' ), __( 'خدمات', 'salon-core' ), self::CAP, 'edit.php?post_type=' . SL_CPT::SERVICE );
		add_submenu_page( 'salon-panel', __( 'کارمندان', 'salon-core' ), __( 'کارمندان', 'salon-core' ), self::CAP, 'edit.php?post_type=' . SL_CPT::STAFF );
		add_submenu_page( 'salon-panel', __( 'محصولات', 'salon-core' ), __( 'محصولات', 'salon-core' ), self::CAP, 'edit.php?post_type=product' );
		$orders_slug = 'edit.php?post_type=shop_order';
		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			$orders_slug = 'admin.php?page=wc-orders';
		}
		add_submenu_page( 'salon-panel', __( 'سفارش‌ها', 'salon-core' ), __( 'سفارش‌ها', 'salon-core' ), self::CAP, $orders_slug );
		add_submenu_page( 'salon-panel', __( 'کیف پول کاربران', 'salon-core' ), __( 'کیف پول', 'salon-core' ), self::CAP, 'salon-wallet', array( $this, 'wallet_page' ) );
		add_submenu_page( 'salon-panel', __( 'تنظیمات سالن', 'salon-core' ), __( 'تنظیمات سالن', 'salon-core' ), self::CAP, 'salon-settings', array( $this, 'settings_page' ) );
	}

	/**
	 * دارایی‌های پنل.
	 *
	 * @param string $hook صفحهٔ جاری.
	 */
	public function assets( $hook ) {
		wp_enqueue_style( 'salon-core', SL_CORE_URI . 'assets/salon-core.css', array(), SL_CORE_VERSION );
		// پالت انتخابی را روی متغیرهای رنگ پنل اعمال کن تا پنل هم‌رنگ سایت باشد.
		$inline = SL_Settings::css_variables();
		if ( $inline ) {
			wp_add_inline_style( 'salon-core', wp_strip_all_tags( $inline ) );
		}
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// کتابخانهٔ رسانه و انتخاب‌گر رنگ فقط در صفحهٔ تنظیمات لازم‌اند؛ روی بقیهٔ صفحه‌ها بار نمی‌شوند تا پنل سبک بماند.
		if ( 'salon-settings' === $page ) {
			wp_enqueue_media();
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );
			wp_add_inline_script(
				'wp-color-picker',
				"jQuery(function($){ if($.fn.wpColorPicker){ $('.sl-color-field').wpColorPicker(); } });"
			);
		}
	}

	/**
	 * اعلان‌ها.
	 */
	public function notices() {
		if ( ! isset( $_GET['sl_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$msg = sanitize_key( wp_unslash( $_GET['sl_msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$map = array(
			'settings' => array( 'success', __( 'تنظیمات سالن ذخیره شد.', 'salon-core' ) ),
			'seeded'   => array( 'success', __( 'دادهٔ نمونه با موفقیت ساخته شد.', 'salon-core' ) ),
			'status'   => array( 'success', __( 'وضعیت نوبت به‌روزرسانی شد.', 'salon-core' ) ),
			'balance'  => array( 'success', __( 'موجودی کیف پول تغییر کرد.', 'salon-core' ) ),
		);
		if ( isset( $map[ $msg ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $map[ $msg ][0] ), esc_html( $map[ $msg ][1] ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * داشبورد
	 * ------------------------------------------------------------------ */

	/**
	 * صفحهٔ داشبورد.
	 */
	public function dashboard_page() {
		$today = current_time( 'Y-m-d' );
		$today_appts = get_posts(
			array(
				'post_type'   => SL_CPT::APPOINTMENT,
				'post_status' => array( 'sl-pending', 'sl-confirmed', 'sl-done' ),
				'numberposts' => -1,
				'meta_query'  => array(
					array(
						'key'   => SL_Appointments::META_DATE,
						'value' => $today,
					),
				),
			)
		);
		// مرتب‌سازی در PHP (بدون JOIN سنگین روی متا) چون تعداد نوبت‌های یک روز کم است.
		usort(
			$today_appts,
			function ( $a, $b ) {
				return strcmp(
					(string) get_post_meta( $a->ID, SL_Appointments::META_TIME, true ),
					(string) get_post_meta( $b->ID, SL_Appointments::META_TIME, true )
				);
			}
		);
		$counts = SL_Demo_Importer::counts();
		?>
		<div class="wrap sl-admin">
			<h1><?php esc_html_e( 'سالن زیبایی رزگلد', 'salon-core' ); ?></h1>
			<p><?php esc_html_e( 'نمای کلی امروز و میان‌برهای مدیریت سالن.', 'salon-core' ); ?></p>

			<div class="sl-cards">
				<div class="sl-card"><span><?php esc_html_e( 'نوبت‌های امروز', 'salon-core' ); ?></span><strong><?php echo count( $today_appts ); ?></strong></div>
				<div class="sl-card"><span><?php esc_html_e( 'خدمات', 'salon-core' ); ?></span><strong><?php echo (int) $counts['services']; ?></strong></div>
				<div class="sl-card"><span><?php esc_html_e( 'کارمندان', 'salon-core' ); ?></span><strong><?php echo (int) $counts['staff']; ?></strong></div>
				<div class="sl-card"><span><?php esc_html_e( 'محصولات', 'salon-core' ); ?></span><strong><?php echo (int) $counts['products']; ?></strong></div>
			</div>

			<h2><?php esc_html_e( 'نوبت‌های امروز', 'salon-core' ); ?></h2>
			<?php if ( empty( $today_appts ) ) : ?>
				<p><?php esc_html_e( 'امروز نوبتی ثبت نشده است.', 'salon-core' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'ساعت', 'salon-core' ); ?></th>
							<th><?php esc_html_e( 'مشتری', 'salon-core' ); ?></th>
							<th><?php esc_html_e( 'خدمت', 'salon-core' ); ?></th>
							<th><?php esc_html_e( 'کارمند', 'salon-core' ); ?></th>
							<th><?php esc_html_e( 'وضعیت', 'salon-core' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $today_appts as $appt ) : ?>
							<tr>
								<td><?php echo esc_html( get_post_meta( $appt->ID, SL_Appointments::META_TIME, true ) ); ?></td>
								<td><?php echo esc_html( get_post_meta( $appt->ID, SL_Appointments::META_NAME, true ) ); ?></td>
								<td><?php echo esc_html( get_the_title( (int) get_post_meta( $appt->ID, SL_Appointments::META_SERVICE, true ) ) ); ?></td>
								<td><?php echo esc_html( get_the_title( (int) get_post_meta( $appt->ID, SL_Appointments::META_STAFF, true ) ) ); ?></td>
								<td><?php echo esc_html( SL_CPT::status_label( str_replace( 'sl-', '', $appt->post_status ) ) ); ?></td>
								<td><a href="<?php echo esc_url( get_edit_post_link( $appt->ID ) ); ?>"><?php esc_html_e( 'ویرایش', 'salon-core' ); ?></a></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<h2><?php esc_html_e( 'راه‌اندازی سریع', 'salon-core' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="sl_run_seed">
				<?php wp_nonce_field( 'sl_run_seed' ); ?>
				<p>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'ساخت/تکمیل دادهٔ نمونه', 'salon-core' ); ?></button>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=salon-settings' ) ); ?>"><?php esc_html_e( 'تنظیمات سالن', 'salon-core' ); ?></a>
					<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'مشاهدهٔ سایت', 'salon-core' ); ?></a>
				</p>
			</form>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * کیف پول
	 * ------------------------------------------------------------------ */

	/**
	 * صفحهٔ کیف پول.
	 */
	public function wallet_page() {
		$users = get_users( array( 'number' => 200, 'orderby' => 'display_name' ) );
		?>
		<div class="wrap sl-admin">
			<h1><?php esc_html_e( 'کیف پول کاربران', 'salon-core' ); ?></h1>
			<p><?php esc_html_e( 'موجودی هر کاربر را می‌توانید دستی اصلاح کنید.', 'salon-core' ); ?></p>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'کاربر', 'salon-core' ); ?></th>
						<th><?php esc_html_e( 'ایمیل', 'salon-core' ); ?></th>
						<th><?php esc_html_e( 'موجودی (تومان)', 'salon-core' ); ?></th>
						<th><?php esc_html_e( 'اصلاح موجودی', 'salon-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $users as $user ) : ?>
						<tr>
							<td><?php echo esc_html( $user->display_name ); ?></td>
							<td><?php echo esc_html( $user->user_email ); ?></td>
							<td><?php echo esc_html( number_format_i18n( SL_Wallet::balance( $user->ID ) ) ); ?></td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="sl_save_balance">
									<input type="hidden" name="user_id" value="<?php echo esc_attr( $user->ID ); ?>">
									<?php wp_nonce_field( 'sl_save_balance_' . $user->ID ); ?>
									<input type="number" name="balance" value="<?php echo esc_attr( SL_Wallet::balance( $user->ID ) ); ?>" step="1000">
									<button class="button" type="submit"><?php esc_html_e( 'ذخیره', 'salon-core' ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * تنظیمات
	 * ------------------------------------------------------------------ */

	/**
	 * صفحهٔ تنظیمات.
	 */
	public function settings_page() {
		$s        = SL_Settings::all();
		$palettes = SL_Settings::palettes();
		$logo     = (int) $s['logo_id'];
		?>
		<div class="wrap sl-admin sl-settings">
			<h1><?php esc_html_e( 'تنظیمات سالن', 'salon-core' ); ?></h1>
			<p><?php esc_html_e( 'همهٔ محتوا، لوگو، نام اپلیکیشن و رنگ‌بندی از همین‌جا قابل تغییر است.', 'salon-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="sl_save_settings">
				<?php wp_nonce_field( 'sl_save_settings' ); ?>

				<h2><?php esc_html_e( 'برند و اپلیکیشن', 'salon-core' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><label for="sl-brand"><?php esc_html_e( 'نام سالن', 'salon-core' ); ?></label></th>
						<td><input type="text" id="sl-brand" name="brand_name" class="regular-text" value="<?php echo esc_attr( $s['brand_name'] ); ?>"></td>
					</tr>
					<tr>
						<th><label for="sl-app-name"><?php esc_html_e( 'نام اپلیکیشن', 'salon-core' ); ?></label></th>
						<td><input type="text" id="sl-app-name" name="app_name" class="regular-text" value="<?php echo esc_attr( $s['app_name'] ); ?>">
						<p class="description"><?php esc_html_e( 'روی صفحهٔ اصلی گوشی و در نوار بالای اپلیکیشن نمایش داده می‌شود.', 'salon-core' ); ?></p></td>
					</tr>
					<tr>
						<th><label><?php esc_html_e( 'لوگو', 'salon-core' ); ?></label></th>
						<td>
							<input type="hidden" id="sl-logo-id" name="logo_id" value="<?php echo esc_attr( $logo ); ?>">
							<div id="sl-logo-preview"><?php if ( $logo ) { echo wp_get_attachment_image( $logo, 'medium' ); } ?></div>
							<button type="button" class="button" id="sl-logo-pick"><?php esc_html_e( 'انتخاب/تغییر لوگو', 'salon-core' ); ?></button>
							<button type="button" class="button" id="sl-logo-clear"><?php esc_html_e( 'حذف', 'salon-core' ); ?></button>
						</td>
					</tr>
					<tr>
						<th><label for="sl-palette"><?php esc_html_e( 'رنگ‌بندی', 'salon-core' ); ?></label></th>
						<td>
							<select id="sl-palette" name="palette">
								<?php foreach ( $palettes as $key => $pal ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $s['palette'], $key ); ?>><?php echo esc_html( $pal['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'پالت دلخواه را انتخاب کنید؛ با یک انتخاب، رنگ هدر، دکمه، فوکوس، قیمت و آیکون‌ها عوض می‌شود و پایهٔ طلایی براق در همه حفظ می‌ماند.', 'salon-core' ); ?></p>
						</td>
					</tr>
				</table>

				<?php
				$custom = SL_Settings::get( 'custom_colors', array() );
				if ( ! is_array( $custom ) ) {
					$custom = array();
				}
				$color_fields = array(
					'primary'  => __( 'رنگ اصلی', 'salon-core' ),
					'deep'     => __( 'رنگ تیره (هدر و متن‌های تأکیدی)', 'salon-core' ),
					'accent'   => __( 'رنگ مکمل', 'salon-core' ),
					'soft'     => __( 'پس‌زمینهٔ ملایم', 'salon-core' ),
					'cta'      => __( 'رنگ دکمه‌ها', 'salon-core' ),
					'cta_text' => __( 'رنگ متن دکمه‌ها', 'salon-core' ),
				);
				?>
				<h2><?php esc_html_e( 'سفارشی‌سازی رنگ‌ها', 'salon-core' ); ?></h2>
				<p class="description"><?php esc_html_e( 'پالت بالا را انتخاب کنید؛ اگر خواستید رنگی با پالت فرق کند، همین‌جا انتخابش کنید. هر فیلد را خالی بگذارید تا همان رنگ پالت به‌کار برود.', 'salon-core' ); ?></p>
				<table class="form-table">
					<?php foreach ( $color_fields as $key => $label ) : ?>
						<tr>
							<th><label for="sl-color-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td>
								<input type="text" id="sl-color-<?php echo esc_attr( $key ); ?>" class="sl-color-field" name="custom_colors[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( isset( $custom[ $key ] ) ? $custom[ $key ] : '' ); ?>">
								<p class="description"><?php esc_html_e( 'خالی = رنگ پالت انتخابی', 'salon-core' ); ?></p>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<p><button type="button" class="button" id="sl-colors-reset"><?php esc_html_e( 'پاک‌کردن رنگ‌های سفارشی (بازگشت به پالت)', 'salon-core' ); ?></button></p>

				<h2><?php esc_html_e( 'محتوای صفحهٔ اصلی و تماس', 'salon-core' ); ?></h2>
				<table class="form-table">
					<tr><th><label for="sl-announce"><?php esc_html_e( 'نوار اعلان بالای سایت', 'salon-core' ); ?></label></th>
						<td><input type="text" id="sl-announce" name="announcement" class="large-text" value="<?php echo esc_attr( $s['announcement'] ); ?>"></td></tr>
					<tr><th><label for="sl-hero-title"><?php esc_html_e( 'عنوان هیرو', 'salon-core' ); ?></label></th>
						<td><input type="text" id="sl-hero-title" name="hero_title" class="large-text" value="<?php echo esc_attr( $s['hero_title'] ); ?>"></td></tr>
					<tr><th><label for="sl-hero-text"><?php esc_html_e( 'متن هیرو', 'salon-core' ); ?></label></th>
						<td><textarea id="sl-hero-text" name="hero_text" class="large-text" rows="3"><?php echo esc_textarea( $s['hero_text'] ); ?></textarea></td></tr>
					<tr><th><label for="sl-hero-cta"><?php esc_html_e( 'متن دکمهٔ هیرو', 'salon-core' ); ?></label></th>
						<td><input type="text" id="sl-hero-cta" name="hero_cta" value="<?php echo esc_attr( $s['hero_cta'] ); ?>"></td></tr>
					<tr><th><label for="sl-phone"><?php esc_html_e( 'تلفن', 'salon-core' ); ?></label></th>
						<td><input type="text" id="sl-phone" name="phone" value="<?php echo esc_attr( $s['phone'] ); ?>"></td></tr>
					<tr><th><label for="sl-address"><?php esc_html_e( 'نشانی', 'salon-core' ); ?></label></th>
						<td><input type="text" id="sl-address" name="address" class="large-text" value="<?php echo esc_attr( $s['address'] ); ?>"></td></tr>
					<tr><th><label for="sl-instagram"><?php esc_html_e( 'اینستاگرام', 'salon-core' ); ?></label></th>
						<td><input type="url" id="sl-instagram" name="instagram" class="regular-text" value="<?php echo esc_attr( $s['instagram'] ); ?>"></td></tr>
					<tr><th><label for="sl-whatsapp"><?php esc_html_e( 'واتساپ (شمارهٔ بین‌المللی)', 'salon-core' ); ?></label></th>
						<td><input type="text" id="sl-whatsapp" name="whatsapp" class="regular-text" value="<?php echo esc_attr( $s['whatsapp'] ); ?>"></td></tr>
				</table>

				<h2><?php esc_html_e( 'ساعت کاری و نوبت‌دهی', 'salon-core' ); ?></h2>
				<table class="form-table">
					<tr><th><label for="sl-open"><?php esc_html_e( 'ساعت شروع', 'salon-core' ); ?></label></th>
						<td><input type="time" id="sl-open" name="open_time" value="<?php echo esc_attr( $s['open_time'] ); ?>"></td></tr>
					<tr><th><label for="sl-close"><?php esc_html_e( 'ساعت پایان', 'salon-core' ); ?></label></th>
						<td><input type="time" id="sl-close" name="close_time" value="<?php echo esc_attr( $s['close_time'] ); ?>"></td></tr>
					<tr><th><label for="sl-interval"><?php esc_html_e( 'فاصلهٔ نوبت‌ها (دقیقه)', 'salon-core' ); ?></label></th>
						<td><input type="number" id="sl-interval" name="slot_interval" min="10" step="5" value="<?php echo esc_attr( $s['slot_interval'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'روزهای کاری', 'salon-core' ); ?></th>
						<td>
							<?php
							$days = array( 6 => 'شنبه', 0 => 'یکشنبه', 1 => 'دوشنبه', 2 => 'سه‌شنبه', 3 => 'چهارشنبه', 4 => 'پنجشنبه', 5 => 'جمعه' );
							$work = array_map( 'intval', (array) $s['work_days'] );
							foreach ( $days as $num => $label ) :
								?>
								<label style="margin-inline-end:12px"><input type="checkbox" name="work_days[]" value="<?php echo esc_attr( $num ); ?>" <?php checked( in_array( $num, $work, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
							<?php endforeach; ?>
						</td></tr>
					<tr><th><?php esc_html_e( 'بیعانه', 'salon-core' ); ?></th>
						<td>
							<label><input type="checkbox" name="deposit_enabled" value="yes" <?php checked( 'yes', $s['deposit_enabled'] ); ?>> <?php esc_html_e( 'دریافت بیعانه هنگام رزرو', 'salon-core' ); ?></label><br>
							<label><?php esc_html_e( 'مبلغ بیعانه (تومان):', 'salon-core' ); ?> <input type="number" name="deposit_amount" min="0" step="10000" value="<?php echo esc_attr( $s['deposit_amount'] ); ?>"></label>
						</td></tr>
				</table>

				<?php submit_button( __( 'ذخیرهٔ تنظیمات', 'salon-core' ) ); ?>
			</form>
		</div>
		<script>
		jQuery(function ($) {
			$('#sl-logo-pick').on('click', function (e) {
				e.preventDefault();
				var frame = wp.media({ title: 'انتخاب لوگو', multiple: false });
				frame.on('select', function () {
					var att = frame.state().get('selection').first().toJSON();
					$('#sl-logo-id').val(att.id);
					$('#sl-logo-preview').html('<img src="' + (att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url) + '" style="max-width:160px;display:block">');
				});
				frame.open();
			});
			$('#sl-logo-clear').on('click', function (e) {
				e.preventDefault();
				$('#sl-logo-id').val('0');
				$('#sl-logo-preview').empty();
			});
			$('#sl-colors-reset').on('click', function (e) {
				e.preventDefault();
				$('.sl-color-field').val('').trigger('change');
			});
		});
		</script>
		<?php
	}

	/**
	 * ذخیرهٔ تنظیمات.
	 */
	public function save_settings() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'salon-core' ) );
		}
		check_admin_referer( 'sl_save_settings' );

		$text  = array( 'brand_name', 'app_name', 'palette', 'hero_title', 'hero_cta', 'phone', 'address', 'open_time', 'close_time', 'announcement' );
		$data  = array();
		foreach ( $text as $key ) {
			$data[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) );
		}
		$data['hero_text'] = sanitize_textarea_field( wp_unslash( $_POST['hero_text'] ?? '' ) );
		$data['instagram'] = esc_url_raw( wp_unslash( $_POST['instagram'] ?? '' ) );
		$data['whatsapp']  = sanitize_text_field( wp_unslash( $_POST['whatsapp'] ?? '' ) );
		$data['logo_id']   = absint( $_POST['logo_id'] ?? 0 );
		$data['slot_interval'] = max( 10, absint( $_POST['slot_interval'] ?? 30 ) );
		$data['work_days']     = isset( $_POST['work_days'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['work_days'] ) ) : array();
		$data['deposit_enabled'] = isset( $_POST['deposit_enabled'] ) ? 'yes' : 'no';
		$data['deposit_amount']  = (float) preg_replace( '/[^0-9.]/', '', wp_unslash( $_POST['deposit_amount'] ?? '0' ) );

		// رنگ‌های سفارشی: فقط هگز معتبر ذخیره می‌شود؛ خالی یا نامعتبر = همان پالت.
		$posted_colors = isset( $_POST['custom_colors'] ) ? (array) wp_unslash( $_POST['custom_colors'] ) : array();
		$custom_colors = array();
		foreach ( SL_Settings::custom_keys() as $color_key ) {
			$value = isset( $posted_colors[ $color_key ] ) ? sanitize_hex_color( (string) $posted_colors[ $color_key ] ) : '';
			$custom_colors[ $color_key ] = $value ? $value : '';
		}
		$data['custom_colors'] = $custom_colors;

		$all = array_merge( SL_Settings::all(), $data );
		update_option( SL_Settings::OPTION, $all );
		SL_PWA::install_icons();

		wp_safe_redirect( add_query_arg( 'sl_msg', 'settings', admin_url( 'admin.php?page=salon-settings' ) ) );
		exit;
	}

	/**
	 * اجرای دادهٔ نمونه.
	 */
	public function run_seed() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'دسترسی ندارید.', 'salon-core' ) );
		}
		check_admin_referer( 'sl_run_seed' );
		SL_Demo_Importer::create_pages();
		SL_Demo_Importer::seed_services();
		SL_Demo_Importer::seed_staff();
		SL_Demo_Importer::seed_products();
		SL_Demo_Importer::polish_store();
		SL_Demo_Importer::seed_menus();
		SL_PWA::install_icons();
		wp_safe_redirect( add_query_arg( 'sl_msg', 'seeded', admin_url( 'admin.php?page=salon-panel' ) ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * جعبه‌های متا
	 * ------------------------------------------------------------------ */

	/**
	 * ثبت جعبه‌های متا.
	 */
	public function meta_boxes() {
		add_meta_box( 'sl_service_meta', __( 'جزئیات خدمت', 'salon-core' ), array( $this, 'service_box' ), SL_CPT::SERVICE, 'normal', 'high' );
		add_meta_box( 'sl_staff_meta', __( 'جزئیات کارمند', 'salon-core' ), array( $this, 'staff_box' ), SL_CPT::STAFF, 'normal', 'high' );
	}

	/**
	 * جعبهٔ خدمت.
	 *
	 * @param WP_Post $post نوشته.
	 */
	public function service_box( $post ) {
		wp_nonce_field( 'sl_save_service', 'sl_service_nonce' );
		$price    = get_post_meta( $post->ID, '_sl_price', true );
		$duration = get_post_meta( $post->ID, '_sl_duration', true );
		$short    = get_post_meta( $post->ID, '_sl_short', true );
		?>
		<p><label><strong><?php esc_html_e( 'قیمت (تومان)', 'salon-core' ); ?></strong><br>
			<input type="number" name="sl_price" min="0" step="1000" value="<?php echo esc_attr( $price ); ?>" class="regular-text"></label></p>
		<p><label><strong><?php esc_html_e( 'مدت (دقیقه)', 'salon-core' ); ?></strong><br>
			<input type="number" name="sl_duration" min="5" step="5" value="<?php echo esc_attr( $duration ? $duration : 30 ); ?>" class="regular-text"></label></p>
		<p><label><strong><?php esc_html_e( 'توضیح کوتاه', 'salon-core' ); ?></strong><br>
			<textarea name="sl_short" rows="2" class="large-text"><?php echo esc_textarea( $short ); ?></textarea></label></p>
		<?php
	}

	/**
	 * جعبهٔ کارمند.
	 *
	 * @param WP_Post $post نوشته.
	 */
	public function staff_box( $post ) {
		wp_nonce_field( 'sl_save_staff', 'sl_staff_nonce' );
		$role   = get_post_meta( $post->ID, '_sl_staff_role', true );
		$active = get_post_meta( $post->ID, '_sl_staff_active', true );
		$days   = get_post_meta( $post->ID, '_sl_staff_days', true );
		$days   = is_array( $days ) ? array_map( 'intval', $days ) : array( 0, 1, 2, 3, 4, 5, 6 );
		$serv   = get_post_meta( $post->ID, '_sl_staff_services', true );
		$serv   = is_array( $serv ) ? array_map( 'intval', $serv ) : array();
		$day_labels = array( 6 => 'شنبه', 0 => 'یکشنبه', 1 => 'دوشنبه', 2 => 'سه‌شنبه', 3 => 'چهارشنبه', 4 => 'پنجشنبه', 5 => 'جمعه' );
		?>
		<p><label><strong><?php esc_html_e( 'تخصص', 'salon-core' ); ?></strong><br>
			<input type="text" name="sl_staff_role" class="large-text" value="<?php echo esc_attr( $role ); ?>"></label></p>
		<p><label><input type="checkbox" name="sl_staff_active" value="yes" <?php checked( 'no' !== $active ); ?>> <?php esc_html_e( 'فعال (آمادهٔ نوبت‌دهی)', 'salon-core' ); ?></label></p>
		<p><strong><?php esc_html_e( 'روزهای حضور', 'salon-core' ); ?></strong><br>
			<?php foreach ( $day_labels as $num => $label ) : ?>
				<label style="margin-inline-end:10px"><input type="checkbox" name="sl_staff_days[]" value="<?php echo esc_attr( $num ); ?>" <?php checked( in_array( $num, $days, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
			<?php endforeach; ?>
		</p>
		<p><strong><?php esc_html_e( 'خدمات قابل ارائه (خالی = همهٔ خدمات)', 'salon-core' ); ?></strong><br>
			<?php foreach ( SL_Appointments::service_ids() as $sid ) : ?>
				<label style="display:block"><input type="checkbox" name="sl_staff_services[]" value="<?php echo esc_attr( $sid ); ?>" <?php checked( in_array( (int) $sid, $serv, true ) ); ?>> <?php echo esc_html( get_the_title( $sid ) ); ?></label>
			<?php endforeach; ?>
		</p>
		<?php
	}

	/**
	 * ذخیرهٔ خدمت.
	 *
	 * @param int $post_id شناسه.
	 */
	public function save_service( $post_id ) {
		if ( ! isset( $_POST['sl_service_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sl_service_nonce'] ) ), 'sl_save_service' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_sl_price', (float) preg_replace( '/[^0-9.]/', '', wp_unslash( $_POST['sl_price'] ?? '0' ) ) );
		update_post_meta( $post_id, '_sl_duration', max( 5, absint( $_POST['sl_duration'] ?? 30 ) ) );
		update_post_meta( $post_id, '_sl_short', sanitize_textarea_field( wp_unslash( $_POST['sl_short'] ?? '' ) ) );
	}

	/**
	 * ذخیرهٔ کارمند.
	 *
	 * @param int $post_id شناسه.
	 */
	public function save_staff( $post_id ) {
		if ( ! isset( $_POST['sl_staff_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sl_staff_nonce'] ) ), 'sl_save_staff' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_sl_staff_role', sanitize_text_field( wp_unslash( $_POST['sl_staff_role'] ?? '' ) ) );
		update_post_meta( $post_id, '_sl_staff_active', isset( $_POST['sl_staff_active'] ) ? 'yes' : 'no' );
		update_post_meta( $post_id, '_sl_staff_days', isset( $_POST['sl_staff_days'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['sl_staff_days'] ) ) : array() );
		update_post_meta( $post_id, '_sl_staff_services', isset( $_POST['sl_staff_services'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['sl_staff_services'] ) ) : array() );
	}

	/**
	 * جعبهٔ نوبت.
	 */
	public function appointment_box() {
		add_meta_box( 'sl_appt_details', __( 'جزئیات نوبت', 'salon-core' ), array( $this, 'appointment_box_html' ), SL_CPT::APPOINTMENT, 'normal', 'high' );
	}

	/**
	 * محتوای جعبهٔ نوبت.
	 *
	 * @param WP_Post $post نوبت.
	 */
	public function appointment_box_html( $post ) {
		$rows = array(
			__( 'مشتری', 'salon-core' )      => get_post_meta( $post->ID, SL_Appointments::META_NAME, true ),
			__( 'تلفن', 'salon-core' )       => get_post_meta( $post->ID, SL_Appointments::META_PHONE, true ),
			__( 'ایمیل', 'salon-core' )      => get_post_meta( $post->ID, SL_Appointments::META_EMAIL, true ),
			__( 'خدمت', 'salon-core' )       => get_the_title( (int) get_post_meta( $post->ID, SL_Appointments::META_SERVICE, true ) ),
			__( 'کارمند', 'salon-core' )     => get_the_title( (int) get_post_meta( $post->ID, SL_Appointments::META_STAFF, true ) ),
			__( 'تاریخ', 'salon-core' )      => get_post_meta( $post->ID, SL_Appointments::META_DATE, true ),
			__( 'ساعت', 'salon-core' )       => get_post_meta( $post->ID, SL_Appointments::META_TIME, true ),
			__( 'توضیح', 'salon-core' )      => get_post_meta( $post->ID, SL_Appointments::META_NOTE, true ),
			__( 'بیعانه پرداخت‌شده', 'salon-core' ) => get_post_meta( $post->ID, SL_Appointments::META_PAID, true ) ? 'بله' : 'خیر',
		);
		echo '<table class="widefat striped">';
		foreach ( $rows as $label => $value ) {
			echo '<tr><th style="width:160px">' . esc_html( $label ) . '</th><td>' . esc_html( (string) $value ) . '</td></tr>';
		}
		echo '</table>';
		echo '<p><strong>' . esc_html__( 'تغییر وضعیت:', 'salon-core' ) . '</strong></p><p>';
		$current = str_replace( 'sl-', '', $post->post_status );
		foreach ( SL_CPT::appointment_statuses() as $slug => $label ) {
			$url = wp_nonce_url(
				admin_url( 'admin-post.php?action=sl_appt_status&appointment=' . $post->ID . '&status=' . $slug ),
				'sl_appt_status_' . $post->ID
			);
			$style = $slug === $current ? 'button-primary' : 'button';
			printf( ' <a class="%s" href="%s">%s</a> ', esc_attr( $style ), esc_url( $url ), esc_html( $label ) );
		}
		echo '</p>';

		if ( get_post_meta( $post->ID, SL_Appointments::META_DEPOSIT_ORDER, true ) ) {
			$order_id = (int) get_post_meta( $post->ID, SL_Appointments::META_DEPOSIT_ORDER, true );
			$order    = wc_get_order( $order_id );
			if ( $order ) {
				echo '<p>' . esc_html__( 'سفارش بیعانه:', 'salon-core' ) . ' ';
				echo '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . ' — ' . esc_html( $order->get_status() ) . '</a></p>';
			}
		}
	}

	/**
	 * تغییر وضعیت نوبت.
	 */
	public function appt_status() {
		$appt_id = absint( $_GET['appointment'] ?? 0 );
		$status  = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) );
		if ( ! current_user_can( 'edit_post', $appt_id ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'sl_appt_status_' . $appt_id ) ) {
			wp_die( esc_html__( 'درخواست نامعتبر.', 'salon-core' ) );
		}
		if ( isset( SL_CPT::appointment_statuses()[ $status ] ) ) {
			wp_update_post(
				array(
					'ID'          => $appt_id,
					'post_status' => 'sl-' . $status,
				)
			);
		}
		wp_safe_redirect( add_query_arg( 'sl_msg', 'status', admin_url( 'post.php?post=' . $appt_id . '&action=edit' ) ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * ستون‌های فهرست
	 * ------------------------------------------------------------------ */

	/**
	 * ستون‌های نوبت.
	 *
	 * @param array $columns ستون‌ها.
	 * @return array
	 */
	public function appt_columns( $columns ) {
		return array(
			'cb'        => $columns['cb'],
			'title'     => __( 'مشتری', 'salon-core' ),
			'sl_date'   => __( 'تاریخ', 'salon-core' ),
			'sl_time'   => __( 'ساعت', 'salon-core' ),
			'sl_service'=> __( 'خدمت', 'salon-core' ),
			'sl_staff'  => __( 'کارمند', 'salon-core' ),
			'date'      => __( 'ثبت', 'salon-core' ),
		);
	}

	/**
	 * محتوای ستون نوبت.
	 *
	 * @param string $column  ستون.
	 * @param int    $post_id شناسه.
	 */
	public function appt_column_content( $column, $post_id ) {
		switch ( $column ) {
			case 'sl_date':
				echo esc_html( get_post_meta( $post_id, SL_Appointments::META_DATE, true ) );
				break;
			case 'sl_time':
				echo esc_html( get_post_meta( $post_id, SL_Appointments::META_TIME, true ) );
				break;
			case 'sl_service':
				echo esc_html( get_the_title( (int) get_post_meta( $post_id, SL_Appointments::META_SERVICE, true ) ) );
				break;
			case 'sl_staff':
				echo esc_html( get_the_title( (int) get_post_meta( $post_id, SL_Appointments::META_STAFF, true ) ) );
				break;
		}
	}

	/**
	 * ستون‌های خدمت.
	 *
	 * @param array $columns ستون‌ها.
	 * @return array
	 */
	public function service_columns( $columns ) {
		$columns['sl_price']    = __( 'قیمت', 'salon-core' );
		$columns['sl_duration'] = __( 'مدت', 'salon-core' );
		return $columns;
	}

	/**
	 * محتوای ستون خدمت.
	 *
	 * @param string $column  ستون.
	 * @param int    $post_id شناسه.
	 */
	public function service_column_content( $column, $post_id ) {
		if ( 'sl_price' === $column ) {
			echo esc_html( number_format_i18n( (float) get_post_meta( $post_id, '_sl_price', true ) ) );
		} elseif ( 'sl_duration' === $column ) {
			echo esc_html( (int) get_post_meta( $post_id, '_sl_duration', true ) ) . ' ' . esc_html__( 'دقیقه', 'salon-core' );
		}
	}
}

/**
 * ذخیرهٔ موجودی کیف پول از پنل.
 */
function sl_admin_handle_balance() {
	$user_id = absint( $_POST['user_id'] ?? 0 );
	if ( ! current_user_can( SL_Admin::CAP ) || ! $user_id ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'salon-core' ) );
	}
	check_admin_referer( 'sl_save_balance_' . $user_id );
	update_user_meta( $user_id, SL_Wallet::META_BALANCE, (float) preg_replace( '/[^0-9.]/', '', wp_unslash( $_POST['balance'] ?? '0' ) ) );
	wp_safe_redirect( add_query_arg( 'sl_msg', 'balance', admin_url( 'admin.php?page=salon-wallet' ) ) );
	exit;
}
add_action( 'admin_post_sl_save_balance', 'sl_admin_handle_balance' );
