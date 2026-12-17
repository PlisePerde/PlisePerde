@props(['label', 'collapsible' => false, 'open' => true, 'id' => null, 'count' => 0, 'clear' => null])

@php
    $panelId = ($id ?? 'filter-group-'.substr(md5($label.'|'.$attributes->get('wire:key')), 0, 8)).'-panel';
    $count = max(0, (int) $count);
@endphp

{{-- A count names how many values of the group are picked (a dark square beside the heading); clear is the Livewire call that drops them, offered at the end of the group. Without the two the group looks as it always did. --}}
<fieldset {{ $attributes->class('group-rule flex min-w-0 flex-col gap-title-desc pb-stack') }} @if ($id !== null) id="{{ $id }}" @endif @if ($collapsible) x-data="{ open: @js($open) }" @endif>
    @if ($collapsible)
        <legend class="contents">
            <button type="button" class="tap type-label flex w-full min-w-0 items-center justify-between gap-action text-start text-text-strong hover:bg-surface-muted" aria-controls="{{ $panelId }}" aria-expanded="{{ $open ? 'true' : 'false' }}" x-bind:aria-expanded="open" x-on:click="open = ! open">
                <span class="flex min-w-0 items-center gap-2">
                    <span class="min-w-0 break-words">{{ $label }}</span>
                    @if ($count > 0)
                        <span class="filter-count" data-filter-count><span aria-hidden="true">{{ $count }}</span><span class="sr-only">{{ trans_choice('listing.picked', $count, ['count' => $count]) }}</span></span>
                    @endif
                </span>
                <x-store.icon name="chevron-down" size="sm" class="motion-safe:transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
            </button>
        </legend>
        <div id="{{ $panelId }}" x-show="open" x-collapse>
            {{ $slot }}
            @if ($clear !== null && $count > 0)
                <x-store.button variant="link" size="sm" :attributes="new \Illuminate\View\ComponentAttributeBag(['class' => 'mt-2 px-0', 'wire:click' => (string) $clear, 'data-filter-clear' => true])">{{ __('listing.clear_group') }}<span class="sr-only"> ({{ $label }})</span></x-store.button>
            @endif
        </div>
    @else
        <legend class="type-label float-start w-full break-words pb-title-desc text-text-strong">{{ $label }}</legend>
        <div class="clear-both">{{ $slot }}</div>
    @endif
</fieldset>
