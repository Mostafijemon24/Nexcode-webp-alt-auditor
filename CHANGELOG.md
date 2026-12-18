# Changelog

All notable changes to this project are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/) and this project adheres to
[Semantic Versioning](https://semver.org/).

## [1.0.2] - 2026-12-18

### Changed

- Renamed to Nexcode WebP & Alt Auditor (slug `nexcode-webp-alt-auditor`);
  code prefix changed from `cwaa` to `nxwa`.
- Updated Author URI; removed the Plugin URI that pointed to a private repository.

### Fixed

- Activation scheduled the worker with a custom cron interval that was not yet
  registered, so queued conversions were never processed by WP-Cron. The worker
  now uses on-demand single events and reschedules itself while work remains.
- Custom tables used zero-date defaults that fail on strict MySQL modes.
- Reduced-motion CSS rule was not scoped to plugin screens.

## [1.0.0] - 2026-10-15

### Added

- Automatic WebP conversion of JPEG/PNG uploads using GD or Imagick, with real
  server-capability detection.
- Bounded batch conversion of the existing Media Library via WP-Cron, with
  scan, queue, retry, cancel, and stale-job recovery.
- Original-file preservation by default; collision-resistant `.webp` derivative
  naming alongside sources.
- Opt-in, non-destructive frontend delivery (`<picture>` wrapper + experimental
  srcset rewrite) kept separate from conversion.
- Reversible rollback: disable delivery and derivative cleanup with dependency
  checks (never deletes originals).
- Alt-Text Auditor distinguishing missing / empty / present alt metadata, with
  optional suggestions-only review heuristics, inline and bulk editing, review
  and exclusion states, and CSV export.
- Seven admin screens: Overview, Image Converter, Alt-Text Auditor, Image
  Inventory, Activity History, Settings, Diagnostics.
- Bounded activity log with configurable retention; real environment diagnostics.
- Security hardening: capability + nonce enforcement on all actions, content-based
  image validation, size/dimension limits, atomic writes, and output escaping.
- Internationalization throughout; WordPress Coding Standards and PHPUnit config;
  GitHub Actions CI.

