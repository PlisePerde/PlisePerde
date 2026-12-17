@php
    $count = count($cards);
    $columns = [1 => '', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3'];
@endphp

{{-- The catalogue hub (spec 098 §6): the catalogues come first, one picture tile each. The whole tile is the link (DS-45c): the category's cover under a dark fall, the number, the name, two lines of summary and a framed bar that fills under the pointer. --}}
<section class="container-page section-space-bottom min-w-0" aria-labelledby="catalog-cards-heading" data-catalog-cards>
    <h2 id="catalog-cards-heading" class="sr-only">{{ __('store.catalogs.heading') }}</h2>
    <ul role="list" class="grid min-w-0 grid-cols-1 gap-(--spacing-grid-gap) {{ $columns[$count] ?? 'md:grid-cols-2 lg:grid-cols-3' }}">
        @foreach ($cards as $card)
            <li class="flex min-w-0">
                <x-store.link :href="$card['path']" class="catalog-tile group relative isolate flex w-full min-w-0 flex-col justify-end overflow-hidden bg-surface-inverse text-text-inverse focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" data-catalog-tile>
                    @if ($card['image'] !== null)
                        <x-store.responsive-image :image="$card['image']" alt="" sizes="(min-width: 768px) 33vw, 100vw" :loading="$loop->first ? 'eager' : 'lazy'" class="catalog-tile-picture absolute inset-0 -z-10 size-full object-cover" />
                    @endif
                    <span aria-hidden="true" class="absolute inset-0 -z-10 bg-linear-to-t from-surface-inverse via-surface-inverse/70 to-surface-inverse/0"></span>
                    <span class="flex min-w-0 flex-col gap-stack p-card pt-24 sm:p-panel sm:pt-40">
                        <span aria-hidden="true" class="type-data flex items-center gap-3 tabular-nums text-text-inverse/80">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}<span class="h-px flex-1 bg-text-inverse/30"></span></span>
                        <span class="flex min-w-0 flex-col gap-title-desc-tight">
                            <span class="type-section-title break-words text-balance text-text-inverse">{{ $card['name'] }}</span>
                            @if (filled($card['summary']))
                                <span class="type-body line-clamp-2 text-text-inverse/85">{{ $card['summary'] }}</span>
                            @endif
                        </span>
                        <span class="type-label flex min-h-11 items-center justify-between gap-3 border border-text-inverse/60 px-4 transition-colors duration-(--duration-base) group-hover:border-text-inverse group-hover:bg-text-inverse group-hover:text-text-strong group-focus-visible:bg-text-inverse group-focus-visible:text-text-strong">
                            {{ __('store.catalogs.open') }}
                            <x-store.icon name="arrow-right" size="sm" class="transition-transform duration-(--duration-base) group-hover:translate-x-0.5 motion-reduce:transition-none" />
                        </span>
                    </span>
                </x-store.link>
            </li>
        @endforeach
    </ul>
</section>
