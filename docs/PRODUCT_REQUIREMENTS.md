# Product Requirements

## Vision

A lightweight, privacy-first WordPress plugin that improves image delivery
(WebP) and helps owners find accessibility-related image metadata problems,
using only local WordPress/PHP image APIs.

## Target users

WordPress developers, freelance designers, agencies, maintenance providers,
content managers, SEO professionals, accessibility-conscious owners, and
performance specialists. Must scale from small sites to libraries with thousands
of attachments via progressive disclosure.

## Functional requirements

### Module A — WebP conversion
- Convert supported JPEG/PNG uploads automatically (optional).
- Convert existing library in bounded, resumable batches.
- Validate real image content; enforce size/dimension limits.
- Preserve originals; store validated derivatives; prevent duplicate/recursive work.
- Status states covering not-processed → converted/failed/skipped/unsupported.

### Module B — Storage & integration
- Non-destructive derivative storage; unambiguous attachment mapping.
- Respect core metadata, thumbnails, srcset, editing, regeneration.
- Never change the canonical file reference just to report a conversion.

### Module C — Alt-text auditor
- Separate missing / empty / present; optional review heuristics (suggestions).
- Individual + safe bulk editing; review/exclusion; filters/search/pagination.
- Never auto-generate or overwrite; no external AI.

### Module D — Dashboard & screens
- Overview, Image Converter, Alt-Text Auditor, Image Inventory, Activity,
  Settings, Diagnostics. Real metrics only.

### Delivery
- Opt-in, non-destructive, reversible; separate from conversion.

## Non-functional requirements

- No mandatory external services, telemetry, or paid APIs.
- WordPress Coding Standards; i18n-ready; PHP 7.4+ / WP 6.2+.
- Bounded memory/processing; assets only on plugin screens.
- Security: capability + nonce on all actions; filesystem and image-processing
  safety; prepared SQL.

## Acceptance criteria

See `PROJECT_BLUEPRINT.md` §5 (status) and the Definition of Done in the project
brief. Key gates: originals preserved, derivatives validated, conversions
recorded only on real success, alt states never conflated, rollback restores
core behavior, diagnostics reflect real capabilities, and no misleading metrics.

## Explicit non-goals

All-in-one optimization suite, AVIF/GIF animation handling, SVG conversion,
auto-generated alt text, and any WCAG/SEO/Core-Web-Vitals guarantees.
