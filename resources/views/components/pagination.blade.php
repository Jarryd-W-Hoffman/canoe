@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $start = max(1, $current - 1);
    $end = min($last, $current + 1);
    $pages = range($start, $end);
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p class="text-sm text-gray-500">
            Showing
            @if ($paginator->firstItem())
                <span class="font-medium text-gray-700">{{ $paginator->firstItem() }}</span>
                to
                <span class="font-medium text-gray-700">{{ $paginator->lastItem() }}</span>
            @else
                {{ $paginator->count() }}
            @endif
            of
            <span class="font-medium text-gray-700">{{ $paginator->total() }}</span>
            results
        </p>

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="pointer-events-none inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1.5 text-sm text-gray-400">&larr;</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-sm text-gray-500 hover:bg-gray-50">&larr;</a>
            @endif

            @if (! in_array(1, $pages))
                <a href="{{ $paginator->url(1) }}" class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-500 hover:bg-gray-50">1</a>

                @if ($start > 2)
                    <span class="inline-flex items-center px-1 py-1.5 text-sm text-gray-400">&hellip;</span>
                @endif
            @endif

            @foreach ($pages as $page)
                @if ($page == $current)
                    <span aria-current="page" class="inline-flex items-center rounded-lg border border-gray-300 bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url($page) }}" class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-500 hover:bg-gray-50">{{ $page }}</a>
                @endif
            @endforeach

            @if (! in_array($last, $pages))
                @if ($end < $last - 1)
                    <span class="inline-flex items-center px-1 py-1.5 text-sm text-gray-400">&hellip;</span>
                @endif

                <a href="{{ $paginator->url($last) }}" class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-500 hover:bg-gray-50">{{ $last }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-sm text-gray-500 hover:bg-gray-50">&rarr;</a>
            @else
                <span class="pointer-events-none inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1.5 text-sm text-gray-400">&rarr;</span>
            @endif
        </div>
    </nav>
@endif
