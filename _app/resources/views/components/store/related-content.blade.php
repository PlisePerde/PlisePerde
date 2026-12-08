@props(['items', 'title' => null, 'level' => 2])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
    $headingId = 'related-'.substr(md5((string) $title.count($items)), 0, 8);
    $dates = app(\App\Services\Store\Corporate\CorporateDates::class);
@endphp

{{-- A short list of related pages after an article, product or service: the type and date as a line, the title as the link. Nothing is drawn when there is nothing related. --}}
@if ($items !== [])
    <nav aria-labelledby="{{ $headingId }}" {{ $attributes->class('flex flex-col gap-4') }} data-related-content>
        <{{ $tag }} id="{{ $headingId }}" class="type-section-title break-words">{{ $title ?? __('corporate.related.title') }}</{{ $tag }}>
        <ul class="flex flex-col divide-y divide-border border-y border-border">
            @foreach ($items as $item)
                <li class="card-focus flex flex-col gap-1 py-3">
                    @if (($item['type'] ?? null) !== null || ($item['date'] ?? null) !== null)
                        @php($when = ($item['date'] ?? null) === null ? null : $dates->parts($item['date']))
                        <p class="type-eyebrow">{{ $item['type'] ?? '' }}@if ($when !== null)@if (($item['type'] ?? null) !== null) · @endif<time datetime="{{ $when['iso'] }}">{{ $when['long'] }}</time>@endif</p>
                    @endif
                    <x-store.link :href="$item['href']" class="stretch-link type-item-title break-words underline">{{ $item['title'] }}</x-store.link>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
