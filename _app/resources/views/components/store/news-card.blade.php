@props(['title', 'date', 'summary' => null, 'category' => null, 'href' => null, 'level' => 3])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
    $when = app(\App\Services\Store\Corporate\CorporateDates::class)->parts($date);
@endphp

{{-- A short news item: the date and category as a line, the headline (the link) and a summary. No picture, so a list of them stays quick to scan. --}}
<article {{ $attributes->class('card-focus flex min-w-0 flex-col gap-title-desc-tight border border-border bg-surface p-card') }} data-news-card>
    <p class="type-eyebrow"><time datetime="{{ $when['iso'] }}">{{ $when['long'] }}</time>@if ($category !== null) · {{ $category }}@endif</p>
    <{{ $tag }} class="type-card-title break-words">
        @if ($href !== null)
            <x-store.link :href="$href" class="stretch-link">{{ $title }}</x-store.link>
        @else
            {{ $title }}
        @endif
    </{{ $tag }}>
    @if ($summary !== null)
        <p class="type-description">{{ $summary }}</p>
    @endif
</article>
