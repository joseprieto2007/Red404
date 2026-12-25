@if ($paginator->hasPages())
    <nav class="pagination-nav" role="navigation" aria-label="Paginación">
        <p class="pagination-summary">
            Mostrando
            <strong>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</strong>
            de <strong>{{ $paginator->total() }}</strong>
        </p>
        <div class="pagination-links">
            @if ($paginator->onFirstPage())
                <span class="pagination-link is-disabled" aria-disabled="true">Anterior</span>
            @else
                <a class="pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" data-pagination-scroll>Anterior</a>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="pagination-link is-disabled" aria-disabled="true">{{ $element }}</span>
                @elseif (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pagination-link is-current" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="pagination-link" href="{{ $url }}" aria-label="Ir a la página {{ $page }}" data-pagination-scroll>{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a class="pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next" data-pagination-scroll>Siguiente</a>
            @else
                <span class="pagination-link is-disabled" aria-disabled="true">Siguiente</span>
            @endif
        </div>
    </nav>
@endif
