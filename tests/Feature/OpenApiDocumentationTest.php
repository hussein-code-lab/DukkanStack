<?php

declare(strict_types=1);

test('renders interactive OpenAPI 3.1 UI and specification documenting all modular API v1 routes', function (): void {
    $this->get('/docs/api')->assertOk();

    $specResponse = $this->getJson('/docs/api.json');

    $specResponse->assertOk()
        ->assertJsonPath('info.version', '1.0.0');

    expect((string) $specResponse->json('openapi'))->toStartWith('3.1.');

    /** @var array<string, mixed> $paths */
    $paths = $specResponse->json('paths');

    expect($paths)->toHaveKeys([
        '/products',
        '/products/{slug}',
        '/cart',
        '/cart/items',
        '/cart/items/{sku}',
        '/cart/coupon',
        '/orders',
        '/orders/{id}',
        '/orders/{id}/cancel',
        '/payments/initiate',
        '/payments/webhooks/{gateway}',
        '/shipments',
    ]);
});
