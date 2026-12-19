<p align="center">
  <img src=".github/assets/banner.jpg" alt="Nexcode WebP &amp; Alt Auditor — Local WebP image converter and alternative-text auditor for WordPress." width="100%">
</p>

<h1 align="center">Nexcode WebP &amp; Alt Auditor</h1>

<p align="center">
  <b>Local WebP image converter and alternative-text auditor for WordPress.</b>
</p>

<p align="center">
  <a href="https://github.com/Mostafijemon24/nexcode-webp-alt-auditor/actions/workflows/tests.yml"><img src="https://github.com/Mostafijemon24/nexcode-webp-alt-auditor/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
  <img src="https://img.shields.io/badge/version-1.0.2-0B63F6" alt="Version 1.0.2">
  <img src="https://img.shields.io/badge/WordPress-6.2%2B-21759B?logo=wordpress&logoColor=white" alt="Requires WordPress 6.2 or newer">
  <img src="https://img.shields.io/badge/tested%20up%20to-7.2-21759B" alt="Tested up to 7.2">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white" alt="Requires PHP 7.4 or newer">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-GPL--2.0--or--later-green" alt="GPL-2.0-or-later"></a>
</p>

<p align="center">
  <a href="#features">Features</a> ·
  <a href="#requirements">Requirements</a> ·
  <a href="#installation">Installation</a> ·
  <a href="#quick-start">Quick start</a> ·
  <a href="#webp-delivery-behavior">WebP delivery</a> ·
  <a href="#development--testing">Development</a>
</p>

---

A lightweight, privacy-first WordPress plugin that converts JPEG/PNG uploads to WebP (preserving originals) and audits Media Library alternative text — distinguishing *missing*, *intentionally empty*, and *present* alt metadata. No external APIs, subscriptions, or cloud services.

## Features

- **Automatic WebP conversion** of supported JPEG/PNG uploads using the server's real GD or Imagick capabilities.
- **Bounded batch conversion** of the existing Media Library via WP-Cron, with scan/queue/retry/cancel controls.
- **Originals always preserved** — WebP derivatives are written alongside the source (`photo.jpg` → `photo.jpg.webp`); the plugin never overwrites or deletes source files.
- **Opt-in, non-destructive frontend delivery** using a `<picture>` element (safe browser fallback), separate from conversion.
- **Alt-Text Auditor** that separates missing metadata, intentionally empty alt (valid for decorative images), and present values, plus optional *suggestions-only* review heuristics.
- **Reversible rollback** of delivery and derivative cleanup, with dependency checks.
- **Real diagnostics** of GD/Imagick/WebP support, writable storage, PHP functions, and WP-Cron.
- **Bounded activity log** with configurable retention.

## Requirements

- WordPress 6.2+
- PHP 7.4+
- GD **or** Imagick compiled with WebP support (the plugin detects this and disables conversion gracefully if neither is present).

## Installation

1. Copy the plugin folder to `wp-content/plugins/nexcode-webp-alt-auditor/` (or install the ZIP).
2. Activate **Nexcode WebP & Alt Auditor** in **Plugins**.
3. Visit **WebP & Alt → Diagnostics** to confirm your server can encode WebP.

## Quick start

1. **Overview** shows library totals, conversion status, and accessibility counts.
2. **Image Converter → Scan & queue** enqueues eligible images; batches process on cron, or click **Process next batch now**.
3. **Alt-Text Auditor** lists images by alt status; edit alt text inline or in bulk.
4. **Settings** controls quality, limits, delivery mode, batch size, logging, and more.

## WebP delivery behavior

Conversion and delivery are **separate** capabilities. Delivery is **off by default** (conversion-only). When enabled:

- **Picture tag (recommended):** content `<img>` tags are wrapped in `<picture>` with a WebP `<source>` and the original `<img>` as a universal fallback. `srcset`/`sizes` are preserved; stored content is never rewritten.
- **Srcset rewrite (experimental):** substitutes WebP URLs in computed `srcset`. Documented as higher-risk.

## Security & privacy

- All processing is local. The plugin uploads **nothing** to external services and has no telemetry.
- Every state-changing action enforces `current_user_can( 'manage_options' )` plus a nonce.
- Image content is validated (not just extensions); size/dimension limits guard against resource exhaustion.
- See [`docs/SECURITY.md`](docs/SECURITY.md).

## Development & testing

```bash
composer install
php tests/standalone.php     # runs anywhere with PHP + GD
composer test                # PHPUnit against the WP test suite
composer lint                # WordPress Coding Standards
```

See [`docs/TESTING.md`](docs/TESTING.md) for the WordPress test-suite setup.

## Contributing

Translations and bug reports are welcome. Strings use the `nexcode-webp-alt-auditor` text domain; a POT template lives in `languages/`. Please run `composer lint` before submitting.

## License

GPL-2.0-or-later. See [`LICENSE`](LICENSE).

---

<div align="center">

### Author

**Md Mostafijur Rahman (Mostafij Emon)**<br>
Lead Website Designer &amp; full-stack developer · Dhaka, Bangladesh

[![Portfolio](https://img.shields.io/badge/Portfolio-mostafijemon.com-0D152C?style=flat-square)](https://mostafijemon.com)
[![GitHub](https://img.shields.io/badge/GitHub-Mostafijemon24-181717?style=flat-square&logo=github)](https://github.com/Mostafijemon24)
[![Email](https://img.shields.io/badge/Email-hello%40mostafijemon.com-EA4335?style=flat-square&logo=gmail&logoColor=white)](mailto:hello@mostafijemon.com)

If this project is useful to you, please give it a ⭐. It helps other people find it.

</div>
