@if ($paginator->total() > 0)
<div class="dp-pager">
    <span class="dp-info">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }}</span>
    <div class="dp-ctrl">
        @if ($paginator->onFirstPage())
            <span class="dp-btn is-disabled" aria-hidden="true">‹</span>
        @else
            <a class="dp-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">‹</a>
        @endif
        <span class="dp-page">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="dp-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">›</a>
        @else
            <span class="dp-btn is-disabled" aria-hidden="true">›</span>
        @endif
    </div>
</div>
@endif
