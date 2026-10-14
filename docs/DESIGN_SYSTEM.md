# Design System

A restrained, WordPress-native visual system that reads as a mature developer
tool, not a generic SaaS dashboard. Defined in `admin/css/admin.css`.

## Principles

- Light neutral surfaces, subtle 1px borders, 6px radii.
- Compact, readable data tables (reuse core `widefat striped`).
- Restrained blue accents; accessible status colors; functional icons only.
- Minimal decoration: no gradients, oversized cards, decorative charts, or
  unnecessary animation.

## Color tokens

| Token | Value | Use |
| --- | --- | --- |
| Text | `#1d2327` | Primary text / metric values |
| Muted | `#646970` | Labels, hints, subtitles |
| Border | `#dcdcde` | Panel/table borders |
| Divider | `#f0f0f1` | Inner separators |
| Accent | `#2271b1` / `#0a4b78` | Links, status line |
| Success | `#00632a` on `#edfaef` | OK badges |
| Warning | `#8a6116` on `#fcf4e4` | Warn badges |
| Error | `#8a1f24` on `#fcf0f1` | Error badges |
| Info | `#0a4b78` on `#eef4fb` | Info badges |
| Neutral | `#50575e` on `#f0f0f1` | Neutral badges |

Values align with WordPress admin palette so the plugin feels native in light
admin themes.

## Typography & spacing

- Inherit the WordPress admin font stack.
- Page title 23px; panel headings 15px; metric values 24px; hints/flags 11–12px.
- Panels: 16–20px padding; metric grid gap 12px; section margins 16px.

## Layout

- `.cwaa-wrap` max-width 1200px.
- `.cwaa-metrics` responsive auto-fill grid (min 160–180px).
- `.cwaa-columns` two-up, collapsing to one column ≤ 782px.

## Status semantics

Color is always paired with a text label (`.cwaa-badge-*`), satisfying "no
color-only status communication".
