<div class="admin-workspace" wire:poll.45s>
    <section class="admin-workspace-welcome" aria-labelledby="workspace-title">
        <div>
            <p class="admin-workspace-eyebrow">Gulzoda atelyesi · Ish stoli</p>
            <h1 id="workspace-title" class="admin-workspace-title">Bugungi ishlar</h1>
            <p class="admin-workspace-muted">Buyurtmalarni ko‘rib chiqing, mahsulot qo‘shing va saytni yangilang.</p>
        </div>
        <time class="admin-workspace-date" datetime="{{ now()->toDateString() }}">{{ now()->format('d.m.Y') }}</time>
    </section>

    <nav class="admin-workspace-actions" aria-label="Tezkor amallar">
        <a href="{{ route('admin.resources.create', ['resource' => 'products'], false) }}" class="admin-workspace-action is-primary"><span aria-hidden="true">＋</span> Mahsulot qo‘shish</a>
        <a href="{{ route('admin.resources.index', ['resource' => 'orders', 'status' => 'new'], false) }}" class="admin-workspace-action">Yangi buyurtmalar</a>
        <a href="{{ route('admin.resources.index', ['resource' => 'custom-orders', 'status' => 'new'], false) }}" class="admin-workspace-action">Kashta so‘rovlari</a>
        <a href="{{ route('home', [], false) }}" target="_blank" rel="noopener" class="admin-workspace-action">Saytni ko‘rish <span aria-hidden="true">↗</span></a>
    </nav>

    <section aria-labelledby="attention-title">
        <h2 id="attention-title" class="admin-workspace-section-title">E’tibor kutilmoqda</h2>
        <div class="admin-workspace-attention-grid">
            <article class="admin-workspace-attention {{ $newOrdersCount === 0 ? 'is-clear' : '' }}" data-attention="orders">
                <a href="{{ route('admin.resources.index', ['resource' => 'orders', 'status' => 'new'], false) }}" class="admin-workspace-attention-link">
                    <span class="admin-workspace-attention-count">{{ $newOrdersCount }}</span>
                    <span><strong>Yangi buyurtmalar</strong><span class="admin-workspace-attention-note">{{ $newOrdersCount > 0 ? 'Mijoz bilan bog‘lanib, buyurtmani kelishing.' : 'Hozircha yangi buyurtma yo‘q.' }}</span></span>
                    <span aria-hidden="true">→</span>
                </a>
            </article>
            <article class="admin-workspace-attention {{ $newCustomOrdersCount + $reviewingCustomOrdersCount === 0 ? 'is-clear' : '' }}" data-attention="custom-orders">
                <a href="{{ route('admin.resources.index', ['resource' => 'custom-orders', 'status' => 'new'], false) }}" class="admin-workspace-attention-link">
                    <span class="admin-workspace-attention-count">{{ $newCustomOrdersCount }}</span>
                    <span><strong>Yangi kashta so‘rovlari</strong><span class="admin-workspace-attention-note">{{ $newCustomOrdersCount > 0 ? 'G‘oya, o‘lcham va narxni muhokama qiling.' : 'Hozircha yangi so‘rov yo‘q.' }}</span></span>
                    <span aria-hidden="true">→</span>
                </a>
                @if ($reviewingCustomOrdersCount > 0)
                    <a class="admin-workspace-inline-link" href="{{ route('admin.resources.index', ['resource' => 'custom-orders', 'status' => 'reviewing'], false) }}">Ko‘rib chiqilayotgan so‘rovlar: {{ $reviewingCustomOrdersCount }} ta →</a>
                @endif
            </article>
            <article class="admin-workspace-attention {{ $pendingFeedbackCount === 0 ? 'is-clear' : '' }}" data-attention="feedback">
                <a href="{{ route('admin.resources.index', ['resource' => 'feedback', 'is_approved' => '0'], false) }}" class="admin-workspace-attention-link">
                    <span class="admin-workspace-attention-count">{{ $pendingFeedbackCount }}</span>
                    <span><strong>Tasdiqlanmagan fikrlar</strong><span class="admin-workspace-attention-note">{{ $pendingFeedbackCount > 0 ? 'Fikrni o‘qib, saytda chiqarishni tanlang.' : 'Barcha fikrlar ko‘rib chiqilgan.' }}</span></span>
                    <span aria-hidden="true">→</span>
                </a>
            </article>
        </div>
    </section>

    <section class="admin-workspace-stats" aria-label="Asosiy ko‘rsatkichlar">
        @foreach ($statCards as $card)
            <article class="admin-workspace-stat">
                <p>{{ $card['label'] }}</p>
                <p class="admin-workspace-stat-value">{{ $card['value'] }}</p>
                <p class="admin-workspace-stat-hint">{{ $card['hint'] }}</p>
            </article>
        @endforeach
    </section>

    <div class="admin-workspace-columns">
        <section class="admin-workspace-panel" aria-labelledby="recent-orders-title">
            <div class="admin-workspace-panel-header">
                <div><p class="admin-workspace-eyebrow">Buyurtmalar</p><h2 id="recent-orders-title" class="admin-workspace-panel-title">So‘nggi buyurtmalar</h2></div>
                <a href="{{ route('admin.resources.index', ['resource' => 'orders'], false) }}" class="admin-workspace-inline-link">Barchasi →</a>
            </div>
            @if ($recentOrders->isNotEmpty())
                <div class="admin-workspace-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th scope="col">Buyurtma</th><th scope="col">Mijoz</th><th scope="col">Holat</th><th scope="col">Summa</th></tr></thead>
                        <tbody>
                            @foreach ($recentOrders as $order)
                                <tr>
                                    <td><a class="admin-workspace-order-link" href="{{ route('admin.resources.edit', ['resource' => 'orders', 'record' => $order->id], false) }}">{{ $order->order_number }}</a><small class="admin-workspace-muted">{{ $order->created_at?->format('d.m.Y H:i') }}</small></td>
                                    <td>{{ $order->customer_name }}<small class="admin-workspace-muted">{{ $order->phone }}</small></td>
                                    <td><span class="admin-workspace-status" data-status="{{ $order->status }}">{{ \App\Models\Order::statusOptions()[$order->status] ?? $order->status }}</span></td>
                                    <td>{{ number_format((float) $order->total_amount, 0, '.', ' ') }} so‘m</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="admin-workspace-empty"><p>Hali buyurtma kelmagan.</p><p class="admin-workspace-muted">Saytdagi katalog va buyurtma formasini ko‘rishingiz mumkin.</p><a href="{{ route('home', [], false) }}#katalog" target="_blank" rel="noopener" class="admin-workspace-action">Katalogni ochish ↗</a></div>
            @endif
        </section>

        <aside class="admin-workspace-aside">
            <section class="admin-workspace-panel" aria-labelledby="selected-products-title">
                <div class="admin-workspace-panel-header"><h2 id="selected-products-title" class="admin-workspace-panel-title">Saralangan mahsulotlar</h2><a class="admin-workspace-inline-link" href="{{ route('admin.resources.index', ['resource' => 'products'], false) }}">Katalog →</a></div>
                @if ($selectedProducts->isNotEmpty())
                    <div class="admin-workspace-product-list">
                        @foreach ($selectedProducts as $product)
                            @php($image = \App\Support\UploadedMedia::url($product->main_image))
                            <a class="admin-workspace-product" href="{{ route('admin.resources.edit', ['resource' => 'products', 'record' => $product->id], false) }}" aria-label="{{ $product->name }} — tahrirlash">
                                @if ($image)<img src="{{ $image }}" alt="" class="admin-workspace-thumbnail" width="64" height="72" loading="lazy">@else<span class="admin-workspace-thumbnail is-placeholder" aria-hidden="true">G</span>@endif
                                <span class="admin-workspace-product-copy"><strong class="admin-workspace-product-name">{{ $product->name }}</strong><span class="admin-workspace-product-meta">{{ number_format((float) $product->price, 0, '.', ' ') }} so‘m</span>@if ($product->sku)<small class="admin-workspace-muted">{{ $product->sku }}</small>@endif</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="admin-workspace-empty"><p>Saralangan mahsulot hali yo‘q.</p><p class="admin-workspace-muted">Katalogdagi mahsulotni ochib, saralangan deb belgilang.</p><a class="admin-workspace-inline-link" href="{{ route('admin.resources.create', ['resource' => 'products'], false) }}">Mahsulot qo‘shish →</a></div>
                @endif
            </section>
            <section class="admin-workspace-panel" aria-labelledby="custom-requests-title">
                <div class="admin-workspace-panel-header"><h2 id="custom-requests-title" class="admin-workspace-panel-title">Ishdagi kashta so‘rovlari</h2><a class="admin-workspace-inline-link" href="{{ route('admin.resources.index', ['resource' => 'custom-orders'], false) }}">Barchasi →</a></div>
                @if ($customOrders->isNotEmpty())
                    <div class="admin-workspace-request-list">
                        @foreach ($customOrders as $customOrder)
                            <a class="admin-workspace-request" href="{{ route('admin.resources.edit', ['resource' => 'custom-orders', 'record' => $customOrder->id], false) }}">
                                <span><strong>{{ $customOrder->customer_name }}</strong><small class="admin-workspace-muted">{{ $customOrder->order_number ?? ('#'.$customOrder->id) }} · {{ $customOrder->inquiry_type === 'consultation' ? 'Maslahat' : 'Maxsus kashta' }}</small></span>
                                <span class="admin-workspace-status" data-status="{{ $customOrder->status }}">{{ \App\Models\CustomOrder::statusOptions()[$customOrder->status] ?? $customOrder->status }}</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="admin-workspace-empty"><p>Hozircha ko‘rib chiqiladigan so‘rov yo‘q.</p><a class="admin-workspace-inline-link" href="{{ route('home', [], false) }}#maxsus-kashta" target="_blank" rel="noopener">Saytdagi maxsus buyurtma bloki ↗</a></div>
                @endif
            </section>
        </aside>
    </div>

    <section class="admin-workspace-panel" aria-labelledby="order-statuses-title">
        <div class="admin-workspace-panel-header"><h2 id="order-statuses-title" class="admin-workspace-panel-title">Buyurtmalar holati</h2><p class="admin-workspace-muted">Barcha buyurtmalar bo‘yicha</p></div>
        <div class="admin-workspace-status-grid">
            @foreach ($orderStatuses as $status)
                <a class="admin-workspace-status-row" href="{{ route('admin.resources.index', ['resource' => 'orders', 'status' => $status['status']], false) }}">
                    <span>{{ $status['label'] }}</span><strong>{{ $status['count'] }}</strong>
                    <span class="admin-workspace-status-meter" aria-hidden="true"><span style="width: {{ $status['percentage'] }}%"></span></span>
                </a>
            @endforeach
        </div>
    </section>
</div>
