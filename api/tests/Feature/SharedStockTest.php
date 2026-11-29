<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Services\Pos\PosCatalogSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/*
 * A POS item has one stock number. On the website its variants (colours,
 * sizes, ...) all sell from that one count: POS stays right and nothing is
 * oversold.
 */

beforeEach(function () {
    config(['services.pos.url' => 'http://pos.test', 'services.pos.key' => 'secret-key']);
    Storage::fake('public');

    $zone = ShippingZone::factory()->create(['governorate' => 'Muscat']);
    ShippingRate::factory()->create(['shipping_zone_id' => $zone->id, 'rate_baisa' => 2000, 'min_weight_grams' => 0, 'max_weight_grams' => 50000]);
});

/** A POS product ("superturma") with a shared pool and named variants. */
function superturma(int $pool, array $variantNames = ['Red', 'Blue', 'Green']): Product
{
    $product = Product::factory()->create(['price_baisa' => 12000, 'weight_grams' => 500, 'is_active' => true]);
    $product->forceFill(['pos_code' => 'ITM-SUPER', 'shared_stock' => $pool])->save();

    foreach ($variantNames as $name) {
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'SUPER-'.strtoupper($name),
            'name' => ['ar' => $name, 'en' => $name],
            'price_baisa' => null,
            'sale_stock' => 0, // ignored: the pool decides
            'is_active' => true,
        ]);
    }

    return $product->fresh('variants');
}

/** @param  list<array{0: ProductVariant, 1: int}>  $lines */
function sharedOrder(array $lines): array
{
    return [
        'customer' => ['name' => 'Salim', 'phone' => '+96890000000', 'email' => 's@example.com'],
        'address' => ['governorate' => 'Muscat', 'wilayat' => 'Muscat', 'line1' => 'Al Khuwair'],
        'items' => array_map(fn (array $line): array => ['variant_id' => $line[0]->id, 'qty' => $line[1]], $lines),
        'payment_method' => 'cod',
    ];
}

function variantNamed(Product $product, string $name): ProductVariant
{
    return $product->variants->first(fn (ProductVariant $variant) => $variant->name['en'] === $name);
}

it('sells every variant from the one shared count', function () {
    $product = superturma(10);

    $this->postJson('/api/v1/orders', sharedOrder([
        [variantNamed($product, 'Red'), 2],
        [variantNamed($product, 'Blue'), 3],
    ]))->assertCreated();

    expect($product->fresh()->shared_stock)->toBe(5)
        // Per-variant counts are not used for POS products.
        ->and(variantNamed($product, 'Red')->fresh()->sale_stock)->toBe(0);
});

it('refuses an order that needs more than the shared count, across variants', function () {
    $product = superturma(3);

    // 2 + 2 = 4 > 3, even though no single line is over 3.
    $this->postJson('/api/v1/orders', sharedOrder([
        [variantNamed($product, 'Red'), 2],
        [variantNamed($product, 'Green'), 2],
    ]))->assertUnprocessable()->assertJsonValidationErrors(['items.1.qty']);

    expect($product->fresh()->shared_stock)->toBe(3)
        ->and(Order::count())->toBe(0);
});

it('sells the last units and then shows every variant sold out', function () {
    $product = superturma(2);

    $this->postJson('/api/v1/orders', sharedOrder([[variantNamed($product, 'Blue'), 2]]))->assertCreated();
    expect($product->fresh()->shared_stock)->toBe(0);

    $this->postJson('/api/v1/orders', sharedOrder([[variantNamed($product, 'Red'), 1]]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['items.0.qty']);

    $detail = $this->getJson("/api/v1/products/{$product->slug}")->assertOk();
    expect($detail->json('data.in_stock'))->toBeFalse()
        ->and(collect($detail->json('data.variants'))->pluck('in_stock')->unique()->all())->toBe([false]);

    $list = $this->getJson('/api/v1/products')->assertOk();
    expect(collect($list->json('data'))->firstWhere('id', $product->id)['in_stock'])->toBeFalse();
});

it('shows every variant in stock while the shared count lasts', function () {
    $product = superturma(1);

    $detail = $this->getJson("/api/v1/products/{$product->slug}")->assertOk();

    expect($detail->json('data.in_stock'))->toBeTrue()
        ->and($detail->json('data.variants'))->toHaveCount(3)
        ->and(collect($detail->json('data.variants'))->pluck('in_stock')->unique()->all())->toBe([true]);
});

it('keeps per-variant stock for products that are not from the POS', function () {
    $product = Product::factory()->create(['price_baisa' => 10000, 'weight_grams' => 500]);
    $small = ProductVariant::factory()->create(['product_id' => $product->id, 'sale_stock' => 1]);
    $large = ProductVariant::factory()->create(['product_id' => $product->id, 'sale_stock' => 4]);

    $this->postJson('/api/v1/orders', sharedOrder([[$small, 2]]))->assertUnprocessable();
    $this->postJson('/api/v1/orders', sharedOrder([[$large, 3]]))->assertCreated();

    expect($large->fresh()->sale_stock)->toBe(1)
        ->and($small->fresh()->sale_stock)->toBe(1)
        ->and($product->fresh()->shared_stock)->toBeNull();
});

it('sets the shared count from the POS, minus units sold online that the POS has not taken off yet', function () {
    $product = superturma(10);

    // One web order not yet sent to the POS (push failed / not run yet).
    $this->postJson('/api/v1/orders', sharedOrder([[variantNamed($product, 'Red'), 1]]))->assertCreated();
    Order::query()->update(['pos_pushed_at' => null]);

    // POS shelf 10, of which 2 are in web orders still pending at the POS.
    Http::fake(['pos.test/api/shop/items' => Http::response(['data' => [[
        'code' => 'ITM-SUPER', 'name' => 'Superturma', 'name_ar' => 'سوبرتورما',
        'price_baisa' => 12000, 'track_stock' => true, 'quantity' => 10,
        'reserved_for_web' => 2, 'is_rentable' => false, 'rented_out' => 0,
        'reservations' => [], 'rental' => [], 'image_url' => null,
        'updated_at' => '2026-11-29 10:00:00',
    ]]])]);

    app(PosCatalogSync::class)->run();

    expect($product->fresh()->shared_stock)->toBe(7); // 10 - 2 pending at POS - 1 unsent
});

it('keeps the shop\'s variants and leaves a switched-off Standard option off', function () {
    Http::fake(['pos.test/api/shop/items' => Http::response(['data' => [[
        'code' => 'ITM-NEW', 'name' => 'Superturma', 'name_ar' => 'سوبرتورما',
        'price_baisa' => 12000, 'track_stock' => true, 'quantity' => 10,
        'is_rentable' => false, 'rented_out' => 0, 'reservations' => [], 'rental' => [],
        'image_url' => null, 'updated_at' => '2026-11-29 10:00:00',
    ]]])]);

    app(PosCatalogSync::class)->run();
    $product = Product::where('pos_code', 'ITM-NEW')->firstOrFail();
    expect($product->shared_stock)->toBe(10)
        ->and($product->variants)->toHaveCount(1);

    // The shop adds its own options and switches off "Standard".
    $product->variants()->where('sku', 'ITM-NEW-STD')->update(['is_active' => false]);
    foreach (['Red', 'Blue'] as $name) {
        $product->variants()->create(['sku' => 'NEW-'.$name, 'name' => ['ar' => $name, 'en' => $name], 'sale_stock' => 0, 'attributes' => [], 'is_active' => true]);
    }

    app(PosCatalogSync::class)->run();
    $product->refresh();

    expect($product->variants()->count())->toBe(3)
        ->and($product->variants()->where('sku', 'ITM-NEW-STD')->value('is_active'))->toBeFalse()
        ->and($product->variants()->where('is_active', true)->pluck('sku')->sort()->values()->all())->toBe(['NEW-Blue', 'NEW-Red'])
        ->and($product->shared_stock)->toBe(10);

    $detail = $this->getJson("/api/v1/products/{$product->slug}")->assertOk();
    expect(collect($detail->json('data.variants'))->pluck('in_stock')->all())->toBe([true, true]);
});
