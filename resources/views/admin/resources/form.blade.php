@extends('admin.layouts.app')

@php
    $pageMap = $resource['page_map'] ?? [];
    $editorTip = $resource['editor_tip'] ?? null;
    $formColumns = (int) ($resource['form_columns'] ?? 2);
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
            ['title' => 'Asosiy ma’lumot', 'description' => 'Mahsulotni xaridor oson topishi uchun nomi, kategoriyasi va qisqa tavsifini yozing.', 'names' => ['category_id', 'name', 'short_description', 'slug', 'sku']],
            ['title' => 'Suratlar', 'description' => 'Asosiy surat kartochkada chiqadi. Galereyaga aynan shu buyumning boshqa rakurslarini qo‘shing.', 'names' => ['main_image', 'gallery']],
            ['title' => 'Narx va mavjudlik', 'description' => 'Narx so‘mda kiritiladi. Tayyor zaxira va buyurtma asosida tayyorlash holatini alohida belgilang.', 'names' => ['price', 'old_price', 'stock_quantity', 'stock_status', 'availability_mode', 'is_made_to_order', 'custom_order_available', 'delivery_available', 'is_active', 'is_featured']],
            ['title' => 'Xaridor tanlaydigan variantlar', 'description' => 'Material, o‘lcham, rang va bajarish usulidan tanlovlar yarating. Variantlar mahsulotning umumiy narxini o‘zgartirmaydi.', 'names' => ['variant_options']],
            ['title' => 'Mahsulot tafsilotlari', 'description' => 'Material, o‘lcham va bajarish usuli xaridorga tanlashda yordam beradi.', 'names' => ['material', 'size', 'color', 'craftsmanship_method', 'production_time', 'full_description', 'product_story']],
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
    <section class="space-y-6">
        <div class="admin-form-intro flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $backUrl }}" class="btn btn-ghost rounded-full text-stone-300">← Ro‘yxatga qaytish</a>
            <p class="text-sm text-stone-400">Majburiy maydonlar <span class="admin-form-required">*</span> bilan belgilangan.</p>
        </div>

        @include('admin.resources.record-summary')

        @if ($record && isset($resource['advanced_resource']))
            <a href="{{ route('admin.resources.edit', ['resource' => $resource['advanced_resource'], 'record' => $record->getKey()], false) }}" class="admin-button">Tarjimalar va qo‘shimcha sozlamalar</a>
        @endif

        @if ($editorTip || filled($pageMap))
            <details class="admin-form-guide admin-surface p-6">
                <summary>Qisqa yo‘riqnoma va saytdagi joylashuvi</summary>
                <div class="mt-5">
                <div class="admin-guide-head">
                    <div>
                        <p class="admin-label">Qayerda Ko'rinadi</p>
                        <h2 class="font-serif text-3xl text-amber-50">Shu o'zgarish qayerga ta'sir qiladi?</h2>
                    </div>
                    @if ($editorTip)
                        <p class="admin-guide-copy">{{ $editorTip }}</p>
                    @endif
                </div>

                @if (filled($pageMap))
                    <div class="admin-page-map-grid">
                        @foreach ($pageMap as $mapItem)
                            <a
                                href="{{ $mapItem['path'] ?? '#' }}"
                                class="admin-page-map-card {{ ($mapItem['state'] ?? 'draft') === 'live' ? 'is-live' : 'is-draft' }}"
                            >
                                <span class="admin-page-map-pill">
                                    {{ ($mapItem['state'] ?? 'draft') === 'live' ? 'Saytda ko‘rinadi' : 'Tayyorlanmoqda' }}
                                </span>
                                <strong>{{ $mapItem['title'] }}</strong>
                                <p>{{ $mapItem['description'] }}</p>
                                @if (!empty($mapItem['path']))
                                    <span class="admin-page-map-link">Asosiy sahifada ko'rish</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif
                </div>
            </details>
        @endif

        <form
            method="POST"
            action="{{ $record
                ? route('admin.resources.update', ['resource' => $resource['key'], 'record' => $record->getKey()], false)
                : route('admin.resources.store', ['resource' => $resource['key']], false) }}"
            class="admin-edit-form space-y-6"
            enctype="multipart/form-data"
            data-admin-edit-form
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

            @if (count($formSections) > 1)
                <nav class="admin-form-nav" aria-label="Tahrirlash bo‘limlari">
                    @foreach ($formSections as $section)
                        <a href="#admin-section-{{ $loop->iteration }}" data-admin-section-open>
                            <span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            {{ preg_replace('/^\d+\.\s*/u', '', $section['title']) }}
                        </a>
                    @endforeach
                </nav>
            @endif

            @foreach ($formSections as $section)
                @php
                    $sectionId = 'admin-section-'.$loop->iteration;
                    $sectionHasErrors = collect($section['fields'])->contains(fn (array $field): bool => $errors->has($field['name']) || $errors->has($field['name'].'.*'));
                @endphp
                <article id="{{ $sectionId }}" class="admin-form-section admin-surface p-6" aria-labelledby="{{ $sectionId }}-title" @if ($section['collapsed'] ?? false) x-data="{ sectionOpen: {{ $sectionHasErrors ? 'true' : 'false' }} }" @admin-section-open.window="if ($event.detail === '{{ $sectionId }}') sectionOpen = true" @endif>
                    <div class="mb-6 flex flex-col gap-2 border-b border-white/10 pb-5">
                        @if ($section['collapsed'] ?? false)
                            <h2 id="{{ $sectionId }}-title"><button type="button" @click="sectionOpen = !sectionOpen" :aria-expanded="sectionOpen.toString()" aria-controls="{{ $sectionId }}-fields" class="admin-form-section-toggle text-left font-serif text-3xl text-amber-50">{{ $section['title'] }} <span aria-hidden="true" x-text="sectionOpen ? '−' : '＋'">＋</span></button></h2>
                        @else
                            <h2 id="{{ $sectionId }}-title" class="font-serif text-3xl text-amber-50">{{ $section['title'] }}</h2>
                        @endif
                        @if (!empty($section['description']))
                            <p class="text-sm text-stone-300">{{ $section['description'] }}</p>
                        @endif
                    </div>

                <div id="{{ $sectionId }}-fields" class="{{ $formColumns === 1 ? 'grid gap-5' : 'grid gap-5 md:grid-cols-2' }}" @if ($section['collapsed'] ?? false) x-show="sectionOpen" x-cloak @endif>
                        @foreach ($section['fields'] as $field)
                            @php
                                $name = $field['name'];
                                $type = $field['type'] ?? 'text';
                                $options = \App\Admin\Support\AdminResourceRegistry::options($field);
                                $storedValue = $formData[$name] ?? null;
                                $value = in_array($type, ['image', 'images'], true) ? $storedValue : old($name, $storedValue);
                                $spanClass = $formColumns === 1
                                    ? ''
                                    : (($field['column_span'] ?? 1) === 2 ? 'md:col-span-2' : '');
                                $currentImages = $type === 'images'
                                    ? collect(\Illuminate\Support\Arr::wrap($storedValue))->filter()->values()->all()
                                    : [];
                                $currentImage = $type === 'image' ? \App\Support\UploadedMedia::url($storedValue) : null;
                                $fieldRules = $field['rules'] ?? [];
                                $fieldRules = is_callable($fieldRules) ? $fieldRules($record) : $fieldRules;
                                $isRequired = in_array('required', (array) $fieldRules, true);
                                $hasFieldErrors = $errors->has($name) || $errors->has($name.'.*');
                                $describedBy = collect([
                                    !empty($field['help']) ? $name.'-help' : null,
                                    $hasFieldErrors ? $name.'-error' : null,
                                ])->filter()->join(' ');
                                $fieldLabel = $resource['key'] === 'products'
                                    ? (['slug' => 'Havola nomi', 'sku' => 'Mahsulot kodi', 'price' => 'Narx (so‘m)', 'old_price' => 'Avvalgi narx (so‘m)', 'stock_quantity' => 'Zaxiradagi dona', 'is_active' => 'Saytda ko‘rsatish', 'is_featured' => 'Saralangan mahsulotlarda ko‘rsatish'][$name] ?? $field['label'])
                                    : $field['label'];
                            @endphp

                            @if ($type === 'hidden')
                                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                @continue
                            @endif

                            <div id="field-{{ $name }}" class="admin-form-field {{ $hasFieldErrors ? 'has-error' : '' }} {{ $spanClass }}">
                                @if ($type !== 'checkbox')
                                    <label for="{{ $name }}" class="admin-label">{{ $fieldLabel }} @if ($isRequired)<span class="admin-form-required" aria-hidden="true">*</span><span class="sr-only"> (majburiy)</span>@else<span class="admin-form-optional">Ixtiyoriy</span>@endif</label>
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
                                    <label class="mt-3 flex items-center gap-3 rounded-[1.25rem] border border-white/10 bg-white/5 px-4 py-4 text-sm text-stone-200">
                                        <input id="{{ $name }}" name="{{ $name }}" type="checkbox" value="1" class="admin-checkbox" @checked((bool) $value) @if ($hasFieldErrors) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                                        <span>{{ $fieldLabel }}</span>
                                    </label>
                                @elseif ($type === 'image')
                                    <div class="admin-upload-shell">
                                        <input
                                            id="{{ $name }}"
                                            name="{{ $name }}"
                                            type="file"
                                            accept="image/*"
                                            class="admin-file-input"
                                            @required($isRequired && !$currentImage)
                                            @if ($hasFieldErrors) aria-invalid="true" @endif
                                            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                                        >

                                        @if ($currentImage)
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
                                        @endif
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

                                @if (!empty($field['help']))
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

            <div class="admin-form-actions">
                <div class="admin-form-status"><span class="admin-form-status-dot" aria-hidden="true"></span><span data-admin-dirty-status aria-live="polite">Saqlashga tayyor</span></div>
                <div class="admin-form-action-buttons">
                    <a href="{{ $backUrl }}" class="btn btn-ghost">Bekor qilish</a>
                    <button type="submit" class="admin-button min-w-44" data-admin-save-button>O‘zgarishlarni saqlash</button>
                </div>
            </div>
        </form>
    </section>
@endsection
