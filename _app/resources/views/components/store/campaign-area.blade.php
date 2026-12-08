@props(['campaign', 'level' => 1])

@php
    $video = $campaign['video'] ?? null;
    $hasMedia = $video !== null || $campaign['image'] !== null;
@endphp

{{-- The home campaign: the one hero of the storefront with the campaign's words, buttons and picture. --}}
<x-store.hero :title="$campaign['title']" :eyebrow="$campaign['eyebrow']" :lead="$campaign['body']" :marked="true" :level="$level" {{ $attributes }}>
    @if ($campaign['buttons'] !== [])
        <x-slot:actions>
            @foreach ($campaign['buttons'] as $index => $button)
                <x-store.button :variant="$index === 0 ? 'primary' : 'secondary'" :href="$button['url']" :data-banner-click="$campaign['banner'] ?? null">{{ $button['label'] }}</x-store.button>
            @endforeach
        </x-slot:actions>
    @endif
    @if ($hasMedia)
        <x-slot:media>
            @if ($video !== null)
                {{-- Nothing moves until the visitor presses play (WCAG 2.2.2); the campaign picture stands in until then. --}}
                <video class="size-full object-cover" controls muted loop playsinline preload="none" @if ($campaign['image']) poster="{{ $campaign['image']->url }}" @endif aria-label="{{ $campaign['image_alt'] }}" data-campaign-video>
                    <source src="{{ $video }}">
                </video>
            @else
                <x-store.responsive-image :image="$campaign['image']" :alt="$campaign['image_alt']" sizes="(min-width: 1024px) 50vw, 100vw" fetchpriority="high" class="size-full object-cover" />
            @endif
        </x-slot:media>
    @endif
</x-store.hero>
