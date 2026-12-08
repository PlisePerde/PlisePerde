@php
    $signature = $props->for($entry->name);
    $pageLang = str_replace('_', '-', app()->getLocale());
    // The description column appears once the registry describes something; until then the page says so once.
    $propColumns = ['name' => __('ds2_catalog.name'), 'default' => __('ds2_catalog.default'), ...($entry->propNotes === [] ? [] : ['description' => __('ds2_catalog.description')])];
    $propRows = array_map(static fn (array $prop): array => ['name' => $prop['name'], 'default' => $prop['required'] ? __('ds2_catalog.required') : $prop['default'], 'description' => $entry->propNotes[$prop['name']] ?? __('ds2_catalog.undocumented')], $signature->props);
    $slotColumns = ['name' => __('ds2_catalog.name'), ...($entry->slotNotes === [] ? [] : ['description' => __('ds2_catalog.description')])];
    $slotRows = array_map(static fn (string $slot): array => ['name' => $slot === \App\Services\Store\ComponentSignature::DEFAULT_SLOT ? __('ds2_catalog.default_slot') : $slot, 'description' => $entry->slotNotes[$slot] ?? __('ds2_catalog.undocumented')], $signature->slots);
@endphp

<details class="min-w-0 border border-border" lang="{{ $pageLang }}" data-registry-signature="{{ $entry->name }}">
    <summary class="tap flex cursor-pointer items-center px-card type-label">{{ __('ds2_catalog.details') }}</summary>
    <div class="flex min-w-0 flex-col gap-stack border-t border-border p-card">
        @if ($propRows === [])
            <p class="type-body">{{ __('ds2_catalog.no_props') }}</p>
        @else
            <x-store.data-table :caption="__('ds2_catalog.props').': '.$entry->tag()" :columns="$propColumns" :rows="$propRows" :tabular="['name', 'default']" />
        @endif
        @if ($propRows !== [] && $entry->propNotes === [])
            <p class="type-caption">{{ __('ds2_catalog.undocumented') }}</p>
        @endif
        @if ($slotRows === [])
            <p class="type-body">{{ __('ds2_catalog.no_slots') }}</p>
        @else
            <x-store.data-table :caption="__('ds2_catalog.slots').': '.$entry->tag()" :columns="$slotColumns" :rows="$slotRows" :tabular="['name']" />
        @endif
        <p class="type-label">{{ __('ds2_catalog.example') }}</p>
        <pre class="sg-code" tabindex="0" lang="{{ $sampleLanguage }}" data-registry-example><code>{{ $props->example($entry->name) }}</code></pre>
    </div>
</details>
