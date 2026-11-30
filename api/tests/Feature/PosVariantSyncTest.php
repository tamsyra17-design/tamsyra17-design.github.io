<?php

use App\Models\Order;
use App\Models\Product;
use App\Services\Pos\PosCatalogSync;
use App\Services\Pos\PosOrderPusher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/*
 * Options made in the POS (colour, size, ...) become the product's options on
 * the website, all selling from the one POS stock count.
 */

beforeEach(function () {
    config(['services.pos.url' => 'http://pos.test', 'services.pos.key' => 'secret-key']);
    Storage::fake('public');
});

function posOptionItem(array $variants, array $overrides = []): array
{
    return array_replace([
        'code' => 'SUPER', 'name' => 'Superturma', 'name_ar' => 'سوبرتورما',
        'price_baisa' => 12000, 'track_stock' => true, 'quantity' => 10, 'reserved_for_web' => 0,
        'is_rentable' => false, 'rented_out' => 0, 'reservations' => [], 'rental' => [],
        'image_url' => null, 'variants' => $variants, 'updated_at' => '2026-11-30 10:00:00',
    ], $overrides);
}

/** The latest list is read on every call, so a test can change it between syncs. */
function fakePosOptionFeed(array $items): void
{
    $GLOBALS['posOptionItems'] = $items;
    Http::fake([
        'pos.test/api/shop/items' => fn () => Http::response(['data' => $GLOBALS['posOptionItems']]),
        'pos.test/uploads/*' => Http::response('fake-jpeg-bytes'),
    ]);
}

it('turns POS options into website options that share the POS stock', function () {
    fakePosOptionFeed([posOptionItem([
        ['id' => 7, 'name' => 'Red', 'name_ar' => 'أحمر', 'price_baisa' => null, 'image_url' => null],
        ['id' => 8, 'name' => 'Blue', 'name_ar' => null, 'price_baisa' => 14000, 'image_url' => null],
    ])]);

    app(PosCatalogSync::class)->run();
    $product = Product::where('pos_code', 'SUPER')->firstOrFail();

    $active = $product->variants()->where('is_active', true)->orderBy('sku')->get();
    expect($active->pluck('sku')->all())->toBe(['SUPER-V7', 'SUPER-V8'])
        ->and($active[0]->name)->toBe(['ar' => 'أحمر', 'en' => 'Red'])
        ->and($active[1]->name)->toBe(['ar' => 'Blue', 'en' => 'Blue'])
        ->and($active[0]->price_baisa)->toBeNull()
        ->and($active[1]->price_baisa)->toBe(14000)
        ->and($product->shared_stock)->toBe(10)
        // "Standard" is not an option while the POS has its own.
        ->and($product->variants()->where('sku', 'SUPER-STD')->where('is_active', true)->exists())->toBeFalse();

    $detail = $this->getJson("/api/v1/products/{$product->slug}")->assertOk();
    expect(collect($detail->json('data.variants'))->pluck('name.en')->all())->toBe(['Red', 'Blue']);
});

it('follows renames, price changes and removals made in the POS', function () {
    fakePosOptionFeed([posOptionItem([
        ['id' => 7, 'name' => 'Red', 'price_baisa' => null, 'image_url' => null],
        ['id' => 8, 'name' => 'Blue', 'price_baisa' => null, 'image_url' => null],
    ])]);
    app(PosCatalogSync::class)->run();

    fakePosOptionFeed([posOptionItem([
        ['id' => 7, 'name' => 'Crimson', 'price_baisa' => 13000, 'image_url' => null],
    ])]);
    app(PosCatalogSync::class)->run();

    $product = Product::where('pos_code', 'SUPER')->firstOrFail();
    expect($product->variants()->where('sku', 'SUPER-V7')->value('price_baisa'))->toBe(13000)
        ->and($product->variants()->where('sku', 'SUPER-V7')->first()->name['en'])->toBe('Crimson')
        ->and($product->variants()->where('sku', 'SUPER-V8')->value('is_active'))->toBeFalse();

    // All options removed in the POS: "Standard" sells again.
    fakePosOptionFeed([posOptionItem([])]);
    app(PosCatalogSync::class)->run();

    expect($product->variants()->where('is_active', true)->pluck('sku')->all())->toBe(['SUPER-STD']);
});

it('downloads an option photo once and again only when the POS photo changes', function () {
    fakePosOptionFeed([posOptionItem([
        ['id' => 7, 'name' => 'Red', 'price_baisa' => null, 'image_url' => 'http://pos.test/uploads/items/aaaa1111.jpg'],
    ])]);

    app(PosCatalogSync::class)->run();
    $variant = Product::where('pos_code', 'SUPER')->firstOrFail()->variants()->where('sku', 'SUPER-V7')->first();
    Storage::disk('public')->assertExists($variant->image_path);

    app(PosCatalogSync::class)->run();
    Http::assertSentCount(3); // 2 feeds + 1 photo; no second download

    fakePosOptionFeed([posOptionItem([
        ['id' => 7, 'name' => 'Red', 'price_baisa' => null, 'image_url' => 'http://pos.test/uploads/items/bbbb2222.jpg'],
    ])]);
    app(PosCatalogSync::class)->run();

    $new = $variant->fresh()->image_path;
    expect($new)->not->toBe($variant->image_path);
    Storage::disk('public')->assertExists($new);
    Storage::disk('public')->assertMissing($variant->image_path);
});

it('sends the POS option id with a website order so the register adds that option', function () {
    fakePosOptionFeed([posOptionItem([
        ['id' => 8, 'name' => 'Blue', 'price_baisa' => 14000, 'image_url' => null],
    ])]);
    app(PosCatalogSync::class)->run();
    $product = Product::where('pos_code', 'SUPER')->firstOrFail();

    $order = Order::factory()->create(['pos_pushed_at' => null]);
    $order->items()->create([
        'product_id' => $product->id,
        'name' => ['product' => $product->name, 'variant' => ['ar' => 'Blue', 'en' => 'Blue']],
        'sku' => 'SUPER-V8',
        'unit_price_baisa' => 14000,
        'qty' => 1,
        'line_total_baisa' => 14000,
    ]);

    Http::fake(['pos.test/api/shop/orders' => Http::response(['data' => ['web_order' => 'WEB-00020']], 201)]);
    app(PosOrderPusher::class)->push($order);

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/api/shop/orders')
        && $request['lines'][0]['variant_id'] === 8
        && $request['lines'][0]['name'] === 'Superturma — Blue');
});
