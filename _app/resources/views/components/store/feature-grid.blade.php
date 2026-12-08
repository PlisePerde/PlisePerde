@props(['items', 'columns' => 3, 'title' => null, 'level' => 2, 'layout' => 'stacked', 'id' => null])

@php
    $headingId = $id ?? 'features-'.substr(md5((string) $title.count($items)), 0, 8);
    $widths = [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-2 lg:grid-cols-3', 4 => 'sm:grid-cols-2 lg:grid-cols-4'];
@endphp

{{-- A set of features as spaced tiles; a short last row simply leaves its places open. --}}
<section @if ($title !== null) aria-labelledby="{{ $headingId }}" @endif {{ $attributes->class('flex min-w-0 flex-col gap-group') }} data-feature-grid>
    @if ($title !== null)
        <x-store.title-block :title="$title" :level="$level" :id="$headingId" />
    @endif
    @if ($items === [])
        <x-store.empty-state :title="__('corporate.empty.title')" :description="__('corporate.empty.features')" />
    @else
        <ul class="card-grid grid grid-cols-1 {{ $widths[$columns] ?? $widths[3] }}">
            @foreach ($items as $item)
                <li class="card-tile min-w-0">
                    <x-store.feature-item :title="$item['title']" :text="$item['text'] ?? null" :icon="$item['icon'] ?? null" :href="$item['href'] ?? null" :link-label="$item['linkLabel'] ?? null" :level="$level + 1" :layout="$layout" />
                </li>
            @endforeach
        </ul>
    @endif
</section>
