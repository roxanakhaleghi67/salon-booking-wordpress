<?php
/**
 * دادهٔ نمونه و آماده‌سازی فروشگاه: صفحه‌ها، خدمات، کارمندان و محصولات.
 *
 * @package Salon_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس واردکنندهٔ داده.
 */
class SL_Demo_Importer {

	/**
	 * ثبت دستور WP-CLI.
	 */
	public static function register_cli() {
		WP_CLI::add_command(
			'salon seed',
			static function () {
				self::create_pages();
				self::seed_services();
				self::seed_staff();
				self::seed_products();
				self::polish_store();
				self::seed_menus();
				WP_CLI::success( 'دادهٔ نمونهٔ سالن ساخته شد.' );
			}
		);
	}

	/**
	 * ساخت صفحه‌های لازم.
	 */
	public static function create_pages() {
		$pages = array(
			'salon-home'   => array( 'title' => 'خانه', 'content' => '' ),
			'services'     => array( 'title' => 'خدمات', 'content' => '[salon_services]' ),
			'booking'      => array( 'title' => 'نوبت آنلاین', 'content' => '[salon_booking]' ),
			'track'        => array( 'title' => 'پیگیری نوبت', 'content' => '[salon_track]' ),
			'wallet'       => array( 'title' => 'کیف پول', 'content' => '[salon_wallet]' ),
			'team'         => array( 'title' => 'تیم ما', 'content' => '[salon_staff]' ),
			'about'        => array( 'title' => 'دربارهٔ ما', 'content' => 'سالن زیبایی رزگلد با تیمی از متخصصان، خدمات زیبایی و مراقبت پوست را با بهترین لوازم آرایشی و بهداشتی ارائه می‌دهد.' ),
			'contact'      => array( 'title' => 'تماس با ما', 'content' => '' ),
		);

		$ids = array();
		foreach ( $pages as $slug => $data ) {
			$existing = get_page_by_path( $slug );
			if ( $existing ) {
				$ids[ $slug ] = $existing->ID;
				continue;
			}
			$ids[ $slug ] = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $data['title'],
					'post_name'    => $slug,
					'post_content' => $data['content'],
				)
			);
		}

		// صفحهٔ اصلی و وبلاگ.
		if ( isset( $ids['salon-home'] ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', (int) $ids['salon-home'] );
		}
		$blog = get_page_by_path( 'blog' );
		if ( ! $blog ) {
			$blog_id = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => 'مقالات',
					'post_name'   => 'blog',
				)
			);
			update_option( 'page_for_posts', (int) $blog_id );
		}

		// حذف صفحه‌های نمونهٔ وردپرس (در نصب فارسی، اسلاگ آن فارسی است).
		$sample = get_page_by_path( 'sample-page' );
		if ( ! $sample ) {
			$two = get_post( 2 );
			if ( $two && 'page' === $two->post_type ) {
				$sample = $two;
			}
		}
		if ( ! $sample ) {
			$all_pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => 20 ) );
			foreach ( $all_pages as $p ) {
				if ( false !== mb_strpos( $p->post_title, 'برگه نمونه' ) || false !== stripos( $p->post_title, 'Sample Page' ) ) {
					$sample = $p;
					break;
				}
			}
		}
		if ( $sample ) {
			wp_delete_post( $sample->ID, true );
		}
	}

	/**
	 * خدمات نمونه.
	 */
	public static function seed_services() {
		if ( get_posts( array( 'post_type' => SL_CPT::SERVICE, 'numberposts' => 1, 'fields' => 'ids' ) ) ) {
			return;
		}
		$services = array(
			array( 'اصلاح و کوتاهی مو', 350000, 60, 'کوتاهی و مدل‌دهی مو با مشاورهٔ رایگان' ),
			array( 'رنگ و مش مو', 900000, 120, 'رنگ مو با مواد باکیفیت و بدون آسیب' ),
			array( 'میکاپ عروس', 3500000, 180, 'میکاپ حرفه‌ای عروس همراه با مشاورهٔ چهره' ),
			array( 'میکاپ مجلسی', 1200000, 90, 'میکاپ مهمانی با ماندگاری بالا' ),
			array( 'پاکسازی پوست', 600000, 45, 'پاکسازی و آبرسانی پوست صورت' ),
			array( 'اکستنشن مژه', 800000, 90, 'اکستنشن مژهٔ کلاسیک و والیوم' ),
			array( 'میکروبلیدینگ ابرو', 1500000, 120, 'طراحی و اصلاح دائمی ابرو' ),
			array( 'ماه‌های ناخن', 350000, 60, 'کاشت و طراحی ناخن با ژل' ),
		);
		foreach ( $services as $i => $row ) {
			$id = wp_insert_post(
				array(
					'post_type'    => SL_CPT::SERVICE,
					'post_status'  => 'publish',
					'post_title'   => $row[0],
					'post_content' => $row[3],
					'post_excerpt' => $row[3],
					'menu_order'   => $i,
				)
			);
			if ( $id ) {
				update_post_meta( $id, '_sl_price', (float) $row[1] );
				update_post_meta( $id, '_sl_duration', (int) $row[2] );
				update_post_meta( $id, '_sl_short', $row[3] );
			}
		}
	}

	/**
	 * کارمندان نمونه.
	 */
	public static function seed_staff() {
		if ( get_posts( array( 'post_type' => SL_CPT::STAFF, 'numberposts' => 1, 'fields' => 'ids' ) ) ) {
			return;
		}
		$staff = array(
			array( 'رزا', 'مدیر سالن و متخصص میکاپ' ),
			array( 'سارا', 'متخصص رنگ و مش' ),
			array( 'نگین', 'متخصص پوست و ناخن' ),
			array( 'هستی', 'متخصص اکستنشن و ابرو' ),
		);
		foreach ( $staff as $i => $row ) {
			$id = wp_insert_post(
				array(
					'post_type'    => SL_CPT::STAFF,
					'post_status'  => 'publish',
					'post_title'   => $row[0],
					'post_content' => $row[1],
					'menu_order'   => $i,
				)
			);
			if ( $id ) {
				update_post_meta( $id, '_sl_staff_role', $row[1] );
				update_post_meta( $id, '_sl_staff_active', 'yes' );
				update_post_meta( $id, '_sl_staff_days', array( 0, 1, 2, 3, 4, 5, 6 ) );
			}
		}
	}

	/**
	 * محصولات نمونه.
	 */
	public static function seed_products() {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return;
		}
		$existing = wc_get_products( array( 'limit' => 1, 'return' => 'ids' ) );
		if ( ! empty( $existing ) ) {
			return;
		}

		$cats = array(
			'آرایش صورت'     => 'makeup-face',
			'مراقبت پوست'    => 'skin-care',
			'مراقبت مو'      => 'hair-care',
			'عطر و ادکلن'    => 'perfume',
		);
		$term_ids = array();
		foreach ( $cats as $name => $slug ) {
			$term = term_exists( $slug, 'product_cat' );
			if ( ! $term ) {
				$term = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
			}
			if ( ! is_wp_error( $term ) ) {
				$term_ids[ $slug ] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
			}
		}

		$products = array(
			array( 'کرم پودر پوشش‌دهنده', 480000, 'makeup-face', 'کرم پودر با پوشش طبیعی و ماندگاری بالا' ),
			array( 'رژ لب مات', 210000, 'makeup-face', 'رژ لب مات و مخملی با رنگ‌های متنوع' ),
			array( 'ریمل حجم‌دهنده', 260000, 'makeup-face', 'ریمل حجم‌دهنده و بلندکنندهٔ مژه' ),
			array( 'کرم آبرسان صورت', 320000, 'skin-care', 'آبرسان قوی مناسب پوست خشک' ),
			array( 'ضدآفتاب SPF50', 295000, 'skin-care', 'کرم ضدآفتاب بدون چربی مناسب زیر میکاپ' ),
			array( 'سرم ویتامین C', 420000, 'skin-care', 'سرم روشن‌کننده و آنتی‌اکسیدان' ),
			array( 'شامپو تقویت‌کنندهٔ مو', 180000, 'hair-care', 'شامپو بدون سولفات برای موی رنگ‌شده' ),
			array( 'ماسک موی آبرسان', 240000, 'hair-care', 'ماسک ترمیم‌کنندهٔ موی آسیب‌دیده' ),
			array( 'روغن آرگان خالص', 350000, 'hair-care', 'روغن آرگان برای درخشندگی و تقویت مو' ),
			array( 'عطر زنانهٔ گلی', 650000, 'perfume', 'عطر گلی و ملایم با ماندگاری بالا' ),
		);

		foreach ( $products as $i => $row ) {
			$product = new WC_Product_Simple();
			$product->set_name( $row[0] );
			$product->set_regular_price( (string) $row[1] );
			$product->set_price( (string) $row[1] );
			$product->set_short_description( $row[3] );
			$product->set_description( $row[3] );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'visible' );
			$product->set_stock_status( 'instock' );
			$product->set_manage_stock( false );
			if ( isset( $term_ids[ $row[2] ] ) ) {
				$product->set_category_ids( array( $term_ids[ $row[2] ] ) );
			}
			$product->set_sku( 'SL-' . ( 101 + $i ) );
			$id = $product->save();
			if ( $id ) {
				$img = self::make_placeholder_image( $row[0], $id );
				if ( $img ) {
					set_post_thumbnail( $id, $img );
				}
			}
		}
	}

	/**
	 * ساخت تصویر نمونهٔ گرادیانی با GD.
	 *
	 * @param string $title عنوان.
	 * @param int    $seed  دانهٔ رنگ.
	 * @return int|false شناسهٔ پیوست.
	 */
	protected static function make_placeholder_image( $title, $seed = 0 ) {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			return false;
		}
		$size   = 600;
		$colors = SL_Settings::colors();
		$palettes = array(
			array( $colors['soft'], $colors['primary'] ),
			array( $colors['primary'], $colors['deep'] ),
			array( $colors['accent'], $colors['deep'] ),
		);
		$pair = $palettes[ $seed % count( $palettes ) ];
		$c1   = self::rgb( $pair[0] );
		$c2   = self::rgb( $pair[1] );

		$img = imagecreatetruecolor( $size, $size );
		for ( $y = 0; $y < $size; $y++ ) {
			$t = $y / $size;
			$r = (int) ( $c1[0] + ( $c2[0] - $c1[0] ) * $t );
			$g = (int) ( $c1[1] + ( $c2[1] - $c1[1] ) * $t );
			$b = (int) ( $c1[2] + ( $c2[2] - $c1[2] ) * $t );
			$line = imagecolorallocate( $img, $r, $g, $b );
			imageline( $img, 0, $y, $size, $y, $line );
		}
		$white = imagecolorallocate( $img, 255, 255, 255 );
		imagesetthickness( $img, 6 );
		imageellipse( $img, $size / 2, $size / 2, $size * 0.5, $size * 0.5, $white );

		$tmp  = wp_tempnam( 'salon-img.png' );
		imagepng( $img, $tmp );
		imagedestroy( $img );

		$upload = wp_upload_bits( 'salon-' . sanitize_title( $title ) . '.png', null, file_get_contents( $tmp ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! empty( $upload['error'] ) ) {
			return false;
		}
		$attachment = array(
			'post_mime_type' => 'image/png',
			'post_title'     => $title,
			'post_status'    => 'inherit',
		);
		$attach_id = wp_insert_attachment( $attachment, $upload['file'] );
		if ( is_wp_error( $attach_id ) ) {
			return false;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$meta = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
		wp_update_attachment_metadata( $attach_id, $meta );
		return $attach_id;
	}

	/**
	 * تبدیل هگز به آرایهٔ RGB.
	 *
	 * @param string $hex رنگ.
	 * @return int[]
	 */
	protected static function rgb( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		return array(
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
		);
	}

	/**
	 * آماده‌سازی فروشگاه.
	 */
	public static function polish_store() {
		// خاموش‌کردن حالت «به‌زودی».
		update_option( 'woocommerce_coming_soon', 'no' );
		update_option( 'woocommerce_store_pages_only', 'no' );

		// واحد پول تومان.
		update_option( 'woocommerce_currency', 'IRT' );

		// صفحه‌های ووکامرس.
		$shop = get_page_by_path( 'shop' );
		if ( ! $shop ) {
			$shop_id = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => 'فروشگاه',
					'post_name'   => 'shop',
				)
			);
			update_option( 'woocommerce_shop_page_id', (int) $shop_id );
		}

		// گزینه‌های فروشگاه.
		update_option( 'woocommerce_calc_taxes', 'no' );
		update_option( 'woocommerce_enable_guest_checkout', 'yes' );
		update_option( 'woocommerce_enable_review_rating', 'yes' );
		update_option( 'woocommerce_enable_ajax_add_to_cart', 'yes' );
		update_option( 'woocommerce_cart_redirect_after_add', 'no' );
		update_option( 'woocommerce_weight_unit', 'kg' );
		update_option( 'woocommerce_dimension_unit', 'cm' );

		// مشخصات فروشنده.
		update_option( 'woocommerce_store_address', SL_Settings::get( 'address' ) );
		update_option( 'woocommerce_store_city', 'تهران' );
		update_option( 'woocommerce_default_country', 'IR:THR' );

		// پیوندهای یکتا.
		global $wp_rewrite;
		if ( $wp_rewrite ) {
			update_option( 'permalink_structure', '/%postname%/' );
		}

		// حذف نمایش «فروشگاه در حال ساخت» و متن‌های انگلیسی پیش‌فرض قالب.
		update_option( 'blogdescription', 'سالن زیبایی و فروشگاه لوازم آرایشی و بهداشتی' );

		self::remove_default_content();
	}

	/**
	 * حذف نوشته، دیدگاه و دستهٔ نمونهٔ وردپرس.
	 */
	public static function remove_default_content() {
		// نوشتهٔ «سلام دنیا» (در نصب فارسی، اسلاگ آن درصدی است و با «hello-world» پیدا نمی‌شود).
		$hello = get_page_by_path( 'hello-world' );
		if ( ! $hello ) {
			$one = get_post( 1 );
			if ( $one && 'post' === $one->post_type ) {
				$hello = $one;
			}
		}
		if ( ! $hello ) {
			$recent = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 5 ) );
			foreach ( $recent as $candidate ) {
				if ( false !== mb_strpos( $candidate->post_title, 'سلام دنیا' ) || false !== stripos( $candidate->post_title, 'Hello world' ) ) {
					$hello = $candidate;
					break;
				}
			}
		}
		if ( $hello ) {
			wp_delete_post( $hello->ID, true );
		}

		// دیدگاه نمونهٔ وردپرس.
		$comments = get_comments( array( 'number' => 20, 'status' => 'any' ) );
		foreach ( $comments as $comment ) {
			$author = strtolower( (string) $comment->comment_author );
			$email  = strtolower( (string) $comment->comment_author_email );
			if ( false !== strpos( $author, 'wordpress' ) || false !== strpos( $email, 'wporg' ) || false !== strpos( $email, 'example.com' ) ) {
				wp_delete_comment( (int) $comment->comment_ID, true );
			}
		}

		// نام‌گذاری فارسی دستهٔ پیش‌فرض.
		$default = (int) get_option( 'default_category' );
		if ( $default ) {
			$term = get_term( $default, 'category' );
			if ( $term && ! is_wp_error( $term ) && 'uncategorized' === $term->slug ) {
				wp_update_term( $default, 'category', array( 'name' => 'عمومی', 'slug' => 'general' ) );
			}
		}
	}

	/**
	 * ساخت منوها.
	 */
	public static function seed_menus() {
		$menu_name = 'منوی اصلی سالن';
		$menu      = wp_get_nav_menu_object( $menu_name );
		if ( ! $menu ) {
			$menu_id = wp_create_nav_menu( $menu_name );
		} else {
			$menu_id = $menu->term_id;
		}
		if ( is_wp_error( $menu_id ) ) {
			return;
		}

		$items = array(
			array( 'خانه', 'salon-home' ),
			array( 'خدمات', 'services' ),
			array( 'نوبت آنلاین', 'booking' ),
			array( 'فروشگاه', 'shop' ),
			array( 'تیم ما', 'team' ),
			array( 'کیف پول', 'wallet' ),
			array( 'تماس با ما', 'contact' ),
		);
		$order = 1;
		foreach ( $items as $item ) {
			$page = get_page_by_path( $item[1] );
			if ( ! $page ) {
				continue;
			}
			if ( ! is_nav_menu_item( $page->ID ) ) {
				wp_update_nav_menu_item(
					$menu_id,
					0,
					array(
						'menu-item-title'     => $item[0],
						'menu-item-object'    => 'page',
						'menu-item-object-id' => $page->ID,
						'menu-item-type'      => 'post_type',
						'menu-item-status'    => 'publish',
						'menu-item-position'  => $order,
					)
				);
			}
			$order++;
		}
		$locations            = get_theme_mod( 'nav_menu_locations', array() );
		$locations['primary'] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	/**
	 * شمارش محتوا (برای گزارش تست).
	 *
	 * @return array
	 */
	public static function counts() {
		return array(
			'services'     => count( get_posts( array( 'post_type' => SL_CPT::SERVICE, 'numberposts' => -1, 'fields' => 'ids' ) ) ),
			'staff'        => count( get_posts( array( 'post_type' => SL_CPT::STAFF, 'numberposts' => -1, 'fields' => 'ids' ) ) ),
			'products'     => function_exists( 'wc_get_products' ) ? count( wc_get_products( array( 'limit' => -1, 'return' => 'ids' ) ) ) : 0,
			'pages'        => count( get_posts( array( 'post_type' => 'page', 'numberposts' => -1, 'fields' => 'ids' ) ) ),
		);
	}
}
