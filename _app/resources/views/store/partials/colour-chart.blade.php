@php
    // The colours page above its guide (spec 107 design.md, ADR-0845): a fabric deck of every colour on sale, lightest to darkest
    // inside each tone, then the colour by model map and the profile colours. Every colour, model and product comes from the records
    // (ColourChart); a strip leads to its row on the map, a filled square on the map to the product.
    $sampleUrl = app(\App\Services\Store\SamplePage::class)->url();
    $catalogues = app(\App\Services\Content\CatalogPages::class)->cards(app()->getLocale());
    $shades = array_merge([], ...array_column($chart['tones'], 'shades'));
@endphp

<section class="container-page section-space-bottom" aria-labelledby="colour-chart-heading" data-colour-chart>
    <div class="flex min-w-0 flex-col gap-group">
        <x-store.title-block :title="__('store.colours_page.title')" :description="__('store.colours_page.intro')" :level="2" id="colour-chart-heading" />
        <ul class="colour-deck" aria-label="{{ __('store.colours_page.deck_label') }}">
            @foreach ($chart['tones'] as $tone)
                @foreach ($tone['shades'] as $shade)
                    <li @class(['colour-deck-item', 'is-tone-start' => $loop->first]) data-colour-tone="{{ $tone['key'] }}">
                        @if ($loop->first)
                            <p class="colour-tone-label"><span>{{ $tone['name'] }}</span> <span class="text-text-muted tabular-nums">{{ trans_choice('store.colours_page.tone_count', count($tone['shades']), ['count' => count($tone['shades'])]) }}</span></p>
                        @endif
                        <a href="#{{ $shade['anchor'] }}" @class(['colour-strip', 'is-dark' => $shade['dark']]) data-colour-strip="{{ $shade['anchor'] }}">
                            <svg class="colour-strip-fill" aria-hidden="true" viewBox="0 0 10 10" preserveAspectRatio="none"><rect width="10" height="10" fill="{{ $shade['hex'] }}" /></svg>
                            <span class="colour-strip-number tabular-nums" aria-hidden="true">{{ $shade['number'] }}</span>
                            <span class="colour-strip-name">{{ $shade['name'] }}</span>
                        </a>
                    </li>
                @endforeach
            @endforeach
        </ul>
        <p class="type-caption text-text-muted max-w-prose" data-colour-screen-note>{{ __('store.colours_page.screen_note') }}</p>
        @if ($chart['profiles'] !== [])
            <div class="colour-profiles" data-colour-profiles>
                <div class="flex min-w-0 flex-col gap-title-desc-tight">
                    <h3 class="type-card-title">{{ __('store.colours_page.profiles_title') }}</h3>
                    <p class="type-caption text-text-muted max-w-prose">{{ __('store.colours_page.profiles_intro') }}</p>
                </div>
                <ul class="colour-rails">
                    @foreach ($chart['profiles'] as $profile)
                        <li class="colour-rail">
                            <svg class="colour-rail-bar" aria-hidden="true" viewBox="0 0 10 10" preserveAspectRatio="none"><rect width="10" height="10" fill="{{ $profile['hex'] }}" /></svg>
                            <span class="type-caption">{{ $profile['name'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>

<section class="container-page section-space-bottom" aria-labelledby="colour-map-heading" data-colour-map>
    <div class="flex min-w-0 flex-col gap-group">
        <x-store.title-block :title="__('store.colours_page.matrix_title')" :description="__('store.colours_page.matrix_intro')" :level="2" id="colour-map-heading" />
        <table class="colour-map">
            <caption class="sr-only">{{ __('store.colours_page.matrix_title') }}</caption>
            <thead>
                <tr>
                    <th scope="col" class="colour-map-corner">{{ __('store.colours_page.colour_column') }}</th>
                    @foreach ($chart['columns'] as $column)
                        <th scope="col" class="colour-map-model"><a href="{{ $column['url'] }}">{{ $column['name'] }}</a></th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($shades as $shade)
                    <tr id="{{ $shade['anchor'] }}" class="colour-map-row" data-colour-row="{{ $shade['anchor'] }}">
                        <th scope="row" class="colour-map-colour">
                            <span class="colour-map-label">
                                <svg class="colour-map-chip" aria-hidden="true" viewBox="0 0 10 10" preserveAspectRatio="none"><rect width="10" height="10" fill="{{ $shade['hex'] }}" /></svg>
                                <span class="flex min-w-0 flex-col">
                                    <span class="type-card-title">{{ $shade['name'] }}</span>
                                    <span class="type-caption text-text-muted tabular-nums">{{ $shade['number'] }} · {{ trans_choice('store.colours_page.model_count', $shade['count'], ['count' => $shade['count']]) }}</span>
                                </span>
                            </span>
                        </th>
                        @foreach ($shade['cells'] as $product)
                            @if ($product === null)
                                <td class="colour-map-cell is-empty"><span class="colour-map-none" aria-hidden="true"></span><span class="sr-only">{{ __('store.colours_page.missing') }}</span></td>
                            @else
                                <td class="colour-map-cell">
                                    <a href="{{ $product['url'] }}" @class(['colour-map-hit', 'is-dark' => $shade['dark']]) data-colour-hit>
                                        <svg class="colour-map-hit-fill" aria-hidden="true" viewBox="0 0 10 10" preserveAspectRatio="none"><rect width="10" height="10" fill="{{ $shade['hex'] }}" /></svg>
                                        <x-store.icon name="check" size="sm" class="colour-map-hit-mark" />
                                        <span class="colour-map-hit-name">{{ $product['name'] }}</span>
                                    </a>
                                </td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($sampleUrl !== null)
            <div class="colour-sample" data-colour-sample>
                <div class="flex min-w-0 flex-col gap-title-desc-tight">
                    <p class="type-card-title">{{ __('store.colours_page.sample_title') }}</p>
                    <p class="type-body text-text-muted max-w-prose">{{ __('store.colours_page.sample_body') }}</p>
                </div>
                <x-store.button :href="$sampleUrl" data-colour-sample-cta>{{ __('store.colours_page.sample_action') }}</x-store.button>
            </div>
        @endif
        @if ($catalogues !== [])
            <p class="type-caption text-text-muted" data-colour-catalogues>{{ __('catalogue.from_colours') }}@foreach ($catalogues as $catalogue)<x-store.link :href="$catalogue['path']">{{ $catalogue['name'] }}</x-store.link>{{ $loop->last ? '' : ' · ' }}@endforeach</p>
        @endif
    </div>
</section>
