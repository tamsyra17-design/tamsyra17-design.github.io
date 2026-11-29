<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows the storefront origins', function (string $origin) {
    $this->get('/api/v1/products', ['Origin' => $origin])
        ->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', $origin);
})->with([
    'https://aleiz.qzz.io',
    'https://aleizom.com',
    'https://www.aleizom.com',
]);

it('does not allow an unknown origin', function () {
    $response = $this->get('/api/v1/products', ['Origin' => 'https://evil.example'])->assertOk();

    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBe('*');
    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBe('https://evil.example');
});

it('rejects a cross-origin preflight from an unknown origin', function () {
    $response = $this->call('OPTIONS', '/api/v1/products', [], [], [], [
        'HTTP_ORIGIN' => 'https://evil.example',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
    ]);

    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBe('*');
    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBe('https://evil.example');
});
