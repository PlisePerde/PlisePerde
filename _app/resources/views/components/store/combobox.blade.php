@props(['name', 'label', 'options' => [], 'selected' => null, 'text' => null, 'hint' => null, 'error' => null, 'required' => false, 'optional' => false, 'disabled' => false, 'placeholder' => null, 'remote' => false, 'loading' => false, 'bare' => false, 'alpine' => 'storeCombobox'])

@php
    $items = collect($options)->map(static fn (mixed $option, int|string $key): array => is_array($option) ? $option : ['value' => (string) $key, 'label' => (string) $option])->values()->all();
    $chosen = collect($items)->firstWhere('value', $selected === null ? null : (string) $selected);
    $describedBy = trim(($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
    $config = [
        'id' => $name,
        'options' => $items,
        'selected' => $selected === null ? '' : (string) $selected,
        'text' => $text,
        'remote' => $remote,
        'loading' => $loading,
        'locale' => app()->getLocale(),
        'messages' => ['empty' => __('controls.no_results'), 'loading' => __('controls.loading_results'), 'count' => __('controls.results_count', ['count' => ':count'])],
    ];
@endphp

{{-- The editable combobox with a listbox popup (APG): the options are a prop, so a server-filtered list only has to send the `store-combobox-options` event. --}}
<x-store.field :name="$name" :label="$label" :hint="$hint" :error="$error" :required="$required" :optional="$optional" {{ $attributes->only('class') }}>
    <div
        class="relative"
        @unless ($bare) x-data="{{ $alpine }}(@js($config))" @endunless
        x-on:click.outside="close"
        x-on:focusout="leave"
        x-on:store-combobox-options.window="receive"
    >
        <input type="hidden" id="{{ $name }}-value" name="{{ $name }}" value="{{ $selected }}" x-ref="value" {{ $attributes->except('class') }}>
        <input
            id="{{ $name }}"
            type="text"
            role="combobox"
            autocomplete="off"
            aria-autocomplete="list"
            aria-expanded="false"
            aria-controls="{{ $name }}-listbox"
            x-bind:aria-expanded="open"
            x-bind:aria-activedescendant="activeId()"
            x-ref="input"
            value="{{ $chosen['label'] ?? $text }}"
            x-bind:value="query"
            x-on:input="onInput"
            x-on:keydown="onKey"
            @if ($placeholder !== null) placeholder="{{ $placeholder }}" @endif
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
            <ul id="{{ $name }}-listbox" role="listbox" aria-label="{{ $label }}">
                <template x-for="option in list" x-bind:key="option.domId">
                    <li role="option" class="group tap flex cursor-pointer items-center justify-between gap-3 px-3 text-sm text-text-strong data-[active=true]:bg-surface-sunken aria-selected:font-semibold" x-bind:id="option.domId" x-bind:aria-selected="isSelected(option)" x-bind:data-active="isActive(option)" x-on:mousedown.prevent="choose(option)" x-on:mousemove="highlight(option.index)">
                        <span class="min-w-0 break-words" x-text="option.label"></span>
                        <x-store.icon name="check" size="sm" class="hidden group-aria-selected:block" />
                    </li>
                </template>
            </ul>
            <p class="px-3 py-3 text-sm text-text-muted" x-show="showEmpty()" aria-hidden="true">{{ __('controls.no_results') }}</p>
            <p class="px-3 py-3 text-sm text-text-muted" x-show="showLoading()" aria-hidden="true">{{ __('controls.loading_results') }}</p>
        </div>
        <p class="sr-only" role="status" aria-live="polite" x-text="status()"></p>
    </div>
</x-store.field>
