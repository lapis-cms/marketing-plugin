# Changelog

## 1.1.1 – 2026-12-23

- Remove the Composer advisory exception and test with the patched Tempest 3.x branch.
- Audit dependencies weekly, pin GitHub Actions and verify Packagist updates after each release.

## 1.1.0 – 2026-12-22

- Added the read-only `marketing_status` MCP tool via `Lapis\Events\McpRegistering` (requires `lapis/cms` `^1.3`, gated by the `settings` administrator ability).

## 1.0.0 – 2026-12-14

The first release, for Lapis 1.x: structured, validated settings and a toolbar panel for GA4, Google Tag Manager, Google Ads, Meta/TikTok/LinkedIn/X/Pinterest pixels, Microsoft Clarity, Hotjar, Plausible, Umami, Fathom, Matomo, and domain verifications. Integrates with `lapis/cookie-consent` (Google Consent Mode v2 and strict category blocking), tracks Lapis form submissions automatically, excludes signed-in editors/previews/non-production environments, and adds `./lapis doctor` checks. English and Hungarian texts.
