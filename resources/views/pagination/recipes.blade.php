{{-- Page window: first, current ±2, last; gaps become "…". Kept identical to the former controller logic. --}}
@php
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
    $rawPages = collect([1, $currentPage - 2, $currentPage - 1, $currentPage, $currentPage + 1, $currentPage + 2, $lastPage])
        ->filter(static fn (int $page): bool => $page >= 1 && $page <= $lastPage)
        ->unique()
        ->sort()
        ->values();

    $paginationPages = [];
    $previousPage = null;

    foreach ($rawPages as $page) {
        if ($previousPage !== null && $page - $previousPage > 1) {
            $paginationPages[] = null;
        }

        $paginationPages[] = $page;
        $previousPage = $page;
    }
@endphp
@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 pt-4" aria-label="{{ __('Pagination') }}">
        @if ($paginator->onFirstPage())
            <span class="rm-btn-secondary pointer-events-none opacity-45" aria-disabled="true">{{ __('Previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rm-btn-secondary">{{ __('Previous') }}</a>
        @endif

        <p class="text-sm font-semibold sm:hidden">{{ __('Page :current of :last', ['current' => $currentPage, 'last' => $lastPage]) }}</p>

        <div class="hidden flex-wrap items-center justify-center gap-2 sm:flex">
            @foreach ($paginationPages as $page)
                @if (is_null($page))
                    <span class="px-1 text-sm font-bold text-muted">…</span>
                @elseif ($page === $currentPage)
                    <span class="rm-chip rm-chip-selected min-w-10 cursor-default" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url($page) }}" class="rm-chip min-w-10">{{ $page }}</a>
                @endif
            @endforeach
        </div>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rm-btn-secondary">{{ __('Next') }}</a>
        @else
            <span class="rm-btn-secondary pointer-events-none opacity-45" aria-disabled="true">{{ __('Next') }}</span>
        @endif
    </nav>
@endif
