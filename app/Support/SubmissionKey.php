<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class SubmissionKey
{
    public static function fingerprint(array $payload): string
    {
        unset($payload['client_request_id']);
        ksort($payload);

        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    public static function existing(string $model, ?string $key, string $hash): ?Model
    {
        if (! $key) {
            return null;
        }

        $existing = $model::query()->where('client_request_id', $key)->first();

        if ($existing && ! hash_equals((string) $existing->request_hash, $hash)) {
            throw ValidationException::withMessages([
                'client_request_id' => trans('storefront.request_changed'),
            ]);
        }

        return $existing;
    }
}
