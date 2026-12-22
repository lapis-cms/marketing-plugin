<?php

declare(strict_types=1);

use Lapis\Auth\Role;
use Lapis\Mcp\McpContext;
use Lapis\Mcp\McpServer;

it('exposes marketing_status to admins and restricts it from editors', function (): void {
    $server = $this->container->get(McpServer::class);
    $rpc = static fn (array $payload, McpContext $context): array => json_decode(
        (string) $server->handleMessage((string) json_encode($payload), $context),
        associative: true,
    );

    $adminCtx = new McpContext(transport: 'http', readOnly: false, role: Role::Admin->value);
    $editorCtx = new McpContext(transport: 'http', readOnly: false, role: Role::Editor->value);

    $adminTools = array_column($rpc(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], $adminCtx)['result']['tools'], 'name');
    $editorTools = array_column($rpc(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'], $editorCtx)['result']['tools'], 'name');

    expect($adminTools)
        ->toContain('marketing_status')
        ->and($editorTools)
        ->not->toContain('marketing_status');

    $blocked = $rpc([
        'jsonrpc' => '2.0',
        'id' => 3,
        'method' => 'tools/call',
        'params' => ['name' => 'marketing_status', 'arguments' => []],
    ], $editorCtx)['result'];

    expect($blocked['isError'])
        ->toBeTrue()
        ->and($blocked['content'][0]['text'])
        ->toContain('administrator permission');
});

it('returns clean empty marketing_status when no tools are configured', function (): void {
    $server = $this->container->get(McpServer::class);
    $ctx = new McpContext(transport: 'stdio', readOnly: false);

    $result = json_decode(
        (string) $server->handleMessage(
            (string) json_encode([
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'tools/call',
                'params' => ['name' => 'marketing_status', 'arguments' => []],
            ]),
            $ctx,
        ),
        associative: true,
    )['result'];

    expect($result['isError'])
        ->toBeFalse()
        ->and($result['structuredContent'])
        ->toBe([
            'tools' => [],
            'verifications' => [],
            'consent_mode' => 'consent_mode_v2',
            'track_forms' => true,
            'in_non_production' => false,
            'has_cookie_tools' => false,
            'cookie_consent_active' => false,
            'invalid_settings' => [],
        ]);
});

it('reports active marketing tools, verifications, consent flags, and invalid settings', function (): void {
    $this->settings([
        'marketing_ga4_id' => 'G-ABC1234567',
        'marketing_gtm_id' => 'GTM-XYZ1234',
        'marketing_meta_pixel_id' => '123456789012345',
        'marketing_plausible_domain' => 'example.com',
        'marketing_umami_id' => '123e4567-e89b-12d3-a456-426614174000',
        'marketing_umami_src' => 'https://cloud.umami.is/script.js',
        'marketing_fathom_id' => 'ABCDEFGH',
        'marketing_matomo_url' => 'https://analytics.example.com',
        'marketing_matomo_site_id' => '42',
        'marketing_verify_google' => 'google-token-1234567890',
        'marketing_consent_mode' => 'strict',
        'marketing_track_forms' => false,
        'marketing_in_non_production' => true,
        'marketing_hotjar_id' => 'not-numeric',
        'marketing_clarity_id' => 'bad id!',
    ]);

    $server = $this->container->get(McpServer::class);
    $ctx = new McpContext(transport: 'stdio', readOnly: false);

    $result = json_decode(
        (string) $server->handleMessage(
            (string) json_encode([
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'tools/call',
                'params' => ['name' => 'marketing_status', 'arguments' => []],
            ]),
            $ctx,
        ),
        associative: true,
    )['result'];

    expect($result['isError'])
        ->toBeFalse()
        ->and($result['structuredContent'])
        ->toBe([
            'tools' => [
                'ga4' => 'G-ABC1234567',
                'gtm' => 'GTM-XYZ1234',
                'meta_pixel' => '123456789012345',
                'plausible' => 'example.com',
                'fathom' => 'ABCDEFGH',
                'umami' => [
                    'id' => '123e4567-e89b-12d3-a456-426614174000',
                    'src' => 'https://cloud.umami.is/script.js',
                ],
                'matomo' => [
                    'url' => 'https://analytics.example.com/',
                    'site_id' => '42',
                    'cookieless' => true,
                ],
            ],
            'verifications' => ['google-site-verification'],
            'consent_mode' => 'strict',
            'track_forms' => false,
            'in_non_production' => true,
            'has_cookie_tools' => true,
            'cookie_consent_active' => false,
            'invalid_settings' => ['marketing_clarity_id', 'marketing_hotjar_id'],
        ]);
});

it('remains available in read-only MCP mode', function (): void {
    $this->settings(['marketing_plausible_domain' => 'example.com']);

    $server = $this->container->get(McpServer::class);
    $roCtx = new McpContext(transport: 'stdio', readOnly: true);
    $rpc = static fn (array $payload): array => json_decode(
        (string) $server->handleMessage((string) json_encode($payload), $roCtx),
        associative: true,
    );

    $roTools = array_column($rpc(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])['result']['tools'], 'name');
    $status = $rpc([
        'jsonrpc' => '2.0',
        'id' => 2,
        'method' => 'tools/call',
        'params' => ['name' => 'marketing_status', 'arguments' => []],
    ])['result'];

    expect($roTools)
        ->toContain('marketing_status')
        ->and($status['isError'])
        ->toBeFalse()
        ->and($status['structuredContent']['tools'])
        ->toBe(['plausible' => 'example.com'])
        ->and($status['structuredContent']['has_cookie_tools'])
        ->toBeFalse();
});
