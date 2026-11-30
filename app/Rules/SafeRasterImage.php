<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/** Keep both public and private uploads limited to bounded, passive raster images. */
class SafeRasterImage implements ValidationRule
{
    public static function rules(): array
    {
        return ['mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', new self];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('validation.image')->translate();

            return;
        }

        // Read the image header without decoding a potentially huge pixel buffer.
        $size = @getimagesize($value->getRealPath());
        if (! $size || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            $fail('validation.image')->translate();

            return;
        }

        if ($size[0] < 1 || $size[1] < 1 || $size[0] > 10000 || $size[1] > 10000 || $size[0] * $size[1] > 40000000) {
            $fail('validation.dimensions')->translate();
        }
    }
}
