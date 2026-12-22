<?php

declare(strict_types=1);

namespace Lapis\Marketing;

use Lapis\Events\McpRegistering;
use Lapis\Mcp\McpTool;
use Lapis\Plugins\PluginRegistry;
use Tempest\EventBus\EventHandler;

use function array_filter;
use function array_key_exists;
use function array_keys;

/**
 * Exposes marketing & analytics status inspection over Lapis's MCP server.
 *
 * @internal
 */
final readonly class AddMarketingMcp
{
    /** Marketing configuration and plugin registry. */
    public function __construct(
        private MarketingConfig $config,
        private PluginRegistry $plugins,
    ) {}

    /** Registers the read-only `marketing_status` MCP tool. */
    #[EventHandler]
    public function __invoke(McpRegistering $event): void
    {
        $event->tool(new McpTool(
            name: 'marketing_status',
            description: 'Returns a summary of active marketing and analytics integrations, domain verifications, consent handling, cookie-consent status, and any invalid settings.',
            properties: [],
            required: [],
            handler: $this->status(...),
            readOnly: true,
            idempotent: true,
            ability: 'settings',
        ));
    }

    /**
     * Builds the structured marketing status summary.
     *
     * @return array{
     *     tools: array<string, mixed>,
     *     verifications: list<string>,
     *     consent_mode: string,
     *     track_forms: bool,
     *     in_non_production: bool,
     *     has_cookie_tools: bool,
     *     cookie_consent_active: bool,
     *     invalid_settings: list<string>,
     * }
     */
    private function status(): array
    {
        $strictConsent = $this->config->isStrictConsent();

        return [
            'tools' => $this->activeTools(),
            'verifications' => array_keys($this->config->verifications()),
            'consent_mode' => $strictConsent ? MarketingConfig::CONSENT_MODE_STRICT : MarketingConfig::CONSENT_MODE_V2,
            'track_forms' => $this->config->trackForms(),
            'in_non_production' => $this->config->inNonProduction(),
            'has_cookie_tools' => $this->config->hasCookieTools(),
            'cookie_consent_active' => array_key_exists('cookie-consent', $this->plugins->plugins),
            'invalid_settings' => array_keys($this->config->invalidSettings()),
        ];
    }

    /**
     * Collects all currently active marketing and analytics integrations.
     *
     * @return array<string, mixed>
     */
    private function activeTools(): array
    {
        /** @var array<string, mixed> $tools */
        $tools = array_filter(
            [
                'ga4' => $this->config->ga4Id(),
                'gtm' => $this->config->gtmId(),
                'google_ads' => $this->config->googleAdsId(),
                'meta_pixel' => $this->config->metaPixelId(),
                'tiktok_pixel' => $this->config->tiktokPixelId(),
                'linkedin' => $this->config->linkedinPartnerId(),
                'x_pixel' => $this->config->xPixelId(),
                'pinterest' => $this->config->pinterestTagId(),
                'clarity' => $this->config->clarityId(),
                'hotjar' => $this->config->hotjarId(),
                'plausible' => $this->config->plausibleDomain(),
                'fathom' => $this->config->fathomId(),
            ],
            static fn (?string $value): bool => null !== $value,
        );

        $umamiId = $this->config->umamiId();
        $umamiSrc = $this->config->umamiSrc();

        if (null !== $umamiId && null !== $umamiSrc) {
            $tools['umami'] = ['id' => $umamiId, 'src' => $umamiSrc];
        }

        $matomoUrl = $this->config->matomoUrl();
        $matomoSiteId = $this->config->matomoSiteId();

        if (null !== $matomoUrl && null !== $matomoSiteId) {
            $tools['matomo'] = [
                'url' => $matomoUrl,
                'site_id' => $matomoSiteId,
                'cookieless' => $this->config->matomoCookieless(),
            ];
        }

        return $tools;
    }
}
