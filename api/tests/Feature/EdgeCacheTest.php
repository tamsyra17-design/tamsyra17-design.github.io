<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets the edge cache public catalogue reads for a minute', function (string $uri) {
    $cacheControl = $this->getJson($uri)->assertOk()->headers->get('Cache-Control');

    expect($cacheControl)->toContain('public')->toContain('s-maxage=60')->toContain('max-age=0');
})->with(['/api/v1/products', '/api/v1/categories', '/api/v1/settings/public', '/api/v1/hero-slides']);

it('never marks errors as cacheable', function () {
    $cacheControl = $this->getJson('/api/v1/products/no-such-product')->assertNotFound()->headers->get('Cache-Control');

    expect($cacheControl)->not->toContain('public');
});

it('keeps live and private data uncacheable', function () {
    $availability = $this->getJson('/api/v1/rental/products/anything/availability')->headers->get('Cache-Control');
    $tracking = $this->getJson('/api/v1/orders/NOPE?phone=99999999')->headers->get('Cache-Control');

    expect($availability)->not->toContain('public');
    expect($tracking)->not->toContain('public');
});
