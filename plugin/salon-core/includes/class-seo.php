<?php
/**
 * سئو و داده ساخت‌یافته (اسکیمای سالن، خدمات و محصولات).
 *
 * @package Salon_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس سئو.
 */
class SL_SEO {

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'schema' ), 20 );
	}

	/**
	 * چاپ JSON-LD.
	 */
	public function schema() {
		$s      = SL_Settings::all();
		$colors = SL_Settings::colors();
		$graph  = array();

		$graph[] = array(
			'@type'       => 'BeautySalon',
			'@id'         => home_url( '/#salon' ),
			'name'        => $s['brand_name'],
			'url'         => home_url( '/' ),
			'telephone'   => $s['phone'],
			'image'       => SL_PWA::icon_url( 'icon-512.png' ),
			'priceRange'  => '$$',
			'address'     => array(
				'@type'         => 'PostalAddress',
				'streetAddress' => $s['address'],
				'addressCountry' => 'IR',
			),
			'openingHoursSpecification' => array(
				array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ),
					'opens'     => $s['open_time'],
					'closes'    => $s['close_time'],
				),
			),
		);

		if ( is_singular( SL_CPT::SERVICE ) ) {
			$id  = get_the_ID();
			$svc = SL_Appointments::service( $id );
			$graph[] = array(
				'@type'       => 'Service',
				'name'        => $svc['title'],
				'description' => wp_strip_all_tags( get_the_excerpt( $id ) ),
				'provider'    => array( '@id' => home_url( '/#salon' ) ),
				'offers'      => array(
					'@type'         => 'Offer',
					'price'         => $svc['price'],
					'priceCurrency' => 'IRT',
				),
			);
		}

		if ( function_exists( 'is_product' ) && is_product() ) {
			$product = wc_get_product( get_the_ID() );
			if ( $product ) {
				$graph[] = array(
					'@type'       => 'Product',
					'name'        => $product->get_name(),
					'description' => wp_strip_all_tags( $product->get_short_description() ),
					'sku'         => $product->get_sku(),
					'image'       => wp_get_attachment_url( $product->get_image_id() ) ?: '',
					'offers'      => array(
						'@type'         => 'Offer',
						'price'         => $product->get_price(),
						'priceCurrency' => 'IRT',
						'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
						'url'           => get_permalink(),
					),
				);
			}
		}

		echo '<script type="application/ld+json">' . wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			)
		) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
