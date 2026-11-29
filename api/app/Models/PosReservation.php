<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dates a POS rental (out or booked) holds units of a product. Replaced on
 * every POS sync; read by RentalAvailabilityService.
 */
class PosReservation extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'starts_on',
        'ends_on',
        'quantity',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
