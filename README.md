# Lapis Marketing

GA4, Google Tag Manager, Google Ads, Meta/TikTok/LinkedIn/X/Pinterest pixels, Microsoft Clarity, Hotjar, Plausible, Umami, Fathom, Matomo, domain verifications and automatic form conversion tracking for [Lapis CMS](https://lapis-cms.dev).

```bash
composer require lapis/marketing
```

## Configuration

Open **More → Marketing** (or **Settings → Marketing**) in the editor and enter the IDs of the tools you use. Every ID is strictly validated before being rendered.

## Cookie consent integration

When [`lapis/cookie-consent`](https://github.com/lapis-cms/cookie-consent-plugin) is installed:

- **Google Consent Mode v2** (default): GA4, GTM and Google Ads default to `denied` and automatically update via `lapis:consent` events (`analytics` → `analytics_storage`, `marketing` → `ad_storage`, `ad_user_data`, `ad_personalization`).
- **Strict mode**: wraps Google tags in `<template data-lapis-consent-content>` so no requests are made before consent.
- **Advertising & behavior tools** (Meta, TikTok, LinkedIn, X, Pinterest, Clarity, Hotjar, cookie-enabled Matomo): automatically wrapped in `<template data-lapis-consent-content data-lapis-consent-category="...">`.
- **Cookie-free tools** (Plausible, Umami, Fathom, cookieless Matomo) and **domain verification meta tags**: load directly without consent.

## Clean data & page cache

Scripts are skipped for signed-in editors, preview links and non-production environments (unless **Load outside production** is enabled). Consent state is read in the browser only, so anonymous pages stay in Lapis's page cache.

## MCP

Requires `lapis/cms` `^1.3`. Registers the read-only `marketing_status` MCP tool (administrator `settings` ability) returning active marketing/analytics integrations, domain verifications, consent mode, `has_cookie_tools`, `cookie_consent_active`, and any `invalid_settings` keys.
