<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Uploaded SVGs are served from the API origin, so refuse any that can run script.
 */
class SafeSvg implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! str_contains((string) $value->getMimeType(), 'svg')) {
            return;
        }

        $svg = (string) file_get_contents($value->getRealPath());

        if (preg_match('/<script|<foreignObject|\son[a-z]+\s*=|javascript:/i', $svg)) {
            $fail(__('admin.branding.unsafe_svg'));
        }
    }
}
