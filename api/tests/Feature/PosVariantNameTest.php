<?php

use App\Models\Order;
use App\Models\Product;
use App\Services\Pos\PosOrderPusher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.pos.url' => 'http://pos.test', 'services.pos.key' => 'secret-key']);
});

it('tells the POS which option (colour, size, ...) was bought', function () {
    $product = Product::factory()->create(['name' => ['ar' => 'سوبرتورما', 'en' => 'Superturma']]);
    $product->forceFill(['pos_code' => 'ITM-SUPER'])->save();

    $order = Order::factory()->create(['pos_pushed_at' => null]);
    foreach ([['أحمر', 'Red', 1], ['أزرق', 'Blue', 2]] as [$ar, $en, $qty]) {
        $order->items()->create([
            'product_id' => $product->id,
            'name' => ['product' => ['ar' => 'سوبرتورما', 'en' => 'Superturma'], 'variant' => ['ar' => $ar, 'en' => $en]],
            'sku' => 'SUPER-'.$en,
            'unit_price_baisa' => 12000,
            'qty' => $qty,
            'line_total_baisa' => 12000 * $qty,
        ]);
    }

    Http::fake(['pos.test/api/shop/orders' => Http::response(['data' => ['web_order' => 'WEB-00010']], 201)]);

    expect(app(PosOrderPusher::class)->push($order))->toBeTrue();

    Http::assertSent(fn (Request $request) => $request['lines'][0]['code'] === 'ITM-SUPER'
        && $request['lines'][0]['name'] === 'Superturma — Red'
        && $request['lines'][0]['variant'] === 'Red'
        && $request['lines'][1]['name'] === 'Superturma — Blue'
        && $request['lines'][1]['variant'] === 'Blue'
        && $request['lines'][1]['quantity'] === 2);
});

it('leaves the automatic Standard option out of the name', function () {
    $product = Product::factory()->create(['name' => ['ar' => 'مصر', 'en' => 'Musar']]);
    $product->forceFill(['pos_code' => 'ITM-00001'])->save();

    $order = Order::factory()->create(['pos_pushed_at' => null]);
    $order->items()->create([
        'product_id' => $product->id,
        'name' => ['product' => ['ar' => 'مصر', 'en' => 'Musar'], 'variant' => ['ar' => 'قياسي', 'en' => 'Standard']],
        'sku' => 'ITM-00001-STD',
        'unit_price_baisa' => 25000,
        'qty' => 1,
        'line_total_baisa' => 25000,
    ]);

    Http::fake(['pos.test/api/shop/orders' => Http::response(['data' => ['web_order' => 'WEB-00011']], 201)]);
    app(PosOrderPusher::class)->push($order);

    Http::assertSent(fn (Request $request) => $request['lines'][0]['name'] === 'Musar'
        && $request['lines'][0]['variant'] === null);
});

it('uses the Arabic option name when there is no English one', function () {
    $product = Product::factory()->create(['name' => ['ar' => 'سوبرتورما', 'en' => 'Superturma']]);
    $product->forceFill(['pos_code' => 'ITM-SUPER'])->save();

    $order = Order::factory()->create(['pos_pushed_at' => null]);
    $order->items()->create([
        'product_id' => $product->id,
        'name' => ['product' => ['ar' => 'سوبرتورما', 'en' => 'Superturma'], 'variant' => ['ar' => 'أخضر', 'en' => null]],
        'sku' => 'SUPER-GREEN',
        'unit_price_baisa' => 12000,
        'qty' => 1,
        'line_total_baisa' => 12000,
    ]);

    Http::fake(['pos.test/api/shop/orders' => Http::response(['data' => ['web_order' => 'WEB-00012']], 201)]);
    app(PosOrderPusher::class)->push($order);

    Http::assertSent(fn (Request $request) => $request['lines'][0]['name'] === 'Superturma — أخضر');
});
