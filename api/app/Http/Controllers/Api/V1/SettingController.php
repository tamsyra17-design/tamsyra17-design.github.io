<?php

namespace App\Http\Controllers\Api\V1;

use App\Filament\Pages\ManageBranding;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Setting;
use App\Support\BrandFonts;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    /**
     * Storefront settings keyed by name: store name, currency, contact,
     * social links, free-shipping threshold and enabled payment methods.
     * Settings in the private group (secrets) are never included.
     */
    public function public(): JsonResponse
    {
        $settings = Setting::query()
            ->public()
            ->orderBy('key')
            ->pluck('value', 'key');

        foreach ([ManageBranding::SETTING_KEY, ManageBranding::ALT_SETTING_KEY] as $key) {
            if ($settings->has($key)) {
                $logo = $settings->get($key);
                $settings->put($key, is_string($logo) ? ProductResource::publicUrl($logo) : null);
            }
        }

        if ($settings->has(BrandFonts::SETTING_KEY)) {
            $settings->put(BrandFonts::SETTING_KEY, (object) BrandFonts::forStorefront($settings->get(BrandFonts::SETTING_KEY)));
        }

        // Cast to an object so an empty result still serialises as {}.
        return response()->json(['data' => (object) $settings->all()]);
    }
}
