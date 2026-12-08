@props(['id', 'shown' => 0, 'total' => 0, 'from' => 1, 'paginator' => null, 'nextUrl' => null, 'action' => null, 'loading' => false, 'append' => null])

@php
    // A paginator brings its own counts and the address of the page after this one, which replaces the list instead of adding to it.
    if ($paginator !== null) {
        [$from, $shown, $total, $nextUrl] = [$paginator->firstItem() ?? 1, $paginator->lastItem() ?? 0, $paginator->total(), $paginator->hasMorePages() ? $paginator->nextPageUrl() : null];
    }

    $total = max(0, (int) $total);
    $shown = min(max(0, (int) $shown), $total);
    $from = max(1, min((int) $from, max(1, $shown)));
    $complete = $shown >= $total;
    $state = $loading ? 'loading' : ($complete ? 'complete' : 'idle');
    // A list that starts later than the first item never claims to show "so many of all" or "all": it names the range on the screen.
    $status = match (true) {
        $loading => __('layout.load_more.loading'),
        $from > 1 => __('layout.load_more.range', ['from' => $from, 'to' => $shown, 'total' => $total]),
        $complete => __('layout.load_more.done', ['total' => $total]),
        default => __('layout.load_more.status', ['shown' => $shown, 'total' => $total]),
    };
    // With a list to append to, the control brings the next cards under the ones on screen instead of leaving the page.
    $appending = $append !== null && $paginator !== null;
    $label = $paginator !== null && ! $appending ? __('layout.load_more.next') : __('layout.load_more.button');
    $appendData = $appending ? new \Illuminate\View\ComponentAttributeBag([
        'data-append' => $append, 'data-append-page' => $paginator->currentPage(), 'data-append-offset' => $from - 1, 'data-append-total' => $total,
        'data-append-status' => $from > 1 ? __('layout.load_more.range', ['from' => $from, 'to' => ':shown', 'total' => ':total']) : __('layout.load_more.status', ['shown' => ':shown', 'total' => ':total']),
        'data-append-done' => $from > 1 ? __('layout.load_more.range', ['from' => $from, 'to' => ':shown', 'total' => ':total']) : __('layout.load_more.done', ['total' => ':total']),
    ]) : new \Illuminate\View\ComponentAttributeBag;
    // While a batch loads the control takes no second click and has no action bound.
    $bound = $loading ? null : $action;
@endphp

{{-- A "show more" control beside the pagination (design-system.md §8): the status line is a polite live region, the bar shows how far into the list the screen reaches, and the button works two ways. With a Livewire action it loads the next batch in place; its address is still a real link to the next page, so without JavaScript the visitor simply opens that page. With a paginator it is the link to the next page and says so. --}}
<div {{ $attributes->class('flex w-full min-w-0 max-w-sm flex-col items-center gap-action text-center') }} data-load-more="{{ $state }}" {{ $appendData }}>
    <p id="{{ $id }}-status" role="status" aria-live="polite" class="type-caption" data-load-more-status>{{ $status }}</p>
    <progress class="progress-bar" max="{{ max(1, $total) }}" value="{{ $shown }}" aria-label="{{ __('layout.load_more.progress') }}" aria-describedby="{{ $id }}-status" data-size="small"></progress>
    @if (! $complete && ($nextUrl !== null || $action !== null))
        @if ($appending && $nextUrl !== null)
            {{-- A plain link: resources/js/place.js appends the cards; without scripts it opens the next page. --}}
            <x-store.link :href="$nextUrl" :prefetch="false" rel="next" class="tap store-button store-button-secondary store-button-md inline-flex items-center justify-center text-sm" data-list-more>{{ $label }}</x-store.link>
        @elseif ($nextUrl !== null)
            <x-store.button variant="secondary" :href="$nextUrl" :loading="$loading" :prefetch="$action === null" rel="next" :wire:click.prevent="$bound" :wire:loading.attr="$bound === null ? null : 'aria-busy'" :wire:target="$bound">{{ $label }}</x-store.button>
        @else
            <x-store.button variant="secondary" :loading="$loading" :wire:click="$bound">{{ $label }}</x-store.button>
        @endif
    @endif
</div>
