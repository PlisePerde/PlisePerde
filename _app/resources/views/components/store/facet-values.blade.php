@props(['facet', 'values', 'variant' => 'chips', 'foldAfter' => null])

@php
    // An HtmlString: the call reaches child components already safe, so it is not escaped a second time on its way.
    $call = static fn (array $value): \Illuminate\Support\HtmlString => new \Illuminate\Support\HtmlString('toggle('.\Illuminate\Support\Js::from($facet).', '.\Illuminate\Support\Js::from($value['value']).')');
    // The panel variant folds a long group after foldAfter values; a picked value is never folded away (LST-23).
    $folds = $variant === 'panel' && $foldAfter !== null && count($values) > (int) $foldAfter;
    $hiddenCount = $folds ? count(array_filter(array_slice($values, (int) $foldAfter), static fn (array $value): bool => ! $value['selected'])) : 0;
    // Folding away one or two values saves nothing a click would not cost.
    $folds = $folds && $hiddenCount >= 3;
    $isColour = $facet === 'color' && array_any($values, static fn (array $value): bool => $value['hex'] !== null);
@endphp

@if ($variant === 'panel')
    {{-- The filter panel of a listing (spec 096): every value shows its name and what it would leave; a picked value is a dark surface with a tick. Colours are a two-column list of a square, a name and a count. A blocked value stays focusable and has no click expression. --}}
    <div class="flex min-w-0 flex-col gap-2" @if ($folds) x-data="{ all: false }" @endif data-filter-values="{{ $facet }}">
        <ul role="list" @class(['grid min-w-0 grid-cols-2 gap-x-1' => $isColour, 'flex min-w-0 flex-wrap gap-2' => ! $isColour])>
            @foreach ($values as $value)
                @php($folded = $folds && $loop->index >= (int) $foldAfter && ! $value['selected'])
                <li class="min-w-0 max-w-full" wire:key="facet-{{ $facet }}-{{ $value['value'] }}-{{ $loop->index }}" @if ($folded) x-show="all" @endif>
                    @if ($isColour)
                        <button type="button" class="filter-colour" aria-pressed="{{ $value['selected'] ? 'true' : 'false' }}" @if ($value['disabled']) aria-disabled="true" @else wire:click="{{ $call($value) }}" @endif data-filter-value="{{ $value['value'] }}">
                            <span class="filter-colour-square" aria-hidden="true">
                                <svg viewBox="0 0 20 20" @class(['block size-full', 'state-muted' => $value['disabled']])><rect width="20" height="20" fill="{{ $value['hex'] ?? 'transparent' }}" /></svg>
                                <svg viewBox="0 0 20 20" class="absolute inset-0 size-full" data-tick><path d="m5 10.5 3.2 3L15 6.5" fill="none" class="stroke-surface" stroke-width="4" stroke-linecap="square" /><path d="m5 10.5 3.2 3L15 6.5" fill="none" class="stroke-mark-strong" stroke-width="1.75" stroke-linecap="square" /></svg>
                                @if ($value['disabled'])
                                    <svg viewBox="0 0 20 20" class="absolute inset-0 size-full"><path d="M0 20 L20 0" class="stroke-surface" stroke-width="4" /><path d="M0 20 L20 0" class="stroke-mark-strong" stroke-width="1.5" /></svg>
                                @endif
                            </span>
                            <span class="min-w-0 flex-1 truncate" data-label>{{ $value['label'] }}</span>
                            <span class="filter-value-count" aria-hidden="true">{{ $value['count'] }}</span>
                            <span class="sr-only">{{ trans_choice('listing.value_count', $value['count'], ['count' => $value['count']]) }}</span>
                        </button>
                    @else
                        <button type="button" class="filter-choice type-label" aria-pressed="{{ $value['selected'] ? 'true' : 'false' }}" @if ($value['disabled']) aria-disabled="true" @else wire:click="{{ $call($value) }}" @endif data-filter-value="{{ $value['value'] }}">
                            <x-store.icon name="check" size="sm" data-tick />
                            <span class="min-w-0" data-label>{{ $value['label'] }}</span>
                            <span class="filter-value-count" aria-hidden="true">{{ $value['count'] }}</span>
                            <span class="sr-only">{{ trans_choice('listing.value_count', $value['count'], ['count' => $value['count']]) }}</span>
                        </button>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($folds)
            <x-store.button variant="link" size="sm" class="self-start px-0" x-cloak x-show="! all" x-on:click="all = true" data-filter-more>{{ __('listing.show_all_values', ['count' => $hiddenCount]) }}</x-store.button>
            <x-store.button variant="link" size="sm" class="self-start px-0" x-cloak x-show="all" x-on:click="all = false" data-filter-less>{{ __('listing.show_fewer_values') }}</x-store.button>
        @endif
    </div>
@else
    {{-- The values of one filter as toggles, with what each would show. A blocked value stays focusable and has no click expression. --}}
    <ul role="list" class="flex min-w-0 flex-wrap gap-action">
        @foreach ($values as $value)
            <li class="min-w-0 max-w-full" wire:key="facet-{{ $facet }}-{{ $value['value'] }}-{{ $loop->index }}">
                @if ($value['hex'] !== null && $facet === 'color')
                    <x-store.swatch :label="$value['label'].' ('.$value['count'].')'" :color="$value['hex']" :selected="$value['selected']" :disabled="$value['disabled']" wire:click="{{ $call($value) }}" />
                @elseif ($value['disabled'])
                    <x-store.chip aria-disabled="true" class="line-through">{{ $value['label'] }} <span>({{ $value['count'] }})</span></x-store.chip>
                @else
                    <x-store.chip :selected="$value['selected']" wire:click="{{ $call($value) }}">{{ $value['label'] }} <span>({{ $value['count'] }})</span></x-store.chip>
                @endif
            </li>
        @endforeach
    </ul>
@endif
