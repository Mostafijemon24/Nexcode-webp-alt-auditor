=== Nexcode WebP & Alt Auditor ===
Contributors: mostafijemon
Tags: webp, image optimization, accessibility, alt text, media
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Converts JPEG/PNG to WebP locally while keeping originals, and audits Media Library alt text (missing vs. decorative). No external services.

== Description ==

Nexcode WebP & Alt Auditor is a lightweight, privacy-first plugin that improves image delivery and helps you find accessibility-related image metadata problems — entirely on your own server.

**What makes it different**

Most image plugins either compress images through a cloud service or generate alt text with AI. Nexcode WebP & Alt Auditor does neither. It is a local, review-first tool for site owners and accessibility editors who want to see exactly what is wrong with their Media Library and fix it themselves:

* The alt-text auditor distinguishes *missing* alt metadata from *intentionally empty* alt (correct for decorative images), instead of treating every empty value as an error.
* Nothing is auto-generated or auto-written: every alt-text change is made by a person, with review and exclusion states and a CSV export for audits.
* WebP conversion never touches original files and is fully reversible, and delivery to visitors is a separate opt-in switch.

**WebP conversion**

* Converts supported JPEG and PNG uploads to WebP using your server's real GD or Imagick capabilities.
* Converts existing Media Library images in bounded, resumable batches.
* Preserves original files by default — WebP derivatives are stored alongside sources and never overwrite them.
* Preserves PNG transparency where supported.
* Shows measured source vs. output file sizes; no fake savings claims.

**Frontend delivery (optional, off by default)**

* Delivery is a separate, opt-in capability. The default "picture tag" strategy keeps the original image as a universal fallback and never rewrites stored content or breaks srcset/sizes.
* Fully reversible rollback.

**Alt-Text Auditor**

* Clearly separates missing alt metadata, intentionally empty alt (valid for decorative images), and present values.
* Optional review heuristics flag possibly low-quality alt text as suggestions only — never auto-generated, never presented as a definitive accessibility judgment.
* Inline and bulk editing, review/exclusion states, and CSV export.

**Diagnostics & privacy**

* Real checks for GD/Imagick WebP support, writable storage, required PHP functions, and WP-Cron.
* No external API calls, no telemetry, no mandatory cloud services.

This plugin does not guarantee WCAG compliance, SEO rankings, or specific performance outcomes.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/nexcode-webp-alt-auditor/`, or install the ZIP via Plugins → Add New.
2. Activate the plugin.
3. Go to **WebP & Alt → Diagnostics** to confirm WebP support.
4. Configure quality, limits, and delivery under **WebP & Alt → Settings**.

== Frequently Asked Questions ==

= Does it delete my original JPEG/PNG files? =
No. Originals are always preserved. Deleting originals is intentionally not offered because it would break thumbnails, srcset, theme compatibility, and rollback.

= Is an empty alt attribute always wrong? =
No. An empty alt (`alt=""`) is correct for genuinely decorative images. The auditor keeps "missing metadata" and "intentionally empty" separate so you can decide per image.

= Does it require an external service or API key? =
No. All processing is local.

= What if my server lacks WebP support? =
Conversion is disabled gracefully and Diagnostics explains why; the rest of the plugin keeps working.

== Changelog ==

= 1.0.2 =
* Renamed to Nexcode WebP & Alt Auditor (new slug: nexcode-webp-alt-auditor) and new code prefix.
* Fixed: background conversion could stay unscheduled after activation. The worker now uses on-demand WP-Cron single events, with no custom interval, and reschedules itself while work remains.
* Fixed: custom tables could fail to create on MySQL servers using strict NO_ZERO_DATE mode.
* Fixed: a reduced-motion CSS rule could reach WordPress admin elements outside the plugin screens.
* Updated author and plugin URLs.

= 1.0.0 =
* Initial release: automatic and batch WebP conversion, original preservation, opt-in picture-tag delivery with rollback, alt-text auditor (missing/empty/present), diagnostics, activity log, and seven admin screens.

== Upgrade Notice ==

= 1.0.2 =
Fixes background conversion scheduling after activation and table creation on strict MySQL servers.

= 1.0.0 =
Initial release.
