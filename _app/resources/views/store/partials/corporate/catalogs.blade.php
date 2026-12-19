@php
    $count = count($cards);
    $columns = [1 => '', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3'];
@endphp

{{-- The catalogue hub (spec 098 §6, spec 112): the catalogues come first, one picture tile each. The whole tile is the link (DS-45c): the category's cover under a dark fall, the number, the name, two lines of summary and a framed bar that fills under the pointer. Under the tile stand the colours of its fabrics, like the spine of a swatch book, and its PDF. --}}
<section class="container-page section-space-bottom min-w-0" aria-labelledby="catalog-cards-heading" data-catalog-cards>
    <h2 id="catalog-cards-heading" class="sr-only">{{ __('store.catalogs.heading') }}</h2>
    <ul role="list" class="grid min-w-0 grid-cols-1 gap-(--spacing-grid-gap) {{ $columns[$count] ?? 'md:grid-cols-2 lg:grid-cols-3' }}">
        @foreach ($cards as $card)
            <li class="flex min-w-0 flex-col" data-catalog-card>
                <x-store.link :href="$card['path']" class="catalog-tile group relative isolate flex w-full min-w-0 flex-1 flex-col justify-end overflow-hidden bg-surface-inverse text-text-inverse focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" data-catalog-tile>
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
                @if ($card['spine'] !== [])
                    <svg class="catalogue-spine" aria-hidden="true" viewBox="0 0 {{ count($card['spine']) }} 1" preserveAspectRatio="none">
                        @foreach ($card['spine'] as $hex)
                            <rect x="{{ $loop->index }}" width="1.02" height="1" fill="{{ $hex }}" />
                        @endforeach
                    </svg>
                @endif
                @if ($card['pdfPath'] !== null)
                    <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-stack gap-y-2 border border-t-0 border-border px-card py-3">
                        <p class="type-caption text-text-muted tabular-nums">{{ trans_choice('catalogue.fabric_count', $card['fabricCount'], ['count' => $card['fabricCount']]) }}, {{ trans_choice('catalogue.series_count', count($card['seriesNames']), ['count' => count($card['seriesNames'])]) }}</p>
                        <x-store.link :href="$card['pdfPath']" download fileType="" icon="arrow-down-tray" standalone class="type-label" :aria-label="__('catalogue.pdf_hub_action', ['catalogue' => $card['name']])" data-catalogue-pdf>{{ __('catalogue.pdf_action') }}</x-store.link>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</section>
