@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        <span class="discret">Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</span>
        <span class="pages">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondaire btn-petit" aria-disabled="true" style="opacity:.5">Précédente</span>
            @else
                <a class="btn btn-secondaire btn-petit" href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédente</a>
            @endif
            @if ($paginator->hasMorePages())
                <a class="btn btn-secondaire btn-petit" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivante</a>
            @else
                <span class="btn btn-secondaire btn-petit" aria-disabled="true" style="opacity:.5">Suivante</span>
            @endif
        </span>
    </nav>
@endif
