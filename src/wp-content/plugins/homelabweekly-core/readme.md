# Homelab Weekly Core

Custom plugin for Homelab Weekly. Holds CSS, JS, `[homelabweekly_*]` shortcodes, and conservative SEO fallbacks that fill holes All in One SEO leaves (empty image `alt`, missing `og:image`, empty archive descriptions, Organization `logo`). It does not replace AIOSEO, and it does not emit `LocalBusiness` or `FAQPage`.

Deployed by GitHub Actions rsync on push to `main`.

Do not install this from WordPress.org. After rsync, activate with MCP `plugin-activate` or wp-admin.

SEO audit: `docs/seo-audit-2026-12-20.md`. Helper tests: `php scripts/test-seo-helpers.php`.
