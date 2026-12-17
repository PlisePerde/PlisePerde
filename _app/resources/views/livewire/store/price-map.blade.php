<div class="price-map" data-price-map>
    <div class="price-map-size">
        <h3 class="price-map-caption type-card-title">{{ __('store.price_map.size') }}</h3>
        @if ($presets !== [])
            <ul class="price-map-presets" aria-label="{{ __('store.price_map.presets') }}">
                @foreach ($presets as $index => $preset)
                    <li wire:key="preset-{{ $preset['width'] }}x{{ $preset['height'] }}"><x-store.option-pill :selected="$preset['width'] === $shownWidth && $preset['height'] === $shownHeight" wire:click="preset({{ $index }})" data-price-preset="{{ $preset['width'] }}x{{ $preset['height'] }}" class="tabular-nums">{{ $preset['width'] }} × {{ $preset['height'] }}</x-store.option-pill></li>
                @endforeach
            </ul>
        @endif
        <form method="get" action="{{ $pagePath }}" wire:submit="measure" class="price-map-form" novalidate>
            <x-store.dimension-input name="en" :label="__('store.price_map.width')" :min="$limits['minWidth']" :max="$limits['maxWidth']" :value="$widthCm" :error="$errors->first('widthCm') ?: null" wire:model.live.blur="widthCm" autocomplete="off" />
            <x-store.dimension-input name="boy" :label="__('store.price_map.height')" :min="$limits['minHeight']" :max="$limits['maxHeight']" :value="$heightCm" :error="$errors->first('heightCm') ?: null" wire:model.live.blur="heightCm" autocomplete="off" enterkeyhint="go" />
            <x-store.button type="submit" variant="secondary" class="price-map-show">{{ __('store.price_map.show') }}</x-store.button>
        </form>
    </div>

    <div class="price-map-ladder">
        <div class="price-map-caption">
            <h3 class="type-card-title">{{ __('store.price_map.ladder', ['size' => $size]) }}</h3>
            <p class="type-eyebrow text-text-muted">{{ __('store.price_map.ladder_order') }}</p>
        </div>
        @if ($limited)
            <x-store.alert variant="info">{{ __('store.price_map.limited') }}</x-store.alert>
        @endif
        <ol class="price-ladder" wire:loading.attr="aria-busy" aria-live="polite">
            @foreach ($rungs as $rung)
                <li wire:key="rung-{{ $rung['key'] }}">
                    <x-store.link :href="$rung['url']" class="price-rung" data-price-line="{{ $rung['key'] }}" :data-unavailable="$rung['minor'] === null ? '' : null">
                        <span class="price-rung-rank" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <span class="price-rung-body">
                            <span class="price-rung-name type-item-title">{{ $rung['name'] }}</span>
                            @if ($rung['minor'] !== null)
                                <svg class="price-rung-bar" viewBox="0 0 100 4" preserveAspectRatio="none" aria-hidden="true"><rect class="price-rung-track" width="100" height="4" /><rect class="price-rung-fill" width="{{ $rung['share'] }}" height="4" /></svg>
                            @endif
                            <span class="price-rung-meta type-caption">{{ implode(' · ', array_filter([$rung['squareMetre'] === null ? null : __('store.price_map.square_metre', ['price' => $rung['squareMetre']]), $rung['count'] > 1 ? __('store.price_map.count', ['count' => $rung['count']]) : null])) }}</span>
                        </span>
                        <span class="price-rung-price">
                            @if ($rung['price'] !== null)
                                <span class="price-rung-amount">
                                    <span class="type-price tabular-nums">{{ $rung['price'] }}</span>
                                    @if ($rung['above'] !== null)
                                        <span class="type-caption tabular-nums text-text-muted">{{ __('store.price_map.above', ['price' => $rung['above']]) }}</span>
                                    @endif
                                </span>
                            @else
                                <span class="type-caption">{{ __('store.price_map.not_made') }}</span>
                            @endif
                            <x-store.icon name="arrow-right" size="sm" class="price-rung-arrow" />
                        </span>
                    </x-store.link>
                </li>
            @endforeach
        </ol>
    </div>

    <figure class="price-map-figure">
        <svg class="price-drawing" viewBox="0 0 {{ $drawing['width'] }} {{ $drawing['height'] }}" width="{{ $drawing['width'] }}" height="{{ $drawing['height'] }}" role="img" aria-label="{{ __('store.price_map.drawing', ['size' => $size, 'billed' => $billedSize]) }}">
            <polygon class="pd-flat" points="{{ $drawing['flat'] }}" />
            @foreach ($drawing['xTicks'] as $tick)
                <line class="pd-grid" x1="{{ $tick['at'] }}" y1="{{ $drawing['frame']['y'] }}" x2="{{ $tick['at'] }}" y2="{{ $drawing['frame']['y'] + $drawing['frame']['height'] }}" /><text class="pd-tick" x="{{ $tick['at'] }}" y="{{ $drawing['frame']['y'] - 8 }}" text-anchor="middle">{{ $tick['label'] }}</text>
            @endforeach
            @foreach ($drawing['yTicks'] as $tick)
                <line class="pd-grid" x1="{{ $drawing['frame']['x'] }}" y1="{{ $tick['at'] }}" x2="{{ $drawing['frame']['x'] + $drawing['frame']['width'] }}" y2="{{ $tick['at'] }}" /><text class="pd-tick" x="{{ $drawing['frame']['x'] - 6 }}" y="{{ $tick['at'] + 4 }}" text-anchor="end">{{ $tick['label'] }}</text>
            @endforeach
            <rect class="pd-frame" x="{{ $drawing['frame']['x'] }}" y="{{ $drawing['frame']['y'] }}" width="{{ $drawing['frame']['width'] }}" height="{{ $drawing['frame']['height'] }}" />
            @if ($drawing['curve'] !== '')
                <polyline class="pd-curve" points="{{ $drawing['curve'] }}" />
            @endif
            <rect class="pd-entered" x="{{ $drawing['frame']['x'] }}" y="{{ $drawing['frame']['y'] }}" width="{{ $drawing['entered']['width'] }}" height="{{ $drawing['entered']['height'] }}" />
            <rect class="pd-billed" x="{{ $drawing['frame']['x'] }}" y="{{ $drawing['frame']['y'] }}" width="{{ $drawing['billed']['width'] }}" height="{{ $drawing['billed']['height'] }}" />
            <rect class="pd-corner" x="{{ $drawing['corner']['x'] - 3 }}" y="{{ $drawing['corner']['y'] - 3 }}" width="6" height="6" />
        </svg>
        <div class="price-map-figure-side">
            <dl class="price-map-facts">
                <div><dt>{{ __('store.price_map.billed_size') }}</dt><dd>{{ $billedSize }}</dd></div>
                <div><dt>{{ __('store.price_map.billed_area') }}</dt><dd>{{ $billedArea }}</dd></div>
                <div><dt>{{ __('store.price_map.rule') }}</dt><dd>{{ $rule }}</dd></div>
            </dl>
            <figcaption>
                <ul class="price-map-legend type-caption">
                    <li><svg viewBox="0 0 16 12" aria-hidden="true"><rect class="pd-flat pd-swatch" x="0.5" y="0.5" width="15" height="11" /></svg>{{ __('store.price_map.legend_flat', ['area' => $flatArea]) }}</li>
                    <li><svg viewBox="0 0 16 12" aria-hidden="true"><rect class="pd-entered" x="0.5" y="0.5" width="15" height="11" /></svg>{{ __('store.price_map.legend_entered') }}</li>
                    <li><svg viewBox="0 0 16 12" aria-hidden="true"><rect class="pd-billed" x="0.5" y="0.5" width="15" height="11" /></svg>{{ __('store.price_map.legend_billed') }}</li>
                </ul>
            </figcaption>
        </div>
    </figure>

    <div class="price-map-foot">
        <p class="type-caption text-text-muted">@if ($taxLabel !== null)<strong class="text-text-strong">{{ $taxLabel }}</strong> · @endif{{ __('store.price_map.note') }}</p>
        @if ($calculatorUrl !== null)
            <x-store.button :href="$calculatorUrl" size="lg" class="price-map-cta" data-cta="price-atlas-quote">{{ __('store.price_map.cta') }}<x-store.icon name="arrow-right" size="sm" /></x-store.button>
        @endif
    </div>
</div>
