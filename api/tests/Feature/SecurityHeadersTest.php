<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('sends security headers and hides the PHP version on API responses', function () {
    $response = $this->getJson('/api/v1/products')->assertOk();

    expect($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN');
    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    expect($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin');
    expect($response->headers->get('Strict-Transport-Security'))->toContain('max-age=31536000');
    expect($response->headers->get('X-Powered-By'))->toBeNull();
});
