<?php

declare(strict_types=1);

namespace Lapis\Marketing;

use Lapis\Auth\Auth;
use Lapis\Content\Preview;
use Lapis\Events\PageRendered;
use Lapis\Plugins\PluginRegistry;
use Tempest\EventBus\EventHandler;

use function array_key_exists;
use function Tempest\env;

/**
 * Injects configured marketing and analytics scripts into rendered pages for
 * visitors. Signed-in editors, preview links and non-production environments
 * (unless explicitly enabled) are skipped so measurements stay clean.
 */
final readonly class InjectMarketing
{
    /** Auth, preview state, plugin registry, marketing config and script builder. */
    public function __construct(
        private Auth $auth,
        private Preview $preview,
        private PluginRegistry $plugins,
        private MarketingConfig $config,
        private ScriptBuilder $builder,
    ) {}

    /** Injects marketing snippets into the rendered HTML document. */
    #[EventHandler]
    public function __invoke(PageRendered $event): void
    {
        $signedIn = $this->auth->check();
        $previewing = $this->preview->active();

        if ($signedIn || $previewing) {
            return;
        }

        $isProduction = 'production' === env('ENVIRONMENT', default: 'local');
        $inNonProd = $this->config->inNonProduction();

        if (! $isProduction && ! $inNonProd) {
            return;
        }

        $consent = $this->consentHandling();

        $headStart = $this->builder->headStart($this->config, $consent);

        if ('' !== $headStart) {
            $event->addToHeadStart($headStart);
        }

        $head = $this->builder->head($this->config, $consent);

        if ('' !== $head) {
            $event->addToHead($head);
        }

        $bodyStart = $this->builder->bodyStart($this->config, $consent);

        if ('' !== $bodyStart) {
            $event->addToBodyStart($bodyStart);
        }

        $body = $this->builder->body($this->config);

        if ('' !== $body) {
            $event->addToBody($body);
        }
    }

    /** Resolves how cookie-based tools are gated based on whether cookie-consent is enabled. */
    private function consentHandling(): ConsentHandling
    {
        if (! array_key_exists('cookie-consent', $this->plugins->plugins)) {
            return ConsentHandling::None;
        }

        $strict = $this->config->isStrictConsent();

        return $strict ? ConsentHandling::Strict : ConsentHandling::ConsentModeV2;
    }
}
