<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('lists products with their primary image url', function () {
    $product = Product::factory()->create(['is_active' => true]);
    ProductImage::factory()->create(['product_id' => $product->id, 'path' => 'products/1/side.png', 'is_primary' => false]);
    ProductImage::factory()->create(['product_id' => $product->id, 'path' => 'products/1/front.png', 'is_primary' => true]);
    $plain = Product::factory()->create(['is_active' => true]);

    $data = collect($this->getJson('/api/v1/products')->assertOk()->json('data'))->keyBy('id');

    expect($data[$product->id]['image'])->toBe(url(Storage::disk('public')->url('products/1/front.png')))
        ->and($data[$plain->id]['image'])->toBeNull();
});

it('lists categories with their image url', function () {
    Category::factory()->create(['image_path' => 'categories/musar.png', 'is_active' => true]);

    $this->getJson('/api/v1/categories')
        ->assertOk()
        ->assertJsonPath('data.0.image', url(Storage::disk('public')->url('categories/musar.png')));
});
