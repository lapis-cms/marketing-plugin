<?php

declare(strict_types=1);

namespace Lapis\Marketing;

use Lapis\Settings\Settings;
use Lapis\Validation\ValueType;

use function array_filter;
use function is_string;
use function preg_match;
use function rtrim;
use function str_starts_with;
use function trim;

/**
 * Reads and strictly validates all marketing settings from Lapis Settings.
 * Invalid IDs are ignored on the frontend and reported by `./lapis doctor`.
 */
// @mago-expect lint:cyclomatic-complexity,too-many-methods one typed getter and validator per supported marketing provider.
final readonly class MarketingConfig
{
    /** Default Plausible script URL. */
    public const string DEFAULT_PLAUSIBLE_SRC = 'https://plausible.io/js/script.js';

    /** Consent Mode v2 setting value. */
    public const string CONSENT_MODE_V2 = 'consent_mode_v2';

    /** Strict blocking setting value. */
    public const string CONSENT_MODE_STRICT = 'strict';

    /** Strict ID patterns per setting key (prevents script injection). */
    public const array PATTERNS = [
        'marketing_ga4_id' => '/^G-[A-Z0-9]{4,20}$/i',
        'marketing_gtm_id' => '/^GTM-[A-Z0-9]{4,20}$/i',
        'marketing_google_ads_id' => '/^AW-[0-9]{6,15}$/i',
        'marketing_google_ads_lead_label' => '/^[A-Za-z0-9_-]{4,64}$/',
        'marketing_meta_pixel_id' => '/^[0-9]{5,20}$/',
        'marketing_tiktok_pixel_id' => '/^[A-Z0-9]{6,32}$/i',
        'marketing_linkedin_partner_id' => '/^[0-9]{4,15}$/',
        'marketing_x_pixel_id' => '/^[a-z0-9]{4,20}$/i',
        'marketing_pinterest_tag_id' => '/^[0-9]{6,20}$/',
        'marketing_clarity_id' => '/^[a-z0-9]{6,20}$/i',
        'marketing_hotjar_id' => '/^[0-9]{4,15}$/',
        'marketing_plausible_domain' => '/^[a-z0-9.-]+\.[a-z]{2,}(?:,[a-z0-9.-]+\.[a-z]{2,})*$/i',
        'marketing_umami_id' => '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
        'marketing_fathom_id' => '/^[A-Z0-9]{4,16}$/i',
        'marketing_matomo_site_id' => '/^[0-9]{1,10}$/',
        'marketing_verify_google' => '/^[A-Za-z0-9_-]{10,128}$/',
        'marketing_verify_bing' => '/^[A-Fa-f0-9]{16,64}$/',
        'marketing_verify_meta' => '/^[A-Za-z0-9_-]{10,128}$/',
        'marketing_verify_pinterest' => '/^[A-Fa-f0-9]{16,64}$/',
    ];

    /** The site's settings repository. */
    public function __construct(
        private Settings $settings,
    ) {}

    /** Google Analytics 4 Measurement ID, or null. */
    public function ga4Id(): ?string
    {
        return $this->matched('marketing_ga4_id');
    }

    /** Google Tag Manager Container ID, or null. */
    public function gtmId(): ?string
    {
        return $this->matched('marketing_gtm_id');
    }

    /** Google Ads Conversion ID, or null. */
    public function googleAdsId(): ?string
    {
        return $this->matched('marketing_google_ads_id');
    }

    /** Optional Google Ads conversion label for form submissions, or null. */
    public function googleAdsLeadLabel(): ?string
    {
        return $this->matched('marketing_google_ads_lead_label');
    }

    /** Meta (Facebook) Pixel ID, or null. */
    public function metaPixelId(): ?string
    {
        return $this->matched('marketing_meta_pixel_id');
    }

    /** TikTok Pixel ID, or null. */
    public function tiktokPixelId(): ?string
    {
        return $this->matched('marketing_tiktok_pixel_id');
    }

    /** LinkedIn Insight Tag Partner ID, or null. */
    public function linkedinPartnerId(): ?string
    {
        return $this->matched('marketing_linkedin_partner_id');
    }

    /** X (Twitter) Pixel ID, or null. */
    public function xPixelId(): ?string
    {
        return $this->matched('marketing_x_pixel_id');
    }

    /** Pinterest Tag ID, or null. */
    public function pinterestTagId(): ?string
    {
        return $this->matched('marketing_pinterest_tag_id');
    }

    /** Microsoft Clarity Project ID, or null. */
    public function clarityId(): ?string
    {
        return $this->matched('marketing_clarity_id');
    }

    /** Hotjar Site ID, or null. */
    public function hotjarId(): ?string
    {
        return $this->matched('marketing_hotjar_id');
    }

    /** Plausible data-domain value, or null. */
    public function plausibleDomain(): ?string
    {
        return $this->matched('marketing_plausible_domain');
    }

    /** Plausible script URL (defaults to plausible.io). */
    public function plausibleSrc(): string
    {
        return $this->httpUrl('marketing_plausible_src') ?? self::DEFAULT_PLAUSIBLE_SRC;
    }

    /** Umami Website UUID, or null. */
    public function umamiId(): ?string
    {
        return $this->matched('marketing_umami_id');
    }

    /** Umami script URL, or null. */
    public function umamiSrc(): ?string
    {
        return $this->httpUrl('marketing_umami_src');
    }

    /** Fathom Site ID, or null. */
    public function fathomId(): ?string
    {
        return $this->matched('marketing_fathom_id');
    }

    /** Matomo base URL with trailing slash, or null. */
    public function matomoUrl(): ?string
    {
        $url = $this->httpUrl('marketing_matomo_url');

        return null === $url ? null : rtrim($url, characters: '/') . '/';
    }

    /** Matomo numeric Site ID, or null. */
    public function matomoSiteId(): ?string
    {
        return $this->matched('marketing_matomo_site_id');
    }

    /** Whether Matomo runs in cookieless mode (default true). */
    public function matomoCookieless(): bool
    {
        return ValueType::yes($this->settings->get('marketing_matomo_cookieless', true));
    }

    /** @return array<string, string> meta name => verification token */
    public function verifications(): array
    {
        return array_filter(
            [
                'google-site-verification' => $this->matched('marketing_verify_google'),
                'msvalidate.01' => $this->matched('marketing_verify_bing'),
                'facebook-domain-verification' => $this->matched('marketing_verify_meta'),
                'p:domain_verify' => $this->matched('marketing_verify_pinterest'),
            ],
            static fn (?string $value): bool => null !== $value,
        );
    }

    /** Whether strict blocking is selected instead of Consent Mode v2. */
    public function isStrictConsent(): bool
    {
        return self::CONSENT_MODE_STRICT === $this->raw('marketing_consent_mode');
    }

    /** Whether automatic form conversion tracking is enabled. */
    public function trackForms(): bool
    {
        return ValueType::yes($this->settings->get('marketing_track_forms', true));
    }

    /** Whether marketing scripts should also load outside production. */
    public function inNonProduction(): bool
    {
        return ValueType::yes($this->settings->get('marketing_in_non_production', false));
    }

    /** Whether any Google tag (GA4, GTM, Google Ads) is configured. */
    public function hasGoogle(): bool
    {
        $ga4 = $this->ga4Id();
        $gtm = $this->gtmId();
        $ads = $this->googleAdsId();

        return null !== $ga4 || null !== $gtm || null !== $ads;
    }

    /** Whether any cookie-requiring marketing/analytics tool is configured. */
    public function hasCookieTools(): bool
    {
        $cookieValues = [
            $this->ga4Id(),
            $this->gtmId(),
            $this->googleAdsId(),
            $this->metaPixelId(),
            $this->tiktokPixelId(),
            $this->linkedinPartnerId(),
            $this->xPixelId(),
            $this->pinterestTagId(),
            $this->clarityId(),
            $this->hotjarId(),
        ];

        $active = array_filter($cookieValues, static fn (?string $v): bool => null !== $v);

        if ([] !== $active) {
            return true;
        }

        $matomoUrl = $this->matomoUrl();
        $matomoSiteId = $this->matomoSiteId();
        $cookieless = $this->matomoCookieless();

        return null !== $matomoUrl && null !== $matomoSiteId && ! $cookieless;
    }

    /** Whether any tool that supports form conversion events is configured. */
    public function hasTrackableTools(): bool
    {
        $values = [
            $this->ga4Id(),
            $this->gtmId(),
            $this->googleAdsId(),
            $this->metaPixelId(),
            $this->tiktokPixelId(),
            $this->xPixelId(),
            $this->pinterestTagId(),
            $this->plausibleDomain(),
            $this->fathomId(),
        ];

        $active = array_filter($values, static fn (?string $v): bool => null !== $v);

        if ([] !== $active) {
            return true;
        }

        $umamiId = $this->umamiId();
        $umamiSrc = $this->umamiSrc();
        $matomoUrl = $this->matomoUrl();
        $matomoSiteId = $this->matomoSiteId();

        return null !== $umamiId && null !== $umamiSrc || null !== $matomoUrl && null !== $matomoSiteId;
    }

    /**
     * Non-empty settings whose value does not match the expected format.
     *
     * @return array<string, string>
     */
    public function invalidSettings(): array
    {
        $invalid = [];

        foreach (self::PATTERNS as $key => $pattern) {
            $value = $this->raw($key);

            if ('' === $value) {
                continue;
            }

            $matched = preg_match($pattern, $value);

            if (1 !== $matched) {
                $invalid[$key] = $value;
            }
        }

        foreach (['marketing_plausible_src', 'marketing_umami_src', 'marketing_matomo_url'] as $urlKey) {
            $value = $this->raw($urlKey);
            $validUrl = $this->httpUrl($urlKey);

            if ('' !== $value && null === $validUrl) {
                $invalid[$urlKey] = $value;
            }
        }

        return $invalid;
    }

    /** Reads a setting and returns it only when it matches its strict pattern. */
    private function matched(string $key): ?string
    {
        $value = $this->raw($key);

        if ('' === $value) {
            return null;
        }

        $pattern = self::PATTERNS[$key] ?? null;

        if (null === $pattern) {
            return null;
        }

        $matched = preg_match($pattern, $value);

        return 1 === $matched ? $value : null;
    }

    /** Reads an http(s) URL setting, or null if empty or not http(s). */
    private function httpUrl(string $key): ?string
    {
        $value = $this->raw($key);

        if ('' === $value) {
            return null;
        }

        return str_starts_with($value, 'https://') || str_starts_with($value, 'http://') ? $value : null;
    }

    /** Reads a raw trimmed string setting. */
    private function raw(string $key): string
    {
        /** @var mixed $value */
        $value = $this->settings->get($key);

        return is_string($value) ? trim($value) : '';
    }
}
