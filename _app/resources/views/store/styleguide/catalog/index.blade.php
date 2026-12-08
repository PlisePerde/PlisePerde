@php
    $entries = $components->components();
@endphp

{{-- The way around a long page: every component by name, filtered as you type. A link opens the tab that holds its target first. --}}
<details class="border border-border" lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-sg-index>
    <summary class="tap flex cursor-pointer items-center px-card type-section-title">{{ __('ds2_catalog.index_title') }}</summary>
    <div class="flex min-w-0 flex-col gap-stack border-t border-border p-card" x-data="{ term: '' }" data-sg-names="{{ implode(' ', array_map(static fn (\App\Services\Store\ComponentEntry $entry): string => $entry->name, $entries)) }}">
        <x-store.field name="sg-index-search" :label="__('ds2_catalog.search_label')" :hint="__('ds2_catalog.search_hint')">
            <x-store.input name="sg-index-search" type="search" autocomplete="off" :hint="__('ds2_catalog.search_hint')" x-model="term" />
        </x-store.field>
        <p class="type-caption">{{ __('ds2_catalog.components_count', ['count' => count($entries)]) }}</p>
        <p class="type-body" role="status" x-show="! $root.dataset.sgNames.includes(term.trim().toLowerCase())" x-cloak>{{ __('ds2_catalog.no_match') }}</p>
        <ul class="sg-index-list" role="list">
            @foreach ($entries as $entry)
                <li class="flex min-w-0 flex-wrap items-center gap-x-action" data-sg-search="{{ $entry->name }}" x-show="$el.dataset.sgSearch.includes(term.trim().toLowerCase())">
                    <x-store.link :href="'#sg-c-'.$entry->name" :mark="false" class="tap inline-flex min-w-0 items-center tabular-nums text-xs break-all underline" x-data x-on:click="$dispatch('sg-open', 'guidelines')" aria-label="{{ $entry->tag() }}: {{ __('ds2_catalog.open_entry') }}">{{ $entry->name }}</x-store.link>
                    @if ($entry->noLongSpecimen === null && $entry->noSpecimen === null)
                        <x-store.link :href="'#sg-l-'.$entry->name" :mark="false" class="tap inline-flex items-center text-xs text-text-muted underline" x-data x-on:click="$dispatch('sg-open', 'long')" aria-label="{{ $entry->tag() }}: {{ __('ds2_catalog.open_long') }}">{{ __('ds2_catalog.tab_long') }}</x-store.link>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</details>
