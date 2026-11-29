<?php

use App\Models\Order;
use App\Models\PosReservation;
use App\Models\Product;
use App\Services\Pos\PosCatalogSync;
use App\Services\Pos\PosOrderPusher;
use App\Services\RentalAvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.pos.url' => 'http://pos.test', 'services.pos.key' => 'secret-key']);
    Storage::fake('public');
});

function posItem(array $overrides = []): array
{
    return array_replace([
        'code' => 'ITM-00001',
        'name' => 'Musar',
        'name_ar' => 'مصر',
        'description' => 'Hand-embroidered musar',
        'category' => 'Musar',
        'price_baisa' => 25000,
        'track_stock' => true,
        'quantity' => 6,
        'is_rentable' => true,
        'rented_out' => 2,
        'reservations' => [],
        'rental' => [],
        'image_url' => null,
        'updated_at' => '2026-11-28 10:00:00',
    ], $overrides);
}

/** The first matching fake wins, so the stub reads the latest list each call. */
function fakePosItems(array $items): void
{
    $GLOBALS['posItems'] = $items;
    Http::fake(['pos.test/api/shop/items' => fn () => Http::response(['data' => $GLOBALS['posItems']])]);
}

it('creates products from POS items with stock, rental fleet and reservations', function () {
    Carbon::setTestNow('2026-11-28 09:00:00');
    fakePosItems([posItem(['reservations' => [
        ['from' => '2026-12-05', 'to' => '2026-12-07', 'quantity' => 1, 'status' => 'booked'],
        ['from' => '2026-11-20', 'to' => '2026-11-25', 'quantity' => 2, 'status' => 'out'],
    ]])]);

    $stats = app(PosCatalogSync::class)->run();

    expect($stats['created'])->toBe(1);
    $product = Product::where('pos_code', 'ITM-00001')->first();
    expect($product->name)->toBe(['ar' => 'مصر', 'en' => 'Musar'])
        ->and($product->price_baisa)->toBe(25000)
        ->and($product->is_rentable)->toBeTrue()
        ->and($product->variants()->first()->sale_stock)->toBe(6)
        ->and($product->rentalUnits()->where('status', 'available')->count())->toBe(8);

    // An overdue "out" rental stays blocked until tomorrow at least.
    $overdue = PosReservation::where('product_id', $product->id)->where('quantity', 2)->first();
    expect($overdue->ends_on->toDateString())->toBe('2026-11-29');
});

it('updates POS-owned fields but keeps the shop description and hides unpublished items', function () {
    fakePosItems([posItem()]);
    app(PosCatalogSync::class)->run();

    $product = Product::where('pos_code', 'ITM-00001')->first();
    $product->update(['description' => ['ar' => 'وصف المتجر', 'en' => 'Shop copy']]);

    fakePosItems([posItem(['name' => 'Royal Musar', 'price_baisa' => 30000, 'quantity' => 1])]);
    app(PosCatalogSync::class)->run();
    $product->refresh();

    expect($product->name['en'])->toBe('Royal Musar')
        ->and($product->price_baisa)->toBe(30000)
        ->and($product->description['en'])->toBe('Shop copy')
        ->and($product->variants()->first()->sale_stock)->toBe(1);

    fakePosItems([]);
    $stats = app(PosCatalogSync::class)->run();

    expect($stats['deactivated'])->toBe(1)
        ->and($product->fresh()->is_active)->toBeFalse();
});

it('takes POS reservations out of rental availability for overlapping dates', function () {
    fakePosItems([posItem(['quantity' => 2, 'rented_out' => 0, 'reservations' => [
        ['from' => '2026-12-05', 'to' => '2026-12-07', 'quantity' => 1, 'status' => 'booked'],
    ]])]);
    app(PosCatalogSync::class)->run();
    $product = Product::where('pos_code', 'ITM-00001')->first();
    $service = app(RentalAvailabilityService::class);

    expect($service->availableUnits($product, Carbon::parse('2026-12-06'), Carbon::parse('2026-12-08')))->toHaveCount(1)
        ->and($service->availableUnits($product, Carbon::parse('2026-12-20'), Carbon::parse('2026-12-22')))->toHaveCount(2);
});

it('stores the POS photo as the primary image', function () {
    Http::fake([
        'pos.test/api/shop/items' => Http::response(['data' => [posItem(['image_url' => 'http://pos.test/uploads/items/abc.jpg'])]]),
        'pos.test/uploads/items/abc.jpg' => Http::response('jpeg-bytes'),
    ]);

    app(PosCatalogSync::class)->run();

    $product = Product::where('pos_code', 'ITM-00001')->first();
    $path = 'products/'.$product->id.'/pos-itm-00001.jpg';
    Storage::disk('public')->assertExists($path);
    expect($product->primaryImagePath())->toBe($path);
});

it('pushes a web order to the POS and records the reference', function () {
    fakePosItems([posItem()]);
    app(PosCatalogSync::class)->run();
    $product = Product::where('pos_code', 'ITM-00001')->first();

    $order = Order::factory()->create([
        'customer_name' => 'Smoke Test',
        'phone' => '+968 91234567',
        'total_baisa' => 27000,
        'shipping_baisa' => 2000,
        'pos_pushed_at' => null,
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'variant_id' => $product->variants()->first()->id,
        'name' => ['product' => ['ar' => 'مصر', 'en' => 'Musar'], 'variant' => ['ar' => 'قياسي', 'en' => 'Standard']],
        'sku' => 'ITM-00001-STD',
        'unit_price_baisa' => 25000,
        'qty' => 1,
        'line_total_baisa' => 25000,
    ]);

    Http::fake(['pos.test/api/shop/orders' => Http::response(['data' => ['web_order' => 'WEB-00009']], 201)]);

    expect(app(PosOrderPusher::class)->push($order))->toBeTrue();

    Http::assertSent(fn (Request $request) => $request->url() === 'http://pos.test/api/shop/orders'
        && $request->header('X-Shop-Key')[0] === 'secret-key'
        && $request['reference'] === $order->number
        && $request['kind'] === 'sale'
        && $request['lines'][0]['code'] === 'ITM-00001'
        && $request['lines'][0]['name'] === 'Musar'
        && $request['customer']['phone'] === '+968 91234567');

    expect($order->fresh()->pos_reference)->toBe('WEB-00009')
        ->and($order->fresh()->pos_pushed_at)->not->toBeNull();
});

it('records a failed push for a later retry', function () {
    $order = Order::factory()->create(['pos_pushed_at' => null]);
    Http::fake(['pos.test/api/shop/orders' => Http::response(['error' => 'down'], 503)]);

    expect(app(PosOrderPusher::class)->push($order))->toBeFalse();

    expect($order->fresh()->pos_pushed_at)->toBeNull()
        ->and($order->fresh()->pos_error)->not->toBeNull();
});

it('only accepts the POS webhook with the shared key', function () {
    fakePosItems([]);

    $this->postJson('/api/v1/pos/webhook', [], ['X-Shop-Key' => 'wrong'])->assertUnauthorized();
    $this->postJson('/api/v1/pos/webhook', [], ['X-Shop-Key' => 'secret-key'])->assertStatus(202);
});
