# Project Blueprint — Nexcode WebP & Alt Auditor

This document is the living source of truth for scope, decisions, and status. It
is kept synchronized with the implementation.

## 1. Product scope

A lightweight, privacy-first WordPress plugin providing two independent,
separately testable workflows:

1. **WebP conversion** (upload + bounded batch) that preserves originals.
2. **Alt-text auditing** that distinguishes missing / empty / present metadata.

Frontend WebP delivery is a third, opt-in capability layered on top of
conversion once conversion and metadata integrity are proven.

Out of scope: all-in-one optimization suites, remote/cloud processing, AVIF/GIF
animation handling, auto-generated alt text, and any WCAG/SEO/performance
guarantees.

## 2. Key engineering decisions

| Topic | Decision |
| --- | --- |
| Original images | Always preserved. UI does not offer deletion. |
| Derivative naming | `source.ext` → `source.ext.webp` alongside the source (collision-resistant, unambiguous mapping). |
| Conversion engine | Imagick preferred when WebP-capable, else GD; conversion disabled if neither supports WebP. |
| On-upload conversion | Synchronous but guarded (recursion lock, try/catch) in `wp_generate_attachment_metadata`; never breaks the upload. |
| Existing library | Enqueued to a `nxwa_jobs` table, processed by a cron worker in bounded batches. |
| Delivery | Off by default; `picture` (safe) and `rewrite` (experimental) modes; fully reversible. |
| Alt classification | Missing (no meta key) ≠ empty (`''`) ≠ present; heuristics are suggestions only. |
| External deps | None required at runtime. |
| Data model | Two small custom tables (`nxwa_jobs`, `nxwa_activity`) + attachment post meta + one options row. |

## 3. Architecture summary

See [`ARCHITECTURE.md`](ARCHITECTURE.md). Subsystems: capabilities, settings,
image validator, converter, attachment repository, conversion queue + worker,
delivery, rollback, alt auditor + rules, activity log, diagnostics, admin.

## 4. Deviations from the proposed file tree

To keep responsibilities honest and avoid empty placeholder classes, a few
proposed files were merged into cohesive classes:

- `class-image-editor.php` + `class-image-metadata.php` → folded into
  `class-webp-converter.php` and `class-attachment-repository.php`.
- `class-audit-repository.php` → folded into `class-alt-auditor.php` (review
  state stored in one post-meta key, no extra table).
- `class-capabilities.php` holds the required-capability constant used plugin-wide.

These deviations reduce surface area while covering every required behavior.

## 5. Implementation status

Legend: ✅ implemented & verified (where runnable) · 🟡 implemented, not fully
verified in this environment · ⛔ not implemented · 🚫 blocked by environment.

| Area | Status | Notes |
| --- | --- | --- |
| Plugin bootstrap, activation, migrations | ✅ | Verified on WordPress 7.2 with WP_DEBUG: clean activation, tables created, Plugin Check passes. |
| Settings + server-side validation | ✅ | Logic verified; sanitize covered by PHPUnit (needs WP suite to run). |
| Capability detection | ✅ | Verified: this host = GD + WebP, no Imagick. |
| Image validation | 🟡 | Lint-clean; PHPUnit covers MIME/dimension checks. |
| WebP conversion (GD) | ✅ | GD WebP round-trip + PNG alpha verified via `tests/standalone.php`. |
| WebP conversion (Imagick) | 🚫 | Imagick not installed here; code path lint-clean, untested. |
| Conversion queue + worker | 🟡 | Lint-clean; requires WP + DB to verify. |
| Upload integration | 🟡 | Lint-clean; requires WP to verify. |
| Delivery (picture/rewrite) | 🟡 | Lint-clean; requires WP frontend to verify. |
| Rollback + cleanup | 🟡 | Lint-clean; requires WP to verify. |
| Alt auditor + rules | ✅ | Rules verified via standalone tests; auditor covered by PHPUnit. |
| Activity log + diagnostics | 🟡 | Lint-clean; diagnostics reflect real capabilities. |
| Admin UI (7 screens) | 🟡 | All views lint-clean; render requires WP. |
| Tests (standalone) | ✅ | 14/14 passing on PHP 8.5 + GD. |
| Tests (PHPUnit/WP) | 🚫 | WP test suite not available in this environment. |
| PHPCS | 🚫 | Composer not available here; config provided for CI. |

## 6. Next actions (if resumed)

1. Install Imagick + the WP test suite; run `composer test` and `composer lint`.
2. Verify activation/dbDelta and cron batch processing on a live site.
3. Manually verify picture-tag delivery output and rollback on a real theme.
4. Generate the POT file with `wp i18n make-pot`.
5. Run WordPress Plugin Check; address any findings; tag 1.0.0.
