# UX / UI Specification

## Navigation

Top-level admin menu **WebP & Alt** (`dashicons-images-alt2`) with submenus, in
order: Overview, Image Converter, Alt-Text Auditor, Image Inventory, Activity
History, Settings, Diagnostics. Assets load only on these screens.

## Screens

### Overview
Header + primary actions (open converter/auditor/settings). Summary metrics:
image attachments, derivatives generated, awaiting conversion, failures, missing
alt, empty alt. Two panels: Conversion overview and Accessibility overview (each
metric labeled with its meaning). Recent activity table. First-run empty states.
A warning notice when no WebP engine is available.

### Image Converter
Processing-capability table (engine, GD/Imagick WebP, formats, quality). Convert
existing library: Scan & queue, Process next batch now, Retry failed, Cancel
pending. Live queue counts + status line (`aria-live="polite"`). Recent jobs
table with source/WebP sizes and measured savings %.

### Alt-Text Auditor
Compact metrics (missing/empty/present). Guidance notice. Search + status
filter tabs (All/Missing/Empty/Present) + Export CSV. Bulk bar (apply alt to
selected, with confirmation). Table: checkbox, thumbnail, title/filename, status
badge (+ needs-review flags), inline alt input, actions (Save, Mark reviewed,
Exclude). Pagination.

### Image Inventory
Unified view: search + conversion filter. Table: image, format, dimensions,
size, WebP badge, alt badge, actions (Convert, Remove WebP, Edit). Pagination.

### Activity History
Severity filter + Clear log. Table: time, event, severity, attachment, message.
Pagination. Configurable retention (Settings).

### Settings
Settings-API form grouped into: General, WebP Conversion, Image Delivery,
Alt-Text Auditing, Processing, Privacy & Logs, Advanced. Originals-preserved is
shown as a locked control. Delivery includes an immediate rollback button.

### Diagnostics
Real checks with Passed/Warning/Failed/Unsupported badges and actionable detail.
No sensitive server paths shown.

## States

Loading (button disabled + "Working…"), empty (italic guidance), populated,
warning/error (WP notices), success (status line / button "Done"), and
confirmation dialogs for bulk and cleanup actions. Every visible control invokes
a real backend action; there are no placeholder buttons.

## Accessibility (plugin admin UI)

- Semantic headings; `screen-reader-text` labels for icon/searchless controls.
- Keyboard-operable native controls; visible focus via WordPress defaults.
- Status badges pair color with text (no color-only meaning).
- `aria-live` region for batch progress.
- `prefers-reduced-motion` respected (transitions/animations disabled).
- Responsive grids collapse to single column at ≤ 782px.
