@if ($paginator->hasPages())
    <div
        class="flex flex-col gap-3 border-t border-gray-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">

        {{-- Results count --}}
        <p class="text-sm text-gray-500">
            Showing
            <span class="font-medium text-gray-900">{{ $paginator->firstItem() }}</span>
            to
            <span class="font-medium text-gray-900">{{ $paginator->lastItem() }}</span>
            of
            <span class="font-medium text-gray-900">{{ $paginator->total() }}</span>
            results
        </p>

        {{-- Pagination links --}}
        <nav class="flex items-center justify-center gap-1" aria-label="Pagination">

            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-8 w-8 cursor-not-allowed items-center justify-center text-gray-300">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m15 18-6-6 6-6" />
                    </svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" aria-label="Previous page"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-full text-gray-500 transition-colors duration-200 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-300">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m15 18-6-6 6-6" />
                    </svg>
                </a>
            @endif

            {{-- Compact page numbers --}}
            @php
                $current = $paginator->currentPage();
                $last = $paginator->lastPage();

                $pages = collect([1, $last])
                    ->merge(range(
                        max(1, $current - 1),
                        min($last, $current + 1)
                    ))
                    ->unique()
                    ->sort()
                    ->values();
            @endphp

            @php $previous = null; @endphp

            @foreach ($pages as $page)
                {{-- Ellipsis when pages are skipped --}}
                @if ($previous !== null && $page > $previous + 1)
                    <span class="px-1.5 text-sm text-gray-400">
                        ...
                    </span>
                @endif

                @if ($page == $current)
                    <span aria-current="page"
                        class="flex h-9 min-w-9 items-center justify-center rounded-lg bg-gray-900 px-3 text-sm font-semibold text-white">
                        {{ $page }}
                    </span>
                @else
                    <a href="{{ $paginator->url($page) }}"
                        class="flex h-9 min-w-9 items-center justify-center rounded-lg border border-gray-200 px-3 text-sm font-medium text-gray-600 transition hover:border-gray-300 hover:bg-gray-50">
                        {{ $page }}
                    </a>
                @endif

                @php $previous = $page; @endphp
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" aria-label="Next page"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-full text-gray-500 transition-colors duration-200 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-300">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 18 6-6-6-6" />
                    </svg>
                </a>
            @else
                <span class="inline-flex h-8 w-8 cursor-not-allowed items-center justify-center text-gray-300">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 18 6-6-6-6" />
                    </svg>
                </span>
            @endif

        </nav>
    </div>
@endif