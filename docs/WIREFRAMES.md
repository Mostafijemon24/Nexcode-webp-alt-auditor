# Wireframes (text)

ASCII wireframes of the primary screens. These describe layout intent; the
implemented markup lives in `admin/views/`.

## Overview

```
┌ WebP & Alt ───────────────────────────────────────────────┐
│ Nexcode WebP & Alt Auditor      Local WebP + alt auditing     │
│ [Open Converter] [Open Auditor] [Settings]                  │
│ (notice: no WebP engine — only if unsupported)              │
│ ┌ metric ┐ ┌ metric ┐ ┌ metric ┐ ┌ metric ┐ ┌ metric ┐     │
│ │ images │ │ webp   │ │ pending│ │ failed │ │ missing│ ... │
│ └────────┘ └────────┘ └────────┘ └────────┘ └────────┘     │
│ ┌ Conversion overview ───┐  ┌ Accessibility overview ────┐ │
│ │ engine / pending / ... │  │ missing / empty / present  │ │
│ └────────────────────────┘  └────────────────────────────┘ │
│ ┌ Recent activity (table) ─────────────────────────────────┐│
│ └──────────────────────────────────────────────────────────┘│
└──────────────────────────────────────────────────────────────┘
```

## Image Converter

```
[ Processing capability: engine / GD / Imagick / formats / quality ]
[ Scan & queue ] [ Process batch ] [ Retry failed ] [ Cancel ]
Queued: n  Processing: n  Converted: n  Failed: n
status line (aria-live) ...
[ Recent jobs: attachment | status | source | webp | savings | time ]
```

## Alt-Text Auditor

```
[missing][empty][present]   (guidance notice)
[search ....... ][Search]  All | Missing | Empty | Present   [Export CSV]
[bulk alt input ...............][Apply to selected]
☐ | img | title/file | status(+flags) | [alt input] | Save Review Exclude
...                                                       (pagination)
```

## Image Inventory

```
[search][Search]  All | Converted | Not converted | Failed
img/title/file | format | dims | size | WebP | Alt | [Convert][Remove][Edit]
(pagination)
```

## Activity / Settings / Diagnostics

```
Activity:    [severity ▼][Filter][Clear log]  time|event|sev|att|message
Settings:    grouped panels (General, Conversion, Delivery, Audit, Processing,
             Privacy & Logs, Advanced)  [Save Changes]
Diagnostics: check | result badge | detail
```
