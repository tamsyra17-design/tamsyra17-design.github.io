<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A slide of the home page hero: background photo (public disk) and
 * bilingual {ar, en} text and button labels.
 */
class HeroSlide extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'image_path',
        'badge',
        'title',
        'subtitle',
        'primary_label',
        'primary_url',
        'secondary_label',
        'secondary_url',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'badge' => 'array',
            'title' => 'array',
            'subtitle' => 'array',
            'primary_label' => 'array',
            'secondary_label' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<HeroSlide>  $query
     */
    public function scopeShown(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
