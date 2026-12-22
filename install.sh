#!/usr/bin/env bash
#
# نصب‌کنندهٔ سالن زیبایی و فروشگاه لوازم آرایشی «رزگلد»
# پشتیبانی: Ubuntu 24.04 (اصلی) — همچنین Ubuntu 22.04 و Debian 12
#
# استفاده:
#   sudo bash install.sh --domain salon.example.com --email you@example.com
#
# گزینه‌ها:
#   --domain DOMAIN       دامنهٔ متصل به سرور (الزامی)
#   --email EMAIL         ایمیل مدیر و گواهی SSL
#   --title TITLE         نام سالن
#   --admin-user USER     نام کاربری مدیر وردپرس (پیش‌فرض: admin)
#   --admin-pass PASS     رمز مدیر (اگر ندهید، تصادفی ساخته می‌شود)
#   --skip-ssl            بدون نصب SSL (برای نصب روی IP)
#   --no-demo             بدون دادهٔ نمونه
#
set -euo pipefail

DOMAIN="${DOMAIN:-}"
ADMIN_EMAIL="${ADMIN_EMAIL:-}"
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASSWORD="${ADMIN_PASSWORD:-}"
SITE_TITLE="${SITE_TITLE:-سالن زیبایی رزگلد}"
SKIP_SSL="${SKIP_SSL:-no}"
SEED_DEMO="${SEED_DEMO:-yes}"
DB_NAME="${DB_NAME:-rosegold_salon}"
DB_USER="${DB_USER:-rosegold_user}"
DB_PASS="${DB_PASS:-}"
PHP_VERSION="${PHP_VERSION:-8.3}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

C_G="\033[1;32m"; C_Y="\033[1;33m"; C_R="\033[1;31m"; C_B="\033[1;34m"; C_0="\033[0m"
log()  { echo -e "${C_B}[•]${C_0} $*"; }
ok()   { echo -e "${C_G}[✓]${C_0} $*"; }
warn() { echo -e "${C_Y}[!]${C_0} $*"; }
die()  { echo -e "${C_R}[✗]${C_0} $*" >&2; exit 1; }

while [[ $# -gt 0 ]]; do
	case "$1" in
		--domain) DOMAIN="${2:-}"; shift 2 ;;
		--email) ADMIN_EMAIL="${2:-}"; shift 2 ;;
		--title) SITE_TITLE="${2:-}"; shift 2 ;;
		--admin-user) ADMIN_USER="${2:-}"; shift 2 ;;
		--admin-pass) ADMIN_PASSWORD="${2:-}"; shift 2 ;;
		--skip-ssl|--no-ssl) SKIP_SSL="yes"; shift ;;
		--no-demo) SEED_DEMO="no"; shift ;;
		--help|-h) sed -n '2,20p' "$0"; exit 0 ;;
		*) die "گزینهٔ ناشناخته: $1" ;;
	esac
done

[[ $EUID -eq 0 ]] || die "این اسکریپت باید با کاربر root اجرا شود (sudo bash install.sh ...)."
if [[ -z "$DOMAIN" ]]; then
	read -rp "دامنهٔ سایت را وارد کنید (یا برای نصب روی IP خالی بگذارید): " DOMAIN
fi
DOMAIN="${DOMAIN:-$(hostname -I 2>/dev/null | awk '{print $1}')}"
[[ -n "$DOMAIN" ]] || die "دامنه نامعتبر است."

SCHEME="https"
if [[ "$SKIP_SSL" == "yes" || "$DOMAIN" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
	SCHEME="http"
fi

[[ -n "$ADMIN_EMAIL" ]] || ADMIN_EMAIL="admin@${DOMAIN}"
ADMIN_PASS_GENERATED=0
if [[ -z "$ADMIN_PASSWORD" ]]; then
	ADMIN_PASSWORD="$(LC_ALL=C tr -dc 'A-Za-z0-9' < /dev/urandom | head -c 16 || true)"
	ADMIN_PASS_GENERATED=1
fi
[[ -n "$DB_PASS" ]] || DB_PASS="$(LC_ALL=C tr -dc 'A-Za-z0-9' < /dev/urandom | head -c 24 || true)"

export DEBIAN_FRONTEND=noninteractive
log "به‌روزرسانی مخازن و نصب بسته‌های پایه..."
apt-get update -y
apt-get install -y --no-install-recommends \
	nginx mariadb-server curl unzip wget git ca-certificates gnupg lsb-release \
	software-properties-common rsync ufw openssl

if [[ -r /etc/os-release ]]; then
	# shellcheck disable=SC1091
	. /etc/os-release
	if [[ "${ID:-}${VERSION_ID:-}" == "ubuntu22.04" ]]; then
		log "افزودن مخزن PHP 8.3 برای Ubuntu 22.04..."
		add-apt-repository -y ppa:ondrej/php
		apt-get update -y
	fi
fi

log "نصب PHP ${PHP_VERSION} و افزونه‌های لازم..."
apt-get install -y --no-install-recommends \
	"php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-mysql" \
	"php${PHP_VERSION}-mbstring" "php${PHP_VERSION}-xml" "php${PHP_VERSION}-curl" \
	"php${PHP_VERSION}-gd" "php${PHP_VERSION}-zip" "php${PHP_VERSION}-intl" \
	"php${PHP_VERSION}-bcmath" "php${PHP_VERSION}-opcache"
apt-get install -y --no-install-recommends "php${PHP_VERSION}-imagick" || warn "imagick اختیاری نصب نشد."
ok "بسته‌های پایه نصب شدند."

PHP_INI="/etc/php/${PHP_VERSION}/fpm/php.ini"
if [[ -f "$PHP_INI" ]]; then
	sed -i 's/^;*\s*upload_max_filesize.*/upload_max_filesize = 64M/' "$PHP_INI"
	sed -i 's/^;*\s*post_max_size.*/post_max_size = 64M/' "$PHP_INI"
	sed -i 's/^;*\s*memory_limit.*/memory_limit = 256M/' "$PHP_INI"
	sed -i 's/^;*\s*max_execution_time.*/max_execution_time = 300/' "$PHP_INI"
	sed -i 's|^;*\s*date.timezone.*|date.timezone = Asia/Tehran|' "$PHP_INI"
fi

log "راه‌اندازی پایگاه داده..."
systemctl enable --now mariadb >/dev/null 2>&1 || systemctl start mariadb
mysql --protocol=socket -uroot <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
ok "پایگاه دادهٔ ${DB_NAME} آماده شد."

if ! command -v wp >/dev/null 2>&1; then
	log "نصب WP-CLI..."
	curl -fsSL -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
	chmod +x /usr/local/bin/wp
fi
WP="wp --allow-root"

WEB_ROOT="/var/www/${DOMAIN}"
log "نصب وردپرس در ${WEB_ROOT} ..."
mkdir -p "$WEB_ROOT"
cd "$WEB_ROOT"
if [[ ! -f "${WEB_ROOT}/wp-load.php" ]]; then
	$WP core download --locale=fa_IR || $WP core download
	$WP config create --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASS" \
		--dbhost=localhost --locale=fa_IR --extra-php <<'PHP'
define( 'WP_DEBUG', false );
define( 'DISALLOW_FILE_EDIT', true );
define( 'WP_AUTO_UPDATE_CORE', 'minor' );
define( 'FS_METHOD', 'direct' );
define( 'WP_MEMORY_LIMIT', '256M' );
PHP
	$WP config shuffle-salts
	$WP core install --url="${SCHEME}://${DOMAIN}" --title="$SITE_TITLE" \
		--admin_user="$ADMIN_USER" --admin_password="$ADMIN_PASSWORD" \
		--admin_email="$ADMIN_EMAIL" --skip-email
	$WP post delete 1 2 3 --force 2>/dev/null || true
	ok "وردپرس نصب شد."
else
	warn "وردپرس از قبل نصب است؛ از نصب دوباره صرف‌نظر شد."
fi

log "نصب ووکامرس و المنتور و قالب آسترا..."
$WP plugin install woocommerce --activate
$WP theme install astra
$WP plugin install elementor --activate || warn "نصب المنتور ناموفق بود؛ بعداً از پیشخوان نصب کنید."

# ---------- قالب و افزونهٔ اختصاصی ----------
if [[ -d "${SCRIPT_DIR}/theme/salon-beauty" ]]; then
	log "نصب پوستهٔ اختصاصی سالن..."
	rsync -a --delete "${SCRIPT_DIR}/theme/salon-beauty/" "${WEB_ROOT}/wp-content/themes/salon-beauty/"
	$WP theme activate salon-beauty
	ok "پوستهٔ «سالن بیوتی» فعال شد."
else
	warn "پوشهٔ پوسته پیدا نشد: ${SCRIPT_DIR}/theme/salon-beauty"
fi

if [[ -d "${SCRIPT_DIR}/plugin/salon-core" ]]; then
	log "نصب افزونهٔ هستهٔ سالن..."
	rsync -a --delete "${SCRIPT_DIR}/plugin/salon-core/" "${WEB_ROOT}/wp-content/plugins/salon-core/"
	$WP plugin activate salon-core || warn "فعال‌سازی افزونهٔ سالن ناموفق بود."
	ok "افزونهٔ Salon Core فعال شد."
else
	warn "پوشهٔ افزونه پیدا نشد: ${SCRIPT_DIR}/plugin/salon-core"
fi

# ---------- تنظیمات ----------
log "تنظیمات نهایی وردپرس..."
$WP option update blogdescription "سالن زیبایی و فروشگاه لوازم آرایشی و بهداشتی"
$WP option update timezone_string "Asia/Tehran"
$WP option update start_of_week 6
$WP rewrite structure '/%postname%/' --hard
$WP language core install fa_IR --activate 2>/dev/null || true
$WP option update WPLANG fa_IR 2>/dev/null || true
$WP wc --user="$ADMIN_USER" tool run install_pages 2>/dev/null || true
# خاموش‌کردن حالت «به‌زودی» ووکامرس (وگرنه فروشگاه به بازدیدکننده پیام «به‌زودی» نشان می‌دهد).
$WP option update woocommerce_coming_soon no 2>/dev/null || true
$WP option update woocommerce_coming_soon_store_pages_only no 2>/dev/null || true
$WP option update woocommerce_task_list_hidden yes 2>/dev/null || true
$WP option update woocommerce_onboarding_profile '{"skipped":true,"completed":true}' --format=json 2>/dev/null || true

if [[ "$SEED_DEMO" == "yes" ]]; then
	log "ساخت دادهٔ نمونه (خدمات، کارمندان، محصولات، صفحه‌ها و منو)..."
	$WP salon seed || warn "ساخت دادهٔ نمونه کامل نشد؛ از پنل «سالن زیبایی > داشبورد» دوباره اجرا کنید."
fi

chown -R www-data:www-data "$WEB_ROOT"
find "$WEB_ROOT" -type d -exec chmod 755 {} \;
find "$WEB_ROOT" -type f -exec chmod 644 {} \;
[[ -f "${WEB_ROOT}/wp-config.php" ]] && chmod 640 "${WEB_ROOT}/wp-config.php"

log "پیکربندی Nginx..."
NGINX_CONF="/etc/nginx/sites-available/${DOMAIN}"
cat > "$NGINX_CONF" <<NGINX
server {
	listen 80;
	listen [::]:80;
	server_name ${DOMAIN} www.${DOMAIN};
	root ${WEB_ROOT};
	index index.php index.html;
	client_max_body_size 64M;
	add_header X-Content-Type-Options "nosniff" always;
	add_header X-Frame-Options "SAMEORIGIN" always;
	add_header Referrer-Policy "strict-origin-when-cross-origin" always;
	gzip on;
	gzip_comp_level 6;
	gzip_min_length 256;
	gzip_types text/plain text/css application/json application/javascript text/xml application/xml image/svg+xml;
	location ~* \.(jpg|jpeg|png|gif|webp|avif|svg|css|js|woff2?|ttf|ico)\$ {
		expires 30d;
		add_header Cache-Control "public, max-age=2592000, immutable";
		try_files \$uri =404;
	}
	location / { try_files \$uri \$uri/ /index.php?\$args; }
	location ~ \.php\$ {
		include snippets/fastcgi-php.conf;
		fastcgi_pass unix:/run/php/php${PHP_VERSION}-fpm.sock;
		fastcgi_read_timeout 300;
	}
	location ~ /\.(?!well-known) { deny all; }
	location = /xmlrpc.php { deny all; }
	location = /favicon.ico { log_not_found off; access_log off; }
}
NGINX
ln -sf "$NGINX_CONF" "/etc/nginx/sites-enabled/${DOMAIN}"
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl enable --now "php${PHP_VERSION}-fpm" >/dev/null 2>&1 || true
systemctl restart nginx
ok "Nginx آماده است."

if command -v ufw >/dev/null 2>&1; then
	ufw allow OpenSSH >/dev/null 2>&1 || true
	ufw allow 'Nginx Full' >/dev/null 2>&1 || true
	yes | ufw enable >/dev/null 2>&1 || true
fi

if [[ "$SKIP_SSL" != "yes" ]] && [[ "$DOMAIN" == *.* ]]; then
	log "نصب گواهی SSL با Let's Encrypt..."
	apt-get install -y --no-install-recommends certbot python3-certbot-nginx
	if certbot --nginx -d "$DOMAIN" -d "www.${DOMAIN}" --non-interactive --agree-tos -m "$ADMIN_EMAIL" --redirect; then
		$WP option update home "https://${DOMAIN}"
		$WP option update siteurl "https://${DOMAIN}"
		$WP option update woocommerce_force_ssl_checkout yes 2>/dev/null || true
		ok "SSL فعال شد."
	else
		warn "نصب SSL ناموفق بود؛ بعداً اجرا کنید: certbot --nginx -d ${DOMAIN} -d www.${DOMAIN}"
	fi
else
	warn "نصب SSL رد شد (نصب روی IP یا --skip-ssl)."
fi

log "تنظیم پشتیبان‌گیری روزانه از پایگاه داده..."
mkdir -p /var/backups/rosegold-salon
cat > /etc/cron.daily/rosegold-salon-backup <<BACKUP
#!/usr/bin/env bash
STAMP=\$(date +%F)
mysqldump --single-transaction ${DB_NAME} | gzip > /var/backups/rosegold-salon/db-\${STAMP}.sql.gz
find /var/backups/rosegold-salon -name 'db-*.sql.gz' -mtime +14 -delete
BACKUP
chmod +x /etc/cron.daily/rosegold-salon-backup
ok "پشتیبان‌گیری روزانه فعال شد."

echo
ok "نصب کامل شد."
echo "--------------------------------------------------"
echo "آدرس سایت      : ${SCHEME}://${DOMAIN}"
echo "پیشخوان مدیریت : ${SCHEME}://${DOMAIN}/wp-admin"
echo "نام کاربری مدیر: ${ADMIN_USER}"
if [[ "${ADMIN_PASS_GENERATED}" -eq 1 ]]; then
	echo "رمز مدیر (تصادفی): ${ADMIN_PASSWORD}"
else
	echo "رمز مدیر       : همان رمزی که وارد کردید"
fi
echo "ایمیل مدیر     : ${ADMIN_EMAIL}"
echo "پوشهٔ نصب       : ${WEB_ROOT}"
echo "پشتیبان‌ها      : /var/backups/rosegold-salon"
echo "--------------------------------------------------"
[[ "${ADMIN_PASS_GENERATED}" -eq 1 ]] && echo "⚠ این رمز را همین حالا در جای امن ذخیره کنید."
echo "مرحله‌های بعدی:"
echo "۱. ووکامرس > تنظیمات > پرداخت‌ها > زیبال: مرچنت‌کد را وارد کنید."
echo "۲. پیشخوان > سالن زیبایی > تنظیمات سالن: لوگو، نام اپلیکیشن، رنگ‌بندی و محتوا."
echo "۳. محصولات نمونه را با محصولات واقعی جایگزین کنید."
echo "--------------------------------------------------"
