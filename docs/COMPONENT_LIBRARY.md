# Component Library

Reusable building blocks shared across the admin screens.

| Component | Source | Notes |
| --- | --- | --- |
| Page header | `NXWA_Admin_Pages::header()` | Title + optional subtitle. |
| Status badge | `NXWA_Admin_Pages::badge()` + `.nxwa-badge-*` | Color + text; covers conversion and alt states. |
| Summary metric | `.nxwa-metric` | Value + label; `.nxwa-metric-alert` left border for attention. |
| Panel | `.nxwa-panel` | Bordered card with an `h2` section heading. |
| Key-value table | `.nxwa-kv` | Two-column labeled facts. |
| Data table | `widefat striped nxwa-table` | Core table styling + plugin tweaks. |
| Filter toolbar | `.nxwa-filters` + `.subsubsub` | Search box + status tabs. |
| Bulk bar | `.nxwa-bulk-bar` | Bulk alt input + apply (confirmed). |
| Image preview | `.nxwa-thumb-cell img` | 40–48px rounded thumbnail, lazy-loaded. |
| Flags | `.nxwa-flags` / `.nxwa-flag` | Review heuristic chips. |
| Progress / status line | `.nxwa-progress`, `.nxwa-status-line` | `aria-live` batch feedback. |
| Queue counts | `.nxwa-queue-counts [data-count]` | Live-updated by `admin.js`. |
| Pagination | `paginate_links()` in `.tablenav-pages` | Core pagination. |
| Notices | core `.notice.notice-*` | Native inline notices. |
| Empty / hint | `.nxwa-empty`, `.nxwa-hint` | First-run and explanatory text. |
| Confirmation | `window.confirm` with localized strings | Bulk + cleanup gating. |
| Save feedback | button text swap ("Working…" → "Done") | On inline alt save. |

## JavaScript contract (`admin.js`)

All actions post to `admin-ajax.php` with `{ action, nonce, … }` and expect the
WP envelope `{ success: bool, data: {…} }`. Handlers: scan sweep, run batch,
retry, cancel, queue status, convert-one, cleanup, save alt, review state,
check-all, bulk apply, export CSV, clear log, disable delivery.
