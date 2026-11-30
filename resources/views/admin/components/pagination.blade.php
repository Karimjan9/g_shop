<div class="admin-pagination">
    <p>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} <span>/ {{ $paginator->total() }} ta yozuv</span></p>
    @if ($paginator->hasPages())
        <nav aria-label="Ro‘yxat sahifalari">
            @if ($paginator->onFirstPage())<span class="is-disabled" aria-disabled="true">← Oldingi</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev">← Oldingi</a>@endif
            <span class="admin-page-numbers">
                @foreach ($elements as $element)
                    @if (is_string($element))<span>{{ $element }}</span>@endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())<span class="is-current" aria-current="page">{{ $page }}</span>@else<a href="{{ $url }}" aria-label="{{ $page }}-sahifa">{{ $page }}</a>@endif
                        @endforeach
                    @endif
                @endforeach
            </span>
            @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">Keyingi →</a>@else<span class="is-disabled" aria-disabled="true">Keyingi →</span>@endif
        </nav>
    @endif
</div>
