@props(['filters' => [], 'clearUrl' => null, 'removeAction' => null, 'clearAction' => null])

{{-- The active filters as removable chips (filter-chip), a "Clear all" and a polite count for assistive technology. A filter with a url removes itself by a plain link, which works without scripts; one without it is a button that calls the page's own remove action with its key. --}}
@php
    $count = count($filters);
@endphp

<div {{ $attributes->class('flex min-w-0 flex-col gap-title-desc') }} data-applied-filters data-count="{{ $count }}">
    <p class="sr-only" role="status" aria-live="polite" aria-atomic="true" data-applied-announce>{{ trans_choice('shopping.applied.announce', $count, ['count' => $count]) }}</p>
    @if ($count > 0)
        <ul role="list" aria-label="{{ __('shopping.applied.label') }}" class="flex min-w-0 flex-wrap items-center gap-action">
            @foreach ($filters as $filter)
                @php
                    $removeLabel = __('store.remove_filter', ['label' => $filter['label']]);
                @endphp
                <li class="min-w-0 max-w-full">
                    @if (($filter['url'] ?? null) !== null)
                        <x-store.chip :href="$filter['url']" :removable="true" :remove-label="$removeLabel" aria-label="{{ $removeLabel }}" data-filter-key="{{ $filter['key'] ?? '' }}">{{ $filter['label'] }}</x-store.chip>
                    @else
                        @php
                            $key = (string) ($filter['key'] ?? '');
                            // The key goes into the click expression as a script literal, so a quote in it cannot break out.
                            $chipAttributes = new \Illuminate\View\ComponentAttributeBag(array_filter(['data-filter-key' => e($key), 'wire:click' => $removeAction === null ? null : $removeAction.'('.\Illuminate\Support\Js::from($key).')'], static fn (?string $value): bool => $value !== null));
                        @endphp
                        <x-store.filter-chip :label="$filter['label']" :attributes="$chipAttributes" />
                    @endif
                </li>
            @endforeach
            @if ($clearUrl !== null)
                <li><x-store.link :href="$clearUrl" class="tap type-label inline-flex items-center px-2 underline" data-applied-clear>{{ __('shopping.applied.clear_all') }}</x-store.link></li>
            @elseif ($clearAction !== null)
                <li><x-store.button variant="link" wire:click="{{ $clearAction }}" class="px-2" data-applied-clear>{{ __('shopping.applied.clear_all') }}</x-store.button></li>
            @endif
        </ul>
    @endif
</div>
