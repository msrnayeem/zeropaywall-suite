# ZeroPaywall Suite

A **100% free, GPL-2.0, modular WordPress plugin** offering clean alternatives to commonly paywalled WordPress features — with **zero upsells, zero locked icons, and zero bloat** (disabled modules load 0 bytes).

## 5 Toggleable Modules

1. **Core Web Vitals & Speed Booster**
   - Bloat cleanup (emojis, oEmbeds, XML-RPC, Dashicons for guests, `<head>` cleanup, Heartbeat control)
   - LCP hero image preload (`fetchpriority="high"`) & automatic missing `width`/`height` attributes (CLS fix)
   - Delay JS execution until user interaction (INP fix)
   - Automatic WebP conversion on image upload (native PHP GD)
   - Per-Page Script Manager metabox (dequeue unused JS/CSS handles per page)

2. **Elementor Essentials (Free)**
   - Per-widget & per-container **Custom CSS** in the Advanced tab (supports `selector`)
   - **Sticky Element** toggle + top offset
   - **Display Conditions** (Logged-in, Guests, Mobile, Desktop, URL query param)
   - Global **Header & Footer Templates** editable in Elementor

3. **Cloudflare R2 Media Offloader**
   - Pure PHP AWS SigV4 uploader (no heavy SDKs) to Cloudflare R2 (10GB free, $0 egress)
   - Automatic `wp_get_attachment_url` & `srcset` rewriting to your custom CDN domain
   - Optional local file cleanup after offload

4. **Smart Internal Linker & Orphan Page Finder**
   - 100% local PHP/MySQL site scan (no paid APIs)
   - Counts inbound/outbound internal links and flags **Orphan Pages**
   - Suggests unlinked keyword/title mentions with 1-click insertion

5. **BYOK AI Copilot (Bring Your Own Key)**
   - Works with your own **Google Gemini** (free tier via AI Studio), **OpenAI**, or **OpenRouter** key
   - Generates SEO Title/Meta, FAQPage JSON-LD Schema, Image Alt Text ideas, and Elementor Custom CSS inside the Post/Page editor

## Installation

1. Download `zeropaywall-suite.zip` from Releases.
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin** and upload the ZIP.
3. Activate **ZeroPaywall Suite** and configure modules under **ZeroPaywall → Settings**.

## Author

- **Md Shahidur Rahman Nayeem**
- **Portfolio:** https://nayeem-portfolio.pages.dev
- **GitHub:** https://github.com/msrnayeem

## License

GPL-2.0-or-later — free forever.
