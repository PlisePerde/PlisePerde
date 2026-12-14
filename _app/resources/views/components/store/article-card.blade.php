@props(['title', 'excerpt' => null, 'image' => null, 'alt' => '', 'category' => null, 'author' => null, 'date' => null, 'updated' => null, 'minutes' => null, 'href' => null, 'level' => 3, 'dateStyle' => 'long', 'sizes' => '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw', 'framed' => true, 'priority' => false])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
    $changed = $updated === null ? null : __('blog.updated', ['date' => app(\App\Services\Localization\ShopClock::class)->displayDate($updated)]);
    $when = $date === null ? null : app(\App\Services\Store\Corporate\CorporateDates::class)->parts($date);
    // "short" writes the date the way the shop lists dates; the default spells the month out.
    $written = $when === null ? null : ($dateStyle === 'short' ? app(\App\Services\Localization\ShopClock::class)->displayDate($date) : $when['long']);
@endphp

{{-- A blog or knowledge article: a picture, the category, the headline (the link), an excerpt and the author, date and reading time. framed is off inside a card grid, where the card is a tinted tile instead of a bordered box. --}}
<article {{ $attributes->class(['card-focus flex min-w-0 flex-col', 'border border-border bg-surface' => $framed, 'card-tile' => ! $framed]) }} data-article-card>
    @if ($image !== null)
        <x-store.responsive-image :image="$image" :alt="$alt" :sizes="$sizes" :loading="$priority ? 'eager' : 'lazy'" :fetchpriority="$priority ? 'high' : null" :class="$framed ? 'aspect-video w-full border-b border-border object-cover' : 'aspect-video w-full object-cover'" />
    @endif
    <div class="flex min-w-0 flex-1 flex-col gap-title-desc-tight p-card">
        @if ($category !== null)
            <p class="type-eyebrow">{{ $category }}</p>
        @endif
        <{{ $tag }} class="type-card-title break-words">
            @if ($href !== null)
                <x-store.link :href="$href" class="stretch-link">{{ $title }}</x-store.link>
            @else
                {{ $title }}
            @endif
        </{{ $tag }}>
        @if ($excerpt !== null)
            <p class="type-description">{{ $excerpt }}</p>
        @endif
        @if ($author !== null || $when !== null || $minutes !== null)
            <p class="type-caption mt-auto pt-2">
                @if ($author !== null)<span>{{ $author }}</span>@endif
                @if ($when !== null)<time datetime="{{ $when['iso'] }}">{{ $author !== null ? ' · ' : '' }}{{ $written }}</time>@endif
                @if ($changed !== null)<time datetime="{{ $updated->toIso8601String() }}">{{ ' · '.$changed }}</time>@endif
                @if ($minutes !== null)<span>{{ $author !== null || $when !== null ? ' · ' : '' }}{{ __('corporate.article.reading_time', ['minutes' => $minutes]) }}</span>@endif
            </p>
        @endif
    </div>
</article>
