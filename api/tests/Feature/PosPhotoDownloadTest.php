<?php

use App\Services\Pos\PosClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.pos.url' => 'http://pos.test', 'services.pos.key' => 'secret-key']);
});

it('fetches an https photo link over the POS_URL scheme', function () {
    Http::fake(['http://pos.test/uploads/*' => Http::response('jpeg-bytes')]);

    expect(app(PosClient::class)->download('https://pos.test/uploads/items/abc.jpg'))->toBe('jpeg-bytes');

    Http::assertSent(fn (Request $request) => $request->url() === 'http://pos.test/uploads/items/abc.jpg');
});

it('returns null instead of throwing when the photo cannot be fetched', function () {
    Http::fake(fn () => throw new ConnectionException('SSL: certificate subject name mismatch'));

    expect(app(PosClient::class)->download('https://pos.test/uploads/items/abc.jpg'))->toBeNull();
});

it('never downloads from another host', function () {
    Http::fake();

    expect(app(PosClient::class)->download('https://evil.example/x.jpg'))->toBeNull();
    Http::assertNothingSent();
});
