<?php

namespace App\Services\Pos;

use App\Models\Category;
use App\Models\OrderItem;
use App\Models\PosReservation;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RentalUnit;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pulls the POS items marked "Show on website" into the catalogue.
 *
 * The POS owns name, price, category, stock, the main photo, rentability, the
 * rental fleet and its reservations; those are overwritten on every sync. The
 * shop owns description, extra photos and 3D models, which are only set when a
 * product is first created. An item with no POS category, or one of the POS's
 * bookkeeping groups below, keeps the category the shop gave it.
 */
class PosCatalogSync
{
    /** Stock shown for POS items that do not track stock. */
    private const UNTRACKED_STOCK = 999;

    /** POS groups that say how an item is used, not what it is (compared case-insensitively). */
    private const SKIPPED_CATEGORIES = ['rent items', 'service'];

    public function __construct(private readonly PosClient $client) {}

    /**
     * @return array{created: int, updated: int, deactivated: int, images: int}
     */
    public function run(): array
    {
        // One sync at a time: the webhook and the scheduler can overlap.
        return Cache::lock('pos-catalog-sync', 120)->block(30, fn (): array => $this->sync());
    }

    /**
     * @return array{created: int, updated: int, deactivated: int, images: int}
     */
    private function sync(): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'deactivated' => 0, 'images' => 0];
        $seen = [];

        foreach ($this->client->items() as $item) {
            $code = (string) ($item['code'] ?? '');
            if ($code === '') {
                continue;
            }

            $seen[] = $code;
            $product = Product::query()->where('pos_code', $code)->first();
            $isNew = $product === null;

            DB::transaction(function () use ($item, $code, &$product, $isNew): void {
                $product = $isNew ? $this->createProduct($item, $code) : $product;
                $this->applyPosFields($product, $item);
                $this->syncVariant($product, $item, $code);
                $this->syncRentals($product, $item);
            });

            if ($this->syncImage($product, $item, $code)) {
                $stats['images']++;
            }

            $this->syncVariantImages($product, $item, $code);

            $stats[$isNew ? 'created' : 'updated']++;
        }

        $stats['deactivated'] = Product::query()
            ->whereNotNull('pos_code')
            ->whereNotIn('pos_code', $seen)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function createProduct(array $item, string $code): Product
    {
        $description = filled($item['description'] ?? null)
            ? ['ar' => (string) $item['description'], 'en' => (string) $item['description']]
            : null;

        $product = new Product([
            'sku' => $this->uniqueSku($code),
            'slug' => $this->uniqueSlug((string) ($item['name'] ?? $code)),
            'name' => $this->names($item),
            'short_description' => $description,
            'description' => $description,
            'weight_grams' => 500,
        ]);
        $product->pos_code = $code;
        $product->save();

        return $product;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function applyPosFields(Product $product, array $item): void
    {
        $price = (int) ($item['price_baisa'] ?? 0);

        $product->fill([
            'name' => $this->names($item),
            // No POS sell price means rental-only on the website.
            'price_baisa' => $price > 0 ? $price : null,
            'is_rentable' => (bool) ($item['is_rentable'] ?? false),
            'is_active' => true,
        ]);

        $category = $this->category($item['category'] ?? null);
        if ($category !== null) {
            $product->category_id = $category->getKey();
        }

        $product->pos_synced_at = now();
        $product->save();
    }

    /**
     * The shop category for a POS category name: an existing one with the same
     * slug or English name, or a new one. Null when the item keeps the shop's.
     */
    private function category(mixed $name): ?Category
    {
        $name = is_string($name) ? trim(preg_replace('/\s+/u', ' ', $name)) : '';

        if ($name === '' || in_array(mb_strtolower($name), self::SKIPPED_CATEGORIES, true)) {
            return null;
        }

        $slug = Str::slug($name) ?: 'pos-'.substr(md5($name), 0, 8);

        $existing = Category::query()->orderBy('id')->get()->first(
            fn (Category $category): bool => mb_strtolower($category->slug) === $slug
                || mb_strtolower(trim((string) ($category->name['en'] ?? ''))) === mb_strtolower($name),
        );

        return $existing ?? Category::query()->create([
            'slug' => $slug,
            'name' => ['ar' => $name, 'en' => $name],
            'sort_order' => (int) Category::query()->max('sort_order') + 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function syncVariant(Product $product, array $item, string $code): void
    {
        $stock = ($item['track_stock'] ?? true)
            ? max(0, (int) ($item['quantity'] ?? 0) - (int) ($item['reserved_for_web'] ?? 0) - $this->unsentWebUnits($product))
            : self::UNTRACKED_STOCK;

        // The POS has one stock number per item, so every website variant of
        // it sells from that one pool.
        $product->shared_stock = $stock;
        $product->save();

        // Options made in the POS (colour, size, ...) become website options
        // with SKU "<code>-V<pos id>"; the POS owns their name and price.
        // Options the shop adds on the website (other SKUs) are left alone.
        $posOptions = array_values(array_filter(
            is_array($item['variants'] ?? null) ? $item['variants'] : [],
            fn ($option): bool => is_array($option) && (int) ($option['id'] ?? 0) > 0 && trim((string) ($option['name'] ?? '')) !== '',
        ));
        $current = [];

        foreach ($posOptions as $index => $option) {
            $sku = $code.'-V'.(int) $option['id'];
            $current[] = $sku;
            $en = trim((string) $option['name']);
            $ar = trim((string) ($option['name_ar'] ?? '')) ?: $en;
            $price = $option['price_baisa'] ?? null;

            $product->variants()->updateOrCreate(['sku' => $sku], [
                'name' => ['ar' => $ar, 'en' => $en],
                'price_baisa' => $price === null ? null : max(0, (int) $price),
                'sale_stock' => $stock,
                'is_active' => true,
            ] + ($product->variants()->where('sku', $sku)->exists() ? [] : ['attributes' => []]));
        }

        // Options deleted or switched off in the POS stop selling here.
        $product->variants()
            ->where('sku', 'like', $code.'-V%')
            ->whereNotIn('sku', $current)
            ->update(['is_active' => false]);

        $standard = $product->variants()->where('sku', $code.'-STD')->first();

        if ($posOptions !== []) {
            // The customer picks one of the POS options; "Standard" is not one.
            $standard?->update(['sale_stock' => $stock, 'is_active' => false]);

            return;
        }

        if ($standard !== null) {
            // Mirrored only for admin screens that list per-variant stock.
            // Back on sale when nothing else is (e.g. the POS options were removed).
            $standard->update([
                'sale_stock' => $stock,
                'is_active' => $standard->is_active || ! $product->variants()->where('is_active', true)->exists(),
            ]);

            return;
        }

        if (! $product->variants()->where('is_active', true)->exists()) {
            $product->variants()->create([
                'sku' => $code.'-STD',
                'name' => ['ar' => 'قياسي', 'en' => 'Standard'],
                'price_baisa' => null,
                'sale_stock' => $stock,
                'attributes' => [],
                'is_active' => true,
            ]);
        }
    }

    /**
     * Photos of POS options. A POS photo replaces the option's photo here
     * when it changes (the POS gives every upload a new file name); an option
     * without a POS photo keeps one the shop uploaded on the website.
     *
     * @param  array<string, mixed>  $item
     */
    private function syncVariantImages(Product $product, array $item, string $code): void
    {
        foreach (is_array($item['variants'] ?? null) ? $item['variants'] : [] as $option) {
            $url = is_array($option) ? ($option['image_url'] ?? null) : null;

            if (! is_string($url) || $url === '' || (int) ($option['id'] ?? 0) <= 0) {
                continue;
            }

            $variant = $product->variants()->where('sku', $code.'-V'.(int) $option['id'])->first();
            $file = Str::slug(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_FILENAME)) ?: 'photo';
            $path = 'products/'.$product->getKey().'/variants/pos-'.$file.'.jpg';

            if ($variant === null || ($variant->image_path === $path && Storage::disk('public')->exists($path))) {
                continue;
            }

            $bytes = $this->client->download($url);
            if ($bytes === null) {
                continue;
            }

            Storage::disk('public')->put($path, $bytes);
            $old = $variant->image_path;
            $variant->update(['image_path' => $path]);

            if (is_string($old) && str_contains($old, '/variants/pos-') && $old !== $path) {
                Storage::disk('public')->delete($old);
            }
        }
    }

    /**
     * Units in website orders the POS has not received yet (the push runs
     * right after checkout and retries every few minutes). Without this a
     * sync in between would hand those units back to the shop.
     */
    private function unsentWebUnits(Product $product): int
    {
        return (int) OrderItem::query()
            ->where('product_id', $product->getKey())
            ->whereHas('order', fn ($query) => $query
                ->whereNull('pos_pushed_at')
                ->where('status', '!=', 'cancelled'))
            ->sum('qty');
    }

    /**
     * Rental fleet = on the shelf + out on POS rentals; POS rentals (out or
     * booked) become reservations that block those dates here.
     *
     * @param  array<string, mixed>  $item
     */
    private function syncRentals(Product $product, array $item): void
    {
        PosReservation::query()->where('product_id', $product->getKey())->delete();

        if (! ($item['is_rentable'] ?? false)) {
            return;
        }

        $fleet = max(0, (int) ($item['quantity'] ?? 0)) + max(0, (int) ($item['rented_out'] ?? 0));
        $units = $product->rentalUnits()->where('code', 'like', 'POS-%')->orderBy('id')->get();

        for ($n = $units->count() + 1; $n <= $fleet; $n++) {
            $product->rentalUnits()->create(['code' => 'POS-'.$n, 'status' => 'available']);
        }

        // Units beyond the fleet are retired, not deleted: they may hold web bookings.
        foreach ($product->rentalUnits()->where('code', 'like', 'POS-%')->orderBy('id')->get() as $index => $unit) {
            $status = $index < $fleet ? 'available' : 'retired';
            if ($unit->status !== $status && $unit->status !== 'maintenance') {
                $unit->update(['status' => $status]);
            }
        }

        $tomorrow = Carbon::tomorrow();

        foreach ($item['reservations'] ?? [] as $reservation) {
            $from = Carbon::parse($reservation['from']);
            $to = Carbon::parse($reservation['to']);

            // An item still out past its due date stays blocked until it comes back.
            if (($reservation['status'] ?? '') === 'out' && $to->lt($tomorrow)) {
                $to = $tomorrow->copy();
            }

            PosReservation::query()->create([
                'product_id' => $product->getKey(),
                'starts_on' => $from->toDateString(),
                'ends_on' => $to->max($from->copy()->addDay())->toDateString(),
                'quantity' => max(1, (int) ($reservation['quantity'] ?? 1)),
            ]);
        }
    }

    /**
     * The POS photo becomes the primary image (path products/{id}/pos-{code}.jpg).
     * Downloaded only when the POS item changed since the last sync.
     *
     * @param  array<string, mixed>  $item
     */
    private function syncImage(Product $product, array $item, string $code): bool
    {
        $url = $item['image_url'] ?? null;
        $path = 'products/'.$product->getKey().'/pos-'.Str::slug($code).'.jpg';
        $existing = $product->images()->where('path', $path)->first();

        if (! is_string($url) || $url === '') {
            $existing?->delete();

            return false;
        }

        $changedAt = isset($item['updated_at']) ? Carbon::parse($item['updated_at']) : null;
        if ($existing !== null && Storage::disk('public')->exists($path)
            && $changedAt !== null && $existing->updated_at?->gte($changedAt)) {
            return false;
        }

        $bytes = $this->client->download($url);
        if ($bytes === null) {
            return false;
        }

        Storage::disk('public')->put($path, $bytes);
        $product->images()->where('path', '!=', $path)->update(['is_primary' => false]);

        $image = $existing ?? $product->images()->make(['path' => $path, 'sort_order' => 0]);
        $image->fill(['alt' => $product->name, 'is_primary' => true]);
        $image->touch();
        $image->save();

        return true;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{ar: string, en: string}
     */
    private function names(array $item): array
    {
        $en = trim((string) ($item['name'] ?? ''));
        $ar = trim((string) ($item['name_ar'] ?? '')) ?: $en;

        return ['ar' => $ar, 'en' => $en !== '' ? $en : $ar];
    }

    private function uniqueSku(string $code): string
    {
        $sku = $code;
        for ($n = 2; Product::query()->where('sku', $sku)->exists(); $n++) {
            $sku = $code.'-'.$n;
        }

        return $sku;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = 'pos-'.$base;
        for ($n = 2; Product::query()->where('slug', $slug)->exists(); $n++) {
            $slug = 'pos-'.$base.'-'.$n;
        }

        return $slug;
    }
}
