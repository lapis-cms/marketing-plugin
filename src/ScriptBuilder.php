<?php

declare(strict_types=1);

namespace Lapis\Marketing;

use Lapis\Support\Html;

use function implode;
use function json_encode;

use const JSON_HEX_AMP;
use const JSON_HEX_TAG;
use const JSON_UNESCAPED_SLASHES;

/**
 * Builds the HTML snippets injected into <head> and <body> for configured
 * marketing and analytics tools, respecting ConsentHandling and categories.
 */
// @mago-expect lint:cyclomatic-complexity,kan-defect,too-many-methods one snippet builder per supported marketing provider.
final readonly class ScriptBuilder
{
    /** HTML inserted right after the opening <head> tag (Consent Mode v2 + GTM). */
    public function headStart(MarketingConfig $config, ConsentHandling $consent): string
    {
        $parts = [];
        $hasGoogle = $config->hasGoogle();

        if (ConsentHandling::ConsentModeV2 === $consent && $hasGoogle) {
            $parts[] = self::consentModeV2Bootstrap();
        }

        $gtm = $config->gtmId();

        if (null !== $gtm) {
            $script = self::gtmHeadScript($gtm);
            $parts[] = ConsentHandling::Strict === $consent ? self::hold($script, 'marketing') : $script;
        }

        return implode("\n", $parts) . ([] === $parts ? '' : "\n");
    }

    /** HTML inserted before </head> (verifications, GA4/Ads, pixels, analytics). */
    public function head(MarketingConfig $config, ConsentHandling $consent): string
    {
        $parts = [
            ...$this->verificationTags($config),
            ...$this->googleTagParts($config, $consent),
            ...$this->pixelTags($config, $consent),
            ...$this->analyticsTags($config, $consent),
        ];

        return implode("\n", $parts) . ([] === $parts ? '' : "\n");
    }

    /** HTML inserted right after the opening <body> tag (GTM noscript). */
    public function bodyStart(MarketingConfig $config, ConsentHandling $consent): string
    {
        $gtm = $config->gtmId();

        if (null === $gtm || ConsentHandling::Strict === $consent) {
            return '';
        }

        $safeGtm = Html::e($gtm);

        return "<noscript><iframe src=\"https://www.googletagmanager.com/ns.html?id={$safeGtm}\" height=\"0\" width=\"0\" style=\"display:none;visibility:hidden\"></iframe></noscript>\n";
    }

    /** HTML inserted before </body> (automatic form conversion bridge). */
    public function body(MarketingConfig $config): string
    {
        $trackForms = $config->trackForms();
        $hasTools = $config->hasTrackableTools();

        if (! $trackForms || ! $hasTools) {
            return '';
        }

        $adsId = $config->googleAdsId();
        $leadLabel = $config->googleAdsLeadLabel();
        $adsTarget = null !== $adsId && null !== $leadLabel ? "{$adsId}/{$leadLabel}" : null;

        return self::formBridgeScript($adsTarget) . "\n";
    }

    /** @return list<string> domain verification meta tags */
    private function verificationTags(MarketingConfig $config): array
    {
        $parts = [];

        foreach ($config->verifications() as $name => $content) {
            $safeName = Html::e($name);
            $safeContent = Html::e($content);
            $parts[] = "<meta name=\"{$safeName}\" content=\"{$safeContent}\">";
        }

        return $parts;
    }

    /** @return list<string> GA4 and Google Ads gtag.js tags */
    private function googleTagParts(MarketingConfig $config, ConsentHandling $consent): array
    {
        $ga4 = $config->ga4Id();
        $ads = $config->googleAdsId();

        if (null === $ga4 && null === $ads) {
            return [];
        }

        if (ConsentHandling::Strict === $consent) {
            $parts = [];

            if (null !== $ga4) {
                $parts[] = self::hold(self::gtagLoader($ga4, [$ga4]), 'analytics');
            }

            if (null !== $ads) {
                $parts[] = self::hold(self::gtagLoader($ads, [$ads]), 'marketing');
            }

            return $parts;
        }

        if (null !== $ga4 && null !== $ads) {
            return [self::gtagLoader($ga4, [$ga4, $ads])];
        }

        $single = $ga4 ?? $ads;

        return [self::gtagLoader($single, [$single])];
    }

    /** @return list<string> social and advertising pixels (marketing category) */
    private function pixelTags(MarketingConfig $config, ConsentHandling $consent): array
    {
        $hold = ConsentHandling::None !== $consent;
        $parts = [];

        $meta = $config->metaPixelId();
        if (null !== $meta) {
            $parts[] = self::maybeHold(self::metaPixel($meta), 'marketing', $hold);
        }

        $tiktok = $config->tiktokPixelId();
        if (null !== $tiktok) {
            $parts[] = self::maybeHold(self::tiktokPixel($tiktok), 'marketing', $hold);
        }

        $linkedin = $config->linkedinPartnerId();
        if (null !== $linkedin) {
            $parts[] = self::maybeHold(self::linkedinTag($linkedin), 'marketing', $hold);
        }

        $xPixel = $config->xPixelId();
        if (null !== $xPixel) {
            $parts[] = self::maybeHold(self::xPixel($xPixel), 'marketing', $hold);
        }

        $pinterest = $config->pinterestTagId();
        if (null !== $pinterest) {
            $parts[] = self::maybeHold(self::pinterestTag($pinterest), 'marketing', $hold);
        }

        return $parts;
    }

    /** @return list<string> behavior and privacy-first analytics snippets */
    private function analyticsTags(MarketingConfig $config, ConsentHandling $consent): array
    {
        $hold = ConsentHandling::None !== $consent;
        $parts = [];

        $clarity = $config->clarityId();
        if (null !== $clarity) {
            $parts[] = self::maybeHold(self::clarity($clarity), 'analytics', $hold);
        }

        $hotjar = $config->hotjarId();
        if (null !== $hotjar) {
            $parts[] = self::maybeHold(self::hotjar($hotjar), 'analytics', $hold);
        }

        $plausibleDomain = $config->plausibleDomain();
        if (null !== $plausibleDomain) {
            $domain = Html::e($plausibleDomain);
            $src = Html::e($config->plausibleSrc());
            $parts[] = "<script defer data-domain=\"{$domain}\" src=\"{$src}\"></script>";
        }

        $umamiId = $config->umamiId();
        $umamiSrc = $config->umamiSrc();
        if (null !== $umamiId && null !== $umamiSrc) {
            $safeSrc = Html::e($umamiSrc);
            $safeId = Html::e($umamiId);
            $parts[] = "<script defer src=\"{$safeSrc}\" data-website-id=\"{$safeId}\"></script>";
        }

        $fathom = $config->fathomId();
        if (null !== $fathom) {
            $safeFathom = Html::e($fathom);
            $parts[] = "<script src=\"https://cdn.usefathom.com/script.js\" data-site=\"{$safeFathom}\" defer></script>";
        }

        $matomoUrl = $config->matomoUrl();
        $matomoSiteId = $config->matomoSiteId();
        if (null !== $matomoUrl && null !== $matomoSiteId) {
            $cookieless = $config->matomoCookieless();
            $matomo = self::matomo($matomoUrl, $matomoSiteId, $cookieless);
            $parts[] = $cookieless ? $matomo : self::maybeHold($matomo, 'analytics', $hold);
        }

        return $parts;
    }

    /**
     * Builds the gtag.js loader + config calls for one or more Google IDs.
     *
     * @param non-empty-list<string> $ids
     */
    private static function gtagLoader(string $primaryId, array $ids): string
    {
        $configs = '';

        foreach ($ids as $id) {
            $encoded = self::js($id);
            $configs .= "gtag(\"config\",{$encoded});";
        }

        $safePrimary = Html::e($primaryId);

        return "<script async src=\"https://www.googletagmanager.com/gtag/js?id={$safePrimary}\"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag(\"js\",new Date());{$configs}</script>";
    }

    /** Google Consent Mode v2 default state + listener for lapis:consent events. */
    private static function consentModeV2Bootstrap(): string
    {
        return '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}(function(){var m=(document.cookie.match(/(?:^|; )lapis_consent=([^;]*)/)||[])[1];var a=m==="1"||(m?m.split(",").indexOf("analytics")!==-1:false);var k=m==="1"||(m?m.split(",").indexOf("marketing")!==-1:false);gtag("consent","default",{analytics_storage:a?"granted":"denied",ad_storage:k?"granted":"denied",ad_user_data:k?"granted":"denied",ad_personalization:k?"granted":"denied",wait_for_update:500});window.addEventListener("lapis:consent",function(e){var d=e.detail||{};gtag("consent","update",{analytics_storage:d.analytics?"granted":"denied",ad_storage:d.marketing?"granted":"denied",ad_user_data:d.marketing?"granted":"denied",ad_personalization:d.marketing?"granted":"denied"});});})();</script>';
    }

    /** Google Tag Manager head snippet. */
    private static function gtmHeadScript(string $id): string
    {
        $encoded = self::js($id);

        return "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({\"gtm.start\":new Date().getTime(),event:\"gtm.js\"});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!=\"dataLayer\"?\"&l=\"+l:\"\";j.async=true;j.src=\"https://www.googletagmanager.com/gtm.js?id=\"+i+dl;f.parentNode.insertBefore(j,f);})(window,document,\"script\",\"dataLayer\",{$encoded});</script>";
    }

    /** Meta (Facebook) Pixel snippet. */
    private static function metaPixel(string $id): string
    {
        $encoded = self::js($id);

        return "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version=\"2.0\";n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,\"script\",\"https://connect.facebook.net/en_US/fbevents.js\");fbq(\"init\",{$encoded});fbq(\"track\",\"PageView\");</script>";
    }

    /** TikTok Pixel snippet. */
    private static function tiktokPixel(string $id): string
    {
        $encoded = self::js($id);

        return "<script>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=[\"page\",\"track\",\"identify\",\"instances\",\"debug\",\"on\",\"off\",\"once\",\"ready\",\"alias\",\"group\",\"enableCookie\",\"disableCookie\"];ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.load=function(e){var n=\"https://analytics.tiktok.com/i18n/pixel/events.js\";ttq._i=ttq._i||{};ttq._i[e]=[];ttq._i[e]._u=n;ttq._t=ttq._t||{};ttq._t[e]=+new Date;var s=d.createElement(\"script\");s.type=\"text/javascript\";s.async=!0;s.src=n+\"?sdkid=\"+e+\"&lib=\"+t;var x=d.getElementsByTagName(\"script\")[0];x.parentNode.insertBefore(s,x)};ttq.load({$encoded});ttq.page();}(window,document,\"ttq\");</script>";
    }

    /** LinkedIn Insight Tag snippet. */
    private static function linkedinTag(string $id): string
    {
        $encoded = self::js($id);

        return "<script>_linkedin_partner_id={$encoded};window._linkedin_data_partner_ids=window._linkedin_data_partner_ids||[];window._linkedin_data_partner_ids.push(_linkedin_partner_id);(function(l){if(!l){window.lintrk=function(a,b){window.lintrk.q.push([a,b])};window.lintrk.q=[]}var s=document.getElementsByTagName(\"script\")[0];var b=document.createElement(\"script\");b.type=\"text/javascript\";b.async=true;b.src=\"https://snap.licdn.com/li.lms-analytics/insight.min.js\";s.parentNode.insertBefore(b,s);})(window.lintrk);</script>";
    }

    /** X (Twitter) Pixel snippet. */
    private static function xPixel(string $id): string
    {
        $encoded = self::js($id);

        return "<script>!function(e,t,n,s,u,a){e.twq||(s=e.twq=function(){s.exe?s.exe.apply(s,arguments):s.queue.push(arguments);},s.version=\"1.1\",s.queue=[],u=t.createElement(n),u.async=!0,u.src=\"https://static.ads-twitter.com/uwt.js\",a=t.getElementsByTagName(n)[0],a.parentNode.insertBefore(u,a))}(window,document,\"script\");twq(\"config\",{$encoded});</script>";
    }

    /** Pinterest Tag snippet. */
    private static function pinterestTag(string $id): string
    {
        $encoded = self::js($id);

        return "<script>!function(e){if(!window.pintrk){window.pintrk=function(){window.pintrk.queue.push(Array.prototype.slice.call(arguments))};var n=window.pintrk;n.queue=[],n.version=\"3.0\";var t=document.createElement(\"script\");t.async=!0;t.src=e;var r=document.getElementsByTagName(\"script\")[0];r.parentNode.insertBefore(t,r)}}(\"https://s.pinimg.com/ct/core.js\");pintrk(\"load\",{$encoded});pintrk(\"page\");</script>";
    }

    /** Microsoft Clarity snippet. */
    private static function clarity(string $id): string
    {
        $encoded = self::js($id);

        return "<script>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src=\"https://www.clarity.ms/tag/\"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,\"clarity\",\"script\",{$encoded});</script>";
    }

    /** Hotjar snippet. */
    private static function hotjar(string $id): string
    {
        return "<script>(function(h,o,t,j,a,r){h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};h._hjSettings={hjid:{$id},hjsv:6};a=o.getElementsByTagName(\"head\")[0];r=o.createElement(\"script\");r.async=1;r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;a.appendChild(r);})(window,document,\"https://static.hotjar.com/c/hotjar-\",\".js?sv=\");</script>";
    }

    /** Matomo snippet (optionally cookieless). */
    // @mago-expect lint:no-boolean-flag-parameter cookieless is a direct Matomo setting value.
    private static function matomo(string $url, string $siteId, bool $cookieless): string
    {
        $encodedUrl = self::js($url);
        $encodedSiteId = self::js($siteId);
        $disable = $cookieless ? '_paq.push(["disableCookies"]);' : '';

        return "<script>var _paq=window._paq=window._paq||[];{$disable}_paq.push([\"trackPageView\"]);_paq.push([\"enableLinkTracking\"]);(function(){var u={$encodedUrl};_paq.push([\"setTrackerUrl\",u+\"matomo.php\"]);_paq.push([\"setSiteId\",{$encodedSiteId}]);var d=document,g=d.createElement(\"script\"),s=d.getElementsByTagName(\"script\")[0];g.async=true;g.src=u+\"matomo.js\";s.parentNode.insertBefore(g,s);})();</script>";
    }

    /** Listens for Lapis form submissions (htmx + redirect) and notifies active trackers. */
    private static function formBridgeScript(?string $adsTarget): string
    {
        $adsCall = null === $adsTarget ? '' : 'if(typeof gtag==="function")gtag("event","conversion",{send_to:' . self::js($adsTarget) . '});';

        return "<script>(function(){var sent={};function track(name){if(!name||sent[name])return;sent[name]=true;if(typeof gtag===\"function\")gtag(\"event\",\"generate_lead\",{form_name:name});{$adsCall}if(Array.isArray(window.dataLayer))window.dataLayer.push({event:\"lapis_form_submitted\",form_name:name});if(typeof fbq===\"function\")fbq(\"track\",\"Lead\",{content_name:name});if(window.ttq&&typeof window.ttq.track===\"function\")window.ttq.track(\"SubmitForm\",{content_name:name});if(typeof twq===\"function\")twq(\"event\",\"tw-lead\",{});if(typeof pintrk===\"function\")pintrk(\"track\",\"lead\",{lead_type:name});if(typeof plausible===\"function\")plausible(\"Form Submitted\",{props:{form:name}});if(window.umami&&typeof window.umami.track===\"function\")window.umami.track(\"form-submitted\",{form:name});if(window.fathom&&typeof window.fathom.trackEvent===\"function\")window.fathom.trackEvent(\"form-submitted:\"+name);if(Array.isArray(window._paq))window._paq.push([\"trackEvent\",\"Form\",\"Submitted\",name]);}document.addEventListener(\"lapis:form-submitted\",function(e){track(e.detail&&e.detail.form);});var scan=function(){document.querySelectorAll(\"[data-lapis-form-submitted]\").forEach(function(el){track(el.getAttribute(\"data-lapis-form-submitted\"));});};if(document.readyState===\"loading\")document.addEventListener(\"DOMContentLoaded\",scan);else scan();})();</script>";
    }

    /** Wraps HTML in a cookie-consent <template> when $hold is true. */
    // @mago-expect lint:no-boolean-flag-parameter internal helper conditioned on active consent plugin.
    private static function maybeHold(string $html, string $category, bool $hold): string
    {
        return $hold ? self::hold($html, $category) : $html;
    }

    /** Wraps HTML in a <template data-lapis-consent-content data-lapis-consent-category="..."> tag. */
    private static function hold(string $html, string $category): string
    {
        $safeCategory = Html::e($category);

        return "<template data-lapis-consent-content data-lapis-consent-category=\"{$safeCategory}\">{$html}</template>";
    }

    /** Encodes a string safely for inline JavaScript. */
    private static function js(string $value): string
    {
        $encoded = json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES);

        return false === $encoded ? '""' : $encoded;
    }
}
