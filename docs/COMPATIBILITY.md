# Compatibility

## Declared support

- **WordPress:** 6.2+ (uses `wp_content_img_tag`, available since WP 6.0).
- **PHP:** 7.4 – 8.3 target range (developed/linted on 8.5).
- **Image engines:** GD with WebP support, or Imagick with WebP support.

## Verified in the authoring environment

- PHP **8.5.8** (Homebrew CLI).
- **GD** present, `WebP Support: yes` — GD WebP encoding verified via
  `tests/standalone.php`.
- **Imagick:** not installed — the Imagick code path is lint-clean but untested
  here.

## Verified on a live WordPress install (1.0.2)

- WordPress 7.2, PHP 8.3, `WP_DEBUG` on: activation with no notices,
  `dbDelta` table creation, WP-Cron batch processing end to end,
  deactivation and uninstall cleanup, all seven admin screens, and
  Plugin Check (no errors or warnings).

## Not yet verified (needs a live site / CI)

- Frontend `<picture>` delivery output across themes.
- Multisite behavior (capability checks use `manage_options`; network-level
  nuances untested).
- PHP 7.4 runtime (code targets it; CI matrix includes it).

## Known limitations & conflicts

- **WP-Cron** depends on site traffic unless a real system cron runs
  `wp-cron.php`; surfaced in Diagnostics.
- **`rewrite` delivery mode** is experimental and may interact with page-cache
  or CDN layers that cache rewritten `srcset`. Prefer `picture` mode.
- **Other WebP/optimization plugins** that also rewrite image output may conflict
  if delivery is enabled simultaneously; run only one delivery layer.
- GIF/animated, SVG, and AVIF sources are out of scope and reported as
  unsupported rather than silently processed.

## Deprecations

- `imagedestroy()` is a no-op and deprecated on PHP 8.5; it is retained for
  memory cleanup on PHP < 8.0 and is harmless on newer versions.
