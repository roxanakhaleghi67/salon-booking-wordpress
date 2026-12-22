<?php
/**
 * صفحهٔ اصلی سالن زیبایی.
 *
 * اگر صفحهٔ اصلی با المنتور ساخته شده باشد، همان محتوا نمایش داده می‌شود؛ در غیر این صورت
 * صفحهٔ فرود طراح‌شدهٔ سالن با بخش‌های هیرو، خدمات، مزیت‌ها، تیم، فروشگاه و تماس.
 *
 * @package Salon_Beauty
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// اگر صفحهٔ اصلی با المنتور ساخته شده، محتوای آن را نشان بده (بدون فراخوانی API المنتور).
$salon_front_id = (int) get_queried_object_id();
if ( $salon_front_id && 'builder' === get_post_meta( $salon_front_id, '_elementor_edit_mode', true ) ) {
	get_header();
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	get_footer();
	return;
}

get_header();

$colors = salon_colors();
$logo   = (int) salon_setting( 'logo_id', 0 );
$brand  = salon_setting( 'brand_name', '' ) ?: get_bloginfo( 'name' );
$hero_t = salon_setting( 'hero_title', '' ) ?: 'زیبایی شما، تخصص ما';
$hero_x = salon_setting( 'hero_text', '' ) ?: 'نوبت آنلاین خدمات زیبایی بگیرید و لوازم آرایشی اصل را با ارسال سریع خریداری کنید.';
$hero_c = salon_setting( 'hero_cta', '' ) ?: 'رزرو نوبت';
$phone  = salon_setting( 'phone', '' );
$book   = get_page_by_path( 'booking' );
$book_u = $book ? get_permalink( $book->ID ) : home_url( '/booking/' );
$shop_u = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>

<main id="salon-home" class="salon-home">

	<section class="salon-hero">
		<div class="salon-wrap salon-hero__inner">
			<div class="salon-hero__text">
				<p class="salon-eyebrow"><?php esc_html_e( 'سالن زیبایی و مراقبت تخصصی', 'salon-beauty' ); ?></p>
				<h1><?php echo esc_html( $hero_t ); ?></h1>
				<p class="salon-hero__lead"><?php echo esc_html( $hero_x ); ?></p>
				<div class="salon-hero__actions">
					<a class="salon-btn salon-btn--primary" href="<?php echo esc_url( $book_u ); ?>"><?php echo esc_html( $hero_c ); ?></a>
					<a class="salon-btn salon-btn--outline" href="<?php echo esc_url( $shop_u ); ?>"><?php esc_html_e( 'مشاهدهٔ فروشگاه', 'salon-beauty' ); ?></a>
				</div>
				<?php if ( $phone ) : ?>
					<p class="salon-hero__phone"><?php esc_html_e( 'رزرو تلفنی:', 'salon-beauty' ); ?> <a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></p>
				<?php endif; ?>
				<ul class="salon-hero__ticks">
					<li><?php esc_html_e( 'مواد اورجینال', 'salon-beauty' ); ?></li>
					<li><?php esc_html_e( 'متخصص‌های باتجربه', 'salon-beauty' ); ?></li>
					<li><?php esc_html_e( 'نوبت‌دهی آنلاین', 'salon-beauty' ); ?></li>
				</ul>
			</div>
			<div class="salon-hero__art">
				<span class="salon-hero__ring" aria-hidden="true"></span>
				<span class="salon-hero__blob" aria-hidden="true"></span>
				<span class="salon-hero__blob salon-hero__blob--2" aria-hidden="true"></span>
				<figure class="salon-hero__photo">
					<img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/hero.jpg' ) ); ?>" alt="<?php echo esc_attr( $brand ); ?>" loading="eager">
				</figure>
				<span class="salon-hero__chip salon-hero__chip--rating">★ <?php esc_html_e( '۴٫۹ امتیاز مشتریان', 'salon-beauty' ); ?></span>
				<span class="salon-hero__chip salon-hero__chip--book"><?php esc_html_e( 'نوبت آنلاین ۲۴ ساعته', 'salon-beauty' ); ?></span>
				<?php if ( $logo ) : ?>
					<div class="salon-hero__logo"><?php echo wp_get_attachment_image( $logo, 'large' ); ?></div>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<section class="salon-features">
		<div class="salon-wrap salon-features__grid">
			<div class="salon-feature">
				<span class="salon-feature__icon">✧</span>
				<h3><?php esc_html_e( 'متخصص‌های باتجربه', 'salon-beauty' ); ?></h3>
				<p><?php esc_html_e( 'خدمات زیبایی با تیمی از متخصصان و مواد اولیهٔ باکیفیت.', 'salon-beauty' ); ?></p>
			</div>
			<div class="salon-feature">
				<span class="salon-feature__icon">✜</span>
				<h3><?php esc_html_e( 'نوبت‌دهی آنلاین', 'salon-beauty' ); ?></h3>
				<p><?php esc_html_e( 'در چند ثانیه خدمت، کارمند و ساعت آزاد را انتخاب کنید.', 'salon-beauty' ); ?></p>
			</div>
			<div class="salon-feature">
				<span class="salon-feature__icon">♡</span>
				<h3><?php esc_html_e( 'کیف پول و بیعانه', 'salon-beauty' ); ?></h3>
				<p><?php esc_html_e( 'کیف پول را شارژ کنید، بیعانه بدهید و با پرداخت امن سفارش کنید.', 'salon-beauty' ); ?></p>
			</div>
		</div>
	</section>

	<section class="salon-section salon-services">
		<div class="salon-wrap">
			<header class="salon-section__head">
				<h2><?php esc_html_e( 'خدمات سالن', 'salon-beauty' ); ?></h2>
				<p><?php esc_html_e( 'هر خدمت را انتخاب کنید و همان لحظه نوبت بگیرید.', 'salon-beauty' ); ?></p>
			</header>
			<?php echo do_shortcode( '[salon_services]' ); ?>
			<p class="salon-section__cta"><a class="salon-btn salon-btn--primary" href="<?php echo esc_url( $book_u ); ?>"><?php esc_html_e( 'رزرو نوبت آنلاین', 'salon-beauty' ); ?></a></p>
		</div>
	</section>

	<section class="salon-section salon-gallery-section">
		<div class="salon-wrap">
			<header class="salon-section__head">
				<h2><?php esc_html_e( 'نمایی از فضای سالن', 'salon-beauty' ); ?></h2>
				<p><?php esc_html_e( 'فضایی آرام و مدرن برای یک تجربهٔ دلنشین.', 'salon-beauty' ); ?></p>
			</header>
			<div class="salon-gallery">
				<img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/hero.jpg' ) ); ?>" alt="<?php echo esc_attr( $brand ); ?>" loading="lazy">
				<img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/makeup.jpg' ) ); ?>" alt="میکاپ حرفه‌ای" loading="lazy">
				<img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/nails.jpg' ) ); ?>" alt="طراحی ناخن" loading="lazy">
			</div>
		</div>
	</section>

	<section class="salon-section salon-team">
		<div class="salon-wrap">
			<header class="salon-section__head">
				<h2><?php esc_html_e( 'تیم ما', 'salon-beauty' ); ?></h2>
				<p><?php esc_html_e( 'با اعضای تیم سالن آشنا شوید.', 'salon-beauty' ); ?></p>
			</header>
			<?php echo do_shortcode( '[salon_staff]' ); ?>
		</div>
	</section>

	<?php if ( function_exists( 'wc_get_products' ) ) : ?>
		<?php $products = salon_beauty_products( 'new', 8 ); ?>
		<?php if ( $products ) : ?>
			<section class="salon-section salon-shop-preview">
				<div class="salon-wrap">
					<header class="salon-section__head">
						<h2><?php esc_html_e( 'فروشگاه لوازم آرایشی و بهداشتی', 'salon-beauty' ); ?></h2>
						<p><?php esc_html_e( 'منتخبی از محصولات اصل با ارسال سریع.', 'salon-beauty' ); ?></p>
					</header>
					<div class="salon-products-grid">
						<?php foreach ( $products as $product ) : ?>
							<?php salon_beauty_product_card( $product ); ?>
						<?php endforeach; ?>
					</div>
					<p class="salon-section__cta"><a class="salon-btn salon-btn--outline" href="<?php echo esc_url( $shop_u ); ?>"><?php esc_html_e( 'همهٔ محصولات', 'salon-beauty' ); ?></a></p>
				</div>
			</section>
		<?php endif; ?>
	<?php endif; ?>

	<section class="salon-cta-band">
		<div class="salon-wrap salon-cta-band__inner">
			<div>
				<h2><?php esc_html_e( 'همین امروز نوبت خود را رزرو کنید', 'salon-beauty' ); ?></h2>
				<p><?php esc_html_e( 'ساعت آزاد را ببینید و در چند ثانیه رزرو کنید.', 'salon-beauty' ); ?></p>
			</div>
			<a class="salon-btn salon-btn--light" href="<?php echo esc_url( $book_u ); ?>"><?php esc_html_e( 'رزرو نوبت', 'salon-beauty' ); ?></a>
		</div>
	</section>

	<section class="salon-section salon-contact">
		<div class="salon-wrap salon-contact__grid">
			<div>
				<h2><?php esc_html_e( 'تماس با ما', 'salon-beauty' ); ?></h2>
				<p><?php echo esc_html( salon_setting( 'address', '' ) ); ?></p>
				<?php if ( $phone ) : ?>
					<p><?php esc_html_e( 'تلفن:', 'salon-beauty' ); ?> <a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></p>
				<?php endif; ?>
				<?php if ( salon_setting( 'whatsapp', '' ) ) : ?>
					<p><a class="salon-btn salon-btn--outline" href="https://wa.me/<?php echo esc_attr( preg_replace( '/\D/', '', salon_setting( 'whatsapp', '' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'گفت‌وگو در واتساپ', 'salon-beauty' ); ?></a></p>
				<?php endif; ?>
			</div>
			<div class="salon-contact__hours">
				<h3><?php esc_html_e( 'ساعت کاری', 'salon-beauty' ); ?></h3>
				<p><?php echo esc_html( salon_setting( 'open_time', '09:00' ) . ' — ' . salon_setting( 'close_time', '21:00' ) ); ?></p>
				<p><?php esc_html_e( 'برای رزرو آنلاین، صفحهٔ نوبت‌دهی را ببینید.', 'salon-beauty' ); ?></p>
			</div>
		</div>
	</section>

</main>

<?php
get_footer();
