<?php

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('sends each option\'s photo as an absolute URL, or null without one', function () {
    $product = Product::factory()->create(['is_active' => true, 'price_baisa' => 12000]);
    ProductVariant::factory()->create([
        'product_id' => $product->id,
        'sku' => 'OPT-RED',
        'name' => ['ar' => 'أحمر', 'en' => 'Red'],
        'image_path' => "products/{$product->id}/variants/red.jpg",
    ]);
    ProductVariant::factory()->create([
        'product_id' => $product->id,
        'sku' => 'OPT-PLAIN',
        'name' => ['ar' => 'عادي', 'en' => 'Plain'],
        'image_path' => null,
    ]);

    $variants = collect($this->getJson("/api/v1/products/{$product->slug}")->assertOk()->json('data.variants'))
        ->keyBy('sku');

    expect($variants['OPT-RED']['image'])->toBe(url("/storage/products/{$product->id}/variants/red.jpg"))
        ->and($variants['OPT-PLAIN']['image'])->toBeNull();
});
