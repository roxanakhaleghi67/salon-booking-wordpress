<?php
/**
 * نسخهٔ سبک PWA: مانیفست، سرویس‌ورکر، آیکون‌ها و نصب روی اندروید/iOS.
 *
 * @package Salon_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس PWA.
 */
class SL_PWA {

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'add_rewrite' ) );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_filter( 'redirect_canonical', array( $this, 'no_canonical' ), 10, 2 );
		add_action( 'template_redirect', array( $this, 'serve' ) );
		add_action( 'wp_head', array( $this, 'head_tags' ), 6 );
		add_action( 'wp_footer', array( $this, 'install_button' ) );
		add_shortcode( 'salon_app', array( $this, 'install_button' ) );
	}

	/**
	 * جلوگیری از افزودن اسلش انتهایی به مانیفست و سرویس‌ورکر.
	 *
	 * @param string|false $redirect  آدرس ریدایرکت.
	 * @param string       $requested آدرس درخواست‌شده.
	 * @return string|false
	 */
	public function no_canonical( $redirect, $requested ) {
		$requested = (string) $requested;
		if ( false !== strpos( $requested, 'salon-manifest.webmanifest' ) || false !== strpos( $requested, 'salon-sw.js' ) ) {
			return false;
		}
		return $redirect;
	}

	/**
	 * قواعد بازنویسی.
	 */
	public function add_rewrite() {
		add_rewrite_rule( '^salon-manifest\.webmanifest$', 'index.php?sl_manifest=1', 'top' );
		add_rewrite_rule( '^salon-sw\.js$', 'index.php?sl_sw=1', 'top' );
	}

	/**
	 * متغیرهای کوئری.
	 *
	 * @param array $vars متغیرها.
	 * @return array
	 */
	public function query_vars( $vars ) {
		$vars[] = 'sl_manifest';
		$vars[] = 'sl_sw';
		return $vars;
	}

	/**
	 * آدرس مانیفست.
	 *
	 * @return string
	 */
	public static function manifest_url() {
		return home_url( '/salon-manifest.webmanifest' );
	}

	/**
	 * آدرس سرویس‌ورکر.
	 *
	 * @return string
	 */
	public static function sw_url() {
		return home_url( '/salon-sw.js' );
	}

	/**
	 * پوشهٔ آیکون‌ها در بارگذاری‌ها.
	 *
	 * @return array
	 */
	protected static function upload_dir() {
		$dir = wp_upload_dir();
		return array(
			'path' => trailingslashit( $dir['basedir'] ) . 'sl-pwa',
			'url'  => trailingslashit( $dir['baseurl'] ) . 'sl-pwa',
		);
	}

	/**
	 * آدرس آیکون.
	 *
	 * @param string $file نام فایل.
	 * @return string
	 */
	public static function icon_url( $file ) {
		$u = self::upload_dir();
		if ( file_exists( $u['path'] . '/' . $file ) ) {
			return $u['url'] . '/' . $file;
		}
		return SL_CORE_URI . 'assets/icons/' . $file;
	}

	/**
	 * ساخت آیکون‌های PWA با GD.
	 */
	public static function install_icons() {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			return;
		}
		$u = self::upload_dir();
		if ( ! file_exists( $u['path'] ) ) {
			wp_mkdir_p( $u['path'] );
		}
		$colors = SL_Settings::colors();
		$bg     = self::hex_to_rgb( $colors['deep'] );
		$fg     = self::hex_to_rgb( $colors['accent'] );

		foreach ( array( 192, 512 ) as $size ) {
			$img = imagecreatetruecolor( $size, $size );
			imagesavealpha( $img, true );
			$bgc = imagecolorallocate( $img, $bg[0], $bg[1], $bg[2] );
			imagefilledrectangle( $img, 0, 0, $size, $size, $bgc );
			$fgc = imagecolorallocate( $img, $fg[0], $fg[1], $fg[2] );
			$cx  = $size / 2;
			$cy  = $size / 2;
			$r   = $size * 0.30;
			imagefilledellipse( $img, (int) $cx, (int) ( $cy - $size * 0.06 ), (int) ( $r ), (int) ( $r ), $fgc );
			imagesetthickness( $img, max( 2, (int) ( $size * 0.02 ) ) );
			imageellipse( $img, (int) $cx, (int) $cy, (int) ( $size * 0.56 ), (int) ( $size * 0.56 ), $fgc );
			imagepng( $img, $u['path'] . '/icon-' . $size . '.png' );
			imagedestroy( $img );
		}
	}

	/**
	 * تبدیل رنگ هگز به RGB.
	 *
	 * @param string $hex رنگ.
	 * @return int[]
	 */
	protected static function hex_to_rgb( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			$hex = 'c43a56';
		}
		return array(
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
		);
	}

	/**
	 * ارائهٔ مانیفست و سرویس‌ورکر.
	 */
	public function serve() {
		if ( get_query_var( 'sl_manifest' ) ) {
			header( 'Content-Type: application/manifest+json; charset=utf-8' );
			$colors = SL_Settings::colors();
			$s      = SL_Settings::all();
			$data   = array(
				'name'             => $s['app_name'],
				'short_name'       => mb_substr( $s['app_name'], 0, 12 ),
				'description'      => $s['hero_text'],
				'lang'             => 'fa-IR',
				'dir'              => 'rtl',
				'start_url'        => home_url( '/' ),
				'scope'            => home_url( '/' ),
				'display'          => 'standalone',
				'orientation'      => 'portrait',
				'background_color' => $colors['soft'],
				'theme_color'      => $colors['deep'],
				'icons'            => array(
					array(
						'src'     => self::icon_url( 'icon-192.png' ),
						'sizes'   => '192x192',
						'type'    => 'image/png',
						'purpose' => 'any maskable',
					),
					array(
						'src'     => self::icon_url( 'icon-512.png' ),
						'sizes'   => '512x512',
						'type'    => 'image/png',
						'purpose' => 'any maskable',
					),
				),
			);
			echo wp_json_encode( $data ); // phpcs:ignore WordPress.Security.EscapeOutput
			exit;
		}

		if ( get_query_var( 'sl_sw' ) ) {
			header( 'Content-Type: application/javascript; charset=utf-8' );
			header( 'Service-Worker-Allowed: /' );
			$cache = 'sl-v' . SL_CORE_VERSION;
			?>
const CACHE = '<?php echo esc_js( $cache ); ?>';
const OFFLINE = '<?php echo esc_js( home_url( '/' ) ); ?>';
self.addEventListener('install', (e) => {
  self.skipWaiting();
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(['/', OFFLINE]).catch(() => null)));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))));
  self.clients.claim();
});
self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET' || new URL(req.url).origin !== location.origin) return;
  e.respondWith(
    fetch(req).then((res) => {
      const copy = res.clone();
      caches.open(CACHE).then((c) => c.put(req, copy)).catch(() => null);
      return res;
    }).catch(() => caches.match(req).then((r) => r || caches.match(OFFLINE)))
  );
});
			<?php
			exit;
		}
	}

	/**
	 * برچسب‌های head.
	 */
	public function head_tags() {
		$colors = SL_Settings::colors();
		$s      = SL_Settings::all();
		$icon   = self::icon_url( 'icon-192.png' );
		?>
		<meta name="theme-color" content="<?php echo esc_attr( $colors['deep'] ); ?>">
		<meta name="apple-mobile-web-app-capable" content="yes">
		<meta name="apple-mobile-web-app-title" content="<?php echo esc_attr( $s['app_name'] ); ?>">
		<meta name="apple-mobile-web-app-status-bar-style" content="default">
		<link rel="manifest" href="<?php echo esc_url( self::manifest_url() ); ?>">
		<link rel="apple-touch-icon" href="<?php echo esc_url( $icon ); ?>">
		<link rel="icon" href="<?php echo esc_url( $icon ); ?>">
		<script>
		if ('serviceWorker' in navigator) {
			window.addEventListener('load', function () {
				navigator.serviceWorker.register('<?php echo esc_url( self::sw_url() ); ?>').catch(function () {});
			});
		}
		</script>
		<?php
	}

	/**
	 * دکمهٔ نصب اپلیکیشن.
	 *
	 * @return string
	 */
	public function install_button() {
		$u = self::upload_dir();
		$icon = self::icon_url( 'icon-192.png' );
		ob_start();
		?>
		<div class="sl-app-install" id="sl-app-install" hidden>
			<button type="button" class="sl-btn sl-btn--ghost sl-app-install__btn">
				<img src="<?php echo esc_url( $icon ); ?>" alt="" width="22" height="22" loading="lazy">
				<?php esc_html_e( 'نصب اپلیکیشن', 'salon-core' ); ?>
			</button>
		</div>
		<script>
		(function () {
			var box = document.getElementById('sl-app-install');
			if (!box) return;
			var prompt = null;
			window.addEventListener('beforeinstallprompt', function (e) {
				e.preventDefault();
				prompt = e;
				box.hidden = false;
			});
			box.addEventListener('click', function () {
				if (!prompt) return;
				prompt.prompt();
				prompt = null;
				box.hidden = true;
			});
		})();
		</script>
		<?php
		return ob_get_clean();
	}
}
