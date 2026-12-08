@props(['name', 'label', 'options' => [], 'selected' => [], 'max' => null, 'selectAll' => false, 'placeholder' => null, 'hint' => null, 'error' => null, 'required' => false, 'optional' => false, 'disabled' => false, 'loading' => false])

@php
    $items = collect($options)->map(static fn (mixed $option, int|string $key): array => is_array($option) ? $option : ['value' => (string) $key, 'label' => (string) $option])->values()->all();
    $describedBy = trim(($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
    $config = [
        'id' => $name,
        'options' => $items,
        'selected' => array_map('strval', array_values((array) $selected)),
        'max' => (int) $max,
        'loading' => $loading,
        'locale' => app()->getLocale(),
        'messages' => [
            'empty' => __('controls.no_results'),
            'count' => __('controls.results_count', ['count' => ':count']),
            'remove' => __('fields.multi.remove', ['label' => ':label']),
            'selectedCount' => __('fields.multi.selected_count', ['count' => ':count']),
            'added' => __('fields.multi.added', ['label' => ':label', 'count' => ':count']),
            'removed' => __('fields.multi.removed', ['label' => ':label', 'count' => ':count']),
            'max' => __('fields.multi.max_reached', ['max' => ':max']),
        ],
    ];
@endphp

{{-- A multiselect combobox (design-system.md §8.4, APG): chosen items are removable tags, the listbox is aria-multiselectable and stays open while choosing, Backspace on an empty search removes the last tag. wire:model holds the values as an array through x-modelable; plain forms get one hidden input per value. --}}
<x-store.field :name="$name" :label="$label" :hint="$hint" :error="$error" :required="$required" :optional="$optional" {{ $attributes->only('class') }}>
    <div class="relative flex min-w-0 flex-col gap-2" x-data="storeMultiSelect(@js($config))" x-modelable="selected" x-on:click.outside="close" x-on:focusout="leave" {{ $attributes->whereStartsWith('wire:model') }} data-multi-select>
        <ul aria-label="{{ __('fields.multi.selected_list') }}" class="flex min-w-0 flex-wrap gap-x-2 gap-y-4 py-2" x-show="hasSelection" @if (($selected ?? []) === []) x-cloak @endif>
            <template x-for="chip in chips" x-bind:key="chip.value">
                <li class="flex min-w-0 max-w-full">
                    <x-store.chip :removable="true" x-bind:aria-label="chip.removeLabel" x-on:click="remove(chip)" :disabled="$disabled"><span x-text="chip.label"></span></x-store.chip>
                </li>
            </template>
        </ul>
        <div class="relative">
            <input
                id="{{ $name }}"
                type="text"
                role="combobox"
                autocomplete="off"
                aria-autocomplete="list"
                aria-expanded="false"
                aria-controls="{{ $name }}-listbox"
                x-bind:aria-expanded="open"
                x-bind:aria-activedescendant="activeId"
                x-bind:aria-busy="loading"
                x-ref="input"
                x-bind:value="query"
                x-on:input="typed"
                x-on:keydown="onKey"
                x-on:click="toggle"
                @if ($placeholder !== null) placeholder="{{ $placeholder }}" @else placeholder="{{ __('fields.multi.placeholder') }}" @endif
                @disabled($disabled)
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @if ($error !== null) aria-invalid="true" @endif
                @if ($required) aria-required="true" @endif
                class="tap control pe-12"
            >
            <button type="button" tabindex="-1" x-on:click="toggle" aria-label="{{ __('controls.toggle_options') }}" aria-controls="{{ $name }}-listbox" @disabled($disabled) class="tap absolute inset-y-0 end-0 inline-flex w-11 items-center justify-center text-text-muted disabled:cursor-not-allowed disabled:text-text-subtle">
                <x-store.icon name="chevron-down" size="sm" />
            </button>
            <div x-show="open" x-cloak class="absolute inset-x-0 top-full z-(--z-dropdown) max-h-60 overflow-auto border border-t-0 border-border-strong bg-surface">
                <ul id="{{ $name }}-listbox" role="listbox" aria-multiselectable="true" aria-label="{{ $label }}">
                    <template x-for="option in list" x-bind:key="option.domId">
                        <li role="option" class="group tap flex cursor-pointer items-center justify-between gap-3 px-3 text-sm text-text-strong data-[active=true]:bg-surface-sunken aria-selected:font-semibold aria-disabled:cursor-not-allowed aria-disabled:text-text-subtle" x-bind:id="option.domId" x-bind:aria-selected="isChosen(option)" x-bind:aria-disabled="isBlocked(option)" x-bind:data-active="isActive(option)" x-on:mousedown.prevent="choose(option)" x-on:mousemove="highlight(option.index)">
                            <span class="min-w-0 break-words" x-text="option.label"></span>
                            <x-store.icon name="check" size="sm" class="hidden group-aria-selected:block" />
                        </li>
                    </template>
                </ul>
                <p class="px-3 py-3 text-sm text-text-muted" x-show="showEmpty" x-cloak aria-hidden="true">{{ __('controls.no_results') }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-text-muted">
            <span class="min-w-0" x-text="countText">{{ __('fields.multi.selected_count', ['count' => count((array) $selected)]) }}</span>
            @if ($selectAll && ! $max)
                <span class="flex gap-2">
                    <x-store.button variant="ghost" size="sm" x-on:click="selectAll" :disabled="$disabled">{{ __('fields.multi.select_all') }}</x-store.button>
                    <x-store.button variant="ghost" size="sm" x-on:click="clearAll" :disabled="$disabled">{{ __('fields.multi.clear_all') }}</x-store.button>
                </span>
            @endif
        </div>
        @if ($max)
            <p class="text-sm text-text-muted" x-show="showLimit" x-cloak>{{ __('fields.multi.max_reached', ['max' => $max]) }}</p>
        @endif
        <template x-for="item in selected" x-bind:key="item">
            <input type="hidden" name="{{ $name }}[]" x-bind:value="item" @disabled($disabled)>
        </template>
        <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>
    </div>
</x-store.field>
