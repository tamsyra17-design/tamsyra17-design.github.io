<?php

namespace App\Services\Pos;

use App\Models\Order;
use App\Models\Rental;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends a web order or rental booking to the POS, where it becomes a pending
 * online order and the customer is added (matched by phone). Failures are
 * recorded and retried by `pos:push-pending`; the POS de-duplicates by number.
 */
class PosOrderPusher
{
    public function __construct(private readonly PosClient $client) {}

    public function push(Order|Rental $record): bool
    {
        if (! PosClient::configured() || $record->pos_pushed_at !== null) {
            return false;
        }

        try {
            $reply = $this->client->createOrder($this->payload($record->loadMissing('items.product')));
        } catch (Throwable $e) {
            $record->forceFill(['pos_error' => Str::limit($e->getMessage(), 500)])->save();
            Log::warning('POS push failed', ['number' => $record->number, 'error' => $e->getMessage()]);

            return false;
        }

        $record->forceFill([
            'pos_reference' => $reply['web_order'] ?? null,
            'pos_pushed_at' => now(),
            'pos_error' => null,
        ])->save();

        return true;
    }

    /**
     * Order lines store {product: {ar, en}, variant: {ar, en}}; older lines a
     * plain {ar, en} pair. The POS keeps English item names. The option the
     * customer chose (colour, size, ...) is added, "Superturma — Red", so
     * staff pick the right piece: the POS itself has no variants.
     */
    private function lineName(mixed $name): string
    {
        if (is_string($name)) {
            return $name;
        }

        if (! is_array($name)) {
            return '';
        }

        $product = $this->english($name['product'] ?? $name);
        $variant = $this->variantName($name);

        return $variant !== '' && $product !== '' ? "{$product} — {$variant}" : $product;
    }

    /**
     * The chosen option's name, or '' when there is none worth showing (the
     * single automatic "Standard" option, or a name equal to the product's).
     */
    private function variantName(mixed $name): string
    {
        if (! is_array($name) || ! is_array($name['variant'] ?? null)) {
            return '';
        }

        $variant = $this->english($name['variant']);
        $product = $this->english($name['product'] ?? []);

        return in_array(mb_strtolower($variant), ['', 'standard', mb_strtolower($product)], true) ? '' : $variant;
    }

    /** The POS option id behind a synced option's SKU, or null. */
    private function posVariantId(?string $posCode, string $sku): ?int
    {
        if ($posCode === null || $posCode === '') {
            return null;
        }

        return preg_match('/^'.preg_quote($posCode, '/').'-V(\d+)$/', $sku, $match) === 1 ? (int) $match[1] : null;
    }

    /** English text of an {ar, en} pair, Arabic when English is missing. */
    private function english(mixed $pair): string
    {
        return is_array($pair) ? trim((string) (($pair['en'] ?? '') ?: ($pair['ar'] ?? ''))) : '';
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Order|Rental $record): array
    {
        $isRental = $record instanceof Rental;
        $address = is_array($record->address) ? $record->address : [];

        $lines = $record->items->map(fn ($item): array => [
            'code' => $item->product?->pos_code ?? (string) $item->sku,
            'name' => $this->lineName($item->name) ?: (string) ($item->product?->name['en'] ?? $item->product?->pos_code ?? ''),
            // The option on its own too, so the POS can list it separately.
            'variant' => $this->variantName($item->name) ?: null,
            // A POS-made option ("<code>-V<id>"): the register adds that option.
            'variant_id' => $this->posVariantId($item->product?->pos_code, (string) $item->sku),
            'quantity' => (int) $item->qty,
            'price_baisa' => (int) $item->unit_price_baisa,
        ])->values()->all();

        $notes = [];
        if (! $isRental && (int) $record->shipping_baisa > 0) {
            $notes[] = 'Shipping '.number_format($record->shipping_baisa / 1000, 3).' OMR';
        }
        if ($isRental) {
            $notes[] = 'Website rental '.$record->number;
        }

        return [
            'reference' => (string) $record->number,
            'kind' => $isRental ? 'rental' : 'sale',
            'customer' => [
                'name' => (string) $record->customer_name,
                'phone' => (string) $record->phone,
                'email' => $record->email,
                'address' => implode(', ', array_filter([
                    $address['line1'] ?? null,
                    $address['wilayat'] ?? null,
                    $address['governorate'] ?? null,
                ])) ?: null,
            ],
            'lines' => $lines,
            'total_baisa' => (int) $record->total_baisa,
            'deposit_baisa' => $isRental ? (int) $record->deposit_baisa : 0,
            'rental_from' => $isRental ? $record->start_date?->toDateString() : null,
            'rental_to' => $isRental ? $record->end_date?->toDateString() : null,
            'payment_method' => (string) $record->payment_method,
            'note' => implode(' · ', $notes) ?: null,
        ];
    }
}
