<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductOptions
{
    public const GROUPS = ['material', 'size', 'color', 'method'];

    public static function normalize(mixed $input): array
    {
        if ($input === null || $input === '' || $input === []) {
            return [];
        }

        if (! is_array($input) || array_diff(array_keys($input), self::GROUPS) !== []) {
            throw ValidationException::withMessages(['variant_options' => trans('storefront.variant_invalid')]);
        }

        $prepared = [];

        foreach (self::GROUPS as $group) {
            if (! array_key_exists($group, $input)) {
                continue;
            }

            if (! is_array($input[$group])) {
                throw ValidationException::withMessages(["variant_options.$group" => trans('storefront.variant_invalid')]);
            }

            $rows = [];

            foreach ($input[$group] as $index => $row) {
                if (! ctype_digit((string) $index) || ! is_array($row)) {
                    throw ValidationException::withMessages(["variant_options.$group.$index" => trans('storefront.variant_invalid')]);
                }

                if (in_array($row['_remove'] ?? null, [true, 1, '1', 'true', 'on'], true)) {
                    continue;
                }

                unset($row['_remove']);

                foreach (['id', 'label', 'swatch'] as $field) {
                    if (isset($row[$field]) && is_string($row[$field])) {
                        $row[$field] = trim($row[$field]);
                    }
                }

                if (is_array($row['translations'] ?? null)) {
                    foreach ($row['translations'] as $locale => $label) {
                        $row['translations'][$locale] = is_string($label) ? trim($label) : $label;
                    }
                    $row['translations'] = array_filter($row['translations'], fn ($value): bool => $value !== '' && $value !== null);
                }

                if (($row['id'] ?? '') === '' && ($row['label'] ?? '') === '' && empty($row['translations']) && empty($row['swatch'])) {
                    continue;
                }

                if ((! isset($row['id']) || $row['id'] === '') && is_string($row['label'] ?? null)) {
                    $row['id'] = rtrim(substr(Str::slug($row['label']), 0, 64), '-');
                }

                if (isset($row['swatch']) && is_string($row['swatch'])) {
                    if (preg_match('/^#([a-f0-9])([a-f0-9])([a-f0-9])$/iD', $row['swatch'], $matches)) {
                        $row['swatch'] = '#'.$matches[1].$matches[1].$matches[2].$matches[2].$matches[3].$matches[3];
                    }
                    $row['swatch'] = strtoupper($row['swatch']);
                }

                $rows[$index] = $row;
            }

            if ($rows !== []) {
                $prepared[$group] = $rows;
            }
        }

        $rules = [
            'variant_options' => ['array:material,size,color,method'],
            'variant_options.*' => ['array', 'max:20'],
            'variant_options.*.*' => ['array:id,label,translations,swatch'],
            'variant_options.*.*.id' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'variant_options.*.*.label' => ['required', 'string', 'max:80'],
            'variant_options.*.*.translations' => ['nullable', 'array:ru,en'],
            'variant_options.*.*.translations.*' => ['nullable', 'string', 'max:80'],
            'variant_options.*.*.swatch' => ['nullable', 'string', 'regex:/^#[A-F0-9]{6}$/D'],
        ];

        foreach (self::GROUPS as $group) {
            if ($group !== 'color') {
                $rules["variant_options.$group.*.swatch"] = ['prohibited'];
            }
        }

        Validator::make(['variant_options' => $prepared], $rules, [
            ...trans('storefront.validation'),
            'regex' => trans('storefront.variant_format_invalid'),
            'distinct' => trans('storefront.variant_duplicate'),
            'prohibited' => trans('storefront.variant_swatch_color_only'),
        ])->validate();

        foreach ($prepared as $group => $rows) {
            $seen = [];
            foreach ($rows as $index => $row) {
                if (isset($seen[$row['id']])) {
                    throw ValidationException::withMessages(["variant_options.$group.$index.id" => trans('storefront.variant_duplicate')]);
                }
                $seen[$row['id']] = true;
            }
        }

        return collect($prepared)->map(fn (array $rows): array => array_map(function (array $row): array {
            $choice = ['id' => $row['id'], 'label' => $row['label']];
            if (! empty($row['translations'])) {
                $choice['translations'] = $row['translations'];
            }
            if (! empty($row['swatch'])) {
                $choice['swatch'] = $row['swatch'];
            }

            return $choice;
        }, array_values($rows)))->all();
    }

    public static function groups(Product $product, string $locale): array
    {
        return collect(self::normalize($product->variant_options))->map(fn (array $choices): array => array_map(function (array $choice) use ($locale): array {
            $result = ['id' => $choice['id'], 'label' => $choice['translations'][$locale] ?? $choice['label']];
            if (isset($choice['swatch'])) {
                $result['swatch'] = $choice['swatch'];
            }

            return $result;
        }, $choices))->all();
    }

    public static function selection(Product $product, array $selected, string $errorKey): array
    {
        try {
            $groups = self::normalize($product->variant_options);
        } catch (ValidationException) {
            throw ValidationException::withMessages([$errorKey => trans('storefront.options_unavailable')]);
        }

        if (array_diff(array_keys($selected), array_keys($groups)) !== []) {
            throw ValidationException::withMessages([$errorKey => trans('storefront.options_invalid')]);
        }

        $snapshot = [];

        foreach ($groups as $group => $choices) {
            $choice = collect($choices)->first(fn (array $choice): bool => $choice['id'] === ($selected[$group] ?? null));
            if (! $choice) {
                throw ValidationException::withMessages(["$errorKey.$group" => trans('storefront.options_required')]);
            }

            $snapshot[$group] = ['id' => $choice['id'], 'label' => $choice['label']];
        }

        return $snapshot;
    }
}
