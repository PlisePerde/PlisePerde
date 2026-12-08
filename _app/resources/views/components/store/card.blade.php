@props(['title' => null, 'eyebrow' => null, 'meta' => [], 'href' => null, 'level' => 3, 'variant' => 'outlined', 'layout' => 'vertical', 'tag' => 'article', 'selected' => false, 'id' => null])

@php
    $variants = [
        'plain' => 'bg-(color:--card-bg)',
        'outlined' => 'border border-(color:--card-border) bg-(color:--card-bg)',
        'interactive' => 'border border-(color:--card-border) bg-(color:--card-bg) hover:border-(color:--card-border-hover) hover:bg-surface-muted',
        'selected' => 'border border-action-primary bg-surface-muted',
    ];
    $variant = $selected ? 'selected' : (array_key_exists($variant, $variants) ? $variant : 'outlined');
    $headingTag = 'h'.min(6, max(2, (int) $level));
    $element = $tag === 'li' ? 'li' : 'article';
    $horizontal = $layout === 'horizontal';
    $metaLines = array_values(array_filter((array) $meta, static fn (mixed $line): bool => is_string($line) && $line !== ''));
    // A page that repeats a card with the same title and address passes id.
    $titleId = $id !== null ? $id.'-title' : 'card-'.substr(md5((string) $title.(string) $href), 0, 8);
@endphp

{{-- The one generic card (design-system.md §8): media, eyebrow, title, body, meta and actions. A card with an address makes its title the single link and stretches it over the whole card, so a screen reader meets one link and a pointer can press anywhere; the footer actions sit above that layer and stay separate controls. --}}
<{{ $element }} {{ $attributes->class(['group/card relative flex h-full min-w-0 has-[[data-card-link]:focus-visible]:outline-2 has-[[data-card-link]:focus-visible]:outline-offset-2 has-[[data-card-link]:focus-visible]:outline-focus', 'flex-col' => ! $horizontal, 'flex-col sm:flex-row' => $horizontal, $variants[$variant]]) }} @if ($id !== null) id="{{ $id }}" @endif data-card="{{ $variant }}" data-card-layout="{{ $layout }}" @if ($title !== null) aria-labelledby="{{ $titleId }}" @endif>
    @isset($media)
        <div @class(['relative shrink-0 overflow-hidden bg-surface-sunken', 'sm:w-48' => $horizontal]) data-card-media>{{ $media }}</div>
    @endisset
    <div class="flex min-w-0 flex-1 flex-col gap-title-desc p-card">
        @if ($eyebrow !== null)
            <p class="type-eyebrow">{{ $eyebrow }}</p>
        @endif
        @if ($title !== null)
            <{{ $headingTag }} id="{{ $titleId }}" class="type-card-title break-words text-(color:--card-heading)">
                @if ($href !== null)
                    <x-store.link :href="$href" :mark="false" data-card-link class="text-text-strong after:absolute after:inset-0 focus-visible:outline-none group-hover/card:underline">{{ $title }}</x-store.link>
                @else
                    {{ $title }}
                @endif
            </{{ $headingTag }}>
        @endif
        @if (! $slot->isEmpty())
            <div class="type-body break-words text-(color:--card-fg)">{{ $slot }}</div>
        @endif
        @if ($metaLines !== [])
            <ul role="list" class="type-data flex flex-wrap gap-x-4 gap-y-1" data-card-meta>
                @foreach ($metaLines as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
        @endif
        @isset($footer)
            <div class="relative z-(--z-local) mt-auto flex flex-wrap items-center gap-action pt-title-desc" data-card-footer>{{ $footer }}</div>
        @endisset
        @if ($variant === 'selected')
            <p class="type-eyebrow flex flex-wrap items-center gap-1 text-link" data-card-selected><x-store.icon name="check-circle" size="sm" />{{ __('layout.card.selected') }}</p>
        @endif
    </div>
</{{ $element }}>
