@props(['sections', 'id' => 'sitemap'])

@php
    $filled = array_filter($sections, static fn (array $links): bool => $links !== []);
@endphp

{{-- The lists of an HTML site map, one named section each, one per sitemap type. A section with no links is left out; with nothing at all the page says so. --}}
<nav aria-label="{{ __('layout.sitemap.nav') }}" {{ $attributes->class('flex min-w-0 flex-col gap-section') }} data-sitemap-list>
    @forelse ($filled as $key => $links)
        <section aria-labelledby="{{ $id }}-{{ $key }}" class="flex min-w-0 flex-col gap-title-desc" data-sitemap-section="{{ $key }}">
            <h2 id="{{ $id }}-{{ $key }}" class="type-section-title">{{ __('layout.sitemap.'.$key) }}</h2>
            <ul role="list" class="grid grid-cols-1 gap-x-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($links as $link)
                    <li class="min-w-0 border-b border-border">
                        <x-store.link :href="$link['url']" class="tap flex items-center text-sm wrap-anywhere hover:text-action-primary-hover">{{ $link['label'] }}</x-store.link>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="text-text-muted" data-sitemap-empty>{{ __('layout.sitemap.empty') }}</p>
    @endforelse
</nav>
