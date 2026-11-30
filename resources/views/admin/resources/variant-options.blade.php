@php
    $variantInput = old($name, $storedValue);
    $variantInput = is_array($variantInput) ? $variantInput : [];
    $variantGroups = [
        'material' => ['label' => 'Material', 'description' => 'Masalan: paxta, ipak yoki adras.'],
        'size' => ['label' => 'O‘lcham', 'description' => 'Masalan: S, M, L yoki 40 × 40 sm.'],
        'color' => ['label' => 'Rang', 'description' => 'Rang nomini yozing va xohlasangiz namunasini belgilang.'],
        'method' => ['label' => 'Bajarish usuli', 'description' => 'Masalan: qo‘l kashtasi yoki mashina kashtasi.'],
    ];
    $variantRows = [];
    $variantErrors = collect($errors->messages())->filter(fn (array $messages, string $key): bool => str_starts_with($key, $name.'.'))->map(fn (array $messages): string => $messages[0])->all();
    foreach ($variantGroups as $groupKey => $groupDefinition) {
        $variantRows[$groupKey] = collect(is_array($variantInput[$groupKey] ?? null) ? $variantInput[$groupKey] : [])->map(function (mixed $row): array {
            $row = is_array($row) ? $row : [];
            $text = fn (mixed $value): string => is_scalar($value) ? (string) $value : '';
            return [
                'id' => $text($row['id'] ?? ''), 'label' => $text($row['label'] ?? ''),
                'translations' => ['ru' => $text(data_get($row, 'translations.ru', '')), 'en' => $text(data_get($row, 'translations.en', ''))],
                'swatch' => $text($row['swatch'] ?? ''),
                '_remove' => filter_var($row['_remove'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        })->values()->all();
    }
@endphp

<div id="{{ $name }}" class="admin-variant-editor" tabindex="-1" x-data="productVariantEditor(@js($variantRows), @js($variantErrors))" @if ($hasFieldErrors) aria-describedby="{{ $name }}-error" @endif>
    <input type="hidden" name="variant_options_present" value="1">
    <p class="admin-form-help">Faqat shu mahsulot uchun mavjud tanlovlarni qo‘shing. Bo‘sh guruh xaridorga tanlov sifatida ko‘rsatilmaydi.</p>
    <div class="admin-variant-groups">
        @foreach ($variantGroups as $groupKey => $groupDefinition)
            <details class="admin-variant-group" data-variant-group="{{ $groupKey }}" @if ($loop->first || $errors->has($name.'.'.$groupKey.'.*')) open @endif>
                <summary>
                    <span><strong>{{ $groupDefinition['label'] }}</strong><small>{{ $groupDefinition['description'] }}</small></span>
                    <span class="admin-variant-count" x-text="activeCount('{{ $groupKey }}') + ' ta'"></span>
                    <span class="admin-variant-chevron" aria-hidden="true">⌄</span>
                </summary>
                <div class="admin-variant-group-content">
                    <p class="admin-variant-empty" x-show="activeCount('{{ $groupKey }}') === 0">Hozircha variant yo‘q. Pastdagi tugma orqali qo‘shing.</p>
                    <template x-for="(row, index) in groups.{{ $groupKey }}" :key="row._key">
                        <article class="admin-variant-row" :class="{ 'is-removed': row._remove }">
                            <input type="hidden" :name="inputName('{{ $groupKey }}', index, 'id')" x-model="row.id">
                            <input type="hidden" :name="inputName('{{ $groupKey }}', index, '_remove')" :value="row._remove ? '1' : '0'">
                            <div class="admin-variant-row-heading">
                                <strong x-text="row.label || (index + 1) + '-variant'"></strong>
                                <button type="button" class="btn btn-ghost" @click="toggleRemove('{{ $groupKey }}', index); $dispatch('change')" :disabled="row._remove && activeCount('{{ $groupKey }}') >= 20" x-text="row._remove ? 'Qayta tiklash' : 'Olib tashlash'" :aria-label="(row.label || (index + 1) + '-variant') + (row._remove ? ' — qayta tiklash' : ' — olib tashlash')"></button>
                            </div>
                            <p x-show="row._remove" class="admin-form-help">Saqlagandan keyin bu variant olib tashlanadi. Hozircha qayta tiklashingiz mumkin.</p>
                            <div class="admin-variant-row-fields" x-show="!row._remove">
                                <label class="admin-variant-label-field">
                                    <span class="admin-label">O‘zbekcha nomi <span class="admin-form-required">*</span></span>
                                    <input type="text" class="admin-input" maxlength="80" :id="'variant-{{ $groupKey }}-' + row._key" :name="inputName('{{ $groupKey }}', index, 'label')" x-model="row.label" @blur="ensureId('{{ $groupKey }}', index)" :required="!row._remove && rowHasContent(row)" :aria-invalid="rowErrors('{{ $groupKey }}', index).length ? 'true' : null" :aria-describedby="rowErrors('{{ $groupKey }}', index).length ? 'variant-error-{{ $groupKey }}-' + row._key : null" placeholder="{{ $groupKey === 'material' ? 'Paxta' : ($groupKey === 'size' ? 'M' : ($groupKey === 'color' ? 'Bordo' : 'Qo‘l kashtasi')) }}">
                                </label>
                                @if ($groupKey === 'color')
                                    <div class="admin-variant-swatch-field">
                                        <span class="admin-label">Rang namunasi <span class="admin-form-optional">Ixtiyoriy</span></span>
                                        <div class="admin-variant-swatch-control">
                                            <input type="color" :value="row.swatch || '#800827'" @input="row.swatch = $event.target.value" aria-label="Rang namunasini tanlash">
                                            <input type="hidden" :name="inputName('{{ $groupKey }}', index, 'swatch')" x-model="row.swatch">
                                            <span x-text="row.swatch ? row.swatch.toUpperCase() : 'Tanlanmagan'"></span>
                                            <button type="button" class="btn btn-ghost" x-show="row.swatch" @click="row.swatch = ''; $dispatch('change')" aria-label="Rang namunasini olib tashlash">×</button>
                                        </div>
                                    </div>
                                @endif
                                <details class="admin-variant-translations" :open="rowHasTranslationError('{{ $groupKey }}', index)">
                                    <summary>Ruscha va inglizcha nomlar <span class="admin-form-optional">Ixtiyoriy</span></summary>
                                    <div>
                                        <label><span class="admin-label">Русский</span><input type="text" class="admin-input" maxlength="80" :name="inputName('{{ $groupKey }}', index, 'translations', 'ru')" x-model="row.translations.ru" lang="ru"></label>
                                        <label><span class="admin-label">English</span><input type="text" class="admin-input" maxlength="80" :name="inputName('{{ $groupKey }}', index, 'translations', 'en')" x-model="row.translations.en" lang="en"></label>
                                    </div>
                                </details>
                            </div>
                            <ul class="admin-error" :id="'variant-error-{{ $groupKey }}-' + row._key" x-show="rowErrors('{{ $groupKey }}', index).length" role="alert"><template x-for="(message, errorIndex) in rowErrors('{{ $groupKey }}', index)" :key="errorIndex"><li x-text="message"></li></template></ul>
                        </article>
                    </template>
                    <div class="admin-variant-group-actions">
                        <button type="button" class="admin-button" @click="add('{{ $groupKey }}'); $dispatch('change')" :disabled="activeCount('{{ $groupKey }}') >= 20" aria-label="{{ $groupDefinition['label'] }} variantini qo‘shish">+ Variant qo‘shish</button>
                        <button type="button" class="btn btn-ghost" x-show="activeCount('{{ $groupKey }}') > 0" @click="clearGroup('{{ $groupKey }}'); $dispatch('change')">Guruhni bo‘shatish</button>
                    </div>
                    <p class="admin-form-help" x-show="activeCount('{{ $groupKey }}') >= 20">Bitta guruhda ko‘pi bilan 20 ta variant bo‘ladi.</p>
                </div>
            </details>
        @endforeach
    </div>
    <p class="admin-form-help">Ruscha yoki inglizcha nom bo‘sh qolsa, o‘zbekcha nom ishlatiladi. O‘zgarishlar pastdagi saqlash tugmasi orqali saqlanadi.</p>
</div>
