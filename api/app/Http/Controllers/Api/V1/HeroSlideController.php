<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\HeroSlide;
use Illuminate\Http\JsonResponse;

class HeroSlideController extends Controller
{
    /**
     * Active home page slides, in admin order.
     */
    public function index(): JsonResponse
    {
        $pair = fn (?array $value): ?array => $value === null ? null : [
            'ar' => $value['ar'] ?? null,
            'en' => $value['en'] ?? null,
        ];

        $slides = HeroSlide::query()->shown()->get()->map(fn (HeroSlide $slide): array => [
            'id' => $slide->id,
            'image' => ProductResource::publicUrl($slide->image_path),
            'badge' => $pair($slide->badge),
            'title' => $pair($slide->title),
            'subtitle' => $pair($slide->subtitle),
            'primary' => $slide->primary_url ? ['label' => $pair($slide->primary_label), 'url' => $slide->primary_url] : null,
            'secondary' => $slide->secondary_url ? ['label' => $pair($slide->secondary_label), 'url' => $slide->secondary_url] : null,
        ]);

        return response()->json(['data' => $slides]);
    }
}
