# Architecture

## Boot sequence

1. `nexcode-webp-alt-auditor.php` defines constants, registers an autoloader
   (`NXWA_Foo_Bar` → `includes|admin/class-foo-bar.php`), and hooks
   `plugins_loaded → nxwa_bootstrap()`.
2. A PHP-version guard shows an admin notice and bails on unsupported PHP.
3. `NXWA_Plugin::instance()->run()` constructs subsystems and registers hooks
   (idempotent).

## Modules

| Class | Responsibility |
| --- | --- |
| `NXWA_Plugin` | Composition root; wires subsystems; registers hooks. |
| `NXWA_Activator` / `NXWA_Deactivator` | Table install via `dbDelta`, versioned migration, resumes queued work on reactivation; deactivation clears the worker event. |
| `NXWA_Settings` | Single options row; defaults; Settings API registration; server-side sanitize/clamp. |
| `NXWA_Capabilities` | Real GD/Imagick WebP detection; required-capability constant. |
| `NXWA_Image_Validator` | Content-based MIME detection; size/dimension limits (decompression-bomb guard). |
| `NXWA_WebP_Converter` | GD/Imagick encoding; atomic temp-write + validate + rename; attachment conversion; derivative cleanup; upload hook. |
| `NXWA_Attachment_Repository` | Bounded, paginated attachment queries with combined conversion + alt status. |
| `NXWA_Conversion_Queue` | `nxwa_jobs` CRUD: enqueue (idempotent), claim, finish, retry, cancel, stale recovery, counts. |
| `NXWA_Conversion_Worker` | Cron handler; processes one bounded batch per tick. Uses on-demand WP-Cron single events (no custom interval) scheduled when a job is queued, and reschedules itself while work remains. |
| `NXWA_WebP_Delivery` | Opt-in frontend `<picture>` wrapping or srcset rewrite. |
| `NXWA_Rollback_Manager` | Disable delivery; verify originals; derivative cleanup. |
| `NXWA_Alt_Auditor` | Alt read/update, review/exclusion state, library summary, export. |
| `NXWA_Alt_Review_Rules` | Pure classification + heuristics (no WP deps; unit-testable). |
| `NXWA_Activity_Log` | Bounded log write/query/prune/clear honoring log level. |
| `NXWA_Diagnostics` | Real environment checks with pass/warn/fail/unsupported states. |
| `NXWA_Admin*` | Menu, asset loading (plugin screens only), page rendering, AJAX actions. |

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
                                            ├─ store _nxwa_webp meta (map + bytes)
                                            └─ set _nxwa_status, log

existing library ──► scan (bounded) ──► queue.enqueue (unique per attachment)
                                         └─ cron tick ──► worker.run_batch()
                                                           ├─ recover_stale
                                                           ├─ claim(batch_size) → processing
                                                           └─ convert_attachment() → finish()
```

## Attachment metadata strategy

- WebP derivative map + byte totals: `_nxwa_webp` (post meta).
- Latest conversion status string: `_nxwa_status` (post meta).
- Alt review/exclusion state: `_nxwa_alt_review` (post meta).
- Alt text itself: WordPress core `_wp_attachment_image_alt` (unchanged semantics).

The plugin never changes an attachment's canonical `_wp_attached_file` to report
a conversion. Thumbnails, `srcset`, and editing continue to use core behavior.

## Data model

- Options: `nxwa_settings`, `nxwa_db_version`.
- Table `{prefix}nxwa_jobs`: one row per attachment (unique key prevents dup jobs);
  indexes on `status`. Holds queue state + conversion history (bytes before/after).
- Table `{prefix}nxwa_activity`: bounded log; indexes on `event_type`,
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
