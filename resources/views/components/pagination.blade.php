@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="pagination" aria-label="{{ __('site.pagination.label') }}">
        @if ($paginator->onFirstPage())
            <span class="pagination__link is-disabled" aria-disabled="true">&larr; {{ __('site.pagination.previous') }}</span>
        @else
            <a class="pagination__link" href="{{ $paginator->previousPageUrl() }}" rel="prev">&larr; {{ __('site.pagination.previous') }}</a>
        @endif

        <span class="pagination__status">
            {{ __('site.pagination.status', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}
        </span>

        @if ($paginator->hasMorePages())
            <a class="pagination__link" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('site.pagination.next') }} &rarr;</a>
        @else
            <span class="pagination__link is-disabled" aria-disabled="true">{{ __('site.pagination.next') }} &rarr;</span>
        @endif
    </nav>
@endif
