<?php

use App\Models\Category;
use App\Models\Product;
use App\Services\Pos\PosCatalogSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.pos.url' => 'http://pos.test', 'services.pos.key' => 'secret-key']);
    Storage::fake('public');
});

function categoryItem(string $code, ?string $category): array
{
    return [
        'code' => $code,
        'name' => 'Item '.$code,
        'category' => $category,
        'price_baisa' => 10000,
        'track_stock' => true,
        'quantity' => 3,
        'is_rentable' => false,
        'reservations' => [],
        'image_url' => null,
    ];
}

/** The first fake wins, so the stub reads the latest list on each call. */
function syncCategoryItems(array $items): void
{
    $GLOBALS['posCategoryItems'] = $items;
    Http::fake(['pos.test/api/shop/items' => fn () => Http::response(['data' => $GLOBALS['posCategoryItems']])]);
    app(PosCatalogSync::class)->run();
}

it('creates a shop category from the POS category and files the product under it', function () {
    syncCategoryItems([categoryItem('ITM-1', 'Super Turma'), categoryItem('ITM-2', '  super   turma ')]);

    $category = Category::where('slug', 'super-turma')->sole();
    expect($category->name)->toBe(['ar' => 'Super Turma', 'en' => 'Super Turma'])
        ->and($category->is_active)->toBeTrue()
        ->and(Product::where('pos_code', 'ITM-1')->value('category_id'))->toBe($category->id)
        ->and(Product::where('pos_code', 'ITM-2')->value('category_id'))->toBe($category->id);
});

it('reuses a shop category with the same English name', function () {
    $shawls = Category::create(['slug' => 'shawls', 'name' => ['ar' => 'شالات', 'en' => 'Pasmina']]);

    syncCategoryItems([categoryItem('ITM-1', 'PASMINA')]);

    expect(Category::count())->toBe(1)
        ->and(Product::where('pos_code', 'ITM-1')->value('category_id'))->toBe($shawls->id);
});

it('moves the product when its POS category changes', function () {
    syncCategoryItems([categoryItem('ITM-1', 'Pasmina')]);
    syncCategoryItems([categoryItem('ITM-1', 'China')]);

    expect(Product::where('pos_code', 'ITM-1')->first()->category->slug)->toBe('china');
});

it('keeps the shop category for items with no POS category or a bookkeeping group', function () {
    $musar = Category::create(['slug' => 'musar', 'name' => ['ar' => 'مصر', 'en' => 'Musar']]);
    syncCategoryItems([categoryItem('ITM-1', null), categoryItem('ITM-2', 'RENT ITEMS'), categoryItem('ITM-3', 'Service')]);
    Product::query()->update(['category_id' => $musar->id]);

    syncCategoryItems([categoryItem('ITM-1', null), categoryItem('ITM-2', 'RENT ITEMS'), categoryItem('ITM-3', 'Service')]);

    expect(Product::pluck('category_id')->unique()->all())->toBe([$musar->id])
        ->and(Category::count())->toBe(1);
});
