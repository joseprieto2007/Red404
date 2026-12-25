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
                <button class="pagination-link" type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" data-pagination-scroll rel="prev">Anterior</button>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="pagination-link is-disabled" aria-disabled="true">{{ $element }}</span>
                @elseif (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pagination-link is-current" aria-current="page">{{ $page }}</span>
                        @else
                            <button class="pagination-link" type="button"
                                wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                                data-pagination-scroll aria-label="Ir a la página {{ $page }}">{{ $page }}</button>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <button class="pagination-link" type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" data-pagination-scroll rel="next">Siguiente</button>
            @else
                <span class="pagination-link is-disabled" aria-disabled="true">Siguiente</span>
            @endif
        </div>
    </nav>
@endif
