@php
    // The features page above its guide (spec 105 design.md, ADR-0842): the parts drawing beside the technical sheet, then the
    // production band. Every value comes from FeatureSheet, read from the published products; the drawing lights the part a row names.
    $sheet = $info['features'];
    $numbers = array_column($sheet['parts'], 'number', 'key');
    $modelsUrl = app(\App\Services\Content\InfoPages::class)->modelsPath(app()->getLocale());
    $sampleUrl = app(\App\Services\Store\SamplePage::class)->url();
@endphp

<section id="feature-sheet" class="container-page section-space-bottom" aria-labelledby="feature-sheet-heading" x-data="{ part: '' }" data-feature-sheet>
    <div class="feature-sheet">
        <div class="feature-sheet-head flex min-w-0 flex-col gap-stack">
            <x-store.title-block :title="__('store.features_page.title')" :description="__('store.features_page.intro')" :level="2" id="feature-sheet-heading" />
            @if ($sheet['updated'] !== null)
                <p class="type-caption text-text-muted" data-feature-updated>{{ __('store.features_page.read_from') }} <time datetime="{{ $sheet['updated']['iso'] }}">{{ $sheet['updated']['date'] }}</time></p>
            @endif
        </div>
        <div class="feature-sheet-figure">
            <x-store.blind-anatomy :numbers="$numbers" x-bind:data-active="part" class="feature-sheet-drawing" />
        </div>
        <div class="feature-sheet-body flex min-w-0 flex-col gap-group">
            <ol class="feature-parts" aria-label="{{ __('store.features_page.parts_label') }}">
                @foreach ($sheet['parts'] as $part)
                    <li class="feature-part" x-on:mouseenter="part = '{{ $part['key'] }}'" x-on:mouseleave="part = ''" x-on:focusin="part = '{{ $part['key'] }}'" x-on:focusout="part = ''" x-bind:class="{ 'is-active': part === '{{ $part['key'] }}' }" data-feature-part="{{ $part['key'] }}">
                        <span class="feature-part-number type-data tabular-nums" aria-hidden="true">{{ $part['number'] }}</span>
                        <div class="flex min-w-0 flex-col gap-stack">
                            <div class="flex min-w-0 flex-col gap-title-desc-tight">
                                <h3 class="type-card-title min-w-0 break-words">{{ $part['name'] }}</h3>
                                <p class="type-body min-w-0 break-words text-text-muted">{{ $part['role'] }}</p>
                            </div>
                            <dl class="feature-values">
                                @foreach ($part['rows'] as $row)
                                    <div class="feature-value">
                                        <dt class="type-label text-text-muted">{{ $row['label'] }}</dt>
                                        <dd class="type-body font-medium text-text-strong tabular-nums break-words">{{ $row['value'] }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                            @if ($part['swatches'] !== [])
                                <ul class="feature-swatches" role="list">
                                    @foreach ($part['swatches'] as $swatch)
                                        <li class="feature-swatch">
                                            <svg viewBox="0 0 16 16" aria-hidden="true" focusable="false" class="size-4 shrink-0"><rect x="0.5" y="0.5" width="15" height="15" fill="{{ $swatch['hex'] }}" class="stroke-border-strong" /></svg>
                                            <span class="type-caption">{{ $swatch['name'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($part['links'] !== [])
                                <ul class="feature-links" role="list">
                                    @foreach ($part['links'] as $link)
                                        <li><x-store.link :href="$link['url']" class="feature-link type-body" data-feature-link="{{ $part['key'] }}">{{ $link['name'] }}</x-store.link></li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($part['tags'] !== [])
                                <ul class="feature-tags" role="list">
                                    @foreach ($part['tags'] as $tag)
                                        <li class="feature-tag type-caption text-text-body">{{ $tag }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($part['note'] !== null)
                                <p class="type-caption max-w-prose border-s-2 border-border-emphasis ps-card text-text-body">{{ $part['note'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
            @if ($modelsUrl !== null || $sampleUrl !== null)
                <div class="flex min-w-0 flex-col gap-stack sm:flex-row sm:items-center">
                    @if ($modelsUrl !== null)
                        <x-store.button :href="$modelsUrl" size="lg" class="justify-between sm:min-w-64" data-feature-cta="models">
                            <span>{{ __('store.features_page.cta_models') }}</span>
                            <x-store.icon name="arrow-right" size="sm" />
                        </x-store.button>
                    @endif
                    @if ($sampleUrl !== null)
                        <x-store.button :href="$sampleUrl" variant="secondary" size="lg" data-feature-cta="sample">{{ __('store.features_page.cta_sample') }}</x-store.button>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>

@if ($sheet['service'] !== [])
    <section class="container-page section-space-bottom" aria-labelledby="feature-service-heading" data-feature-service>
        <div class="flex min-w-0 flex-col gap-group">
            <h2 id="feature-service-heading" class="type-section-title">{{ __('store.features_page.service.title') }}</h2>
            <dl class="feature-service">
                @foreach ($sheet['service'] as $fact)
                    <div class="feature-service-cell" data-feature-service-fact="{{ $fact['key'] }}">
                        <dt class="type-label text-text-muted">{{ $fact['label'] }}</dt>
                        <dd class="flex min-w-0 flex-col gap-title-desc-tight">
                            <span class="type-price-lg tabular-nums text-text-strong">{{ $fact['value'] }}</span>
                            <span class="type-caption text-text-body">{{ $fact['note'] }}</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
@endif
