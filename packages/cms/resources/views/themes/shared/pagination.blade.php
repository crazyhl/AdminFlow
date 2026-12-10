@if ($paginator->hasPages())
    @php
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $pageNumbers = [1, $lastPage];
        for ($page = max(2, $currentPage - 2); $page <= min($lastPage - 1, $currentPage + 2); $page++) {
            $pageNumbers[] = $page;
        }
        $pageNumbers = array_values(array_unique($pageNumbers));
        sort($pageNumbers);
    @endphp
    <nav class="frontend-pagination" aria-label="分页">
        @if ($paginator->onFirstPage())
            <span class="page-direction is-disabled" aria-disabled="true">上一页</span>
        @else
            <a class="page-direction" href="{{ $paginator->previousPageUrl() }}" rel="prev">上一页</a>
        @endif

        @php($previousRendered = null)
        @foreach ($pageNumbers as $pageNumber)
            @if ($previousRendered !== null && $pageNumber > $previousRendered + 1)
                <span class="page-ellipsis" aria-hidden="true">…</span>
            @endif

            @if ($pageNumber === $currentPage)
                <span class="page-link is-current" aria-current="page">{{ $pageNumber }}</span>
            @else
                <a class="page-link" href="{{ $paginator->url($pageNumber) }}">{{ $pageNumber }}</a>
            @endif
            @php($previousRendered = $pageNumber)
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="page-direction" href="{{ $paginator->nextPageUrl() }}" rel="next">下一页</a>
        @else
            <span class="page-direction is-disabled" aria-disabled="true">下一页</span>
        @endif
    </nav>
@endif
