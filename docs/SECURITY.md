# Security

## Authorization & request verification

- Every state-changing operation is handled over `admin-ajax.php` and passes
  through `CWAA_Admin_Actions::guard()`, which:
  1. verifies the `cwaa_admin` nonce via `check_ajax_referer()`, and
  2. enforces `current_user_can( 'manage_options' )`.
- The nonce proves intent/origin; it is never used as a substitute for the
  capability check.
- Admin pages re-check the capability before rendering (`CWAA_Admin_Pages::view`).

## Input validation & sanitization

- Settings are validated and clamped in `CWAA_Settings::sanitize()`:
  whitelisted enums (`delivery_mode`, `audit_scope`, `log_level`, source
  formats), `absint()` with min/max clamps (quality 40–100, batch 1–50, size and
  dimension ceilings). Arbitrary filesystem paths and memory limits cannot be set.
- `keep_original` cannot be disabled through the normal form (hidden `1`); the
  sanitizer additionally guards it.
- Request IDs use `absint()`; states use `sanitize_key()`; alt text uses
  `sanitize_text_field( wp_unslash() )` while allowing an intentional empty string.

## Output escaping

- Views escape at output: `esc_html`, `esc_attr`, `esc_url`, `esc_textarea`;
  pre-built badge/pagination HTML passes through `wp_kses_post`.
- JavaScript data is provided via `wp_localize_script` (safe JSON).

## Filesystem safety

- Image type is detected from content (`getimagesize`/`finfo`), not the extension.
- Derivatives are written to a temp file, validated as `image/webp`, then
  atomically renamed into place; incomplete temp files are removed on failure.
- Cleanup only removes files that end in `.webp` and resolve (via `realpath`)
  inside the attachment's own directory, and only those recorded in plugin meta.
- Original source files are never overwritten or deleted.

## Image-processing safety

- Enforced maximum source size and per-edge dimension limit guard against
  decompression bombs and unbounded memory use.
- Decode/encode failures are caught (GD return checks; Imagick try/catch) and
  reported without exposing internal paths.
- The upload hook has a recursion guard and never throws into the upload pipeline.

## Database safety

- All dynamic SQL uses `$wpdb->prepare()`; table names are plugin-controlled
  constants, not user input.
- The `cwaa_jobs` unique key on `attachment_id` prevents duplicate jobs.
- Attachment IDs are validated as real attachments before mutation.

## Privacy

- No images, alt text, filenames, or audit data are sent to any external service.
- No telemetry, no mandatory remote calls.
- The activity log stores only operational metadata (event type, attachment id,
  short message); configurable level and retention.

## Known limitations

- `rewrite` delivery mode is experimental and may interact with aggressive
  caching/CDN layers; `picture` mode is the recommended default.
- WP-Cron reliability depends on site traffic unless a system cron is configured
  (surfaced in Diagnostics).

## Reporting

Please report security issues privately via the repository's security contact
rather than opening a public issue.
