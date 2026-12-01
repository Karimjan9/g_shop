@extends('admin.layouts.app')

@php
    $pageMap = $resource['page_map'] ?? [];
    $previewPath = collect($pageMap)->first(fn (array $item): bool => !empty($item['path']))['path'] ?? null;
    $isSingleton = $isSingleton ?? ($resource['singleton'] ?? false);
    $isBannerEditor = $resource['key'] === 'banners';
    $formColumns = (int) ($resource['form_columns'] ?? 2);
    if (in_array($resource['key'], ['atelier-settings', 'custom-settings', 'contact-settings'], true)) {
        $formColumns = 2;
    }
    $allFields = collect($resource['sections'])->flatMap(fn (array $section): array => $section['fields'])->keyBy('name');
    $backUrl = route('admin.resources.index', ['resource' => $resource['key']], false);
    $formSections = collect();
    $translationFields = collect();
    foreach ($resource['sections'] as $section) {
        $primaryFields = collect($section['fields'])->reject(function (array $field) use ($translationFields): bool {
            if (($field['type'] ?? '') === 'translations') {
                $translationFields->push($field);
                return true;
            }
            return false;
        });
        if ($primaryFields->isNotEmpty()) {
            $section['fields'] = $primaryFields->values()->all();
            $section['collapsed'] = ($section['collapsed'] ?? false) || preg_match('/tarjima|\bRU\b|\bEN\b/iu', $section['title']);
            $formSections->push($section);
        }
    }
    if ($resource['key'] === 'products') {
        $formSections = collect([
            ['title' => 'Mahsulot haqida', 'description' => 'Mahsulot nomini yozing, turini tanlang va qisqacha ta’riflang.', 'names' => ['category_id', 'name', 'short_description']],
            ['title' => 'Suratlar', 'description' => 'Asosiy surat kartochkada chiqadi. Galereyaga aynan shu buyumning boshqa rakurslarini qo‘shing.', 'names' => ['main_image', 'gallery']],
            ['title' => 'Narx va sotuv', 'description' => 'Narxni so‘mda kiriting. Mahsulot tayyormi yoki buyurtma asosidami — belgilang.', 'names' => ['price', 'availability_mode', 'stock_quantity', 'stock_status', 'is_active', 'is_featured']],
            ['title' => 'O‘lcham, rang va boshqa tanlovlar', 'description' => 'Xaridor tanlashi mumkin bo‘lgan material, o‘lcham va ranglarni kiriting.', 'collapsed' => true, 'names' => ['variant_options']],
            ['title' => 'Batafsil tavsif', 'description' => 'Kerak bo‘lsa, material, o‘lcham va tayyorlash muddati haqida ko‘proq yozing.', 'collapsed' => true, 'names' => ['material', 'size', 'color', 'craftsmanship_method', 'production_time', 'full_description', 'product_story']],
            ['title' => 'Qo‘shimcha sozlamalar', 'description' => 'Mahsulot kodi, avvalgi narx va xizmatlar. Sahifa havolasi bo‘sh qolsa, o‘zi yaratiladi.', 'collapsed' => true, 'names' => ['slug', 'sku', 'old_price', 'is_made_to_order', 'custom_order_available', 'delivery_available']],
        ])->map(function (array $section) use ($allFields): array {
            $section['fields'] = collect($section['names'])->map(fn (string $name): mixed => $allFields->get($name))->filter()->all();
            return $section;
        });
    }
    if ($resource['key'] === 'contact-settings') {
        $contactFields = ['type', 'key', 'sort_order', 'phone_value', 'telegram_value', 'telegram_url', 'instagram_value', 'instagram_url', 'address_value', 'hours_value', 'is_active', 'is_demo'];
        $mapFields = ['map_query', 'map_latitude', 'map_longitude', 'map_zoom'];
        $formSections = collect([
            ['title' => 'Aloqa ma’lumotlari', 'description' => 'Telefon, ijtimoiy tarmoqlar, manzil va ish vaqtini shu yerda yangilang.', 'names' => $contactFields],
            ['title' => 'Xaritadagi joylashuv', 'description' => 'Atelye nuqtasi va xaritaning yaqinlashtirish darajasi.', 'collapsed' => true, 'names' => $mapFields],
            ['title' => 'Sarlavhalar va forma yozuvlari', 'description' => 'Saytdagi aloqa bo‘limi va uning formasi uchun qo‘shimcha matnlar.', 'collapsed' => true, 'names' => $allFields->keys()->diff([...$contactFields, ...$mapFields, 'translations'])->all()],
        ])->map(function (array $section) use ($allFields): array {
            $section['fields'] = collect($section['names'])->map(fn (string $name): mixed => $allFields->get($name))->filter()->all();
            return $section;
        });
    }
    if ($translationFields->isNotEmpty()) {
        $formSections->push(['title' => 'Tarjimalar', 'description' => 'Ruscha va inglizcha matnlar. Bo‘sh qoldirilgan tarjima o‘rniga o‘zbekcha matn ko‘rsatiladi.', 'collapsed' => true, 'fields' => $translationFields->all()]);
    }
    $formSections = $formSections->sortBy(fn (array $section): int => ($section['collapsed'] ?? false) ? 1 : 0)->values()->all();
@endphp

@section('content')
    <section class="admin-form-page {{ $isBannerEditor ? 'admin-banner-page' : '' }}">
        <div class="admin-form-intro flex flex-wrap items-center justify-between gap-3">
            @if (!$isSingleton)
                <a href="{{ $backUrl }}" class="btn btn-ghost">← Ro‘yxatga qaytish</a>
            @elseif ($previewPath)
                <a href="{{ $previewPath }}" class="btn btn-ghost" target="_blank" rel="noopener">Saytdagi bo‘limni ko‘rish ↗</a>
            @endif
            <p class="text-sm text-stone-400">Majburiy maydonlar <span class="admin-form-required">*</span> bilan belgilangan.</p>
        </div>

        @include('admin.resources.record-summary')

        <form
            method="POST"
            action="{{ $record
                ? route('admin.resources.update', ['resource' => $resource['key'], 'record' => $record->getKey()], false)
                : route('admin.resources.store', ['resource' => $resource['key']], false) }}"
            class="admin-edit-form space-y-6"
            enctype="multipart/form-data"
            data-admin-edit-form
            @if ($isBannerEditor) data-admin-banner-editor @endif
        >
            @csrf
            @if ($record)
                @method('PUT')
            @endif

            @if ($errors->any())
                <div class="admin-form-error-summary" role="alert" tabindex="-1" id="admin-form-errors">
                    <strong>Ma’lumotlarni tekshirib, qayta saqlang</strong>
                    <p>Kiritgan ma’lumotlaringiz shu formada qoldi. Quyidagi xatolarni tuzating:</p>
                    <ul>
                        @foreach ($errors->messages() as $errorKey => $messages)
                            @php
                                $baseField = explode('.', $errorKey)[0];
                                $errorLabel = $allFields->get($baseField)['label'] ?? 'Ma’lumot';
                            @endphp
                            <li><a href="#field-{{ $baseField }}" data-admin-error-link>{{ $errorLabel }}: {{ $messages[0] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($isBannerEditor)<div class="admin-banner-workspace"><div class="admin-banner-fields">@endif
            @foreach ($formSections as $section)
                @php
                    $sectionId = 'admin-section-'.$loop->iteration;
                    $sectionHasErrors = collect($section['fields'])->contains(fn (array $field): bool => $errors->has($field['name']) || $errors->has($field['name'].'.*'));
                    $showSectionHeading = !($isSingleton && $loop->first && $section['title'] === $resource['label']);
                @endphp
                <article id="{{ $sectionId }}" class="admin-form-section admin-surface p-6" @if ($showSectionHeading) aria-labelledby="{{ $sectionId }}-title" @else aria-label="{{ $section['title'] }}" @endif @if ($section['collapsed'] ?? false) x-data="{ sectionOpen: {{ $sectionHasErrors ? 'true' : 'false' }} }" @admin-section-open.window="if ($event.detail === '{{ $sectionId }}') sectionOpen = true" @endif>
                    @if ($showSectionHeading)
                    <div class="admin-form-section-head">
                        @if ($section['collapsed'] ?? false)
                            <h2 id="{{ $sectionId }}-title"><button type="button" @click="sectionOpen = !sectionOpen" :aria-expanded="sectionOpen.toString()" aria-controls="{{ $sectionId }}-fields" class="admin-form-section-toggle text-left font-serif text-3xl text-amber-50">{{ $section['title'] }} <span aria-hidden="true" x-text="sectionOpen ? '−' : '＋'">＋</span></button></h2>
                        @else
                            <h2 id="{{ $sectionId }}-title" class="font-serif text-3xl text-amber-50">{{ $section['title'] }}</h2>
                        @endif
                        @if (!empty($section['description']))
                            <p class="text-sm text-stone-300">{{ $section['description'] }}</p>
                        @endif
                    </div>
                    @endif

                <div id="{{ $sectionId }}-fields" class="admin-form-grid {{ $formColumns === 1 ? 'grid gap-5' : 'grid gap-5 md:grid-cols-2' }}" @if ($section['collapsed'] ?? false) x-show="sectionOpen" x-cloak @endif>
                        @foreach ($section['fields'] as $field)
                            @php
                                $name = $field['name'];
                                $type = $field['type'] ?? 'text';
                                $isPageTranslations = $type === 'json' && $name === 'translations' && isset($resource['advanced_resource']);
                                $options = \App\Admin\Support\AdminResourceRegistry::options($field);
                                $storedValue = $formData[$name] ?? null;
                                $value = in_array($type, ['image', 'images'], true) ? $storedValue : old($name, $storedValue);
                                if ($isBannerEditor && $type === 'checkbox' && session()->hasOldInput()) {
                                    $value = old($name, false);
                                }
                                if ($isBannerEditor && $type === 'select' && filled($value) && !array_key_exists((string) $value, $options)) {
                                    $options[(string) $value] = 'Hozirgi tanlangan bo‘lim';
                                }
                                $isWideField = ($field['column_span'] ?? 1) === 2 || ($isSingleton && in_array($type, ['textarea', 'json', 'list_items', 'translations'], true));
                                $spanClass = $formColumns === 1
                                    ? ''
                                    : ($isWideField ? 'md:col-span-2' : '');
                                $currentImages = $type === 'images'
                                    ? collect(\Illuminate\Support\Arr::wrap($storedValue))->filter()->values()->all()
                                    : [];
                                $currentImage = $type === 'image' ? \App\Support\UploadedMedia::url($storedValue) : null;
                                $fieldRules = $field['rules'] ?? [];
                                $fieldRules = is_callable($fieldRules) ? $fieldRules($record) : $fieldRules;
                                $isRequired = in_array('required', (array) $fieldRules, true);
                                if ($name === 'slug' && in_array($resource['key'], ['products', 'portfolio-items'], true)) $isRequired = false;
                                $hasFieldErrors = $errors->has($name) || $errors->has($name.'.*');
                                $describedBy = collect([
                                    !empty($field['help']) && !$isPageTranslations ? $name.'-help' : null,
                                    $hasFieldErrors ? $name.'-error' : null,
                                ])->filter()->join(' ');
                                $fieldLabel = $resource['key'] === 'products'
                                    ? (['slug' => 'Mahsulot havolasi', 'sku' => 'Mahsulot kodi', 'price' => 'Narx (so‘m)', 'old_price' => 'Avvalgi narx (so‘m)', 'stock_quantity' => 'Tayyor mahsulot soni', 'is_active' => 'Saytda ko‘rsatish', 'is_featured' => 'Saralangan mahsulotlarda ko‘rsatish'][$name] ?? $field['label'])
                                    : ($isPageTranslations ? 'Ruscha va inglizcha matnlar' : $field['label']);
                                if ($resource['key'] === 'contact-settings') {
                                    $fieldLabel = ['telegram_value' => 'Telegram nomi', 'telegram_url' => 'Telegram havolasi', 'instagram_value' => 'Instagram nomi', 'instagram_url' => 'Instagram havolasi', 'map_latitude' => 'Geografik kenglik', 'map_longitude' => 'Geografik uzunlik', 'map_zoom' => 'Yaqinlashtirish darajasi'][$name] ?? str_replace(['label', 'placeholder'], ['yozuvi', 'namuna matni'], $fieldLabel);
                                }
                            @endphp

                            @if ($type === 'hidden')
                                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                @continue
                            @endif

                            <div id="field-{{ $name }}" class="admin-form-field {{ $hasFieldErrors ? 'has-error' : '' }} {{ $spanClass }}">
                                @if ($type !== 'checkbox')
                                    <label for="{{ $name }}" class="admin-label">{{ $fieldLabel }} @if ($isRequired)<span class="admin-form-required" aria-hidden="true">*</span><span class="sr-only"> (majburiy)</span>@endif</label>
                                @endif

                                @if (in_array($type, ['text', 'email', 'password'], true))
                                    <input
                                        id="{{ $name }}"
                                        name="{{ $name }}"
                                        type="{{ $type }}"
                                        value="{{ $type === 'password' ? '' : $value }}"
                                        class="admin-input"
                                        @required($isRequired)
                                        @if ($hasFieldErrors) aria-invalid="true" @endif
                                        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                                        @if (in_array($name, ['phone', 'phone_value'], true)) inputmode="tel" autocomplete="tel" @endif
                                        @if ($name === 'customer_name') autocomplete="name" @endif
                                        @if(!empty($field['placeholder'])) placeholder="{{ $field['placeholder'] }}" @endif
                                    >
                                @elseif ($type === 'number')
                                    <input
                                        id="{{ $name }}"
                                        name="{{ $name }}"
                                        type="number"
                                        value="{{ $value }}"
                                        class="admin-input"
                                        step="{{ $field['step'] ?? '1' }}"
                                        @required($isRequired)
                                        @if ($hasFieldErrors) aria-invalid="true" @endif
                                        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                                    >
                                @elseif ($type === 'select')
                                    <select id="{{ $name }}" name="{{ $name }}" class="admin-select" @required($isRequired) @if ($hasFieldErrors) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                                        <option value="">Tanlang</option>
                                        @foreach ($options as $optionValue => $optionLabel)
                                            <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($isPageTranslations)
                                    @include('admin.resources.page-translations')
                                @elseif ($type === 'textarea' || $type === 'json' || $type === 'array_lines')
                                    <textarea
                                        id="{{ $name }}"
                                        name="{{ $name }}"
                                        rows="{{ $field['rows'] ?? 5 }}"
                                        class="admin-textarea"
                                        @required($isRequired)
                                        @if ($hasFieldErrors) aria-invalid="true" @endif
                                        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                                    >{{ $value }}</textarea>
                                @elseif ($type === 'checkbox')
                                    <label class="admin-form-checkbox">
                                        <input id="{{ $name }}" name="{{ $name }}" type="checkbox" value="1" class="admin-checkbox" @checked((bool) $value) @if ($hasFieldErrors) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                                        <span>{{ $fieldLabel }}</span>
                                    </label>
                                @elseif ($type === 'image')
                                    <div class="admin-upload-shell">
                                        @if ($isBannerEditor)<div class="admin-banner-file-picker"><span aria-hidden="true">Rasmni tanlash</span>@endif
                                        <input
                                            id="{{ $name }}"
                                            name="{{ $name }}"
                                            type="file"
                                            accept="{{ $isBannerEditor ? 'image/jpeg,image/png,image/webp' : 'image/*' }}"
                                            class="admin-file-input {{ $isBannerEditor ? 'admin-banner-file-control' : '' }}"
                                            @required($isRequired && !$currentImage)
                                            @if ($hasFieldErrors) aria-invalid="true" @endif
                                            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                                        >
                                        @if ($isBannerEditor)</div>@endif

                                        @if ($currentImage && !$isBannerEditor)
                                            <div class="admin-upload-grid">
                                                <article class="admin-upload-card">
                                                    <img src="{{ $currentImage }}" alt="{{ $field['label'] }}" class="admin-upload-image">
                                                    <div class="admin-upload-meta">
                                                        <strong>Hozirgi rasm</strong>
                                                        <span>{{ basename((string) $storedValue) }}</span>
                                                    </div>
                                                </article>
                                            </div>

                                            <label class="admin-upload-clear">
                                                <input name="clear_{{ $name }}" type="checkbox" value="1" class="admin-checkbox">
                                                <span>Joriy rasmni olib tashlash</span>
                                            </label>
                                        @elseif ($isBannerEditor && $currentImage && $currentImage !== '/design/gulzoda/assets/approved-atelier-reference.png')
                                            <label class="admin-upload-clear">
                                                <input name="clear_{{ $name }}" type="checkbox" value="1" class="admin-checkbox">
                                                <span>Standart banner rasmiga qaytish</span>
                                            </label>
                                        @endif
                                        @if ($isBannerEditor)<p class="admin-banner-file-note" data-banner-file-note>Hozirgi rasm yonidagi ko‘rinishda turibdi.</p>@endif
                                    </div>
                                @elseif ($type === 'images')
                                    <div class="admin-upload-shell">
                                        <input
                                            id="{{ $name }}"
                                            name="{{ $name }}[]"
                                            type="file"
                                            accept="image/*"
                                            multiple
                                            class="admin-file-input"
                                            @required($isRequired && $currentImages === [])
                                            @if ($hasFieldErrors) aria-invalid="true" @endif
                                            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                                        >

                                        @if ($currentImages !== [])
                                            <div class="admin-upload-grid">
                                                @foreach ($currentImages as $imagePath)
                                                    @php
                                                        $imageUrl = \App\Support\UploadedMedia::url($imagePath);
                                                    @endphp
                                                    @if ($imageUrl)
                                                        <article class="admin-upload-card">
                                                            <img src="{{ $imageUrl }}" alt="{{ $field['label'].' '.$loop->iteration }}" class="admin-upload-image">
                                                            <div class="admin-upload-meta">
                                                                <strong>Rasm {{ $loop->iteration }}</strong>
                                                                <span>{{ basename((string) $imagePath) }}</span>
                                                            </div>
                                                        </article>
                                                    @endif
                                                @endforeach
                                            </div>

                                            <label class="admin-upload-clear">
                                                <input name="clear_{{ $name }}" type="checkbox" value="1" class="admin-checkbox">
                                                <span>Joriy galereyani olib tashlash</span>
                                            </label>
                                        @endif
                                    </div>
                                @elseif ($type === 'datetime-local')
                                    <input id="{{ $name }}" name="{{ $name }}" type="datetime-local" value="{{ $value }}" class="admin-input" @required($isRequired) @if ($hasFieldErrors) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                                @elseif ($type === 'list_items')
                                    @include('admin.resources.list-items')
                                @elseif ($type === 'variant_options')
                                    @include('admin.resources.variant-options')
                                @elseif ($type === 'translations')
                                    @php
                                        $translationLocales = ['ru' => 'Русский', 'en' => 'English'];
                                        $translationFields = $field['fields'] ?? [];
                                        $translationMetaFields = $field['meta_fields'] ?? [];
                                    @endphp

                                    <div id="{{ $name }}" class="admin-translation-panel" tabindex="-1">
                                        @foreach ($translationLocales as $localeCode => $localeLabel)
                                            <section class="admin-translation-locale">
                                                <div class="admin-translation-head">
                                                    <span>{{ strtoupper($localeCode) }}</span>
                                                    <strong>{{ $localeLabel }}</strong>
                                                </div>

                                                <div class="grid gap-4">
                                                    @foreach ($translationFields as $translationField)
                                                        @php
                                                            $translationName = $translationField['name'];
                                                            $translationType = $translationField['type'] ?? 'text';
                                                            $isDefaultTranslationLocale = $localeCode === \App\Support\Locales::DEFAULT;
                                                            $translationInputName = $isDefaultTranslationLocale
                                                                ? null
                                                                : $name.'['.$localeCode.']['.$translationName.']';
                                                            $translationValue = $localeCode === \App\Support\Locales::DEFAULT
                                                                ? old($translationName, $formData[$translationName] ?? null)
                                                                : old($name.'.'.$localeCode.'.'.$translationName, data_get($storedValue, $localeCode.'.'.$translationName));
                                                        @endphp
                                                        <label class="block">
                                                            <span class="admin-label">{{ $translationField['label'] }}</span>
                                                            @if ($translationType === 'textarea')
                                                                <textarea
                                                                    @if($translationInputName) name="{{ $translationInputName }}" @endif
                                                                    rows="{{ $translationField['rows'] ?? 3 }}"
                                                                    class="admin-textarea"
                                                                    @disabled($isDefaultTranslationLocale)
                                                                >{{ $translationValue }}</textarea>
                                                            @else
                                                                <input
                                                                    @if($translationInputName) name="{{ $translationInputName }}" @endif
                                                                    type="text"
                                                                    value="{{ $translationValue }}"
                                                                    class="admin-input"
                                                                    @disabled($isDefaultTranslationLocale)
                                                                >
                                                            @endif
                                                        </label>
                                                    @endforeach

                                                    @foreach ($translationMetaFields as $translationField)
                                                        @php
                                                            $translationName = $translationField['name'];
                                                            $translationType = $translationField['type'] ?? 'text';
                                                            $isDefaultTranslationLocale = $localeCode === \App\Support\Locales::DEFAULT;
                                                            $translationInputName = $isDefaultTranslationLocale
                                                                ? null
                                                                : $name.'['.$localeCode.'][meta]['.$translationName.']';
                                                            $translationValue = $localeCode === \App\Support\Locales::DEFAULT
                                                                ? old($translationName, $formData[$translationName] ?? null)
                                                                : old($name.'.'.$localeCode.'.meta.'.$translationName, data_get($storedValue, $localeCode.'.meta.'.$translationName));
                                                        @endphp
                                                        <label class="block">
                                                            <span class="admin-label">{{ $translationField['label'] }}</span>
                                                            @if ($translationType === 'textarea')
                                                                <textarea
                                                                    @if($translationInputName) name="{{ $translationInputName }}" @endif
                                                                    rows="{{ $translationField['rows'] ?? 3 }}"
                                                                    class="admin-textarea"
                                                                    @disabled($isDefaultTranslationLocale)
                                                                >{{ $translationValue }}</textarea>
                                                            @else
                                                                <input
                                                                    @if($translationInputName) name="{{ $translationInputName }}" @endif
                                                                    type="text"
                                                                    value="{{ $translationValue }}"
                                                                    class="admin-input"
                                                                    @disabled($isDefaultTranslationLocale)
                                                                >
                                                            @endif
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </section>
                                        @endforeach
                                    </div>
                                @endif

                                @if (!empty($field['help']) && !$isPageTranslations)
                                    <p id="{{ $name }}-help" class="admin-form-help mt-2 text-sm text-stone-400">{{ $field['help'] }}</p>
                                @endif

                                @if ($hasFieldErrors)
                                    <div id="{{ $name }}-error" class="admin-error">
                                        @error($name)<p>{{ $message }}</p>@enderror
                                        @foreach ($errors->get($name.'.*') as $messages)<p>{{ $messages[0] }}</p>@endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
            @if ($isBannerEditor)</div>@include('admin.resources.banner-preview')</div>@endif

            <div class="admin-form-actions">
                <div class="admin-form-status"><span class="admin-form-status-dot" aria-hidden="true"></span><span data-admin-dirty-status aria-live="polite">Saqlashga tayyor</span></div>
                <div class="admin-form-action-buttons">
                    <a href="{{ $backUrl }}" class="btn btn-ghost">{{ $isSingleton ? 'Qayta yuklash' : 'Bekor qilish' }}</a>
                    <button type="submit" class="admin-button" data-admin-save-button>Saqlash</button>
                </div>
            </div>
        </form>
        @if ($record && isset($resource['advanced_resource']))
            <details class="admin-editor-advanced">
                <summary>Qo‘shimcha sozlamalar</summary>
                <a href="{{ route('admin.resources.edit', ['resource' => $resource['advanced_resource'], 'record' => $record->getKey()], false) }}" class="btn btn-ghost">Kengaytirilgan muharrirni ochish ↗</a>
            </details>
        @endif
    </section>
@endsection
