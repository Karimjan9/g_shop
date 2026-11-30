<?php

namespace App\Admin\Support;

use App\Models\ContentBlock;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class GulzodaPageSections
{
    public static function all(): array
    {
        return [
            'atelier-settings' => self::text('atelier-settings', 'about', 'Atelye haqida', ContentBlock::TYPE_ABOUT, '#atelye', [
                self::image('detail_image', 'Qo‘shimcha rasm'),
                self::textField('image_note', 'Surat izohi'),
            ]),
            'gallery-settings' => self::items('gallery-settings', 'gallery', 'Atelye galereyasi', '#atelye', [
                ['name' => 'title', 'label' => 'Surat nomi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                ['name' => 'image', 'label' => 'Surat', 'type' => 'image', 'rules' => ['nullable', 'image', 'max:5120']],
            ]),
            'craft-process' => self::items('craft-process', 'craft_process', 'Kashta jarayoni', '#atelye', self::stepFields()),
            'craft-gallery' => self::items('craft-gallery', 'craft_gallery', 'Kashta jarayoni suratlari', '#kashta-jarayoni', [
                ['name' => 'title', 'label' => 'Suratdagi jarayon yoki detal', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                ['name' => 'image', 'label' => 'Kashta surati', 'type' => 'image', 'rules' => ['nullable', 'image', 'max:5120']],
            ]),
            'order-steps' => self::items('order-steps', 'order_steps', 'Buyurtma bosqichlari', '#buyurtma', self::stepFields()),
            'custom-settings' => self::text('custom-settings', 'custom', 'Maxsus kashta bloki', ContentBlock::TYPE_CTA, '#maxsus-kashta', [
                self::textField('button', 'Tugma yozuvi'),
                self::textField('image_alt', 'Asosiy surat tavsifi'),
                self::image('consultation_image', 'Rang tanlash va maslahat surati'),
                self::textField('consultation_image_alt', 'Maslahat surati tavsifi'),
            ]),
            'faq-settings' => self::items('faq-settings', 'faq', 'Savol va javoblar', '#savollar', [
                ['name' => 'question', 'label' => 'Savol', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                ['name' => 'answer', 'label' => 'Javob', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:4000']],
            ]),
            'footer-settings' => self::text('footer-settings', 'footer', 'Footer matnlari', ContentBlock::TYPE_FOOTER, '#aloqa'),
        ];
    }

    private static function base(string $key, string $section, string $label, string $anchor): array
    {
        $blockKey = 'gulzoda-'.str_replace('_', '-', $section);

        return [
            'key' => $key, 'group' => 'Kontent', 'label' => $label, 'singular' => $label,
            'description' => 'Gulzoda bosh sahifasidagi «'.$label.'» bo‘limini tahrirlang.',
            'nav_meta' => 'Sahifa', 'form_columns' => 1, 'model' => ContentBlock::class,
            'advanced_resource' => 'content-blocks',
            'singleton' => true,
            'scope' => fn (Builder $query): Builder => $query->where('key', $blockKey),
            'persist_fields' => ['type', 'key', 'meta', 'sort_order'],
            'columns' => [['key' => 'title', 'label' => 'Bo‘lim'], ['key' => 'is_active', 'label' => 'Faol', 'type' => 'boolean']],
            'page_map' => [['title' => $label, 'description' => 'Saqlangan matn va suratlar bosh sahifada ishlatiladi.', 'path' => '/'.$anchor, 'state' => 'live']],
        ];
    }

    private static function text(string $key, string $section, string $label, string $type, string $anchor, array $metaFields = []): array
    {
        $fallback = config('gulzoda.content.'.$section, []);
        $fields = [
            ['name' => 'title', 'label' => 'Sarlavha', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
            ['name' => 'subtitle', 'label' => 'Kichik sarlavha', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
            ['name' => 'content', 'label' => 'Matn', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:10000'], 'rows' => 5],
            ['name' => 'image', 'label' => 'Asosiy surat', 'type' => 'image', 'rules' => ['nullable', 'image', 'max:5120']],
            ...$metaFields,
            ['name' => 'is_active', 'label' => 'Bo‘lim saytda ko‘rinsin', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
        ];
        if ($section === 'footer') {
            $fields = array_values(array_filter($fields, fn (array $field): bool => ! in_array($field['name'], ['subtitle', 'image'], true)));
        }

        return array_merge(self::base($key, $section, $label, $anchor), [
            'defaults' => ['title' => $fallback['title'] ?? $label, 'subtitle' => $fallback['eyebrow'] ?? '', 'content' => $fallback['text'] ?? '', 'image' => $fallback['image'] ?? null, 'is_active' => true],
            'prepare_form_data' => function (?Model $record, array $data) use ($fallback, $metaFields): array {
                foreach ($metaFields as $field) {
                    $name = $field['name'];
                    $data[$name] = data_get($record?->meta, $name, $fallback[$name] ?? null);
                }

                return $data;
            },
            'mutate_before_save' => function (array $data, ?Model $record) use ($section, $type, $metaFields, $fallback): array {
                self::assertSingleBlock($section, $record);
                $meta = Arr::wrap($record?->meta);
                foreach ($metaFields as $field) {
                    $meta[$field['name']] = $data[$field['name']] ?? ($record ? null : ($fallback[$field['name']] ?? null));
                    unset($data[$field['name']]);
                }
                $data['type'] = $type;
                $data['key'] = 'gulzoda-'.str_replace('_', '-', $section);
                $data['sort_order'] = $record?->sort_order ?? 1;
                $data['meta'] = array_merge($meta, ['gulzoda' => true]);

                return $data;
            },
            'sections' => [['title' => $label, 'fields' => $fields], self::translationsSection()],
        ]);
    }

    private static function items(string $key, string $section, string $label, string $anchor, array $itemFields): array
    {
        return array_merge(self::base($key, $section, $label, $anchor), [
            'defaults' => ['title' => $label, 'is_active' => true, 'items' => config('gulzoda.content.'.$section, [])],
            'editor_tip' => 'Kartalarni qo‘shing yoki o‘chirish uchun belgilang. Har bir kartaning maydonlarini to‘ldiring. Suratlar kompyuterdan yuklanadi. UZ uchun 20 tagacha karta; RU/EN matnlari pastdagi ixtiyoriy tarjimalar bo‘limida.',
            'prepare_form_data' => function (?Model $record, array $data) use ($section): array {
                $data['items'] = data_get($record?->meta, 'items', config('gulzoda.content.'.$section, []));

                return $data;
            },
            'mutate_before_save' => function (array $data, ?Model $record) use ($section, $itemFields): array {
                self::assertSingleBlock($section, $record);
                $data['type'] = ContentBlock::TYPE_HOME_TEXT;
                $data['key'] = 'gulzoda-'.str_replace('_', '-', $section);
                $data['sort_order'] = $record?->sort_order ?? 1;
                $data['translations'] = self::listTranslations($data['translations'] ?? [], $data['items'], $itemFields);
                $data['meta'] = array_merge(Arr::wrap($record?->meta), ['gulzoda' => true, 'items' => $data['items']]);
                unset($data['items']);

                return $data;
            },
            'sections' => [['title' => $label, 'fields' => [
                ['name' => 'title', 'label' => 'Ichki bo‘lim nomi', 'type' => 'text', 'rules' => ['required', 'string', 'max:255'], 'help' => 'Ro‘yxat bo‘limining admin ichidagi nomi.'],
                ['name' => 'items', 'label' => 'Kartalar', 'type' => 'list_items', 'rules' => ['required', 'array', 'list', 'max:20'], 'fields' => $itemFields, 'default_items' => config('gulzoda.content.'.$section, [])],
                ['name' => 'is_active', 'label' => 'Bo‘lim saytda ko‘rinsin', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
            ]], self::translationsSection()],
        ]);
    }

    private static function translationsSection(): array
    {
        return ['title' => 'Tarjimalar — ixtiyoriy', 'collapsed' => true, 'description' => 'Bo‘sh qolsa, boshqa tillarda o‘zbekcha matnlar ishlatiladi.', 'fields' => [[
            'name' => 'translations', 'label' => 'RU / EN JSON', 'type' => 'json', 'rows' => 10,
            'rules' => ['bail', 'nullable', 'json', function (string $attribute, mixed $value, Closure $fail): void {
                $translations = json_decode($value, true);
                if (! is_array($translations) || array_diff(array_keys($translations), ['ru', 'en']) !== []) {
                    $fail('Tarjimalar ru va en kalitli JSON obyekt bo‘lishi kerak.');

                    return;
                }
                foreach ($translations as $translation) {
                    if (! is_array($translation) || (isset($translation['meta']) && ! is_array($translation['meta']))) {
                        $fail('Har bir til yozuvi va meta qiymati JSON obyekt bo‘lishi kerak.');

                        return;
                    }
                    foreach (['title', 'subtitle', 'content'] as $name) {
                        if (isset($translation[$name]) && ! is_string($translation[$name])) {
                            $fail('Tarjima sarlavha va matnlari yozuv bo‘lishi kerak.');
                        }
                    }
                    if (isset($translation['meta']['items']) && ! is_array($translation['meta']['items'])) {
                        $fail('Tarjima meta.items qiymati kartalar ro‘yxati bo‘lishi kerak.');
                    }
                }
            }],
            'help' => 'Matn: {"ru":{"title":"...","content":"..."}}. Kartalar: {"en":{"meta":{"items":[{"title":"...","text":"..."}]}}}. Galereyada title/image, savol-javobda question/answer ishlatiladi. Surat manzillari joriy kartadagi lokal manzil bo‘lishi kerak.',
        ]]];
    }

    private static function listTranslations(array $translations, array $items, array $fields): array
    {
        foreach ($translations as &$translation) {
            if (!isset($translation['meta']['items']) || !is_array($translation['meta']['items'])) {
                continue;
            }

            $translatedItems = array_values($translation['meta']['items']);
            $translation['meta']['items'] = [];

            foreach ($items as $index => $item) {
                $translated = is_array($translatedItems[$index] ?? null) ? $translatedItems[$index] : [];
                $localized = array_replace($item, $translated);

                foreach ($fields as $field) {
                    $name = $field['name'];
                    $value = $translated[$name] ?? null;
                    $localized[$name] = $field['type'] !== 'image' && is_string($value) && trim($value) !== ''
                        ? $value
                        : ($item[$name] ?? null);
                }

                $translation['meta']['items'][] = $localized;
            }
        }

        return $translations;
    }

    private static function stepFields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Bosqich nomi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
            ['name' => 'text', 'label' => 'Bosqich matni', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:4000']],
        ];
    }

    private static function textField(string $name, string $label): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']];
    }

    private static function image(string $name, string $label): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'image', 'rules' => ['nullable', 'image', 'max:5120']];
    }

    private static function assertSingleBlock(string $section, ?Model $record): void
    {
        if (! $record && ContentBlock::query()->where('key', 'gulzoda-'.str_replace('_', '-', $section))->exists()) {
            throw ValidationException::withMessages(['title' => 'Bu bo‘lim mavjud. Yangi nusxa yaratish o‘rniga mavjud yozuvni tahrirlang.']);
        }
    }
}
