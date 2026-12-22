# Rose Gold Beauty — Salon Booking & Cosmetics Store (WordPress)

[![Live demo](https://img.shields.io/badge/live%20demo-GitHub%20Pages-b76e79)](https://roxanakhaleghi67.github.io/salon-booking-wordpress/)
[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](LICENSE)
![PHP](https://img.shields.io/badge/PHP-8.3-777bb4)
![WordPress](https://img.shields.io/badge/WordPress-WooCommerce-96588a)

A complete **beauty salon website with online booking** and a **cosmetics shop**, built on
**WordPress + WooCommerce** with a custom Astra child theme, a custom core plugin
(`Salon Core`), a lightweight PWA and a one-command installer for a fresh Ubuntu 24.04 server.
The interface is **Persian (RTL)**.

**[Live demo](https://roxanakhaleghi67.github.io/salon-booking-wordpress/)** · **[فارسی: توضیحات کامل](README.fa.md)**

![Salon home page](screenshots/01-home.png)

> The `preview/` folder is a static, click-through build of the design, published on GitHub Pages so
> anyone can explore the look and features **without installing anything**. The real, dynamic site
> runs on WordPress (see *Quick start* below).

## Features

- **Online booking:** pick a service, a staff member, a date and a free time slot; confirm or cancel;
  duplicate-slot protection and an optional deposit.
- **Full admin panel:** services, staff, appointments, products, orders, customer wallets and settings.
- **Everything editable from wp-admin:** salon name, app name, logo, colour palette, texts and contact details.
- **Cosmetics shop:** WooCommerce products with product schema and the Toman currency.
- **Wallet:** top up, pay for orders from the wallet or the gateway, balance and pay-a-deposit (partial payment).
- **Zibal payment gateway** (with a safe sandbox mode until a merchant code is entered).
- **Lightweight PWA** so the site can be installed on Android and iOS.
- **Three modern palettes:** "glossy gold & pearl white" (default), plus coral & gold, lilac & mint,
  sky blue & cream; every single colour is also editable from the panel.
- **SEO basics:** product / organisation schema and social meta tags.

## Tech stack

| Layer | Technology |
|---|---|
| CMS / shop | WordPress (Persian) + WooCommerce |
| Theme | Custom **Astra child theme** (`theme/salon-beauty`), RTL |
| Plugin | Custom **Salon Core** (`plugin/salon-core`) |
| Language | PHP 8.3 |
| Database | MariaDB / MySQL 8 |
| Web server | Nginx + Let's Encrypt (certbot) |
| Server | Ubuntu 24.04 (also 22.04 / Debian 12) |

## Project structure

```
salon-booking-wordpress/
  theme/salon-beauty/     Custom Astra child theme (home page, palettes, WooCommerce templates)
  plugin/salon-core/      Custom plugin: booking, admin panel, wallet, Zibal gateway, PWA, SEO
  app/                    Lightweight PWA assets (manifest, service worker, icons)
  demo/                   Demo-data importer helpers
  docs/                   Install & management guide (HTML)
  preview/                Static, click-through demo published on GitHub Pages
  install.sh              One-command installer for a fresh Ubuntu server
```

## Live demo

Open the static demo: **https://roxanakhaleghi67.github.io/salon-booking-wordpress/**

Pages you can click through: home · booking · shop · product · wallet · admin panel.

## Quick start (Ubuntu 24.04)

Prerequisites: a **fresh Ubuntu 24.04 server**, **root** (or sudo) access, and a domain whose A record
points to the server's IP.

```bash
git clone https://github.com/roxanakhaleghi67/salon-booking-wordpress.git
cd salon-booking-wordpress
sudo bash install.sh --domain salon.example.com --email you@example.com
```

The script installs Nginx, PHP 8.3, MariaDB, Persian WordPress, WooCommerce, the custom theme and
plugin, creates demo data, issues a free SSL certificate and enables daily backups. At the end it
prints the site URL, admin user and password.

No domain yet (test install on the IP):

```bash
sudo bash install.sh --skip-ssl --email you@example.com
```

## After install

1. Log in to `wp-admin` (URL and password were printed at the end of the install).
2. **Appearance > Customize > Salon settings:** set the brand name, logo, colours and texts.
3. **WooCommerce > Settings > Payments > Zibal:** enter your merchant code and turn off sandbox mode.
4. Delete the sample products and add the real ones.
5. To rebuild the demo data: **My Salon > Demo data**.

## Security notes

- No keys, passwords or tokens live in the code; they are stored in the WordPress config or the panel.
- File editing from the dashboard is disabled (`DISALLOW_FILE_EDIT`).
- The gateway runs in sandbox mode by default, so test orders are confirmed without charging a card.

## License

Released under the **GNU General Public License v2.0 or later**. See [LICENSE](LICENSE).

## Author

**Roxana Khaleghi** — [github.com/roxanakhaleghi67](https://github.com/roxanakhaleghi67)
