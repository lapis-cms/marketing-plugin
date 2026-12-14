<?php

declare(strict_types=1);

use Lapis\Content\Preview;
use Lapis\Events\DoctorChecking;
use Lapis\Marketing\ConsentHandling;
use Lapis\Marketing\MarketingConfig;
use Lapis\Marketing\ScriptBuilder;

use function Tempest\EventBus\event;

it('is discovered by Lapis', function () {
    $this->assertPluginLoaded('marketing');
});

it('injects nothing when no tools are configured', function () {
    $this->settings(['marketing_in_non_production' => true]);

    $body = $this->visit('/')->assertOk()->body;

    expect($body)
        ->not->toContain('googletagmanager.com')
        ->not->toContain('lapis:form-submitted');
});

it('skips non-production environments by default', function () {
    $this->settings(['marketing_ga4_id' => 'G-ABC1234567']);

    $body = $this->visit('/')->assertOk()->body;

    expect($body)->not->toContain('G-ABC1234567');
});

it('injects GA4, GTM, Google Ads, pixels, privacy analytics and verifications when enabled', function () {
    $this->settings([
        'marketing_in_non_production' => true,
        'marketing_ga4_id' => 'G-ABC1234567',
        'marketing_gtm_id' => 'GTM-XYZ1234',
        'marketing_google_ads_id' => 'AW-123456789',
        'marketing_google_ads_lead_label' => 'AbCdEf123',
        'marketing_meta_pixel_id' => '123456789012345',
        'marketing_tiktok_pixel_id' => 'C1234567890ABC',
        'marketing_linkedin_partner_id' => '987654',
        'marketing_x_pixel_id' => 'o1234',
        'marketing_pinterest_tag_id' => '2612345678901',
        'marketing_clarity_id' => 'abc123def4',
        'marketing_hotjar_id' => '3456789',
        'marketing_plausible_domain' => 'example.com',
        'marketing_umami_id' => '123e4567-e89b-12d3-a456-426614174000',
        'marketing_umami_src' => 'https://cloud.umami.is/script.js',
        'marketing_fathom_id' => 'ABCDEFGH',
        'marketing_matomo_url' => 'https://analytics.example.com',
        'marketing_matomo_site_id' => '42',
        'marketing_verify_google' => 'google-token-1234567890',
        'marketing_verify_bing' => '0123456789ABCDEF0123456789ABCDEF',
        'marketing_verify_meta' => 'meta-token-1234567890',
        'marketing_verify_pinterest' => 'fedcba9876543210fedcba9876543210',
    ]);

    $body = $this->visit('/')->assertOk()->body;

    expect($body)
        ->toMatch('#<head>\s*<script>\(function\(w,d,s,l,i\)#')
        ->toMatch('#<body>\s*<noscript><iframe src="https://www\.googletagmanager\.com/ns\.html\?id=GTM-XYZ1234"#')
        ->toContain('https://www.googletagmanager.com/gtag/js?id=G-ABC1234567')
        ->toContain('gtag("config","G-ABC1234567");gtag("config","AW-123456789");')
        ->toContain('fbq("init","123456789012345")')
        ->toContain('ttq.load("C1234567890ABC")')
        ->toContain('_linkedin_partner_id="987654"')
        ->toContain('twq("config","o1234")')
        ->toContain('pintrk("load","2612345678901")')
        ->toContain('https://www.clarity.ms/tag/')
        ->toContain('hjid:3456789')
        ->toContain('data-domain="example.com"')
        ->toContain('data-website-id="123e4567-e89b-12d3-a456-426614174000"')
        ->toContain('data-site="ABCDEFGH"')
        ->toContain('https://analytics.example.com/')
        ->toContain('_paq.push(["disableCookies"])')
        ->toContain('<meta name="google-site-verification" content="google-token-1234567890">')
        ->toContain('<meta name="msvalidate.01" content="0123456789ABCDEF0123456789ABCDEF">')
        ->toContain('<meta name="facebook-domain-verification" content="meta-token-1234567890">')
        ->toContain('<meta name="p:domain_verify" content="fedcba9876543210fedcba9876543210">')
        ->toContain('send_to:"AW-123456789/AbCdEf123"')
        ->toContain('lapis:form-submitted');
});

it('rejects malformed IDs to prevent script injection', function () {
    $this->settings([
        'marketing_in_non_production' => true,
        'marketing_ga4_id' => 'G-123"><script>alert(1)</script>',
        'marketing_meta_pixel_id' => 'not-a-number',
        'marketing_plausible_domain' => 'bad domain',
    ]);

    $body = $this->visit('/')->assertOk()->body;

    expect($body)
        ->not->toContain('alert(1)')
        ->not->toContain('fbq(')
        ->not->toContain('plausible.io');
});

it('skips signed-in editors', function () {
    $this->settings([
        'marketing_in_non_production' => true,
        'marketing_ga4_id' => 'G-ABC1234567',
    ]);

    $this->actingAsEditor();
    expect($this->visit('/')->assertOk()->body)->not->toContain('googletagmanager.com/gtag/js');
});

it('skips preview links', function () {
    $this->settings([
        'marketing_in_non_production' => true,
        'marketing_ga4_id' => 'G-ABC1234567',
    ]);

    $_ENV['SIGNING_KEY'] = 'test-signing-key-for-preview';
    $link = $this->container->get(Preview::class)->link('');
    expect($this->visit($link)->assertOk()->body)->not->toContain('googletagmanager.com/gtag/js');
});

it('builds Consent Mode v2 and category-gated templates when cookie-consent is active', function () {
    $this->settings([
        'marketing_ga4_id' => 'G-ABC1234567',
        'marketing_gtm_id' => 'GTM-XYZ1234',
        'marketing_meta_pixel_id' => '123456789012345',
        'marketing_clarity_id' => 'abc123def4',
        'marketing_plausible_domain' => 'example.com',
    ]);

    $config = $this->container->get(MarketingConfig::class);
    $builder = $this->container->get(ScriptBuilder::class);

    $headStartV2 = $builder->headStart($config, ConsentHandling::ConsentModeV2);
    $headV2 = $builder->head($config, ConsentHandling::ConsentModeV2);

    expect($headStartV2)
        ->toContain('gtag("consent","default"')
        ->toContain('window.addEventListener("lapis:consent"')
        ->toContain('GTM-XYZ1234')
        ->not->toContain('data-lapis-consent-content');

    expect($headV2)
        ->toContain('https://www.googletagmanager.com/gtag/js?id=G-ABC1234567')
        ->toContain('<template data-lapis-consent-content data-lapis-consent-category="marketing"><script>!function(f,b,e,v,n,t,s)')
        ->toContain('<template data-lapis-consent-content data-lapis-consent-category="analytics"><script>(function(c,l,a,r,i,t,y)')
        ->toContain('<script defer data-domain="example.com"');

    $headStartStrict = $builder->headStart($config, ConsentHandling::Strict);
    $headStrict = $builder->head($config, ConsentHandling::Strict);
    $bodyStartStrict = $builder->bodyStart($config, ConsentHandling::Strict);

    expect($headStartStrict)
        ->not
        ->toContain('gtag("consent","default"')
        ->toContain('<template data-lapis-consent-content data-lapis-consent-category="marketing">');

    expect($headStrict)
        ->toContain('<template data-lapis-consent-content data-lapis-consent-category="analytics"><script async src="https://www.googletagmanager.com/gtag/js?id=G-ABC1234567">');

    expect($bodyStartStrict)->toBeEmpty();
});

it('can disable automatic form conversion tracking', function () {
    $this->settings([
        'marketing_in_non_production' => true,
        'marketing_ga4_id' => 'G-ABC1234567',
        'marketing_track_forms' => false,
    ]);

    expect($this->visit('/')->assertOk()->body)
        ->toContain('G-ABC1234567')
        ->not->toContain('lapis:form-submitted');
});

it('reports invalid IDs, GA4+GTM overlap and missing cookie consent in doctor', function () {
    $this->settings([
        'marketing_ga4_id' => 'G-ABC1234567',
        'marketing_gtm_id' => 'GTM-XYZ1234',
        'marketing_meta_pixel_id' => 'bad-id',
    ]);

    $doctor = new DoctorChecking(production: true);
    event($doctor);

    $messages = array_map(static fn (array $check): string => "{$check[0]}: {$check[2]}", $doctor->checks);

    expect($messages)
        ->toContain('warn: Invalid setting format: marketing_meta_pixel_id')
        ->toContain('warn: Both GA4 and GTM are set – make sure GA4 is not also fired inside GTM (duplicate pageviews).')
        ->toContain('warn: Cookie-based marketing tools are active without lapis/cookie-consent.');
});
