@extends('admin.layouts.app')

@php
    $pageMap = $resource['page_map'] ?? [];
    $editorTip = $resource['editor_tip'] ?? null;
    $allowCreate = $canCreate ?? $resource['create'];
    $listUrl = route('admin.resources.index', ['resource' => $resource['key']], false);
    $hasFilters = filled(request('search')) || collect($resource['filters'])->contains(fn ($filter) => request()->filled($filter['name']));
@endphp

@section('content')
    <section class="admin-list" aria-label="{{ $resource['label'] }} ro‘yxati">
        <div class="admin-list-heading">
            <div><h2>{{ $resource['label'] }}</h2><p>{{ $records->total() }} ta yozuv{{ $hasFilters ? ' · Qidiruv natijasi' : '' }}</p></div>
            @if ($allowCreate)
                <a href="{{ route('admin.resources.create', ['resource' => $resource['key']], false) }}" class="admin-button">+ Yangi {{ mb_strtolower($resource['singular']) }}</a>
            @endif
        </div>

        <form method="GET" class="admin-list-filters admin-surface" role="search" aria-label="Ro‘yxatdan qidirish va filtrlash">
            <label class="admin-list-search"><span class="admin-label">Qidiruv</span><input type="search" name="search" value="{{ request('search') }}" maxlength="255" class="admin-input" placeholder="{{ $resource['singular'] }} bo‘yicha qidiring"></label>
            @foreach ($resource['filters'] as $filter)
                @php
                    $options = \App\Admin\Support\AdminResourceRegistry::options($filter);
                @endphp
                <label><span class="admin-label">{{ $filter['label'] }}</span>
                    @if (($filter['type'] ?? 'text') === 'select')
                        <select name="{{ $filter['name'] }}" class="admin-select"><option value="">Barchasi</option>@foreach ($options as $optionValue => $optionLabel)<option value="{{ $optionValue }}" @selected((string) request($filter['name']) === (string) $optionValue)>{{ $optionLabel }}</option>@endforeach</select>
                    @else
                        <input type="text" name="{{ $filter['name'] }}" value="{{ request($filter['name']) }}" class="admin-input">
                    @endif
                </label>
            @endforeach
            <div class="admin-list-filter-actions"><button type="submit" class="admin-button">Qidirish</button><a href="{{ $listUrl }}" class="btn btn-ghost">Tozalash</a></div>
        </form>

        @if ($editorTip || filled($pageMap))
            <details class="admin-list-guide admin-surface"><summary>Bu bo‘lim haqida va saytdagi joylashuvi</summary>
                <div class="admin-list-guide-content">
                    @if ($editorTip)<p>{{ $editorTip }}</p>@endif
                    @if (filled($pageMap))<div class="admin-list-guide-links">@foreach ($pageMap as $mapItem)<a href="{{ $mapItem['path'] ?? '#' }}" target="_blank" rel="noopener"><strong>{{ $mapItem['title'] }} ↗</strong><span>{{ $mapItem['description'] }}</span></a>@endforeach</div>@endif
                </div>
            </details>
        @endif

        <article class="admin-surface">
            <div class="admin-list-table-wrap">
                <table class="admin-table admin-list-table">
                    <caption class="sr-only">{{ $resource['label'] }}: {{ $records->total() }} ta yozuv</caption>
                    <thead><tr>@foreach ($resource['columns'] as $column)<th scope="col">{{ $column['label'] }}</th>@endforeach<th scope="col" class="text-right">Amallar</th></tr></thead>
                    <tbody>
                        @forelse ($records as $record)
                            @php
                                $editUrl = route('admin.resources.edit', ['resource' => $resource['key'], 'record' => $record->getKey()], false);
                                $imagePath = match ($resource['key']) { 'products' => $record->main_image, 'categories' => $record->image, 'portfolio-items' => $record->cover_image, default => null };
                                $thumbnail = \App\Support\UploadedMedia::url($imagePath);
                            @endphp
                            <tr>
                                @foreach ($resource['columns'] as $column)
                                    @php
                                        $raw = data_get($record, $column['key']);
                                        $type = $column['type'] ?? 'text';
                                        $options = \App\Admin\Support\AdminResourceRegistry::options($column);
                                        $primary = $loop->first;
                                    @endphp
                                    <td data-label="{{ $column['label'] }}" @class(['admin-primary-cell' => $primary])>
                                        @if ($primary)<div class="admin-record-primary">@if ($thumbnail)<img class="admin-record-thumb" src="{{ $thumbnail }}" width="46" height="56" alt="" loading="lazy">@endif<a href="{{ $editUrl }}">@endif
                                        @if ($type === 'money')<span class="admin-money">{{ number_format((float) $raw, 0, '.', ' ') }} so‘m</span>
                                        @elseif ($type === 'boolean')<span class="admin-badge {{ $raw ? 'is-success' : 'is-muted' }}">{{ $raw ? 'Ha' : 'Yo‘q' }}</span>
                                        @elseif ($type === 'badge')<span class="admin-badge" data-status="{{ $raw }}">{{ $options[$raw] ?? $raw }}</span>
                                        @elseif ($type === 'datetime'){{ $raw ? \Illuminate\Support\Carbon::parse($raw)->format('d.m.Y H:i') : '—' }}
                                        @elseif ($type === 'date'){{ $raw ? \Illuminate\Support\Carbon::parse($raw)->format('d.m.Y') : '—' }}
                                        @else{{ filled($raw) ? $raw : '—' }}@endif
                                        @if ($primary)</a></div>@endif
                                    </td>
                                @endforeach
                                <td class="admin-actions-cell" data-label="Amallar"><div class="admin-row-actions">
                                    <a href="{{ $editUrl }}" class="admin-row-edit" aria-label="{{ $resource['singular'] }} #{{ $record->getKey() }} — tahrirlash">Tahrirlash ↗</a>
                                    @if ($resource['delete'])
                                        <form method="POST" action="{{ route('admin.resources.destroy', ['resource' => $resource['key'], 'record' => $record->getKey()], false) }}" onsubmit="return confirm('Bu yozuvni o‘chirasizmi? Bu amalni qaytarib bo‘lmaydi.');">@csrf @method('DELETE')<button type="submit" class="admin-row-delete">O‘chirish</button></form>
                                    @endif
                                </div></td>
                            </tr>
                        @empty
                            <tr><td class="admin-empty-cell" colspan="{{ count($resource['columns']) + 1 }}"><div class="admin-list-empty"><strong>{{ $hasFilters ? 'Mos yozuv topilmadi' : 'Hozircha yozuv yo‘q' }}</strong><p>{{ $hasFilters ? 'Qidiruv so‘zini o‘zgartiring yoki filtrlarni tozalang.' : 'Yangi yozuv qo‘shilganda shu yerda ko‘rinadi.' }}</p>@if ($hasFilters)<a href="{{ $listUrl }}" class="admin-button">Filtrlarni tozalash</a>@elseif ($allowCreate)<a href="{{ route('admin.resources.create', ['resource' => $resource['key']], false) }}" class="admin-button">Birinchi yozuvni qo‘shish</a>@endif</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $records->onEachSide(1)->links('admin.components.pagination') }}
        </article>
    </section>
@endsection
