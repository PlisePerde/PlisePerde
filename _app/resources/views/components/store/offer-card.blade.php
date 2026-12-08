@props(['title', 'summary' => null, 'href' => null, 'linkLabel' => null, 'icon' => null, 'image' => null, 'alt' => '', 'eyebrow' => null, 'items' => [], 'kind' => 'service', 'level' => 3])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
    $compact = $kind === 'sector';
@endphp

{{-- The one card behind service, solution and sector (design-system.md §8): a service leads with an icon, a solution with a picture and its outcomes, a sector is a compact tile. The link is on the action and covers the whole card. --}}
<article {{ $attributes->class(['card-focus flex min-w-0 border border-border bg-surface', 'flex-col gap-stack p-card' => ! $compact, 'items-center gap-stack p-card-compact' => $compact]) }} data-offer-card="{{ $kind }}">
    @if ($kind === 'solution' && $image !== null)
        <x-store.responsive-image :image="$image" :alt="$alt" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" loading="lazy" class="h-auto w-full border border-border object-cover" />
    @elseif ($icon !== null)
        <span class="inline-flex size-10 shrink-0 items-center justify-center border border-border-strong text-text-strong"><x-store.icon :name="$icon" size="md" /></span>
    @endif
    <div class="flex min-w-0 flex-1 flex-col gap-title-desc-tight">
        @if ($eyebrow !== null)
            <p class="type-eyebrow">{{ $eyebrow }}</p>
        @endif
        <{{ $tag }} class="type-card-title break-words">{{ $title }}</{{ $tag }}>
        @if ($summary !== null)
            <p class="type-description">{{ $summary }}</p>
        @endif
        @if ($items !== [])
            <ul class="type-body flex flex-col gap-list-item">
                @foreach ($items as $item)
                    <li class="flex items-start gap-2"><x-store.icon name="check" size="sm" class="mt-0.5 text-success" /><span class="min-w-0">{{ $item }}</span></li>
                @endforeach
            </ul>
        @endif
        @if ($href !== null && ! $compact)
            <x-store.link :href="$href" class="stretch-link tap type-label inline-flex items-center gap-1 text-action-primary hover:text-action-primary-hover">{{ $linkLabel ?? __('corporate.learn_more') }}<span class="sr-only">: {{ $title }}</span><x-store.icon name="arrow-right" size="sm" /></x-store.link>
        @endif
    </div>
    @if ($href !== null && $compact)
        <x-store.link :href="$href" class="stretch-link tap inline-flex size-11 shrink-0 items-center justify-center text-text-strong" :mark="false"><x-store.icon name="arrow-right" /><span class="sr-only">{{ $linkLabel ?? __('corporate.learn_more') }}: {{ $title }}</span></x-store.link>
    @endif
</article>
