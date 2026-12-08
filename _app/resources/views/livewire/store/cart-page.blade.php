<div @class(['flex min-w-0 flex-col gap-group', 'pb-buy-bar lg:pb-0' => $this->count > 0]) x-data="cartFocus" x-on:cart-updated.window="afterChange()" x-on:cart-coupon-changed.window="afterCoupon()" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}">
    @if ($cappedByMerge > 0)
        <x-store.alert data-merge-capped>{{ __('checkout_flow.merge_capped', ['count' => $cappedByMerge]) }}</x-store.alert>
    @endif

    @if ($groupChanged)
        <x-store.alert data-group-changed>{{ __('customer_identity.group_changed') }}</x-store.alert>
    @endif
    @if ($removedName !== null)
        <x-store.cart-removed :name="$removedName" />
    @endif
    @php $lines = $this->lines(); @endphp
    @if ($this->count === 0)
        <x-store.empty-state :title="__('ds2_pages.empty_title.cart')" :description="__('store.cart.empty')">
            <x-store.empty-cart-actions />
        </x-store.empty-state>
    @else
        @php $issues = $this->hasIssues(); @endphp
        @php $discounted = $this->discountedSubtotal(); @endphp
        @php $payable = $discounted ?? $this->subtotal(); @endphp
        @php $checkoutUrl = app(\App\Services\Routing\StorePages::class)->url('checkout'); @endphp
        @php $suggestRooms = $this->roomNamesShown(); @endphp
        <div class="grid grid-cols-1 gap-group lg:grid-cols-3 lg:items-start">
            <div class="flex min-w-0 flex-col gap-stack lg:col-span-2">
                @php $shared = array_values(array_map(static fn (array $line): array => ['name' => trim($line['name'].' · '.$line['size'], ' ·'), 'url' => $line['keepUrl']], array_filter($lines, static fn (array $line): bool => $line['keepUrl'] !== null))); @endphp
                @if ($shared !== [] && app(\App\Settings\CartSettings::class)->share_enabled)
                    <x-store.button variant="link" class="self-start" x-data="shareCart({{ \Illuminate\Support\Js::from($shared) }}, {{ \Illuminate\Support\Js::from(__('saved.share_title')) }}, {{ \Illuminate\Support\Js::from(__('saved.copied')) }})" x-on:click="share()" wire:key="share-{{ md5(json_encode($shared)) }}" data-share-cart>{{ __('saved.share') }}</x-store.button>
                @endif
                <ul role="list" class="flex min-w-0 flex-col gap-stack">
                    @foreach ($lines as $line)
                        @php $roomField = $suggestRooms && ! $line['service']; @endphp
                        @php
                            $lineName = trim($line['name'].' · '.$line['size'], ' ·');
                            $lineIssues = $line['issue'] === null ? [] : [['message' => $line['issue'], 'url' => $line['fixUrl']]];
                        @endphp
                        <li class="min-w-0" wire:key="cart-line-{{ $line['id'] }}">
                            <x-store.cart-line variant="full" :name="$line['name']" :picture="$line['service'] ? null : ($line['picture'] ?? $line['colour'] ?? false)"
                                :meta="[$line['service'] ? __('store.cart.service') : null, $line['size']]" :choices="$line['choices']"
                                :unit-price="$line['unit'].($line['dealer'] ? ' · '.__('store.cart.dealer_price') : '')" :total="$line['line']"
                                :issues="$lineIssues">
                                <x-slot:notice>
                                    @include('store.checkout.line-notes', ['line' => $line, 'showRoom' => ! $roomField])
                                    @if ($roomField)
                                        <x-store.field name="room-{{ $line['id'] }}" :label="__('store.cart.room')" :error="$errors->first('room-'.$line['id']) ?: null" class="max-w-xs">
                                            <x-store.input name="room-{{ $line['id'] }}" value="{{ $line['room'] }}" maxlength="120" list="room-suggestions" autocomplete="off" enterkeyhint="done" wire:change="nameRoom({{ $line['id'] }}, $event.target.value)" :error="$errors->first('room-'.$line['id']) ?: null" />
                                        </x-store.field>
                                    @endif
                                </x-slot:notice>
                                <x-slot:quantity>
                                    @if ($line['service'])
                                        <p class="type-data" data-service-quantity>{{ __('store.quantity') }}: {{ $line['quantity'] }}</p>
                                    @else
                                        <x-store.quantity :compact="true" :item-name="$line['name']" :quantity="$line['quantity']" :decrease-action="'setQuantity('.$line['id'].', '.($line['quantity'] - 1).')'" :increase-action="'setQuantity('.$line['id'].', '.($line['quantity'] + 1).')'" :set-action="'setQuantity('.$line['id'].', :value)'" wire:key="qty-{{ $line['id'] }}" wire:loading.attr="aria-busy" wire:target="setQuantity" />
                                    @endif
                                </x-slot:quantity>
                                <x-slot:actions>
                                    @if ($line['editUrl'])
                                        <x-store.link :standalone="true" class="type-body text-text-strong underline" :href="$line['editUrl']" data-edit-line>{{ __('checkout_flow.edit_line') }}<span class="sr-only">: {{ $lineName }}</span></x-store.link>
                                    @endif
                                    @if ($line['copyUrl'])
                                        <x-store.link :standalone="true" class="type-body text-text-strong underline" :href="$line['copyUrl']" data-copy-line>{{ __('store.cart.copy') }}<span class="sr-only">: {{ $lineName }}</span></x-store.link>
                                    @endif
                                    @if ($line['keepUrl'] !== null && app(\App\Settings\CartSettings::class)->saved_list_enabled)
                                        <x-store.button variant="link" x-data="keepCartLine({{ \Illuminate\Support\Js::from($lineName) }}, {{ \Illuminate\Support\Js::from($line['keepUrl']) }}, {{ \Illuminate\Support\Js::from(__('saved.saved')) }}, {{ $line['id'] }})" x-on:click="later()" data-keep-line>{{ __('saved.later') }}<span class="sr-only">: {{ $line['name'] }}</span></x-store.button>
                                    @endif
                                    @if ($line['service'])
                                        <x-store.button variant="link" wire:click="setQuantity({{ $line['id'] }}, 0)">{{ __('store.cart.remove_service') }}<span class="sr-only">: {{ $line['name'] }}</span></x-store.button>
                                    @else
                                        <x-store.button variant="link" wire:click="setQuantity({{ $line['id'] }}, 0)" data-remove-line>{{ __('store.cart.remove') }}<span class="sr-only">: {{ $line['name'] }}</span></x-store.button>
                                    @endif
                                </x-slot:actions>
                            </x-store.cart-line>
                        </li>
                    @endforeach
                </ul>
                @include('store.checkout.exempt-notice', ['lines' => $lines])
                @if ($suggestRooms && $this->roomSuggestions() !== [])
                    <datalist id="room-suggestions">
                        @foreach ($this->roomSuggestions() as $suggestion)
                            <option value="{{ $suggestion }}"></option>
                        @endforeach
                    </datalist>
                @endif
                @php $bar = $this->shippingBar(); @endphp
                @if ($bar)
                    <x-store.free-shipping-progress :threshold-minor="$bar['thresholdMinor']" :current-minor="$bar['currentMinor']" :currency="$bar['currency']" class="border border-border p-card" />
                @endif
                @if ($this->couponFieldShown())
                    <x-store.coupon-field :collapsed="true" data-cart-coupon name="couponInput" model="couponInput" submit="applyCartCoupon" remove="removeCartCoupon" :state="$appliedCoupon !== null ? 'applied' : ($errors->has('couponInput') ? 'invalid' : 'idle')" :code="$appliedCoupon" :error="$errors->first('couponInput') ?: null" />
                @endif
                <x-store.field name="cart-note" :label="__('store.cart.note')" :error="$errors->first('note') ?: null" class="max-w-xl">
                    <x-store.input name="cart-note" wire:model="note" wire:change="saveNote" enterkeyhint="done" :error="$errors->first('note') ?: null" />
                </x-store.field>
            </div>
            <div class="checkout-summary min-w-0">
                <x-store.order-summary :title="__('store.checkout.summary')" wire:loading.attr="aria-busy" wire:target="setQuantity,applyCartCoupon,removeCartCoupon,undoRemoval">
                    <x-slot:items>
                        @php
                            $vat = $this->vatSummary();
                            $subtotalRows = [['label' => __('store.cart.subtotal'), 'value' => $this->subtotal(), 'total' => $discounted === null && $vat === null]];
                            $totalRows = [['label' => __('store.cart.total'), 'value' => $discounted, 'total' => $vat === null, 'data' => 'cart-total']];
                            $vatRows = $vat === null ? [] : [['label' => __('store.tax.vat_row'), 'value' => $vat['vat'], 'data' => 'cart-vat'], ['label' => __('store.tax.total_with_vat'), 'value' => $vat['total'], 'total' => true, 'data' => 'cart-total-with-vat']];
                        @endphp
                        <x-store.summary-list aria-live="polite" :rows="$subtotalRows" />
                        <x-store.discount-rows :rows="$this->discountRows()" />
                        @if ($discounted !== null)
                            <x-store.summary-list aria-live="polite" :rows="$totalRows" />
                        @endif
                        @if ($vatRows !== [])
                            <x-store.summary-list aria-live="polite" :rows="$vatRows" />
                        @endif
                    </x-slot:items>
                    <x-slot:notes>
                        @php $taxLabel = $this->taxLabel(); @endphp
                        @php $currencyNotice = $this->currencyNotice(); @endphp
                        @php $delivery = $this->deliveryRange(); @endphp
                        @if ($taxLabel)
                            <p class="type-caption" data-tax-label>{{ $taxLabel }}</p>
                        @endif
                        @if ($currencyNotice)
                            <p class="type-caption" data-currency-notice>{{ $currencyNotice }}</p>
                        @endif
                        @if ($delivery)
                            <x-store.delivery-estimate :earliest="$delivery['earliest']" :latest="$delivery['latest']" :date-text="app(\App\Services\Production\DeliveryDateEstimator::class)->label($delivery, app()->getLocale())" />
                        @endif
                        @if ($this->hasMeasuredLines())
                            <x-store.measure-responsibility />
                        @endif
                    </x-slot:notes>
                    <x-slot:footer>
                        @if ($issues)
                            <p id="cart-issues-hint" role="alert" class="type-body text-danger">{{ __('store.cart.fix_before_checkout') }}</p>
                            <x-store.button type="button" variant="primary" size="lg" class="w-full" x-on:click="showFirstIssue()" aria-describedby="cart-issues-hint" data-cart-blocked data-summary-cta>{{ __('store.checkout.title') }}</x-store.button>
                        @else
                            <x-store.button variant="primary" size="lg" class="w-full" :href="$checkoutUrl" data-summary-cta>{{ __('store.checkout.title') }}</x-store.button>
                        @endif
                        @if ($this->whatsAppAvailable())
                            <x-store.button type="button" variant="secondary" class="w-full" wire:click="orderViaWhatsApp">{{ __('product_extras.whatsapp_order') }}</x-store.button>
                        @endif
                    </x-slot:footer>
                </x-store.order-summary>
            </div>
        </div>
        <x-store.offer-list :offers="$this->offers()" placement="cart" />
        <x-store.bottom-bar :label="__('ds2_checkout.bar.cart')" data-bar-twin="[data-summary-cta]" data-cart-bar>
            <p class="type-caption">{{ $discounted === null ? __('store.cart.subtotal') : __('store.cart.total') }}</p>
            <p class="type-price-lg" data-cart-bar-total>{{ $payable }}</p>
            <x-slot:actions>
                @if ($issues)
                    <x-store.button type="button" variant="primary" size="lg" x-on:click="showFirstIssue()" aria-describedby="cart-issues-hint">{{ __('store.checkout.title') }}</x-store.button>
                @else
                    <x-store.button variant="primary" size="lg" :href="$checkoutUrl">{{ __('store.checkout.title') }}</x-store.button>
                @endif
            </x-slot:actions>
        </x-store.bottom-bar>
    @endif
</div>
