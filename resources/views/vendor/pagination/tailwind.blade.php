@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="pager">
        <p class="pager-info">Showing <strong>{{ $paginator->firstItem() }}</strong> to <strong>{{ $paginator->lastItem() }}</strong> of <strong>{{ number_format($paginator->total()) }}</strong></p>
        <ul class="pager-list">
            @if ($paginator->onFirstPage())
                <li><span class="pg off" aria-disabled="true">&lsaquo; Prev</span></li>
            @else
                <li><a class="pg" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo; Prev</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="pg off">{{ $element }}</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="pg on" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a class="pg" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a class="pg" href="{{ $paginator->nextPageUrl() }}" rel="next">Next &rsaquo;</a></li>
            @else
                <li><span class="pg off" aria-disabled="true">Next &rsaquo;</span></li>
            @endif
        </ul>
    </nav>
@endif
