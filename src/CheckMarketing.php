<?php

declare(strict_types=1);

namespace Lapis\Marketing;

use Lapis\Events\DoctorChecking;
use Lapis\Plugins\PluginRegistry;
use Lapis\Settings\Settings;
use Tempest\EventBus\EventHandler;

use function array_key_exists;
use function array_keys;
use function implode;
use function is_array;

/**
 * Adds marketing configuration checks to `./lapis doctor`.
 */
final readonly class CheckMarketing
{
    /** Marketing config, plugin registry and site settings. */
    public function __construct(
        private MarketingConfig $config,
        private PluginRegistry $plugins,
        private Settings $settings,
    ) {}

    /** Reports invalid IDs, duplicate GA4+GTM setups and missing cookie consent. */
    #[EventHandler]
    public function __invoke(DoctorChecking $event): void
    {
        $invalid = $this->config->invalidSettings();

        if ([] !== $invalid) {
            $event->check('warn', 'Marketing', 'Invalid setting format: ' . implode(', ', array_keys($invalid)));
        }

        $ga4 = $this->config->ga4Id();
        $gtm = $this->config->gtmId();

        if (null !== $ga4 && null !== $gtm) {
            $event->check('warn', 'Marketing', 'Both GA4 and GTM are set – make sure GA4 is not also fired inside GTM (duplicate pageviews).');
        }

        $hasCookieTools = $this->config->hasCookieTools();

        if (! $hasCookieTools) {
            return;
        }

        $hasConsent = array_key_exists('cookie-consent', $this->plugins->plugins);

        if ($event->production && ! $hasConsent) {
            $event->check('warn', 'Marketing', 'Cookie-based marketing tools are active without lapis/cookie-consent.');

            return;
        }

        if (! $hasConsent) {
            return;
        }

        /** @var mixed $services */
        $services = $this->settings->get('consent_services');

        if (! is_array($services) || [] === $services) {
            $event->check('info', 'Marketing', 'lapis/cookie-consent is active, but Settings → Cookie consent has no services listed for the privacy page.');
        }
    }
}
