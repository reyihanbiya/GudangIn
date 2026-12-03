@if ($paginator->hasPages())
    <div class="pagination-wrap">
        <p class="pagination-summary">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}
            dari {{ $paginator->total() }} produk
        </p>

        <nav class="pagination" role="navigation" aria-label="Pagination">
            @if ($paginator->onFirstPage())
                <span class="disabled" aria-disabled="true" aria-label="Halaman sebelumnya">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">‹</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="disabled" aria-hidden="true">{{ $element }}</span>
                @elseif (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span class="active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman selanjutnya">›</a>
            @else
                <span class="disabled" aria-disabled="true" aria-label="Halaman selanjutnya">›</span>
            @endif
        </nav>
    </div>
@endif
