@props(['items', 'title' => null, 'level' => 2])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
    $headingId = 'resources-'.substr(md5((string) $title.count($items)), 0, 8);
    $dates = app(\App\Services\Store\Corporate\CorporateDates::class);
    $icons = ['image' => 'photo', 'archive' => 'archive-box', 'document' => 'document-text'];
@endphp

{{-- Files to download: the name, what it is (type, size, date) and one download link per row. The size and the type are in the link text, so nobody opens a large file by surprise. --}}
<section @if ($title !== null) aria-labelledby="{{ $headingId }}" @else aria-label="{{ __('corporate.resources.label') }}" @endif {{ $attributes->class('flex flex-col gap-4') }} data-resource-list>
    @if ($title !== null)
        <{{ $tag }} id="{{ $headingId }}" class="type-section-title break-words">{{ $title }}</{{ $tag }}>
    @endif
    @if ($items === [])
        <x-store.empty-state :title="__('corporate.empty.title')" :description="__('corporate.empty.resources')" />
    @else
        <ul class="flex flex-col divide-y divide-border border-y border-border">
            @foreach ($items as $item)
                @php
                    $meta = array_filter([
                        $item['type'] ?? null,
                        isset($item['bytes']) ? \Illuminate\Support\Number::fileSize((int) $item['bytes'], 1, 1) : null,
                        isset($item['updatedAt']) ? $dates->parts($item['updatedAt'])['long'] : null,
                        $item['language'] ?? null,
                    ]);
                @endphp
                <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between" data-resource>
                    <div class="flex min-w-0 items-start gap-3">
                        <x-store.icon :name="$icons[$item['kind'] ?? 'document'] ?? $icons['document']" size="mt-0.5 size-5 text-text-muted" />
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <p class="type-item-title break-words">{{ $item['title'] }}</p>
                            @if (($item['description'] ?? null) !== null)
                                <p class="type-description">{{ $item['description'] }}</p>
                            @endif
                            @if ($meta !== [])
                                <p class="type-data break-words">{{ implode(' · ', $meta) }}</p>
                            @endif
                        </div>
                    </div>
                    <x-store.button :href="$item['href']" variant="secondary" download :mark="false" class="shrink-0"><x-store.icon name="arrow-down-tray" size="size-4" />{{ __('corporate.resources.download') }}<span class="sr-only">: {{ $item['title'] }}@if ($meta !== []) ({{ implode(', ', $meta) }})@endif</span></x-store.button>
                </li>
            @endforeach
        </ul>
    @endif
</section>
