# Image Conversion

## Supported sources

- `image/jpeg` and `image/png`. Output is always WebP.
- GIF/animated images, SVG, and AVIF are intentionally out of scope for 1.0 to
  avoid silently flattening animation or discarding semantics.

## Engines

`NXWA_Capabilities` detects real WebP support:

- **Imagick** is preferred when `Imagick::queryFormats('WEBP')` is non-empty.
- **GD** is used when `gd_info()['WebP Support']` and `imagewebp()` exist.
- If neither supports WebP, conversion is disabled and the UI/diagnostics say so.

## Encoding details

- **GD:** `imagecreatefromjpeg/png` → for PNG, `imagepalettetotruecolor` +
  `imagealphablending(false)` + `imagesavealpha(true)` to preserve transparency →
  `imagewebp($im, $tmp, $quality)`.
- **Imagick:** transparent background for PNG → `setImageFormat('webp')` →
  `setImageCompressionQuality($quality)` → `stripImage()` → `writeImage()`.

## Storage & naming

- Derivative path = source path + `.webp` (e.g. `/uploads/2026/10/photo.jpg.webp`).
- This avoids colliding with a pre-existing `photo.webp` and keeps the
  source→derivative mapping unambiguous.
- Each registered image size is converted when "Convert thumbnails" is enabled;
  the per-size map and byte totals are stored in the `_nxwa_webp` attachment meta.

## Quality

- Configurable 40–100; default **82** (conservative lossy default).
- Best value depends on image content; the plugin makes no fixed file-size
  reduction promise. Measured source vs. output bytes are shown where available.
- `skip_if_larger` (default on) discards a derivative that is not smaller than
  the source.

## Batch processing

- Scanning enqueues eligible attachments into `nxwa_jobs` in bounded sweeps
  (200 per AJAX request) — the whole library is never loaded into memory.
- The cron worker (`nxwa_process_queue`, a WP-Cron single event scheduled only
  while queued work exists) claims up to `batch_size` queued jobs per tick,
  marks them `processing`, converts, records the result, and schedules the next
  tick if work remains. No custom cron interval is registered.
- `recover_stale()` returns jobs stuck in `processing` > 10 minutes to `queued`.
- Retry re-queues failed jobs; cancel removes pending/processing rows.

## Result states

`not_processed`, `queued`, `processing`, `converted`, `skipped`, `unsupported`,
`failed`, `interrupted` (recovered), plus `missing derivative` surfaced in the
inventory when `_nxwa_webp` references a file that no longer exists.

A job is only marked `converted` after a valid WebP file is written — never
because it was queued or attempted.

## Delivery

Separate from conversion (see `ARCHITECTURE.md`). Modes:

- **off** (default): conversion only.
- **picture**: wrap content images in `<picture>` with a WebP `<source>` and the
  original `<img>` fallback; mirror `srcset` where derivatives exist; preserve
  `sizes`. Safe in browsers without WebP.
- **rewrite** (experimental): substitute WebP URLs in computed `srcset`.

## Rollback

- Global: set delivery to off (instant, reversible).
- Per attachment: delete plugin-generated derivatives after confirming the
  original is intact. Originals are never touched.
