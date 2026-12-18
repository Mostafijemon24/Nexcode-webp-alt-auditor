# Alt-Text Auditing

## Core principle

A blank alt value is **not** automatically a defect. Decorative images are
correctly served with `alt=""`. The auditor therefore keeps the following states
strictly separate and never conflates them.

## Classification rules (`NXWA_Alt_Review_Rules::classify`)

| State | Condition |
| --- | --- |
| **Missing** | The `_wp_attachment_image_alt` meta key does not exist. |
| **Empty** | The key exists and the trimmed value is `''`. |
| **Present** | The key exists and the trimmed value is non-empty. |

"Missing" vs. "Empty" is the key distinction: missing means nobody has made a
decision; empty means someone (or WordPress) stored a deliberate empty string.

Note: Media Library metadata does not guarantee that every frontend image is
rendered with correct accessible markup. The audit is about stored metadata.

## Review heuristics (suggestions only)

When enabled, `review_flags()` may flag a **present** value for human review:

- `filename_like` — looks like `IMG_1234`, `DSC0001`, or ends in an image
  extension.
- `matches_filename` — equals the normalized source filename stem.
- `generic_placeholder` — exactly a generic word (`image`, `photo`, …).
- `redundant_prefix` — starts with "image of" / "picture of".
- `very_long` — over 160 characters.
- `repetitive` — a meaningful token repeats ≥ 4 times (possible stuffing).

These are advisory. The plugin never auto-fills alt text, never infers
decorative intent from a filename, and never presents a heuristic as a
definitive accessibility judgment.

## Editing & state

- Individual inline editing and bulk apply (with confirmation) use
  `update_post_meta( …, '_wp_attachment_image_alt', … )`.
- An intentional empty string is preserved (it is a valid value).
- Existing alt text is never overwritten automatically.
- Review/exclusion state lives in a single `_nxwa_alt_review` post meta key
  (`reviewed` | `excluded`), not a custom table.

## Guidance surfaced in the UI

Describe the meaningful information the image conveys; keep it concise and
contextual; use empty alt for genuinely decorative images; avoid "image of"
prefixes, keyword stuffing, and repeating nearby text. The plugin provides no
legal/WCAG compliance guarantee and no SEO ranking promise.

## Export

CSV export includes id, filename, alt status, alt text, and MIME — sanitized and
bounded.
