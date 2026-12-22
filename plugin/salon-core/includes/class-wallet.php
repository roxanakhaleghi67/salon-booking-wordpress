<?php
/**
 * کیف پول: شارژ، مانده حساب، پرداخت از موجودی و علی‌الحساب.
 *
 * @package Salon_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس کیف پول.
 */
class SL_Wallet {

	const META_BALANCE  = '_sl_wallet_balance';
	const META_TOPUP    = '_sl_wallet_topup';
	const META_USER     = '_sl_wallet_user';
	const META_CREDITED = '_sl_wallet_credited';
	const META_LOG      = '_sl_wallet_log';

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_shortcode( 'salon_wallet', array( $this, 'render_wallet' ) );
		add_shortcode( 'sl_wallet', array( $this, 'render_wallet' ) );
		add_action( 'admin_post_sl_wallet_topup', array( $this, 'handle_topup' ) );
		add_action( 'woocommerce_order_status_processing', array( $this, 'credit_on_paid' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'credit_on_paid' ) );
		add_action( 'show_user_profile', array( $this, 'user_balance_field' ) );
		add_action( 'edit_user_profile', array( $this, 'user_balance_field' ) );
		add_action( 'personal_options_update', array( $this, 'save_user_balance' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_user_balance' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * دارایی‌های کیف پول.
	 */
	public function assets() {
		wp_register_style( 'salon-core', SL_CORE_URI . 'assets/salon-core.css', array(), SL_CORE_VERSION );
	}

	/**
	 * موجودی کاربر.
	 *
	 * @param int $user_id شناسه.
	 * @return float
	 */
	public static function balance( $user_id = 0 ) {
		$user_id = $user_id ? $user_id : get_current_user_id();
		return (float) get_user_meta( $user_id, self::META_BALANCE, true );
	}

	/**
	 * تغییر موجودی.
	 *
	 * @param int   $user_id شناسه.
	 * @param float $amount  مبلغ (مثبت/منفی).
	 * @param string $reason دلیل.
	 * @return float
	 */
	public static function adjust( $user_id, $amount, $reason = '' ) {
		$new = self::balance( $user_id ) + (float) $amount;
		if ( $new < 0 ) {
			$new = 0;
		}
		update_user_meta( $user_id, self::META_BALANCE, $new );

		if ( $reason ) {
			$log = get_user_meta( $user_id, self::META_LOG, true );
			$log = is_array( $log ) ? $log : array();
			array_unshift(
				$log,
				array(
					'time'   => current_time( 'mysql' ),
					'amount' => (float) $amount,
					'balance'=> $new,
					'reason' => $reason,
				)
			);
			update_user_meta( $user_id, self::META_LOG, array_slice( $log, 0, 50 ) );
		}
		return $new;
	}

	/**
	 * نمایش کیف پول.
	 *
	 * @return string
	 */
	public function render_wallet() {
		wp_enqueue_style( 'salon-core' );
		if ( ! is_user_logged_in() ) {
			return '<div class="sl-wallet sl-wallet--guest"><p>' . esc_html__( 'برای استفاده از کیف پول ابتدا وارد حساب خود شوید.', 'salon-core' ) . '</p><p><a class="sl-btn sl-btn--primary" href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'ورود به حساب', 'salon-core' ) . '</a></p></div>';
		}
		$balance = self::balance();
		$notice  = isset( $_GET['sl_wallet'] ) ? sanitize_text_field( wp_unslash( $_GET['sl_wallet'] ) ) : '';
		ob_start();
		?>
		<div class="sl-wallet">
			<div class="sl-wallet__balance">
				<span><?php esc_html_e( 'موجودی کیف پول شما', 'salon-core' ); ?></span>
				<strong><?php echo esc_html( number_format_i18n( $balance ) ); ?> <?php esc_html_e( 'تومان', 'salon-core' ); ?></strong>
			</div>
			<?php if ( 'ok' === $notice ) : ?>
				<p class="sl-alert sl-alert--ok"><?php esc_html_e( 'کیف پول با موفقیت شارژ شد.', 'salon-core' ); ?></p>
			<?php elseif ( 'low' === $notice ) : ?>
				<p class="sl-alert sl-alert--error"><?php esc_html_e( 'حداقل مبلغ شارژ ۱۰٬۰۰۰ تومان است.', 'salon-core' ); ?></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sl-wallet__form">
				<input type="hidden" name="action" value="sl_wallet_topup">
				<?php wp_nonce_field( 'sl_wallet_topup' ); ?>
				<label for="sl-wallet-amount"><?php esc_html_e( 'مبلغ شارژ (تومان)', 'salon-core' ); ?></label>
				<input id="sl-wallet-amount" type="number" name="amount" min="10000" step="1000" value="200000" required>
				<button type="submit" class="sl-btn sl-btn--primary"><?php esc_html_e( 'شارژ کیف پول', 'salon-core' ); ?></button>
			</form>
			<p class="sl-wallet__hint"><?php esc_html_e( 'در چند مرحله و با هر کارت بانکی می‌توانید شارژ کنید. هنگام تسویه، «پرداخت از کیف پول» را انتخاب کنید. بیعانهٔ نوبت هم از همین کیف پول قابل پرداخت است.', 'salon-core' ); ?></p>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * ساخت سفارش شارژ.
	 */
	public function handle_topup() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}
		check_admin_referer( 'sl_wallet_topup' );
		$amount = isset( $_POST['amount'] ) ? (float) preg_replace( '/[^0-9.]/', '', wp_unslash( $_POST['amount'] ) ) : 0;
		$back   = wp_get_referer() ? wp_get_referer() : home_url( '/' );
		if ( $amount < 10000 ) {
			wp_safe_redirect( add_query_arg( 'sl_wallet', 'low', $back ) );
			exit;
		}
		$order = wc_create_order( array( 'customer_id' => get_current_user_id() ) );
		if ( is_wp_error( $order ) ) {
			wp_safe_redirect( add_query_arg( 'sl_wallet', 'error', $back ) );
			exit;
		}
		$fee = new WC_Order_Item_Fee();
		$fee->set_name( __( 'شارژ کیف پول', 'salon-core' ) );
		$fee->set_amount( $amount );
		$fee->set_total( $amount );
		$order->add_item( $fee );
		$order->set_created_via( 'salon-wallet' );
		$order->update_meta_data( self::META_TOPUP, $amount );
		$order->update_meta_data( self::META_USER, get_current_user_id() );
		$order->calculate_totals();
		$order->save();
		wp_safe_redirect( $order->get_checkout_payment_url() );
		exit;
	}

	/**
	 * شارژ پس از پرداخت.
	 *
	 * @param int $order_id شناسه.
	 */
	public function credit_on_paid( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$topup = (float) $order->get_meta( self::META_TOPUP );
		if ( $topup <= 0 || $order->get_meta( self::META_CREDITED ) ) {
			return;
		}
		$user_id = (int) $order->get_meta( self::META_USER );
		if ( ! $user_id ) {
			return;
		}
		self::adjust( $user_id, $topup, __( 'شارژ کیف پول', 'salon-core' ) );
		$order->update_meta_data( self::META_CREDITED, 'yes' );
		$order->add_order_note( sprintf( __( 'کیف پول کاربر به مبلغ %s تومان شارژ شد.', 'salon-core' ), number_format_i18n( $topup ) ) );
		$order->save();
	}

	/**
	 * نمایش موجودی در پروفایل.
	 *
	 * @param WP_User $user کاربر.
	 */
	public function user_balance_field( $user ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$log = get_user_meta( $user->ID, self::META_LOG, true );
		$log = is_array( $log ) ? array_slice( $log, 0, 10 ) : array();
		?>
		<h2><?php esc_html_e( 'کیف پول سالن', 'salon-core' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><label for="sl-wallet-balance"><?php esc_html_e( 'موجودی (تومان)', 'salon-core' ); ?></label></th>
				<td>
					<input type="number" name="sl_wallet_balance" id="sl-wallet-balance" value="<?php echo esc_attr( self::balance( $user->ID ) ); ?>" class="regular-text">
					<p class="description"><?php esc_html_e( 'می‌توانید موجودی را دستی اصلاح کنید.', 'salon-core' ); ?></p>
				</td>
			</tr>
			<?php if ( $log ) : ?>
			<tr>
				<th><?php esc_html_e( 'آخرین تراکنش‌ها', 'salon-core' ); ?></th>
				<td>
					<ul class="sl-wallet-log">
						<?php foreach ( $log as $row ) : ?>
							<li><?php echo esc_html( $row['time'] . ' — ' . number_format_i18n( (float) $row['amount'] ) . ' — ' . ( $row['reason'] ?? '' ) ); ?></li>
						<?php endforeach; ?>
					</ul>
				</td>
			</tr>
			<?php endif; ?>
		</table>
		<?php
	}

	/**
	 * ذخیرهٔ موجودی.
	 *
	 * @param int $user_id شناسه.
	 */
	public function save_user_balance( $user_id ) {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST['sl_wallet_balance'] ) ) {
			return;
		}
		update_user_meta( $user_id, self::META_BALANCE, (float) preg_replace( '/[^0-9.\-]/', '', wp_unslash( $_POST['sl_wallet_balance'] ) ) );
	}
}
