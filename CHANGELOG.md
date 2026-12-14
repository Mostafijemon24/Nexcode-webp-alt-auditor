# Changelog

All notable changes to this project are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/) and this project adheres to
[Semantic Versioning](https://semver.org/).

## [1.0.1] - 2026-12-14

### Fixed

- Plugin Check findings: file moves, permission changes and deletes now go
  through `WP_Filesystem_Direct` and `wp_delete_file()`; table names in SQL are
  bound with the `%i` identifier placeholder; view-template and uninstall
  variables use the `cwaa_` prefix; removed the redundant
  `load_plugin_textdomain()` call.
- Activity-log filtering and queue claiming no longer assemble SQL fragments at
  runtime; every query is a fixed prepared statement. Claiming now skips rows
  another worker already took.
- readme.txt: "Tested up to" raised to 7.2 and the short description trimmed
  under 150 characters.
- `phpcs.xml.dist` was invalid XML (unescaped `&` in the ruleset name).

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

[1.0.1]: https://github.com/Mostafijemon24/clean-webp-alt-auditor/releases/tag/v1.0.1
[1.0.0]: https://github.com/Mostafijemon24/clean-webp-alt-auditor/releases/tag/v1.0.0
