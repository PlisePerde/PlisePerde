@props(['paginator', 'firstUrl' => null, 'append' => null])

@if ($paginator->hasPages())
    @php
        $last = $paginator->lastPage();
        $current = $paginator->currentPage();
        $shown = collect([1, $last, ...range(max(1, $current - 2), min($last, $current + 2))])->unique()->sort()->values();
        $previous = null;
    @endphp
    <nav aria-label="{{ __('store.pagination') }}" @if ($append !== null) data-page-name="{{ $paginator->getPageName() }}" @endif {{ $attributes->class('flex min-w-0 flex-col items-center gap-stack') }}>
        @if ($append !== null && $current > 1)
            <x-store.link :href="$current === 2 && $firstUrl !== null ? $firstUrl : $paginator->url($current - 1)" class="tap type-label inline-flex min-h-11 items-center underline">{{ __('listing.previous') }}</x-store.link>
        @endif
        {{-- Where "show more" appends (ADR-0761), the numbered addresses stay in the page for search engines and for a visit without scripts. --}}
        <ul role="list" class="flex flex-wrap justify-center border-t border-s border-border" @if ($append !== null) data-crawl-pagination @endif>
            @foreach ($shown as $page)
                @php $url = $page === 1 && $firstUrl !== null ? $firstUrl : $paginator->url($page); @endphp
                @if ($previous !== null && $page - $previous > 1)
                    <li class="border-e border-b border-border"><span aria-hidden="true" class="tap type-data inline-flex min-w-6 items-center justify-center px-1 sm:min-w-11 sm:px-3">…</span></li>
                @endif
                @php
                    $previous = $page;
                    // A phone shows the first, the last and one page on each side of the current one.
                    $wide = $page !== 1 && $page !== $last && abs($page - $current) > 1;
                    // Where hiding it would join two pages that are not neighbours, a phone shows a gap mark in its place.
                    $marked = $wide && (($page < $current && $page === 2) || ($page > $current && $page === $last - 1));
                @endphp
                <li @class(['border-e border-b border-border', 'max-sm:hidden' => $wide && ! $marked])>
                    @if ($page === $current)
                        <span aria-current="page" class="tap type-data inline-flex min-w-11 items-center justify-center bg-action-primary px-2 text-action-primary-fg sm:px-3">{{ $page }}</span>
                    @else
                        <x-store.link :href="$url" :class="'tap type-data inline-flex min-w-11 items-center justify-center px-2 text-text-strong hover:bg-surface-muted sm:px-3'.($marked ? ' max-sm:hidden' : '')" :aria-label="__('store.page_number', ['page' => $page])">{{ $page }}</x-store.link>
                        @if ($marked)
                            <span aria-hidden="true" class="tap type-data inline-flex min-w-6 items-center justify-center px-1 sm:hidden">…</span>
                        @endif
                    @endif
                </li>
            @endforeach
        </ul>
        <x-store.load-more id="pagination-next" :paginator="$paginator" :append="$append" />
    </nav>
@endif
