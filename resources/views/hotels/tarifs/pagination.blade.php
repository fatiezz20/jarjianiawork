<div class="hotel-pagination">
    <p>{{ $paginator->firstItem() }}@if ($paginator->lastItem() !== $paginator->firstItem())–{{ $paginator->lastItem() }}@endif sur {{ $paginator->total() }} tarif{{ $paginator->total() === 1 ? '' : 's' }}</p>

    <nav class="hotel-pagination-links" aria-label="Pagination des tarifs hôteliers">
        @if ($paginator->previousPageUrl())
            <a class="button button-secondary" rel="prev" href="{{ $paginator->previousPageUrl() }}">Précédent</a>
        @else
            <span class="button button-secondary hotel-page-disabled" aria-disabled="true">Précédent</span>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span aria-hidden="true">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span class="button button-primary" aria-current="page" aria-label="Page {{ $page }}">{{ $page }}</span>
                    @else
                        <a class="button button-secondary" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="button button-secondary" rel="next" href="{{ $paginator->nextPageUrl() }}">Suivant</a>
        @else
            <span class="button button-secondary hotel-page-disabled" aria-disabled="true">Suivant</span>
        @endif
    </nav>
</div>
