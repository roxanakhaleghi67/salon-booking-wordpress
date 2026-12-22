<?php
/**
 * درگاه پرداخت از کیف پول.
 *
 * @package Salon_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس درگاه کیف پول.
 */
class SL_Gateway_Wallet extends WC_Payment_Gateway {

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->id                 = 'sl_wallet';
		$this->method_title       = __( 'کیف پول سالن', 'salon-core' );
		$this->method_description = __( 'پرداخت از موجودی کیف پول. اگر موجودی کافی نباشد، ابتدا کیف پول را شارژ کنید.', 'salon-core' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * فیلدهای تنظیمات.
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => __( 'فعال‌سازی', 'salon-core' ),
				'type'    => 'checkbox',
				'label'   => __( 'فعال کردن پرداخت از کیف پول', 'salon-core' ),
				'default' => 'yes',
			),
			'title'       => array(
				'title'   => __( 'عنوان نمایشی', 'salon-core' ),
				'type'    => 'text',
				'default' => __( 'پرداخت از کیف پول', 'salon-core' ),
			),
			'description' => array(
				'title'   => __( 'توضیح برای مشتری', 'salon-core' ),
				'type'    => 'textarea',
				'default' => __( 'مبلغ از موجودی کیف پول شما کسر می‌شود.', 'salon-core' ),
			),
		);
	}

	/**
	 * بررسی امکان استفاده.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		return parent::is_available();
	}

	/**
	 * پردازش پرداخت.
	 *
	 * @param int $order_id شناسه.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wc_add_notice( __( 'سفارش یافت نشد.', 'salon-core' ), 'error' );
			return array( 'result' => 'failure' );
		}
		$user_id = get_current_user_id();
		$balance = SL_Wallet::balance( $user_id );
		$total   = (float) $order->get_total();

		if ( $balance < $total ) {
			wc_add_notice(
				sprintf(
					/* translators: 1: balance, 2: total */
					__( 'موجودی کیف پول کافی نیست. موجودی شما %1$s تومان و مبلغ سفارش %2$s تومان است.', 'salon-core' ),
					number_format_i18n( $balance ),
					number_format_i18n( $total )
				),
				'error'
			);
			return array( 'result' => 'failure' );
		}

		SL_Wallet::adjust( $user_id, -$total, sprintf( __( 'پرداخت سفارش #%s', 'salon-core' ), $order->get_order_number() ) );
		$order->add_order_note( sprintf( __( 'پرداخت از کیف پول: %s تومان.', 'salon-core' ), number_format_i18n( $total ) ) );
		$order->payment_complete( 'WALLET-' . $order_id );
		if ( WC()->cart ) {
			WC()->cart->empty_cart();
		}
		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}
}
