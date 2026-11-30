@if ($record instanceof \App\Models\Order)
    <article class="admin-record-summary admin-surface overflow-hidden p-0">
        <div class="border-b border-white/10 px-6 py-5">
            <p class="admin-label">{{ $record->order_number }}</p>
            <h2 class="font-serif text-3xl text-amber-50">Buyurtma tarkibi</h2>
            <p class="mt-2 text-sm text-stone-300">Buyurtma yuborilgandagi mahsulotlar va narxlar. Katalogdagi keyingi o‘zgarishlar bu yozuvni o‘zgartirmaydi.</p>
            <dl class="admin-record-facts mt-5 grid gap-4 sm:grid-cols-3">
                <div><dt class="admin-label">Mijoz</dt><dd>{{ $record->customer_name }}</dd></div>
                <div><dt class="admin-label">Telefon</dt><dd>{{ $record->phone }}</dd></div>
                <div><dt class="admin-label">Holat</dt><dd>{{ \App\Models\Order::statusOptions()[$record->status] ?? $record->status }}</dd></div>
            </dl>
        </div>
        <div class="overflow-x-auto">
            <table class="admin-table">
                <caption class="sr-only">{{ $record->order_number }} buyurtmasidagi mahsulotlar va jami summa</caption>
                <thead><tr><th>Mahsulot</th><th>Tafsilot</th><th>Dona narxi</th><th>Soni</th><th>Jami</th></tr></thead>
                <tbody>
                    @forelse ($record->items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->product_title }}</strong>
                                <p class="mt-1 text-xs text-stone-400">{{ $item->category_label }}</p>
                            </td>
                            <td>
                                @php($selectedOptions = is_array($item->selected_options) ? $item->selected_options : [])
                                @if ($selectedOptions !== [])
                                    <dl class="admin-order-options" aria-label="Xaridor tanlagan variantlar">
                                        @foreach (['material' => 'Material', 'size' => 'O‘lcham', 'color' => 'Rang', 'method' => 'Bajarish usuli'] as $optionGroup => $optionLabel)
                                            @if (is_string($selectedOptions[$optionGroup]['label'] ?? null))
                                                <div><dt>{{ $optionLabel }}:</dt><dd>{{ $selectedOptions[$optionGroup]['label'] }}</dd></div>
                                            @endif
                                        @endforeach
                                    </dl>
                                @else
                                    {{ collect([$item->material, $item->size, $item->color])->filter()->join(' · ') ?: '—' }}
                                @endif
                                @if ($item->availability)<p class="mt-1 text-xs text-stone-400">{{ $item->availability }}{{ $item->lead_time ? ' · '.$item->lead_time : '' }}</p>@endif
                            </td>
                            <td>{{ number_format((float) $item->unit_price, 0, '.', ' ') }} so‘m</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ number_format((float) $item->total_price, 0, '.', ' ') }} so‘m</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Bu buyurtmada mahsulot yozuvlari mavjud emas.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><th colspan="3">Buyurtma qiymati</th><th>{{ $record->total_items }} dona</th><th>{{ number_format((float) $record->total_amount, 0, '.', ' ') }} so‘m</th></tr></tfoot>
            </table>
        </div>
    </article>
@elseif ($record instanceof \App\Models\CustomOrder)
    <article class="admin-record-summary admin-surface p-6">
        <p class="admin-label">{{ $record->order_number }}</p>
        <h2 class="font-serif text-3xl text-amber-50">Kelgan so‘rov</h2>
        <dl class="admin-record-facts mt-5 grid gap-4 sm:grid-cols-2">
            <div><dt class="admin-label">Mijoz</dt><dd>{{ $record->customer_name }}</dd></div>
            <div><dt class="admin-label">Telefon</dt><dd>{{ $record->phone }}</dd></div>
            <div><dt class="admin-label">So‘rov turi</dt><dd>{{ $record->inquiry_type === 'consultation' ? 'Maslahat olish' : 'Maxsus kashta' }}</dd></div>
            <div><dt class="admin-label">Kategoriya</dt><dd>{{ config('gulzoda.categories.'.$record->category_slug.'.name', 'Ko‘rsatilmagan') }}</dd></div>
        </dl>
        @if ($record->sample_image)
            <a href="{{ route('admin.custom-orders.sample-image', ['customOrder' => $record->id], false) }}" target="_blank" rel="noopener" class="admin-button mt-5">Yuklangan naqsh namunasini ochish</a>
            <p class="mt-2 text-xs text-stone-400">Mijoz yuklagan surat faqat admin kirishi bilan ochiladi.</p>
        @endif
    </article>
@elseif ($record instanceof \App\Models\Feedback && $record->category_slug)
    <article class="admin-record-summary admin-surface p-6">
        <p class="admin-label">Fikr bildirilgan kategoriya</p>
        <p class="font-serif text-2xl text-amber-50">{{ config('gulzoda.categories.'.$record->category_slug.'.name', $record->category_slug) }}</p>
    </article>
@endif
