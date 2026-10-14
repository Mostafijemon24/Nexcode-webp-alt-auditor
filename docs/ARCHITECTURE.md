# Architecture

## Boot sequence

1. `clean-webp-alt-auditor.php` defines constants, registers an autoloader
   (`CWAA_Foo_Bar` → `includes|admin/class-foo-bar.php`), and hooks
   `plugins_loaded → cwaa_bootstrap()`.
2. A PHP-version guard shows an admin notice and bails on unsupported PHP.
3. `CWAA_Plugin::instance()->run()` constructs subsystems and registers hooks
   (idempotent).

## Modules

| Class | Responsibility |
| --- | --- |
| `CWAA_Plugin` | Composition root; wires subsystems; registers hooks. |
| `CWAA_Activator` / `CWAA_Deactivator` | Table install via `dbDelta`, versioned migration, cron scheduling/cleanup. |
| `CWAA_Settings` | Single options row; defaults; Settings API registration; server-side sanitize/clamp. |
| `CWAA_Capabilities` | Real GD/Imagick WebP detection; required-capability constant. |
| `CWAA_Image_Validator` | Content-based MIME detection; size/dimension limits (decompression-bomb guard). |
| `CWAA_WebP_Converter` | GD/Imagick encoding; atomic temp-write + validate + rename; attachment conversion; derivative cleanup; upload hook. |
| `CWAA_Attachment_Repository` | Bounded, paginated attachment queries with combined conversion + alt status. |
| `CWAA_Conversion_Queue` | `cwaa_jobs` CRUD: enqueue (idempotent), claim, finish, retry, cancel, stale recovery, counts. |
| `CWAA_Conversion_Worker` | Cron handler; processes one bounded batch per tick. |
| `CWAA_WebP_Delivery` | Opt-in frontend `<picture>` wrapping or srcset rewrite. |
| `CWAA_Rollback_Manager` | Disable delivery; verify originals; derivative cleanup. |
| `CWAA_Alt_Auditor` | Alt read/update, review/exclusion state, library summary, export. |
| `CWAA_Alt_Review_Rules` | Pure classification + heuristics (no WP deps; unit-testable). |
| `CWAA_Activity_Log` | Bounded log write/query/prune/clear honoring log level. |
| `CWAA_Diagnostics` | Real environment checks with pass/warn/fail/unsupported states. |
| `CWAA_Admin*` | Menu, asset loading (plugin screens only), page rendering, AJAX actions. |

## Conversion lifecycle

```
upload ──► wp_generate_attachment_metadata (filter)
             └─ auto_convert? capable? ──► convert_attachment()
                                            ├─ validate source (content, size, dims)
                                            ├─ for full + each size: convert_file()
                                            │     ├─ encode (GD/Imagick) → temp
                                            │     ├─ validate temp is image/webp
                                            │     ├─ skip-if-larger policy
                                            │     └─ atomic rename → source.ext.webp
                                            ├─ store _cwaa_webp meta (map + bytes)
                                            └─ set _cwaa_status, log

existing library ──► scan (bounded) ──► queue.enqueue (unique per attachment)
                                         └─ cron tick ──► worker.run_batch()
                                                           ├─ recover_stale
                                                           ├─ claim(batch_size) → processing
                                                           └─ convert_attachment() → finish()
```

## Attachment metadata strategy

- WebP derivative map + byte totals: `_cwaa_webp` (post meta).
- Latest conversion status string: `_cwaa_status` (post meta).
- Alt review/exclusion state: `_cwaa_alt_review` (post meta).
- Alt text itself: WordPress core `_wp_attachment_image_alt` (unchanged semantics).

The plugin never changes an attachment's canonical `_wp_attached_file` to report
a conversion. Thumbnails, `srcset`, and editing continue to use core behavior.

## Data model

- Options: `cwaa_settings`, `cwaa_db_version`.
- Table `{prefix}cwaa_jobs`: one row per attachment (unique key prevents dup jobs);
  indexes on `status`. Holds queue state + conversion history (bytes before/after).
- Table `{prefix}cwaa_activity`: bounded log; indexes on `event_type`,
  `attachment_id`, `created_at`; pruned by retention.

Rationale for custom tables: queue claiming and status aggregation need indexed
status queries that post meta serves poorly at scale; the activity log needs
bounded, time-indexed retention. Image binaries are never stored in the DB.

## Delivery & rollback

- Filters register only when `delivery_mode !== 'off'` and only on the frontend.
- `picture` mode wraps content `<img>` via `wp_content_img_tag`, mirroring
  `srcset` entries that have on-disk derivatives, keeping the `<img>` fallback.
- Rollback sets `delivery_mode = off` (restores core behavior) and, separately
  and explicitly, can delete plugin-generated derivatives after verifying the
  original source file is intact. Originals are never deleted.
