<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake('public'));

it('gives every demo product and category a stored image', function () {
    $this->seed(DemoCatalogSeeder::class);

    foreach (Product::with('images')->get() as $product) {
        Storage::disk('public')->assertExists($product->primaryImagePath());
    }
    foreach (Category::all() as $category) {
        Storage::disk('public')->assertExists($category->image_path);
    }
});

it('gives every sellable demo product an orderable variant', function () {
    $this->seed(DemoCatalogSeeder::class);

    $sellable = Product::whereNotNull('price_baisa')->with('variants')->get();

    expect($sellable)->not->toBeEmpty();
    foreach ($sellable as $product) {
        expect($product->variants)->toHaveCount(1)
            ->and($product->variants->first()->is_active)->toBeTrue()
            ->and($product->variants->first()->sale_stock)->toBeGreaterThan(0);
    }

    expect(Product::where('slug', 'demo-musar')->first()->variants()->count())->toBe(0);
});

it('does not duplicate variants when re-run', function () {
    $this->seed(DemoCatalogSeeder::class);
    $count = ProductVariant::count();

    $this->seed(DemoCatalogSeeder::class);

    expect(ProductVariant::count())->toBe($count);
});
