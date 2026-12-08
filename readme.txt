=== ZeroPaywall Suite ===
Contributors: msrnayeem
Tags: performance, core-web-vitals, elementor, cloudflare-r2, internal-links
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

100% free modular WordPress toolkit: Core Web Vitals & Script Manager, Elementor Essentials, Cloudflare R2 Offloader, Internal Linker, and BYOK AI.

== Description ==

**ZeroPaywall Suite** gives WordPress site owners, developers, and agencies five practical modules in one lightweight, modular plugin — with **zero upsells, zero locked features, and zero bloat** (disabled modules load 0 bytes).

* **GitHub Repository:** https://github.com/msrnayeem/zeropaywall-suite
* **Author Portfolio:** https://nayeem-portfolio.pages.dev

= 5 Toggleable Modules =

1. **Core Web Vitals & Speed Booster**
   * Disable WordPress emojis, oEmbeds, XML-RPC, Dashicons for guests, and unnecessary `<head>` tags.
   * Heartbeat API interval control (60s or disable on frontend).
   * Preload featured LCP hero image with `fetchpriority="high"` and `loading="eager"`.
   * Automatically add missing `width` and `height` attributes on local `<img>` tags to prevent CLS.
   * Auto-convert uploaded JPG/PNG images to WebP using native PHP GD.
   * Delay matching JavaScript until user interaction to improve INP.
   * Per-Page Script Manager metabox to dequeue unused CSS/JS handles on individual posts/pages.

2. **Elementor Essentials (Free)**
   * Per-widget and per-container **Custom CSS** control in the Advanced tab (supports `selector`).
   * **Sticky Element** toggle with customizable top offset.
   * **Display Conditions** (Logged-in users, Guests, Mobile only, Desktop only, or URL query parameter match).
   * Reusable **Header & Footer Templates** editable in Elementor.

3. **Cloudflare R2 Media Offloader**
   * Automatically offload WordPress media uploads and thumbnails to your own **Cloudflare R2** bucket using pure PHP AWS Signature Version 4 (no external SDK bloat).
   * Rewrites attachment URLs and `srcset` attributes to your custom public R2/CDN URL.
   * Optional deletion of local files after successful upload.

4. **Smart Internal Linker & Orphan Page Finder**
   * Scans published posts and pages locally in PHP/MySQL to count inbound and outbound internal links.
   * Highlights **Orphan Pages** (0 inbound internal links).
   * Suggests unlinked internal link opportunities with 1-click insertion.

5. **BYOK AI Copilot (Bring Your Own Key)**
   * Connect your own **Google Gemini**, **OpenAI**, or **OpenRouter** API key.
   * Generate SEO titles & meta descriptions, FAQPage JSON-LD schema, image alt text ideas, and Elementor Custom CSS right inside the Post/Page editor.

== External Services ==

All external integrations are **strictly optional** and disabled until you explicitly enable the module and enter your own credentials:

* **Cloudflare R2 (Module 3 — Optional):** When enabled and configured with your Cloudflare Account ID, Bucket, and R2 API credentials, uploaded media files are transmitted via PUT requests to `https://<account_id>.r2.cloudflarestorage.com` for storage and CDN delivery. Terms & Privacy: https://www.cloudflare.com/terms/ and https://www.cloudflare.com/privacypolicy/
* **Google Gemini API (Module 5 — Optional):** When you click a generator button in the BYOK AI Copilot metabox with Google Gemini selected, the post title, short content excerpt, and your optional instruction are sent to `https://generativelanguage.googleapis.com`. Terms & Privacy: https://ai.google.dev/gemini-api/terms and https://policies.google.com/privacy
* **OpenAI API (Module 5 — Optional):** When OpenAI is selected, the post title, short excerpt, and optional instruction are sent to `https://api.openai.com/v1/chat/completions`. Terms & Privacy: https://openai.com/policies/terms-of-use and https://openai.com/policies/privacy-policy
* **OpenRouter API (Module 5 — Optional):** When OpenRouter is selected, the post title, short excerpt, and optional instruction are sent to `https://openrouter.ai/api/v1/chat/completions`. Terms & Privacy: https://openrouter.ai/terms and https://openrouter.ai/privacy

Modules 1, 2, and 4 operate 100% locally on your WordPress server with zero external requests.

== Installation ==

1. Upload `zeropaywall-suite.zip` via **Plugins → Add New → Upload Plugin** (or extract to `/wp-content/plugins/zeropaywall-suite/`).
2. Activate **ZeroPaywall Suite** in the **Plugins** menu.
3. Open **ZeroPaywall → Settings** to enable only the modules you want.

== Frequently Asked Questions ==

= Does a disabled module slow down my site? =
No. Disabled modules are never `require_once`'d and add zero hooks or frontend assets.

= Do I need Elementor to use ZeroPaywall Suite? =
No. All other modules (Speed & CWV, Cloudflare R2, Internal Linker, BYOK AI) work on any WordPress site with or without Elementor.

= Is any feature locked behind a paid version? =
No. Every module and feature in ZeroPaywall Suite is 100% free and GPLv2 licensed.

== Changelog ==

= 1.0.0 =
* Initial public release with 5 toggleable modules: Core Web Vitals & Speed Booster, Elementor Essentials, Cloudflare R2 Media Offloader, Smart Internal Linker, and BYOK AI Copilot.
