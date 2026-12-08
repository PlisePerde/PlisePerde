@props(['items', 'title' => null, 'columns' => 3, 'level' => 2, 'id' => null])

@php
    $headingId = $id ?? 'support-'.substr(md5((string) $title.count($items)), 0, 8);
    $widths = [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-2 lg:grid-cols-3', 4 => 'sm:grid-cols-2 lg:grid-cols-4'];
@endphp

{{-- Shortcuts to help and contact as spaced tiles: each cell is one link (a help page, a phone, a chat) with an icon, a title and a sentence. --}}
<section @if ($title !== null) aria-labelledby="{{ $headingId }}" @else aria-label="{{ __('corporate.support.label') }}" @endif {{ $attributes->class('flex min-w-0 flex-col gap-group') }} data-support-links>
    @if ($title !== null)
        <x-store.title-block :title="$title" :level="$level" :id="$headingId" />
    @endif
    @if ($items === [])
        <x-store.empty-state :title="__('corporate.empty.title')" :description="__('corporate.empty.support')" />
    @else
        <ul class="card-grid grid grid-cols-1 {{ $widths[$columns] ?? $widths[3] }}">
            @foreach ($items as $item)
                <li class="card-tile min-w-0">
                    <x-store.link :href="$item['href']" :mark="false" class="tap flex h-full flex-wrap content-start items-start gap-stack p-card hover:bg-surface-sunken">
                        @if (($item['icon'] ?? null) !== null)
                            <span class="inline-flex size-10 shrink-0 items-center justify-center border border-border-strong text-text-strong"><x-store.icon :name="$item['icon']" /></span>
                        @endif
                        <span class="flex min-w-0 flex-1 basis-40 flex-col gap-title-desc-tight">
                            <span class="type-card-title break-words">{{ $item['title'] }}</span>
                            @if (($item['text'] ?? null) !== null)
                                <span class="type-description">{{ $item['text'] }}</span>
                            @endif
                            @if (($item['meta'] ?? null) !== null)
                                <span class="type-data break-words">{{ $item['meta'] }}</span>
                            @endif
                        </span>
                    </x-store.link>
                </li>
            @endforeach
        </ul>
    @endif
</section>
