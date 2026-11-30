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
        <div class="admin-workspace-empty"><p>Saralangan mahsulot hali yo‘q.</p><p class="admin-workspace-muted">Mahsulotni tahrirlashda saralangan mahsulotlarda ko‘rsatishni belgilang.</p><a class="admin-workspace-inline-link" href="{{ route('admin.resources.create', ['resource' => 'products'], false) }}">Mahsulot qo‘shish →</a></div>
    @endif
</section>
