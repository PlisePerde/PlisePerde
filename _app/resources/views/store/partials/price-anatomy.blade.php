@php
    $receipt = $info['receipt'];
    $grid = $info['grid'];
    $locale = app()->getLocale();
    $facts = app(\App\Services\Content\LiveFacts::class);
    $sizes = app(\App\Services\Localization\SizeFormatter::class);
    // The value of each group the receipt carries, so the panel beside it can say which one is on the receipt.
    $chosen = $receipt === null ? [] : array_column($receipt['options'], 'name', 'group');
@endphp
{{-- The prices page below its price map and list (spec 103 design.md §3.2–3.3, ADR-0840): one real window priced line by line as a
     receipt, beside it what each other choice would add, then the width × height grid of the most affordable line. Every figure is the
     shop's own pricing path (PriceReceipt, PriceGrid); nothing here needs a script. --}}
@if ($receipt !== null)
    <section class="container-page section-space-bottom" aria-labelledby="price-receipt-title" data-price-receipt>
        <div class="flex min-w-0 flex-col gap-group">
            <x-store.measured-heading id="price-receipt-title" :title="__('store.prices_page.receipt_title')" :intro="__('store.prices_page.receipt_intro', ['size' => $receipt['entered'], 'model' => $receipt['product']])" />
            <div class="price-receipt-layout">
                <article class="price-receipt" aria-labelledby="price-receipt-name">
                    <x-store.corner-marks />
                    <header class="price-receipt-head">
                        <p class="type-eyebrow text-text-muted">{{ __('store.prices_page.receipt_eyebrow') }}</p>
                        <h3 id="price-receipt-name" class="type-card-title min-w-0 text-balance break-words"><x-store.link :href="$receipt['url']" class="price-receipt-name">{{ $receipt['product'] }}</x-store.link></h3>
                    </header>
                    <dl class="price-receipt-sizes">
                        <div>
                            <dt>{{ __('store.prices_page.entered') }}</dt>
                            <dd>{{ $receipt['entered'] }}</dd>
                        </div>
                        <div @if ($receipt['rounded']) data-rounded @endif>
                            <dt>{{ __('store.prices_page.billed') }}</dt>
                            <dd>{{ $receipt['billed'] }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('store.prices_page.area') }}</dt>
                            <dd>{{ $receipt['area'] }}</dd>
                        </div>
                    </dl>
                    @if ($receipt['rounded'])
                        <p class="type-caption text-text-muted">{{ __('store.prices_page.rounded_note', ['step' => $facts->fill('{size_step}', $locale)]) }}</p>
                    @endif
                    <dl class="price-receipt-lines" data-price-receipt-lines>
                        <div>
                            <dt><span>{{ __('store.prices_page.model_line') }}</span><span class="price-receipt-rule">{{ $receipt['baseRule'] }}</span></dt>
                            <dd>{{ $receipt['base'] }}</dd>
                        </div>
                        @foreach ($receipt['options'] as $line)
                            <div @if ($line['free']) data-free @endif>
                                <dt><span>{{ $line['group'] }}: {{ $line['name'] }}</span>@if ($line['rule'] !== '')<span class="price-receipt-rule">{{ $line['rule'] }}</span>@endif</dt>
                                <dd>{{ $line['amount'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <dl class="price-receipt-totals" data-price-receipt-totals>
                        <div>
                            <dt>{{ $receipt['tax'] === null ? __('store.prices_page.total') : __('store.prices_page.net') }}</dt>
                            <dd>{{ $receipt['net'] }}</dd>
                        </div>
                        @if ($receipt['tax'] !== null)
                            <div>
                                <dt>{{ __('store.prices_page.tax') }}</dt>
                                <dd>{{ $receipt['tax'] }}</dd>
                            </div>
                            <div class="price-receipt-total" data-price-receipt-gross>
                                <dt>{{ __('store.prices_page.gross') }}</dt>
                                <dd>{{ $receipt['gross'] }}</dd>
                            </div>
                        @endif
                    </dl>
                    @if ($receipt['threshold'] !== null)
                        <p class="price-receipt-shipping type-caption">
                            <x-store.icon name="truck" size="sm" class="shrink-0 text-action-primary" />
                            <span><strong class="text-text-strong">{{ __('store.prices_page.shipping') }}:</strong> {{ $receipt['shippingFree'] ? __('store.prices_page.shipping_free') : __('store.prices_page.shipping_threshold', ['amount' => $receipt['threshold']]) }}</span>
                        </p>
                    @endif
                </article>
                @if ($receipt['effects'] !== [])
                    <div class="price-effects" aria-labelledby="price-effects-title" role="group" data-price-effects>
                        <div class="flex min-w-0 flex-col gap-title-desc">
                            <h3 id="price-effects-title" class="type-card-title">{{ __('store.prices_page.effects_title') }}</h3>
                            <p class="type-body text-text-muted">{{ __('store.prices_page.effects_intro', ['size' => $receipt['billed']]) }}</p>
                        </div>
                        @foreach ($receipt['effects'] as $group)
                            <div class="price-effects-group">
                                <h4 class="type-label text-text-muted">{{ $group['name'] }}</h4>
                                @if ($group['values'] === [])
                                    <p class="price-effects-row" data-free>
                                        <span class="min-w-0">{{ trans_choice('store.prices_page.free_group', $group['freeCount'], ['count' => $group['freeCount']]) }}</span>
                                        <span class="price-effects-amount">{{ __('store.prices_page.free') }}</span>
                                    </p>
                                @else
                                    <ul role="list">
                                        @foreach ($group['values'] as $value)
                                            @php($onReceipt = ($chosen[$group['name']] ?? null) === $value['name'])
                                            <li class="price-effects-row" @if ($onReceipt) data-on-receipt @endif @if ($value['free']) data-free @endif>
                                                <span class="flex min-w-0 flex-col">
                                                    <span class="flex min-w-0 flex-wrap items-center gap-x-2">
                                                        <span class="min-w-0 break-words">{{ $value['name'] }}</span>
                                                        @if ($onReceipt)<span class="price-effects-tag">{{ __('store.prices_page.on_receipt') }}</span>@endif
                                                    </span>
                                                    @unless ($value['free'])<span class="type-caption text-text-muted">{{ $value['rule'] }}</span>@endunless
                                                </span>
                                                <span class="price-effects-amount">{{ $value['free'] ? __('store.prices_page.free') : '+ '.$value['amount'] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-center">
                @if ($info['calculatorPath'] !== null)
                    <x-store.button :href="$info['calculatorPath']" variant="primary" class="w-full sm:w-auto" data-price-receipt-cta="calculator">{{ __('store.prices_page.calculate') }}<x-store.icon name="arrow-right" size="sm" /></x-store.button>
                @endif
                <x-store.button :href="$receipt['url']" variant="secondary" class="w-full sm:w-auto" data-price-receipt-cta="model">{{ __('store.prices_page.view_model') }}<span class="sr-only">: {{ $receipt['product'] }}</span></x-store.button>
            </div>
        </div>
    </section>
@endif
@if ($grid !== null)
    {{-- The band paints its own block padding, so the gap to the guide below sits on a wrapper (section-space-bottom is a padding). --}}
    <div class="section-space-bottom min-w-0">
        <section class="full-bleed min-w-0 border-y border-border bg-surface-muted py-section" aria-labelledby="price-grid-title" data-price-grid>
            <div class="container-page flex min-w-0 flex-col gap-group">
                <x-store.measured-heading id="price-grid-title" :title="__('store.prices_page.grid_title', ['year' => $facts->fill('{year}', $locale)])" :intro="__('store.prices_page.grid_intro', ['model' => $grid['product'], 'area' => $grid['flatArea']])" />
                <div class="relative min-w-0 overflow-x-auto bg-surface" tabindex="0" role="group" aria-label="{{ __('store.prices_page.grid_caption', ['model' => $grid['product']]) }}">
                    <table class="data-table data-table-sticky price-grid">
                        <caption class="sr-only">{{ __('store.prices_page.grid_caption', ['model' => $grid['product']]) }}</caption>
                        <thead>
                            <tr>
                                <th scope="col"><span class="price-grid-corner"><span>{{ __('store.prices_page.grid_height') }} ↓</span><span>{{ __('store.prices_page.grid_width') }} →</span></span></th>
                                @foreach ($grid['widths'] as $width)
                                    <th scope="col" class="is-numeric">{{ $sizes->centimetres($width * 10, $locale) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($grid['heights'] as $height)
                                <tr>
                                    <th scope="row" class="is-numeric">{{ $sizes->centimetres($height * 10, $locale) }}</th>
                                    @foreach ($grid['widths'] as $width)
                                        @php($cell = $grid['cells'][$height][$width] ?? null)
                                        @if ($cell === null)
                                            <td class="is-numeric">—</td>
                                        @else
                                            <td class="is-numeric" @if ($cell['flat']) data-flat @endif><span class="price-grid-price">{{ $cell['price'] }}</span>@if ($cell['gross'] !== null)<span class="price-grid-gross">{{ __('store.prices_page.grid_gross', ['amount' => $cell['gross']]) }}</span>@endif</td>
                                        @endif
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex min-w-0 flex-col gap-3 lg:flex-row lg:items-start lg:justify-between lg:gap-section">
                    <ul role="list" class="price-grid-legend type-caption">
                        <li><span aria-hidden="true" class="price-grid-swatch" data-flat></span>{{ __('store.prices_page.grid_legend_flat', ['area' => $grid['flatArea']]) }}</li>
                        <li><span aria-hidden="true" class="price-grid-swatch"></span>{{ __('store.prices_page.grid_legend_area') }}</li>
                    </ul>
                    <p class="type-caption min-w-0 max-w-prose text-text-muted lg:text-end">@if ($info['atlas']['taxLabel'] ?? null)<strong class="text-text-strong">{{ $info['atlas']['taxLabel'] }}</strong> · @endif{{ __('store.prices_page.grid_note') }}</p>
                </div>
            </div>
        </section>
    </div>
@endif
