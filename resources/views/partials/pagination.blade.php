@if ($paginator->hasPages())
    <nav class="pager" aria-label="Pagination">
        <span>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} sur {{ $paginator->total() }}</span>
        <div class="pager-links">
            @if ($paginator->onFirstPage())
                <span class="off" aria-hidden="true">‹</span>
            @else
                <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" aria-label="Page précédente">‹</button>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="off">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="on" aria-current="page">{{ $page }}</span>
                        @else
                            <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')">{{ $page }}</button>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" aria-label="Page suivante">›</button>
            @else
                <span class="off" aria-hidden="true">›</span>
            @endif
        </div>
    </nav>
@endif
