@php
    $decodePageTranslations = static function (mixed $input): ?array {
        if (is_string($input)) {
            if (trim($input) === '') return [];
            $input = json_decode($input, true);
            if (json_last_error() !== JSON_ERROR_NONE || $input === null) return null;
        }
        if ($input === null || $input === '') return [];
        if (!is_array($input) || array_diff(array_keys($input), ['ru', 'en']) !== []) return null;
        foreach ($input as $translation) {
            if (!is_array($translation) || (isset($translation['meta']) && !is_array($translation['meta']))) return null;
        }
        return $input;
    };
    $pageTranslationInput = old($name, $storedValue);
    $pageTranslationData = $decodePageTranslations($pageTranslationInput);
    $pageTranslationRecovered = $pageTranslationData === null;
    $pageTranslationData ??= $decodePageTranslations($storedValue) ?? [];
    $pageTranslationFields = collect($resource['sections'])->flatMap(fn (array $part): array => $part['fields']);
    $pageTranslationItemsField = $pageTranslationFields->firstWhere('type', 'list_items');
    $pageTranslationTextFields = $pageTranslationItemsField ? collect() : $pageTranslationFields
        ->filter(fn (array $part): bool => in_array($part['type'] ?? 'text', ['text', 'textarea'], true))
        ->map(fn (array $part): array => [
            'name' => $part['name'], 'label' => $part['label'], 'type' => $part['type'],
            'path' => in_array($part['name'], ['title', 'subtitle', 'content'], true) ? [$part['name']] : ['meta', $part['name']],
        ])->values();
    $pageTranslationItemFields = collect($pageTranslationItemsField['fields'] ?? [])
        ->filter(fn (array $part): bool => in_array($part['type'], ['text', 'textarea'], true))->values();
    $pageTranslationInitialRows = old('items', $formData['items'] ?? []);
    $pageTranslationInitialRows = is_array($pageTranslationInitialRows) ? array_values($pageTranslationInitialRows) : [];
    $pageTranslationPreviousIndices = old($name.'_item_indices');
    $pageTranslationPreviousIndices = is_string($pageTranslationPreviousIndices) ? json_decode($pageTranslationPreviousIndices, true) : null;
    if ($pageTranslationItemsField && is_array($pageTranslationPreviousIndices) && array_is_list($pageTranslationPreviousIndices)
        && count($pageTranslationPreviousIndices) <= 20
        && collect($pageTranslationPreviousIndices)->every(fn (mixed $index): bool => is_int($index) && $index >= 0 && $index < 20)
        && count(array_unique($pageTranslationPreviousIndices)) === count($pageTranslationPreviousIndices)) {
        foreach ($pageTranslationData as &$pagePreviousTranslation) {
            if (!is_array($pagePreviousTranslation['meta']['items'] ?? null)) continue;
            $pagePreviousItems = array_values($pagePreviousTranslation['meta']['items']);
            $pagePreviousTranslation['meta']['items'] = [];
            foreach ($pageTranslationPreviousIndices as $position => $originalIndex) {
                $pagePreviousTranslation['meta']['items'][$originalIndex] = $pagePreviousItems[$position] ?? [];
            }
        }
        unset($pagePreviousTranslation);
    }
@endphp

<div id="{{ $name }}" class="admin-translation-panel" tabindex="-1"
    data-admin-page-translations
    x-data="{
        translations: @js((object) $pageTranslationData),
        initialRows: @js($pageTranslationInitialRows),
        listSource: null,
        hasItems: {{ $pageTranslationItemsField ? 'true' : 'false' }},
        revision: 0,
        init() {
            if (this.hasItems) this.$nextTick(() => {
                const source = document.getElementById('items');
                if (source) this.listSource = Alpine.$data(source);
            });
        },
        read(path) {
            let current = this.translations;
            for (const key of path) current = current?.[key];
            return typeof current === 'string' ? current : '';
        },
        write(path, value) {
            let current = this.translations;
            for (let index = 0; index < path.length - 1; index++) {
                const key = path[index];
                const needsArray = typeof path[index + 1] === 'number';
                if (!current[key] || typeof current[key] !== 'object') current[key] = needsArray ? [] : {};
                else if (!needsArray && Array.isArray(current[key])) current[key] = { ...current[key] };
                current = current[key];
            }
            if (value === '') delete current[path[path.length - 1]];
            else current[path[path.length - 1]] = value;
        },
        cards() {
            this.revision;
            return (this.listSource?.rows || this.initialRows).map((row, index) => ({ row, index })).filter(({ row, index }) => {
                if (!row || ['1', 'true'].includes(String(row._remove))) return false;
                if (Object.entries(row).some(([key, value]) => key !== '_remove' && typeof value === 'string' && value.trim() !== '')) return true;
                return Array.from(document.querySelectorAll('input[type=file]')).some(input => input.name.startsWith('items[' + index + ']') && input.files.length > 0);
            });
        },
        cardLabel(card) {
            return card.row.title || card.row.question || ((card.index + 1) + '-karta');
        },
        get serialized() {
            const output = JSON.parse(JSON.stringify(this.translations));
            if (this.hasItems) {
                for (const locale of ['ru', 'en']) {
                    const items = output[locale]?.meta?.items;
                    if (items && typeof items === 'object') output[locale].meta.items = this.cards().map(card => items[card.index] || {});
                }
            }
            return JSON.stringify(output);
        }
    }"
    @input.window="if ($event.target.name?.startsWith('items[')) revision++"
    @change.window="revision++"
>
    <input type="hidden" name="{{ $name }}" value="{{ json_encode((object) $pageTranslationData, JSON_UNESCAPED_UNICODE) }}" :value="serialized">
    @if ($pageTranslationItemsField)
        <input type="hidden" name="{{ $name }}_item_indices" :value="JSON.stringify(cards().map(card => card.index))">
    @endif
    <p class="admin-form-help">Tarjima ixtiyoriy. Bo‘sh maydonlarda o‘zbekcha matn ko‘rsatiladi. Suratlar barcha tillarda bir xil qoladi.</p>
    @if ($pageTranslationRecovered)
        <p class="admin-error" role="status">Oldingi tarjima yozuvini o‘qib bo‘lmadi. Saqlangan tarjimalar ochildi; kerakli matnni qayta kiriting.</p>
    @endif

    @foreach (['ru' => 'Русский', 'en' => 'English'] as $pageLocale => $pageLocaleLabel)
        <section class="admin-translation-locale">
            <div class="admin-translation-head"><span>{{ strtoupper($pageLocale) }}</span><strong>{{ $pageLocaleLabel }}</strong></div>
            <div class="grid gap-4">
                @foreach ($pageTranslationTextFields as $pageTranslationField)
                    @php $pageTranslationPath = [$pageLocale, ...$pageTranslationField['path']]; @endphp
                    <label class="block" for="translation-{{ $pageLocale }}-{{ $pageTranslationField['name'] }}">
                        <span class="admin-label">{{ $pageTranslationField['label'] }}</span>
                        @if ($pageTranslationField['type'] === 'textarea')
                            <textarea id="translation-{{ $pageLocale }}-{{ $pageTranslationField['name'] }}" rows="3" class="admin-textarea" :value="read(@js($pageTranslationPath))" @input="write(@js($pageTranslationPath), $event.target.value)"></textarea>
                        @else
                            <input id="translation-{{ $pageLocale }}-{{ $pageTranslationField['name'] }}" type="text" maxlength="255" class="admin-input" :value="read(@js($pageTranslationPath))" @input="write(@js($pageTranslationPath), $event.target.value)">
                        @endif
                    </label>
                @endforeach

                @if ($pageTranslationItemsField)
                    <template x-for="card in cards()" :key="card.index">
                        <fieldset class="admin-form-list-card admin-page-translation-card" style="padding: 12px">
                            <legend class="admin-label" x-text="cardLabel(card)"></legend>
                            <div class="grid gap-4">
                                @foreach ($pageTranslationItemFields as $pageTranslationField)
                                    <label class="block" :for="'translation-{{ $pageLocale }}-' + card.index + '-{{ $pageTranslationField['name'] }}'">
                                        <span class="admin-label">{{ $pageTranslationField['label'] }}</span>
                                        @if ($pageTranslationField['type'] === 'textarea')
                                            <textarea :id="'translation-{{ $pageLocale }}-' + card.index + '-{{ $pageTranslationField['name'] }}'" rows="3" class="admin-textarea" :placeholder="card.row.{{ $pageTranslationField['name'] }} || ''" :value="read(['{{ $pageLocale }}', 'meta', 'items', card.index, '{{ $pageTranslationField['name'] }}'])" @input="write(['{{ $pageLocale }}', 'meta', 'items', card.index, '{{ $pageTranslationField['name'] }}'], $event.target.value)"></textarea>
                                        @else
                                            <input :id="'translation-{{ $pageLocale }}-' + card.index + '-{{ $pageTranslationField['name'] }}'" type="text" maxlength="255" class="admin-input" :placeholder="card.row.{{ $pageTranslationField['name'] }} || ''" :value="read(['{{ $pageLocale }}', 'meta', 'items', card.index, '{{ $pageTranslationField['name'] }}'])" @input="write(['{{ $pageLocale }}', 'meta', 'items', card.index, '{{ $pageTranslationField['name'] }}'], $event.target.value)">
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </template>
                    <p x-show="cards().length === 0" class="admin-form-help">Avval asosiy bo‘limga karta qo‘shing. Uning tarjimasi shu yerda ochiladi.</p>
                @endif
            </div>
        </section>
    @endforeach
</div>
