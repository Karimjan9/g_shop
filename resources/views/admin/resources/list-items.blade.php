@php
    $inputRows = old($name, $storedValue);
    $rows = collect(is_array($inputRows) ? $inputRows : [])->values()->map(function (mixed $row, int $index) use ($field, $storedValue): array {
        $row = is_array($row) ? $row : [];
        $row['_remove'] = filter_var($row['_remove'] ?? false, FILTER_VALIDATE_BOOLEAN);
        foreach ($field['fields'] as $child) {
            if ($child['type'] === 'image') {
                $path = $row[$child['name']] ?? ($storedValue[$index][$child['name']] ?? null);
                $row['_preview_'.$child['name']] = is_string($path) ? \App\Support\UploadedMedia::url($path) : null;
                unset($row[$child['name']]);
            }
        }
        return $row;
    })->all();
    $emptyRow = collect($field['fields'])->mapWithKeys(fn (array $child): array => [$child['name'] => ''])->all();
    $emptyRow['_remove'] = false;
    if ($rows === []) $rows[] = $emptyRow;
@endphp

<div id="{{ $name }}" class="admin-form-card-list space-y-4" tabindex="-1" @if ($hasFieldErrors ?? false) aria-describedby="{{ $name }}-error" @endif x-data="{ rows: @js($rows), emptyRow: @js($emptyRow), addRow() { if (this.rows.length < 20) this.rows.push({ ...this.emptyRow, _new: true }); } }">
    <template x-for="(row, index) in rows" :key="index">
        <details class="admin-form-list-card" :class="{ 'is-removed': row._remove }" :open="index === 0 || row._new || {{ ($hasFieldErrors ?? false) ? 'true' : 'false' }}">
            <summary>
                @foreach ($field['fields'] as $child)
                    @if ($child['type'] === 'image')
                        <template x-if="row['_preview_{{ $child['name'] }}']"><img :src="row['_preview_{{ $child['name'] }}']" alt="" width="48" height="48"></template>
                    @endif
                @endforeach
                <strong x-text="row.title || row.question || (index + 1) + '-karta'"></strong>
            </summary>
            <div class="admin-form-list-card-body">
            <input type="hidden" :name="'{{ $name }}[' + index + '][_remove]'" :value="row._remove ? '1' : '0'">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <strong x-text="(index + 1) + '-karta'"></strong>
                <button type="button" class="btn btn-ghost btn-sm" @click="row._remove = !row._remove; $dispatch('change')" :aria-label="(index + 1) + '-kartani ' + (row._remove ? 'qayta tiklash' : 'olib tashlash')" x-text="row._remove ? 'Qayta tiklash' : 'Kartani olib tashlash'"></button>
            </div>
            <p x-show="row._remove" class="admin-form-help mt-3 text-sm text-stone-400" role="status">Bu karta saqlagandan keyin olib tashlanadi. Hozircha qayta tiklashingiz mumkin.</p>
            <div x-show="!row._remove" class="mt-4 grid gap-4">
                @foreach ($field['fields'] as $child)
                    <label class="block" :for="'{{ $name }}-' + index + '-{{ $child['name'] }}'">
                        <span class="admin-label">{{ $child['label'] }}</span>
                        @if ($child['type'] === 'image')
                            <template x-if="row['_preview_{{ $child['name'] }}']">
                                <img :src="row['_preview_{{ $child['name'] }}']" alt="Joriy surat" class="mb-3 h-36 w-48 rounded-xl object-cover">
                            </template>
                            <input type="file" :id="'{{ $name }}-' + index + '-{{ $child['name'] }}'" :name="'{{ $name }}[' + index + '][{{ $child['name'] }}]'" accept="image/jpeg,image/png,image/webp" class="admin-file-input">
                            <span class="mt-2 block text-xs text-stone-400">Yangi surat tanlanmasa, joriy surat saqlanadi. JPG, PNG yoki WebP, 5 MB gacha.</span>
                        @elseif ($child['type'] === 'textarea')
                            <textarea :id="'{{ $name }}-' + index + '-{{ $child['name'] }}'" :name="'{{ $name }}[' + index + '][{{ $child['name'] }}]'" x-model="row.{{ $child['name'] }}" rows="4" maxlength="4000" class="admin-textarea"></textarea>
                        @else
                            <input type="text" :id="'{{ $name }}-' + index + '-{{ $child['name'] }}'" :name="'{{ $name }}[' + index + '][{{ $child['name'] }}]'" x-model="row.{{ $child['name'] }}" maxlength="255" class="admin-input">
                        @endif
                    </label>
                @endforeach
            </div>
            </div>
        </details>
    </template>
    <button type="button" class="admin-button" @click="addRow(); $dispatch('change')" :disabled="rows.length >= 20">+ Karta qo‘shish</button>
    <p x-show="rows.length >= 20" class="text-sm text-stone-400">Bir bo‘limga ko‘pi bilan 20 ta karta qo‘shiladi.</p>
    <p class="text-xs text-stone-400">O‘zgarishlar pastdagi Saqlash tugmasi bilan saqlanadi.</p>
</div>
