# Testing

## 1. Standalone tests (no WordPress needed)

```bash
php tests/standalone.php
```

Covers the WordPress-independent logic and the server's real WebP capability:

- `CWAA_Alt_Review_Rules` classification (missing/empty/present) and heuristics.
- A GD WebP round-trip that encodes a transparent PNG and validates the output
  as `image/webp`.

**Verified result on the development machine (PHP 8.5.8, GD with WebP):**
`Passed: 14  Failed: 0`.

## 2. PHPUnit against the WordPress test suite

Requires the WordPress test library and a MySQL database.

```bash
composer install
bash bin/install-wp-tests.sh wordpress_test root root 127.0.0.1 latest
composer test     # or: ./vendor/bin/phpunit
```

Set `WP_TESTS_DIR` (or `WP_PHPUNIT__DIR`) if your test library lives elsewhere;
`tests/bootstrap.php` auto-detects it, defaulting to
`$TMPDIR/wordpress-tests-lib`.

Test files:

| File | Focus |
| --- | --- |
| `test-alt-rules.php` | Classification + heuristics. |
| `test-settings.php` | Server-side clamping/whitelisting; keep-original guard. |
| `test-image-validation.php` | Content-based MIME; non-image + oversized rejection. |
| `test-webp-conversion.php` | PNG→WebP validity, invalid rejection, original preserved. |
| `test-alt-auditor.php` | Alt update, empty≠missing, invalid id, review round-trip. |
| `test-authorization.php` | Subscriber denied, administrator allowed. |

Tests requiring a WebP engine call `markTestSkipped()` when none is present, so
the suite stays honest on minimal servers.

## 3. Coding standards

```bash
composer lint       # phpcs (WordPress + PHPCompatibility, PHP 7.4+)
composer lint:fix   # phpcbf
```

## 4. Lint

Every PHP file passes `php -l`. The admin JavaScript passes `node --check`.

## 5. Manual test procedures (live site)

1. Activate; confirm tables and the admin menu appear; check Diagnostics.
2. Upload a JPEG and a PNG with transparency; confirm `.webp` derivatives exist
   alongside originals and the originals remain.
3. Run Scan & queue on an existing library; process a batch; verify counts and
   that already-converted items are skipped.
4. Enable `picture` delivery; view a post; confirm `<picture>` output and that a
   non-WebP browser still shows the original. Toggle rollback; confirm reversal.
5. In the Auditor, edit alt text (including setting an intentional empty value)
   and confirm it persists on the attachment.
6. Deactivate (cron cleared) and uninstall (DB state removed; files retained).

## 6. Not executed in the authoring environment

The WordPress PHPUnit suite and PHPCS were **not** run here (no WP test suite,
MySQL, or Composer available). They are configured for local/CI execution. Only
the standalone suite and `php -l`/`node --check` were run; results are reported
above without fabrication.
