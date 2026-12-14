<?php

declare(strict_types=1);

namespace Lapis\Marketing;

use Lapis\Plugins\Extend;
use Lapis\Plugins\Plugin;
use Lapis\Settings\Fields\Select;
use Lapis\Settings\Fields\Text;
use Lapis\Settings\Fields\Toggle;
use Lapis\Settings\Fields\Url;
use Override;

use function array_keys;

/**
 * Marketing and analytics integrations for Lapis CMS: GA4, GTM, Google Ads,
 * Meta/TikTok/LinkedIn/X/Pinterest pixels, Clarity, Hotjar, Plausible, Umami,
 * Fathom, Matomo, domain verifications and automatic form conversion tracking.
 */
final class MarketingPlugin implements Plugin
{
    /** The plugin's name: the key of `plugins:` in lapis.config.php. */
    #[Override]
    public function name(): string
    {
        return 'marketing';
    }

    /** Its name in `./lapis plugins`, and the group of its settings. */
    #[Override]
    public function title(): string
    {
        return 'Marketing';
    }

    /** Registers the structured ID settings and a toolbar panel in "More". */
    #[Override]
    public function register(Extend $lapis): void
    {
        $fields = [
            'marketing_ga4_id' => new Text('marketing.ga4_id', help: 'marketing.ga4_id_help'),
            'marketing_gtm_id' => new Text('marketing.gtm_id', help: 'marketing.gtm_id_help'),
            'marketing_google_ads_id' => new Text('marketing.google_ads_id', help: 'marketing.google_ads_id_help'),
            'marketing_google_ads_lead_label' => new Text('marketing.google_ads_lead_label', help: 'marketing.google_ads_lead_label_help'),
            'marketing_meta_pixel_id' => new Text('marketing.meta_pixel_id', help: 'marketing.meta_pixel_id_help'),
            'marketing_tiktok_pixel_id' => new Text('marketing.tiktok_pixel_id', help: 'marketing.tiktok_pixel_id_help'),
            'marketing_linkedin_partner_id' => new Text('marketing.linkedin_partner_id', help: 'marketing.linkedin_partner_id_help'),
            'marketing_x_pixel_id' => new Text('marketing.x_pixel_id', help: 'marketing.x_pixel_id_help'),
            'marketing_pinterest_tag_id' => new Text('marketing.pinterest_tag_id', help: 'marketing.pinterest_tag_id_help'),
            'marketing_clarity_id' => new Text('marketing.clarity_id', help: 'marketing.clarity_id_help'),
            'marketing_hotjar_id' => new Text('marketing.hotjar_id', help: 'marketing.hotjar_id_help'),
            'marketing_plausible_domain' => new Text('marketing.plausible_domain', help: 'marketing.plausible_domain_help'),
            'marketing_plausible_src' => new Url('marketing.plausible_src', default: MarketingConfig::DEFAULT_PLAUSIBLE_SRC, help: 'marketing.plausible_src_help'),
            'marketing_umami_id' => new Text('marketing.umami_id', help: 'marketing.umami_id_help'),
            'marketing_umami_src' => new Url('marketing.umami_src', help: 'marketing.umami_src_help'),
            'marketing_fathom_id' => new Text('marketing.fathom_id', help: 'marketing.fathom_id_help'),
            'marketing_matomo_url' => new Url('marketing.matomo_url', help: 'marketing.matomo_url_help'),
            'marketing_matomo_site_id' => new Text('marketing.matomo_site_id', help: 'marketing.matomo_site_id_help'),
            'marketing_matomo_cookieless' => new Toggle('marketing.matomo_cookieless', default: true, help: 'marketing.matomo_cookieless_help'),
            'marketing_verify_google' => new Text('marketing.verify_google', help: 'marketing.verify_google_help'),
            'marketing_verify_bing' => new Text('marketing.verify_bing', help: 'marketing.verify_bing_help'),
            'marketing_verify_meta' => new Text('marketing.verify_meta', help: 'marketing.verify_meta_help'),
            'marketing_verify_pinterest' => new Text('marketing.verify_pinterest', help: 'marketing.verify_pinterest_help'),
            'marketing_consent_mode' => new Select(
                'marketing.consent_mode',
                default: MarketingConfig::CONSENT_MODE_V2,
                help: 'marketing.consent_mode_help',
                options: [
                    MarketingConfig::CONSENT_MODE_V2 => 'Google Consent Mode v2 (recommended)',
                    MarketingConfig::CONSENT_MODE_STRICT => 'Strict blocking (no requests before consent)',
                ],
            ),
            'marketing_track_forms' => new Toggle('marketing.track_forms', default: true, help: 'marketing.track_forms_help'),
            'marketing_in_non_production' => new Toggle('marketing.in_non_production', default: false, help: 'marketing.in_non_production_help'),
        ];

        $lapis->settings($fields);
        $lapis->panel('marketing', 'marketing.panel_label', settings: array_keys($fields), title: 'marketing.panel_title');
    }
}
