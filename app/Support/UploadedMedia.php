<?php

namespace App\Support;

use Illuminate\Support\Str;

class UploadedMedia
{
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $decoded = rawurldecode($path);
        if (preg_match('/[\x00-\x20\x7f]/', $decoded) || str_contains($decoded, ':') || str_contains($decoded, '\\')
            || str_contains($decoded, '?') || str_contains($decoded, '#') || str_starts_with($decoded, '//')
            || preg_match('~(?:\A|/)\.{1,2}(?:/|\z)~', $decoded) || rawurldecode($decoded) !== $decoded) {
            return null;
        }

        if (Str::startsWith($path, '/')) {
            return $path;
        }

        return '/storage/'.ltrim($path, '/');
    }

    public static function isManaged(?string $path): bool
    {
        return is_string($path) && self::url($path) !== null && Str::startsWith($path, 'admin-uploads/');
    }
}
