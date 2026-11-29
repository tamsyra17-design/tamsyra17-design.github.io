<?php

namespace App\Support;

/**
 * Fonts an admin can assign to each part of the storefront. Presets are web
 * fonts covering Arabic and Latin, so every visitor sees the same face; a
 * custom font is an uploaded file on the public disk.
 */
class BrandFonts
{
    public const SETTING_KEY = 'store_fonts';

    public const CUSTOM = 'custom';

    /** Storefront areas that can each have their own font. */
    public const SLOTS = ['body', 'heading', 'nav', 'button', 'price'];

    /** Google Fonts family => css2 axis spec (only weights the family ships). */
    public const PRESETS = [
        'IBM Plex Sans Arabic' => 'wght@400;500;600;700',
        'Cairo' => 'wght@200..1000',
        'Tajawal' => 'wght@400;500;700;800',
        'Almarai' => 'wght@400;700;800',
        'Noto Kufi Arabic' => 'wght@100..900',
        'Noto Naskh Arabic' => 'wght@400..700',
        'Readex Pro' => 'wght@160..700',
        'Changa' => 'wght@200..800',
        'El Messiri' => 'wght@400..700',
        'Reem Kufi' => 'wght@400..700',
        'Amiri' => 'wght@400;700',
        'Lalezar' => 'wght@400',
    ];

    public const FILE_EXTENSIONS = ['woff2', 'woff', 'ttf', 'otf'];

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = array_combine(array_keys(self::PRESETS), array_keys(self::PRESETS));

        return $options + [self::CUSTOM => __('admin.branding.custom_font')];
    }

    public static function stylesheetUrl(string $family): ?string
    {
        $axes = self::PRESETS[$family] ?? null;

        if ($axes === null) {
            return null;
        }

        return 'https://fonts.googleapis.com/css2?family='.str_replace(' ', '+', $family).':'.$axes.'&display=swap';
    }

    /**
     * Storefront shape of the stored setting: per slot either a preset with
     * its stylesheet URL or a custom file path and format.
     *
     * @return array<string, array<string, string>>
     */
    public static function forStorefront(mixed $stored): array
    {
        if (! is_array($stored)) {
            return [];
        }

        $out = [];

        foreach (self::SLOTS as $slot) {
            $font = $stored[$slot] ?? null;
            $family = is_array($font) ? ($font['family'] ?? null) : null;

            if ($family === self::CUSTOM && is_string($font['file'] ?? null)) {
                $extension = strtolower(pathinfo($font['file'], PATHINFO_EXTENSION));

                if (in_array($extension, self::FILE_EXTENSIONS, true)) {
                    $out[$slot] = [
                        'family' => 'Brand '.ucfirst($slot),
                        'file' => $font['file'],
                        'format' => ['woff2' => 'woff2', 'woff' => 'woff', 'ttf' => 'truetype', 'otf' => 'opentype'][$extension],
                    ];
                }
            } elseif (is_string($family) && ($url = self::stylesheetUrl($family)) !== null) {
                $out[$slot] = ['family' => $family, 'stylesheet' => $url];
            }
        }

        return $out;
    }
}
