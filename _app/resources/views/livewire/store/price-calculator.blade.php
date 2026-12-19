@php
    $chosen = $current['product'] ?? null;
    $chosenModel = $current['model'] ?? null;
    $taxLine = $window !== null && $window['tax'] !== null;
@endphp

<div class="flex min-w-0 flex-col gap-section" x-data="sharedChoices(@js($sharedNames))" data-price-calculator>
    <div class="calc-bench">
        <form class="calc-inputs" wire:submit.prevent novalidate data-calculator-inputs>
            <fieldset class="calc-step">
                <legend class="calc-step-legend"><span class="calc-step-number" aria-hidden="true">01</span>{{ __('store.calculator_page.step_model') }}</legend>
                <div class="calc-models" role="group">
                    @foreach ($models as $model)
                        <button type="button" wire:key="calc-model-{{ $model['key'] }}" wire:click="chooseModel(@js($model['key']))" aria-pressed="{{ $chosenModel !== null && $chosenModel['key'] === $model['key'] ? 'true' : 'false' }}" class="calc-model" data-calculator-model="{{ $model['key'] }}">
                            <span class="calc-model-name">{{ $model['name'] }}</span>
                            <span class="calc-model-price">{{ __('store.calculator_page.per_square_metre', ['price' => $model['price']]) }}</span>
                        </button>
                    @endforeach
                </div>
            </fieldset>

            <div class="calc-step">
                <label for="calculator-product" class="calc-step-legend"><span class="calc-step-number" aria-hidden="true">02</span>{{ __('store.calculator_page.step_product') }}</label>
                <x-store.select name="calculator-product" wire:model.live="product" :selected="$product">
                    @foreach ($chosenModel['products'] ?? [] as $item)
                        <option value="{{ $item['slug'] }}" @selected($item['slug'] === $product)>{{ $item['name'] }}</option>
                    @endforeach
                </x-store.select>
            </div>

            <fieldset class="calc-step">
                <legend class="calc-step-legend"><span class="calc-step-number" aria-hidden="true">03</span>{{ __('store.calculator_page.step_size') }}</legend>
                <div class="grid min-w-0 grid-cols-2 gap-stack">
                    @foreach (['width' => 'widthCm', 'height' => 'heightCm'] as $side => $property)
                        @php
                            $min = $chosen === null ? null : $chosen['min'.ucfirst($side).'Cm'];
                            $max = $chosen === null ? null : $chosen['max'.ucfirst($side).'Cm'];
                        @endphp
                        @php($range = $min !== null && $max !== null ? __('store.calculator_page.range', ['min' => $min, 'max' => $max]) : null)
                        <x-store.field name="calculator-{{ $side }}" :label="__('store.calculator_page.'.$side)" :hint="$range" :error="$sizeErrors[$side] ?? null">
                            <x-store.input name="calculator-{{ $side }}" type="text" inputmode="numeric" autocomplete="off" :model="$property" :debounce-ms="400" :value="$this->{$property}" :hint="$range" :error="$sizeErrors[$side] ?? null" class="tabular-nums" />
                        </x-store.field>
                    @endforeach
                </div>
            </fieldset>

            @if ($mountingGroup !== null && $mountingGroup['values'] !== [])
                <fieldset class="calc-step" data-calculator-mountings>
                    <legend class="calc-step-legend"><span class="calc-step-number" aria-hidden="true">04</span>{{ $mountingGroup['name'] }}</legend>
                    <div class="calc-mountings" role="group">
                        @foreach ($mountingGroup['values'] as $value)
                            <x-store.option-pill wire:key="calc-mounting-{{ $value['key'] }}" wire:click="chooseMounting('{{ $value['key'] }}')" :selected="$window['mounting'] === $value['key']" class="calc-mounting">
                                {{ $value['name'] }}<span class="calc-mounting-price">{{ $value['free'] ? __('store.prices_page.free') : '+ '.$value['amount'] }}</span>
                            </x-store.option-pill>
                        @endforeach
                    </div>
                    <p class="type-caption">{{ __('store.calculator_page.mounting_note') }}</p>
                </fieldset>
            @endif

            <div class="calc-step">
                <span class="calc-step-legend" aria-hidden="true"><span class="calc-step-number">05</span>{{ __('store.quantity') }}</span>
                <x-store.quantity :quantity="$quantity" :max="$maxQuantity" :compact="true" />
                @if ($freeGroups !== [])
                    <p class="type-caption" data-calculator-free-groups>{{ __('store.calculator_page.free_groups', ['groups' => implode(', ', array_column($freeGroups, 'name'))]) }}</p>
                @endif
            </div>
        </form>

        <section class="calc-screen" aria-labelledby="calc-screen-title" data-calculator-screen>
            <x-store.corner-marks />
            <header class="calc-screen-head">
                <h3 id="calc-screen-title" class="type-eyebrow">{{ __('store.calculator_page.screen') }}</h3>
                @if ($updated !== null)
                    <p class="type-caption calc-screen-muted">{{ __('store.calculator_page.updated') }} <time datetime="{{ $updated['iso'] }}">{{ $updated['date'] }}</time></p>
                @endif
            </header>

            <div class="calc-screen-body" wire:loading.class="calc-screen-busy" aria-live="polite">
                @if ($throttled)
                    <p class="type-body" role="alert">{{ __('store.calculator_page.throttled') }}</p>
                @elseif ($window === null)
                    <p class="type-body" role="alert" data-calculator-message>{{ $unavailable ? __('store.calculator_page.unavailable') : ($sizeErrors !== [] ? __('store.calculator_page.fix_size') : __('store.calculator_page.waiting')) }}</p>
                @else
                    @if ($chosen !== null)
                        <p class="calc-screen-product"><a href="{{ $chosen['url'] }}" wire:navigate.hover>{{ $chosen['name'] }}</a></p>
                    @endif
                    <x-store.calculator-drawing :width-mm="$window['widthMm']" :height-mm="$window['heightMm']" :billed-width-mm="$window['billedWidthMm']" :billed-height-mm="$window['billedHeightMm']"
                        :width-label="__('store.calculator_page.cm', ['value' => intdiv($window['widthMm'], 10)])" :height-label="__('store.calculator_page.cm', ['value' => intdiv($window['heightMm'], 10)])"
                        :label="__('store.calculator_page.drawing_label', ['entered' => $window['entered'], 'billed' => $window['billed']])" />

                    <ol class="calc-tape" data-calculator-tape>
                        <li class="calc-tape-line">
                            <span class="calc-tape-sign" aria-hidden="true"></span>
                            <span class="calc-tape-text">{{ $window['rounded'] ? __('store.calculator_page.tape_rounded', ['entered' => $window['entered'], 'billed' => $window['billed']]) : $window['entered'] }}</span>
                            <span class="calc-tape-amount">{{ $window['area'] }}</span>
                        </li>
                        <li class="calc-tape-line">
                            <span class="calc-tape-sign" aria-hidden="true">=</span>
                            <span class="calc-tape-text">{{ $current['model']['name'] ?? '' }} · {{ $window['baseRule'] }}</span>
                            <span class="calc-tape-amount">{{ $window['base'] }}</span>
                        </li>
                        @foreach ($window['options'] as $line)
                            @unless ($line['free'])
                                <li class="calc-tape-line">
                                    <span class="calc-tape-sign" aria-hidden="true">+</span>
                                    <span class="calc-tape-text">{{ $line['group'] }}: {{ $line['name'] }}@if ($line['rule'] !== '') · {{ $line['rule'] }}@endif</span>
                                    <span class="calc-tape-amount">{{ $line['amount'] }}</span>
                                </li>
                            @endunless
                        @endforeach
                        <li class="calc-tape-line calc-tape-sum">
                            <span class="calc-tape-sign" aria-hidden="true">=</span>
                            <span class="calc-tape-text">{{ __('store.prices_page.net') }}</span>
                            <span class="calc-tape-amount">{{ $window['net'] }}</span>
                        </li>
                        @if ($taxLine)
                            <li class="calc-tape-line">
                                <span class="calc-tape-sign" aria-hidden="true">+</span>
                                <span class="calc-tape-text">{{ __('store.prices_page.tax') }}</span>
                                <span class="calc-tape-amount">{{ $window['tax'] }}</span>
                            </li>
                        @endif
                        @if ($window['quantity'] > 1)
                            <li class="calc-tape-line">
                                <span class="calc-tape-sign" aria-hidden="true">×</span>
                                <span class="calc-tape-text">{{ __('store.calculator_page.tape_quantity', ['unit' => $window['gross'], 'count' => $window['quantity']]) }}</span>
                                <span class="calc-tape-amount">{{ __('store.calculator_page.tape_count', ['count' => $window['quantity']]) }}</span>
                            </li>
                        @endif
                    </ol>

                    <div class="calc-total" data-calculator-total>
                        <span class="type-label">{{ __('store.prices_page.gross') }}</span>
                        <strong class="calc-total-amount">{{ $window['totalGross'] }}</strong>
                    </div>

                    <p class="calc-shipping type-caption">
                        <x-store.icon name="truck" size="sm" />
                        <span>{{ $window['shippingFree'] ? __('store.calculator_page.shipping_free') : ($window['shippingShortfall'] !== null ? __('store.calculator_page.shipping_short', ['amount' => $window['shippingShortfall'], 'threshold' => $window['threshold']]) : '') }}</span>
                    </p>
                @endif
            </div>

            @if ($window !== null)
                <div class="calc-actions">
                    <x-store.button :href="$orderHref" size="lg" wire:click.prevent="order" class="calc-action-main" data-calculator-cta="order">{{ __('store.calculator_page.order') }}<x-store.icon name="arrow-right" size="sm" /></x-store.button>
                    <x-store.button variant="ghost-inverse" size="lg" wire:click="addToList" :disabled="count($windows) >= $maxWindows" data-calculator-cta="list"><x-store.icon name="plus" size="sm" />{{ __('store.calculator_page.add') }}</x-store.button>
                    <div class="calc-actions-small" x-data="copyText(@js($shareUrl))">
                        <button type="button" x-on:click="copy()" class="calc-text-action" data-calculator-cta="copy">
                            <x-store.icon name="link" size="sm" /><span x-text="copied ? @js(__('store.calculator_page.copied')) : (failed ? @js(__('store.calculator_page.copy_failed')) : @js(__('store.calculator_page.copy')))">{{ __('store.calculator_page.copy') }}</span>
                        </button>
                        @if ($whatsappUrl !== null)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener nofollow" class="calc-text-action" data-calculator-cta="whatsapp"><x-store.icon name="chat-bubble-left-right" size="sm" />{{ __('store.calculator_page.whatsapp') }}</a>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    </div>

    @if ($rows !== [])
        <section class="calc-list" aria-labelledby="calc-list-title" data-calculator-list>
            <div class="flex min-w-0 flex-wrap items-end justify-between gap-stack">
                <x-store.title-block :title="__('store.calculator_page.list_title')" :description="__('store.calculator_page.list_intro')" :level="2" id="calc-list-title" />
                <button type="button" wire:click="clearList" class="calc-text-action calc-text-action-light">{{ __('store.calculator_page.list_clear') }}</button>
            </div>
            <div class="relative min-w-0 overflow-x-auto bg-surface" tabindex="0" role="group" aria-label="{{ __('store.calculator_page.list_title') }}">
                <table class="data-table calc-list-table calc-examples">
                    <caption class="sr-only">{{ __('store.calculator_page.list_title') }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('store.calculator_page.list_window') }}</th>
                            <th scope="col">{{ __('store.calculator_page.list_size') }}</th>
                            <th scope="col">{{ __('store.calculator_page.list_mounting') }}</th>
                            <th scope="col" class="text-end">{{ __('store.quantity') }}</th>
                            <th scope="col" class="text-end">{{ __('store.prices_page.gross') }}</th>
                            <th scope="col"><span class="sr-only">{{ __('store.calculator_page.list_actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr wire:key="calc-row-{{ $row['index'] }}">
                                <th scope="row"><span class="calc-list-number">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }}</span> {{ $row['name'] }}</th>
                                @if ($row['window'] === null)
                                    <td colspan="4">{{ __('store.calculator_page.list_gone') }}</td>
                                @else
                                    <td class="whitespace-nowrap">{{ $row['window']['entered'] }}</td>
                                    <td>{{ $row['window']['mountingName'] ?? '-' }}</td>
                                    <td class="text-end tabular-nums">{{ $row['window']['quantity'] }}</td>
                                    <td class="text-end tabular-nums whitespace-nowrap">{{ $row['window']['totalGross'] }}</td>
                                @endif
                                <td class="calc-list-actions">
                                    @if ($row['window'] !== null)
                                        <a href="{{ $row['url'] }}" wire:click.prevent="order({{ $row['index'] }})" class="calc-text-action calc-text-action-light">{{ __('store.calculator_page.list_order') }}</a>
                                    @endif
                                    <button type="button" wire:click="removeFromList({{ $row['index'] }})" class="calc-text-action calc-text-action-light">{{ __('store.calculator_page.list_remove') }}</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($list !== null)
                <div class="calc-list-total" data-calculator-list-total>
                    <p><span class="type-label">{{ __('store.calculator_page.list_total') }}</span> <strong class="type-price-lg tabular-nums">{{ $list['total'] }}</strong></p>
                    <p class="type-caption">{{ $list['shipping']['free'] ? __('store.calculator_page.shipping_free') : ($list['shipping']['shortfall'] !== null ? __('store.calculator_page.shipping_short', ['amount' => $list['shipping']['shortfall'], 'threshold' => $list['shipping']['threshold']]) : '') }}</p>
                </div>
            @endif
            @if (count($windows) >= $maxWindows)
                <p class="type-caption">{{ __('store.calculator_page.list_full', ['max' => $maxWindows]) }}</p>
            @endif
        </section>
    @endif
</div>
