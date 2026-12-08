<div @class(['flex min-w-0 flex-col gap-group', 'pb-buy-bar lg:pb-0' => $this->count > 0]) x-data="checkoutSession" x-on:session-expired.window="expire" x-on:cart-coupon-changed.window="afterCoupon()" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}">
    <template x-if="expired">
        <x-store.session-expired-panel :restore-url="app(\App\Services\Routing\StorePages::class)->url('checkout')" :sign-in-url="auth()->check() ? null : app(\App\Services\Routing\CustomerPanelPaths::class)->signIn()" />
    </template>
    @if ($groupChanged)
        <x-store.alert data-group-changed>{{ __('customer_identity.group_changed') }}</x-store.alert>
    @endif
    @if ($this->count === 0)
        <x-store.empty-state :title="__('ds2_pages.empty_title.checkout')" :description="__('store.checkout.empty')" :level="2">
            <x-store.empty-cart-actions />
        </x-store.empty-state>
    @else
        @php $calculated = $this->calculatedTotals(); @endphp
        @php $totals = $this->totals(); @endphp
        @php $subtotal = $this->subtotal(); @endphp
        @php $payable = $calculated['total'] ?? $totals['total'] ?? $subtotal; @endphp
        @php $blocked = $this->blockedField(); @endphp
        @php $fieldError = static fn (string $field): ?string => $errors->first($field) ?: ($blocked === $field ? $formError : null); @endphp
        @php $box = 'border border-border p-panel'; @endphp
        @php $continueLabels = [1 => __('ds2_checkout.continue_to.delivery'), 2 => __('ds2_checkout.continue_to.payment'), 3 => __('ds2_checkout.continue_to.consent'), 4 => __('ds2_checkout.continue_to.summary')]; @endphp
        <div class="grid grid-cols-1 gap-group lg:grid-cols-3 lg:items-start">
            {{-- The summary comes first on a phone, folded with the amount in view; on a wide screen it stands beside the form and stays in sight. --}}
            <div class="checkout-summary min-w-0 lg:col-start-3 lg:row-start-1">
                @php
                    $summaryRows = $totals === null ? [] : array_values(array_filter([
                        $totals['services'] === null ? null : ['label' => __('store.checkout.services_included'), 'value' => $totals['services'], 'data' => 'services-total'],
                        ['label' => __('store.checkout.shipping'), 'value' => $totals['shipping']],
                        $totals['vat'] === null ? null : ['label' => $totals['vatIncluded'] ? __('store.checkout.vat_included') : __('store.checkout.vat'), 'value' => $totals['vat'], 'data' => 'vat-total'],
                    ]));
                    $subtotalRows = [['label' => __('store.cart.subtotal'), 'value' => $subtotal]];
                @endphp
                <x-store.order-summary :title="__('store.checkout.summary')" :collapsible="true" :keep-open="true" :total="$totals['total'] ?? $subtotal" :total-label="$totals === null ? __('store.cart.subtotal') : __('store.checkout.total')" :rows="$summaryRows"
                    x-data="summaryFold" wire:loading.attr="aria-busy" wire:target="shippingQuote,applyCoupon,removeCoupon">
                    <x-slot:items>
                        <ul role="list" class="flex min-w-0 flex-col divide-y divide-border">
                            @foreach ($this->lines() as $line)
                                <li class="min-w-0 py-action first:pt-0" wire:key="sum-{{ $line['id'] }}">
                                    @php
                                        $lineIssues = $line['issue'] === null ? [] : [['message' => $line['issue'], 'url' => $line['fixUrl']]];
                                    @endphp
                                    <x-store.cart-line variant="summary" :name="$line['name']" :picture="$line['picture'] ?? $line['colour'] ?? false"
                                        :meta="[$line['quantity'].' × '.$line['unit'].($line['dealer'] ? ' · '.__('store.cart.dealer_price') : ''), $line['size']]" :choices="$line['choices']" :total="$line['line']"
                                        :issues="$lineIssues">
                                        <x-slot:notice>
                                            @include('store.checkout.line-notes', ['line' => $line, 'showChange' => false])
                                        </x-slot:notice>
                                    </x-store.cart-line>
                                </li>
                            @endforeach
                        </ul>
                        @include('store.checkout.exempt-notice', ['lines' => $this->lines()])
                        @if ($totals !== null)
                            <x-store.summary-list :rows="$subtotalRows" />
                        @endif
                        <x-store.discount-rows :rows="$this->discountRows()" />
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
                        @if ($importNotice = $this->importChargesNotice())
                            <p class="type-body" data-import-charges>{{ $importNotice }}</p>
                        @endif
                        @if ($delivery)
                            <x-store.delivery-estimate :earliest="$delivery['earliest']" :latest="$delivery['latest']" :date-text="app(\App\Services\Production\DeliveryDateEstimator::class)->label($delivery, app()->getLocale())" />
                        @endif
                        @if ($exceeded = $this->deliveryLimitExceeded())
                            <x-store.alert variant="danger" data-delivery-limit-warning>{{ __('store.checkout.delivery_exceeds', ['days' => $exceeded]) }}</x-store.alert>
                        @endif
                    </x-slot:notes>
                </x-store.order-summary>
            </div>
            <form id="checkout-form" wire:submit="submit" class="flex min-w-0 flex-col gap-form-section lg:col-span-2 lg:col-start-1 lg:row-start-1" novalidate>
                <x-store.error-summary />
                <p class="type-caption">{{ __('ds2_checkout.required_note') }}</p>
                @if ($priceChanges !== [])
                    <x-store.alert variant="warning" data-price-changes>
                        <p class="type-card-title">{{ __('store.checkout.prices_changed_title') }}</p>
                        <ul class="mt-title-desc flex flex-col gap-list-item">
                            @foreach ($priceChanges as $change)
                                <li class="break-words">{{ __('store.checkout.prices_changed_line', ['name' => $change['name'], 'old' => $change['old'], 'new' => $change['new']]) }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-title-desc">{{ __('store.checkout.prices_changed_confirm_hint') }}</p>
                    </x-store.alert>
                @endif
                @if ($totalChange !== null)
                    <x-store.alert variant="warning" data-total-change>
                        <p class="type-card-title">{{ __('checkout_flow.total_changed_title') }}</p>
                        <p class="mt-title-desc">{{ __('checkout_flow.total_changed_line', $totalChange) }}</p>
                        <p class="mt-title-desc">{{ __('store.checkout.prices_changed_confirm_hint') }}</p>
                    </x-store.alert>
                @endif
                @if ($formError)
                    <x-store.alert variant="danger" tabindex="-1" data-form-error>
                        <div class="flex flex-col items-start gap-action">
                            <p class="min-w-0 break-words">{{ $formError }}</p>
                            @if ($blocked !== null)
                                <x-store.link :href="'#'.$blocked" :standalone="true" class="underline">{{ __('ds2_checkout.go_to_field') }}</x-store.link>
                            @endif
                            @if ($serviceBlocked)
                                <x-store.button type="button" variant="secondary" wire:click="removeServiceLines" data-remove-services>{{ __('service_visits.remove_services') }}</x-store.button>
                            @endif
                        </div>
                    </x-store.alert>
                @endif
                @if (session('services-removed'))
                    <x-store.alert>{{ __('service_visits.services_removed') }}</x-store.alert>
                @endif
                @if ($lineProblems !== [])
                    <x-store.alert variant="danger" data-line-problems>
                        <ul role="list" class="flex flex-col gap-action">
                            @foreach ($lineProblems as $problem)
                                <li class="min-w-0 break-words"><span class="type-label">{{ $problem['name'] }}</span>: {{ $problem['message'] }} <x-store.link class="underline" :standalone="true" :href="$problem['url']">{{ __('store.cart.fix') }}</x-store.link></li>
                            @endforeach
                        </ul>
                    </x-store.alert>
                @endif

                <x-store.checkout-stage :number="1" :title="__('checkout_flow.stages.address')" :open="$this->stageOpen(1)" :done="$stage > 1" :summary="$stage > 1 ? $this->stageSummary(1) : []" :continue-label="$continueLabels[1]">
                <x-store.fieldset :legend="__('store.checkout.contact')" legend-class="type-section-title px-2" :class="$box">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-store.field name="firstName" :label="__('store.checkout.first_name')" :error="$errors->first('firstName') ?: null" required>
                            <x-store.input name="firstName" wire:model="firstName" autocomplete="given-name" enterkeyhint="next" :error="$errors->first('firstName') ?: null" />
                        </x-store.field>
                        <x-store.field name="lastName" :label="__('store.checkout.last_name')" :error="$errors->first('lastName') ?: null" required>
                            <x-store.input name="lastName" wire:model="lastName" autocomplete="family-name" enterkeyhint="next" :error="$errors->first('lastName') ?: null" />
                        </x-store.field>
                        <x-store.field name="email" :label="__('store.checkout.email')" :error="$errors->first('email') ?: null" required>
                            <x-store.input name="email" type="email" wire:model.blur="email" inputmode="email" autocomplete="email" enterkeyhint="next" :error="$errors->first('email') ?: null" />
                        </x-store.field>
                        <x-store.field name="phone" :label="__('store.checkout.phone')" :hint="__('ds2_checkout.phone_hint')" :error="$fieldError('phone')" required>
                            <x-store.input name="phone" type="tel" wire:model.blur="phone" inputmode="tel" autocomplete="tel" enterkeyhint="next" :hint="__('ds2_checkout.phone_hint')" :error="$fieldError('phone')" />
                        </x-store.field>
                    </div>
                </x-store.fieldset>

                <x-store.fieldset :legend="__('store.checkout.address')" legend-class="type-section-title px-2" :class="$box">
                    @php $saved = $this->savedAddresses(); @endphp
                    @if ($saved !== [])
                        <x-store.field name="savedAddress" :label="__('store.checkout.saved_address')">
                            <x-store.select name="savedAddress" wire:model.live="savedAddress" :selected="$savedAddress">
                                <option value="">{{ __('store.checkout.new_address') }}</option>
                                @foreach ($saved as $publicId => $label)
                                    <option value="{{ $publicId }}" @selected($publicId === $savedAddress)>{{ $label }}</option>
                                @endforeach
                            </x-store.select>
                        </x-store.field>
                    @endif
                    @php $countries = $this->countries(); @endphp
                    @if ($countries !== [])
                        <x-store.field name="countryCode" :label="__('product_extras.region.country')" :error="$errors->first('countryCode') ?: null" required>
                            <x-store.select name="countryCode" wire:model.live="countryCode" autocomplete="country" :error="$errors->first('countryCode') ?: null" :selected="$countryCode">
                                @foreach ($countries as $code => $name)
                                    <option value="{{ $code }}" @selected($code === $countryCode)>{{ $name }}</option>
                                @endforeach
                            </x-store.select>
                        </x-store.field>
                    @endif
                    @if ($countries === [] && $errors->has('countryCode'))
                        <div id="countryCode" tabindex="-1" class="min-w-0">
                            <x-store.unserved-country-contact :channels="$this->contactChannels()" :message="$errors->first('countryCode')" />
                        </div>
                    @elseif ($errors->has('countryCode'))
                        <x-store.unserved-country-contact :channels="$this->contactChannels()" />
                    @endif
                    @if ($closedRegion = $this->closedRegionNotice())
                        <x-store.alert variant="warning" data-closed-region>{{ $closedRegion }}</x-store.alert>
                    @endif
                    @if ($regionNotice)
                        <x-store.alert variant="warning" data-region-notice>
                            <div class="flex flex-col gap-action">
                                <p>{{ $regionNotice }}</p>
                                <x-store.checkbox name="regionConfirmed" id="regionConfirmed" align="start" :label="__('product_extras.region.confirm')" wire:model="regionConfirmed" :error="$fieldError('regionConfirmed')" />
                            </div>
                        </x-store.alert>
                    @endif
                    @if ($this->isDomestic())
                    @include('store.checkout.place-search', ['box' => 'deliveryPlace'])
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-store.field name="provinceId" :label="__('store.checkout.province')" :error="$errors->first('provinceId') ?: null" required>
                            <x-store.select name="provinceId" wire:model.live="provinceId" autocomplete="address-level1" :error="$errors->first('provinceId') ?: null" :selected="$provinceId">
                                <option value="">{{ __('store.checkout.choose') }}</option>
                                @foreach ($this->provinces() as $id => $name)
                                    <option value="{{ $id }}" @selected((string) $id === $provinceId)>{{ $name }}</option>
                                @endforeach
                            </x-store.select>
                        </x-store.field>
                        <x-store.field name="districtId" :label="__('store.checkout.district')" :error="$errors->first('districtId') ?: null" required>
                            <x-store.select name="districtId" wire:model="districtId" autocomplete="address-level2" :error="$errors->first('districtId') ?: null" :selected="$districtId">
                                <option value="">{{ __('store.checkout.choose') }}</option>
                                @foreach ($this->districts($provinceId) as $id => $name)
                                    <option value="{{ $id }}" @selected((string) $id === $districtId)>{{ $name }}</option>
                                @endforeach
                            </x-store.select>
                        </x-store.field>
                    </div>
                    @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-store.field name="foreignProvince" :label="__('store.checkout.province')" :error="$errors->first('foreignProvince') ?: null" required>
                            <x-store.input name="foreignProvince" wire:model="foreignProvince" autocomplete="address-level1" :error="$errors->first('foreignProvince') ?: null" />
                        </x-store.field>
                        <x-store.field name="foreignDistrict" :label="__('store.checkout.district')" :error="$errors->first('foreignDistrict') ?: null" required>
                            <x-store.input name="foreignDistrict" wire:model="foreignDistrict" autocomplete="address-level2" :error="$errors->first('foreignDistrict') ?: null" />
                        </x-store.field>
                    </div>
                    @endif
                    @if ($this->isDomestic())
                        <x-store.field name="neighbourhood" :label="__('checkout_flow.neighbourhood')" :error="$errors->first('neighbourhood') ?: null" class="sm:max-w-md">
                            <x-store.input name="neighbourhood" wire:model="neighbourhood" autocomplete="address-level3" enterkeyhint="next" :error="$errors->first('neighbourhood') ?: null" />
                        </x-store.field>
                    @endif
                    <x-store.field name="addressLine" :label="__('store.checkout.address_line')" :error="$errors->first('addressLine') ?: null" required>
                        <x-store.input name="addressLine" wire:model.blur="addressLine" autocomplete="street-address" enterkeyhint="next" :error="$errors->first('addressLine') ?: null" />
                    </x-store.field>
                    <x-store.field name="postalCode" :optional="true" :label="__('store.checkout.postal_code')" :error="$errors->first('postalCode') ?: null" class="sm:max-w-xs">
                        <x-store.input name="postalCode" wire:model="postalCode" autocomplete="postal-code" :inputmode="$this->isDomestic() ? 'numeric' : 'text'" enterkeyhint="next" :error="$errors->first('postalCode') ?: null" />
                    </x-store.field>
                    @auth
                        @if ($savedAddress === '' && $this->isDomestic())
                            <x-store.checkbox name="saveToBook" :label="__('store.checkout.save_address')" wire:model="saveToBook" />
                        @endif
                    @endauth
                </x-store.fieldset>

                <x-store.fieldset :legend="__('store.checkout.billing')" legend-class="type-section-title px-2" :class="$box">
                    <x-store.checkbox name="billingSame" align="start" :label="__('store.checkout.billing_same')" wire:model.live="billingSame" />
                    <x-store.fieldset :legend="__('store.checkout.billing')" legend-hidden name="billingType" :error="$errors->first('billingType') ?: null" gap="gap-0">
                        <div class="flex flex-wrap gap-x-6">
                            <x-store.radio name="billingType" value="individual" :label="__('store.checkout.billing_individual')" wire:model.live="billingType" :invalid="$errors->has('billingType')" />
                            <x-store.radio name="billingType" value="corporate" :label="__('store.checkout.billing_corporate')" wire:model.live="billingType" :invalid="$errors->has('billingType')" />
                        </div>
                    </x-store.fieldset>
                    @if ($billingType === 'corporate')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-store.field name="billingCompany" :label="__('store.checkout.company')" :error="$errors->first('billingCompany') ?: null" required class="sm:col-span-2">
                                <x-store.input name="billingCompany" wire:model="billingCompany" autocomplete="organization" :error="$errors->first('billingCompany') ?: null" />
                            </x-store.field>
                            <x-store.field name="billingTaxOffice" :label="__('store.checkout.tax_office')" :error="$errors->first('billingTaxOffice') ?: null" :required="$this->isDomestic()">
                                <x-store.input name="billingTaxOffice" wire:model="billingTaxOffice" :error="$errors->first('billingTaxOffice') ?: null" />
                            </x-store.field>
                            <x-store.field name="billingTaxNumber" :label="__('store.checkout.tax_number')" :error="$errors->first('billingTaxNumber') ?: null" required>
                                <x-store.input name="billingTaxNumber" :inputmode="$this->isDomestic() ? 'numeric' : 'text'" wire:model="billingTaxNumber" :error="$errors->first('billingTaxNumber') ?: null" />
                            </x-store.field>
                        </div>
                    @endif
                    @unless ($billingSame)
                        @if ($this->isDomestic())
                        @include('store.checkout.place-search', ['box' => 'billingPlace'])
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-store.field name="billingProvinceId" :label="__('store.checkout.province')" :error="$errors->first('billingProvinceId') ?: null" required>
                            <x-store.select name="billingProvinceId" wire:model.live="billingProvinceId" autocomplete="address-level1" :error="$errors->first('billingProvinceId') ?: null" :selected="$billingProvinceId">
                                <option value="">{{ __('store.checkout.choose') }}</option>
                                @foreach ($this->provinces() as $id => $name)
                                    <option value="{{ $id }}" @selected((string) $id === $billingProvinceId)>{{ $name }}</option>
                                @endforeach
                            </x-store.select>
                            </x-store.field>
                            <x-store.field name="billingDistrictId" :label="__('store.checkout.district')" :error="$errors->first('billingDistrictId') ?: null" required>
                            <x-store.select name="billingDistrictId" wire:model="billingDistrictId" autocomplete="address-level2" :error="$errors->first('billingDistrictId') ?: null" :selected="$billingDistrictId">
                                <option value="">{{ __('store.checkout.choose') }}</option>
                                @foreach ($this->districts($billingProvinceId) as $id => $name)
                                    <option value="{{ $id }}" @selected((string) $id === $billingDistrictId)>{{ $name }}</option>
                                @endforeach
                            </x-store.select>
                            </x-store.field>
                        </div>
                        @else
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-store.field name="billingProvince" :label="__('store.checkout.province')" :error="$errors->first('billingProvince') ?: null" required>
                                <x-store.input name="billingProvince" wire:model="billingProvince" autocomplete="address-level1" :error="$errors->first('billingProvince') ?: null" />
                            </x-store.field>
                            <x-store.field name="billingDistrict" :label="__('store.checkout.district')" :error="$errors->first('billingDistrict') ?: null" required>
                                <x-store.input name="billingDistrict" wire:model="billingDistrict" autocomplete="address-level2" :error="$errors->first('billingDistrict') ?: null" />
                            </x-store.field>
                        </div>
                        @endif
                        <x-store.field name="billingAddressLine" :label="__('store.checkout.address_line')" :error="$errors->first('billingAddressLine') ?: null" required>
                            <x-store.input name="billingAddressLine" wire:model="billingAddressLine" autocomplete="street-address" :error="$errors->first('billingAddressLine') ?: null" />
                        </x-store.field>
                        <x-store.field name="billingPostalCode" :optional="true" :label="__('store.checkout.postal_code')" :error="$errors->first('billingPostalCode') ?: null" class="sm:max-w-xs">
                            <x-store.input name="billingPostalCode" wire:model="billingPostalCode" autocomplete="postal-code" :inputmode="$this->isDomestic() ? 'numeric' : 'text'" enterkeyhint="next" :error="$errors->first('billingPostalCode') ?: null" />
                        </x-store.field>
                    @endunless
                </x-store.fieldset>
                </x-store.checkout-stage>

                <x-store.checkout-stage :number="2" :title="__('checkout_flow.stages.delivery')" :open="$this->stageOpen(2)" :done="$stage > 2" :summary="$stage > 2 ? $this->stageSummary(2) : []" :continue-label="$continueLabels[2]">
                @if (! $this->shippingIsSetUp() && ! $this->offersRequestedDate() && ! $this->offersVisitPreference())
                    <p class="type-body" data-no-delivery-choice>{{ __('ds2_checkout.no_delivery_choice') }}</p>
                @endif
                @if ($this->shippingIsSetUp())
                    <x-store.fieldset :legend="__('store.checkout.delivery')" legend-class="type-section-title px-2" :class="$box" gap="gap-action" name="shippingQuote" :error="$errors->first('shippingQuote') ?: null">
                        @forelse ($this->offers() as $offer)
                            <x-store.radio name="shippingQuote" :value="$offer->publicId" wire:model.live="shippingQuote" :label="$offer->carrierName.' — '.$this->offerPrice($offer).' — '.$this->offerArrival($offer)" :invalid="$errors->has('shippingQuote')" :aria-describedby="$errors->has('shippingQuote') ? 'shippingQuote-error' : null" />
                        @empty
                            <p role="alert" class="text-danger">{{ __('store.checkout.no_shipping') }}</p>
                            @if (($whatsapp = app(\App\Settings\ContactSettings::class)->whatsapp_e164) !== '')
                                <x-store.link class="tap inline-flex items-center underline" :href="app(\App\Services\Messaging\WhatsAppChatLink::class)->to($whatsapp)" rel="noopener" data-shipping-whatsapp>{{ __('storefront_states.shipping_whatsapp') }}</x-store.link>
                            @endif
                        @endforelse
                        @if ($bar = $this->freeShippingBar())
                            <x-store.free-shipping-progress :threshold-minor="$bar['thresholdMinor']" :current-minor="$bar['currentMinor']" :currency="$bar['currency']" />
                        @endif
                        @if ($freeShippingCondition = $this->freeShippingCondition())
                            <p class="type-caption" data-free-shipping-condition>{{ $freeShippingCondition }}</p>
                        @endif
                    </x-store.fieldset>
                @endif
                @if ($this->offersRequestedDate())
                    <x-store.field name="requestedDate" :label="__('store.checkout.requested_date')" :error="$fieldError('requestedDate')" class="sm:max-w-xs">
                        <x-store.input name="requestedDate" type="date" wire:model="requestedDate" :error="$fieldError('requestedDate')" />
                    </x-store.field>
                @endif
                @if ($this->offersVisitPreference())
                    <x-store.fieldset :legend="__('checkout_flow.visit_title')" :hint="__('checkout_flow.visit_hint')" legend-class="type-section-title px-2" :class="$box" gap="gap-action" data-visit-preference>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-store.field name="visitDate" :label="__('checkout_flow.visit_date')" :error="$errors->first('visitDate') ?: null" required>
                                <x-store.input name="visitDate" type="date" min="{{ $this->earliestVisitDate() }}" wire:model.blur="visitDate" :error="$errors->first('visitDate') ?: null" />
                            </x-store.field>
                            <x-store.field name="visitSlot" :label="__('store.appointment.slot')" :error="$errors->first('visitSlot') ?: null" required>
                                <x-store.select name="visitSlot" wire:model="visitSlot" :selected="$visitSlot" :error="$errors->first('visitSlot') ?: null">
                                    <option value="">{{ __('store.checkout.choose') }}</option>
                                    @foreach ($this->visitSlots() as $slot)
                                        <option value="{{ $slot }}" @selected($slot === $visitSlot)>{{ __('store.appointment.slots.'.$slot) }}</option>
                                    @endforeach
                                </x-store.select>
                            </x-store.field>
                        </div>
                    </x-store.fieldset>
                @endif
                </x-store.checkout-stage>

                <x-store.checkout-stage :number="3" :title="__('checkout_flow.stages.payment')" :open="$this->stageOpen(3)" :done="$stage > 3" :summary="$stage > 3 ? $this->stageSummary(3) : []" :continue-label="$continueLabels[3]">

                <x-store.fieldset :legend="__('store.checkout.payment')" legend-class="type-section-title px-2" :class="$box" gap="gap-action" name="paymentMethod" :error="$errors->first('paymentMethod') ?: null">
                    @if ($shownTotalMinor === 0)
                        <p data-zero-total>{{ __('checkout_flow.nothing_to_pay') }}</p>
                    @else
                    @forelse ($this->methods() as $value => $label)
                        <x-store.radio name="paymentMethod" :value="$value" :label="$label" wire:model.live="paymentMethod" :invalid="$errors->has('paymentMethod')" :aria-describedby="$errors->has('paymentMethod') ? 'paymentMethod-error' : null" />
                        {{-- Installments are offered only once the surcharge is accepted; until then the providers take one payment and the page says so (ADR-0204, MSF-24). --}}
                        @if (\App\Enums\PaymentMethod::tryFrom($value)?->isCard())
                            @if (config('payment_installments.accept_hosted_surcharge'))
                                <p class="type-caption" data-installment-hint>{{ __('store.checkout.installment_hint') }}</p>
                            @else
                                <p class="type-caption" data-single-payment-hint>{{ __('store.checkout.single_payment_hint') }}</p>
                            @endif
                        @endif
                        @if ($value === \App\Enums\PaymentMethod::BankTransfer->value)
                            <p class="type-caption">{{ trans_choice('store.checkout.bank_transfer_hint', app(\App\Settings\PaymentSettings::class)->bank_transfer_timeout_hours, ['hours' => app(\App\Settings\PaymentSettings::class)->bank_transfer_timeout_hours]) }}</p>
                        @endif
                    @empty
                        <p role="alert" class="text-danger">{{ __('store.checkout.no_methods') }}</p>
                    @endforelse
                    @endif
                    @if ($codNotice = $this->cashOnDeliveryNotice())
                        <p class="type-caption" data-cod-notice>{{ $codNotice }}</p>
                    @endif
                </x-store.fieldset>
                </x-store.checkout-stage>

                <x-store.checkout-stage :number="4" :title="__('checkout_flow.stages.consent')" :open="$this->stageOpen(4)" :done="$stage > 4" :summary="$stage > 4 ? $this->stageSummary(4) : []" :continue-label="$continueLabels[4]">
                <x-store.field name="note" :label="__('store.checkout.note')" :error="$errors->first('note') ?: null">
                    <x-store.input name="note" wire:model="note" enterkeyhint="next" :error="$errors->first('note') ?: null" />
                </x-store.field>
                <x-store.field name="directions" :label="__('checkout_flow.directions')" :error="$errors->first('directions') ?: null">
                    <x-store.input name="directions" wire:model="directions" :error="$errors->first('directions') ?: null" />
                </x-store.field>

                @unless ($this->isOpenInLocale())
                    <x-store.alert variant="danger">{{ $this->closedNotice() }}@if (app()->getLocale() !== app(\App\Services\Localization\Locales::class)->default()->code) <x-store.link :href="$this->closedNoticeUrl()" :hreflang="app(\App\Services\Localization\Locales::class)->default()->language_tag" :standalone="true" class="underline" data-closed-language-switch>{{ app(\App\Services\Localization\Locales::class)->defaultLanguageName(app()->getLocale()) }}</x-store.link>@endif</x-store.alert>
                @endunless

                @if ($lateLabel = $this->lateDeliveryConsentLabel())
                    <x-store.fieldset :legend="__('consumer_rights.late_delivery.title')" legend-class="type-section-title px-2" class="border border-danger p-panel" gap="gap-action" data-late-delivery-consent>
                        <x-store.checkbox name="acceptLateDelivery" id="acceptLateDelivery" align="start" :label="$lateLabel" wire:model="acceptLateDelivery" :error="$fieldError('acceptLateDelivery')" />
                    </x-store.fieldset>
                @endif

                @if ($earlyStartLabel = $this->serviceEarlyStartLabel())
                    <x-store.fieldset :legend="__('consumer_rights.service_early_start.title')" legend-class="type-section-title px-2" :class="$box" gap="gap-action" data-service-early-start>
                        <x-store.checkbox name="requestServiceEarlyStart" id="requestServiceEarlyStart" align="start" :label="$earlyStartLabel" wire:model="requestServiceEarlyStart" />
                    </x-store.fieldset>
                @endif

                @if ($this->legalDocuments() !== [])
                    @php $legalError = $errors->first('acceptedLegal') ?: ($blocked === 'acceptedLegal' ? $formError : null); @endphp
                    <x-store.fieldset :legend="__('store.legal.title')" legend-class="type-section-title px-2" :class="$box" gap="gap-action" name="acceptedLegal" :error="$legalError">
                        <p class="type-caption" data-legal-preview-state="{{ $legalPreview === [] ? 'pending' : 'ready' }}">{{ $legalPreview === [] ? __('checkout_legal.preview_hint') : __('checkout_legal.preview_ready') }}</p>
                        <x-store.button type="button" variant="secondary" wire:click="prepareLegalDocuments" class="w-full sm:w-auto sm:self-start">{{ __('checkout_legal.preview_button') }}</x-store.button>
                        @php $filledDocuments = collect($legalPreview)->keyBy('code'); @endphp
                        @foreach ($this->legalDocuments() as $document)
                            @php $filled = $filledDocuments->get($document['code']); @endphp
                            @if ($filled)
                                <details class="border border-border" data-legal-preview="{{ $filled->code }}" wire:key="legal-preview-{{ $filled->code }}" wire:ignore.self>
                                    <summary class="tap flex min-w-0 cursor-pointer items-center px-card underline break-words">{{ $filled->title }}</summary>
                                    <div role="region" aria-label="{{ $filled->title }}" tabindex="0" class="type-prose flex max-h-96 flex-col gap-paragraph overflow-y-auto border-t border-border p-card break-words">
                                        @foreach ($filled->paragraphs as $paragraph)
                                            <p class="whitespace-pre-line">{{ $paragraph }}</p>
                                        @endforeach
                                    </div>
                                </details>
                            @endif
                            @php $unticked = $legalError !== null && ! in_array($document['code'], $acceptedLegal, true); @endphp
                            <x-store.checkbox name="acceptedLegal" :value="$document['code']" align="start" :label="__('store.legal.accept', ['name' => __('store.legal.documents.'.$document['code'])])" wire:model="acceptedLegal" :disabled="$legalPreview === []" :invalid="$unticked" :aria-describedby="$unticked ? 'acceptedLegal-error' : null" />
                        @endforeach
                    </x-store.fieldset>
                @endif

                @if ($this->offersEmailConsent() || $this->offersSmsConsent())
                    <x-store.fieldset :legend="__('customer.profile.consent_title')" legend-class="type-section-title px-2" :class="$box" gap="gap-action">
                        <p class="type-caption" data-consent-text>{{ app(\App\Services\Messaging\ConsentTexts::class)->body(app()->getLocale()) }}</p>
                        @if ($this->offersEmailConsent())
                            <x-store.checkbox name="consentEmail" align="start" :label="__('store.consent.email')" wire:model.live="consentEmail" />
                        @endif
                        @if ($this->offersSmsConsent())
                            <x-store.checkbox name="consentSms" align="start" :label="__('store.consent.sms')" wire:model.live="consentSms" />
                        @endif
                        @unless ($this->offersSmsConsent())
                            <p class="type-caption" data-sms-needs-phone>{{ __('store.consent.sms_needs_phone') }}</p>
                        @endunless
                        @if ($this->offersWhatsAppConsent())
                            <x-store.checkbox name="consentWhatsapp" align="start" :label="__('store.consent.whatsapp')" wire:model.live="consentWhatsapp" />
                        @endif
                    </x-store.fieldset>
                @endif

                @if ($this->privacyNoticeLink())
                    <p class="type-caption" data-privacy-notice>{{ __('checkout_flow.privacy_read') }} <x-store.link :href="$this->privacyNoticeLink()['url']" :external="true" :standalone="true" class="underline">{{ $this->privacyNoticeLink()['label'] }}</x-store.link></p>
                @endif
                </x-store.checkout-stage>

                <x-store.checkout-stage :number="5" :title="__('checkout_flow.stages.summary')" :open="$this->stageOpen(5)">
                <x-store.coupon-field data-checkout-coupon :collapsed="true" name="coupon" model="coupon" apply="applyCoupon" remove="removeCoupon" :state="$errors->has('coupon') ? 'invalid' : ($couponNotice !== null && $coupon !== '' ? 'applied' : 'idle')" :code="$couponNotice === null ? null : \App\Services\Promotions\CouponCodeNormalizer::normalize($coupon)" :message="$couponNotice" :error="$errors->first('coupon') ?: null" />
                @if ($calculated !== null)
                    @php
                        $orderRows = array_values(array_filter([
                            $calculated['discount'] === null ? null : ['label' => __('checkout_flow.discount'), 'value' => '−'.$calculated['discount'], 'tone' => 'success', 'data' => 'discount-total'],
                            $calculated['vat'] === null ? null : ['label' => $calculated['vatIncluded'] ? __('store.checkout.vat_included') : __('store.checkout.vat'), 'value' => $calculated['vat'], 'data' => 'vat-total'],
                            ['label' => __('checkout_flow.order_total'), 'value' => $calculated['total'], 'total' => true],
                        ]));
                    @endphp
                    <x-store.summary-list class="border border-border p-panel" data-order-total aria-live="polite" :rows="$orderRows" />
                @else
                    @php $knownRows = [['label' => $totals === null ? __('store.cart.subtotal') : __('store.checkout.total'), 'value' => $totals['total'] ?? $subtotal, 'total' => true]]; @endphp
                    <div class="flex min-w-0 flex-col gap-title-desc border border-border p-panel" data-known-total>
                        <x-store.summary-list :rows="$knownRows" />
                        @if ($knownTax = $this->taxLabel())
                            <p class="type-caption">{{ $knownTax }}</p>
                        @endif
                    </div>
                @endif
                @php $orderLinks = array_filter([app(\App\Services\Legal\LegalPages::class)->link('return_policy', app()->getLocale()), app(\App\Services\Legal\LegalPages::class)->link('delivery_policy', app()->getLocale())]); @endphp
                @if ($orderLinks !== [])
                    <ul role="list" class="type-body flex flex-wrap gap-x-4" data-order-policy-links>
                        @foreach ($orderLinks as $policy)
                            <li class="min-w-0"><x-store.link :href="$policy['url']" :external="true" :standalone="true" class="underline">{{ $policy['label'] }}</x-store.link></li>
                        @endforeach
                    </ul>
                @endif
                @if ($this->asksMeasureConfirmation())
                    <div class="min-w-0" data-measure-confirmation>
                        <x-store.checkbox name="measurementsConfirmed" id="measurementsConfirmed" align="start" :label="$this->measureConfirmationText()" wire:model="measurementsConfirmed" :error="$errors->first('measurementsConfirmed') ?: null" />
                    </div>
                @endif
                <x-store.guarantee-notice :notice="app(\App\Services\Store\GuaranteeNotice::class)->for(app()->getLocale())" />
                <x-store.payment-marks :marks="app(\App\Services\Store\PaymentMarks::class)->for(app()->getLocale())" />
                <x-store.submit-button id="submit-order" target="submit" described-by="submit-notice" :busy-label="__('store.checkout.placing')" :slow-message="__('ds2_checkout.still_processing')">{{ $priceChanges !== [] || $totalChange !== null ? __('store.checkout.submit_confirm_prices') : __('checkout_legal.submit') }}</x-store.submit-button>
                <p id="submit-notice" class="type-caption">{{ __('checkout_legal.submit_notice') }}</p>
                </x-store.checkout-stage>
            </form>

        </div>
        <x-store.offer-list :offers="$this->upsellOffers()" placement="checkout" />
        <x-store.bottom-bar :label="__('ds2_checkout.bar.checkout')" data-bar-twin="[data-checkout-stage] [data-stage-continue], #submit-order" data-checkout-bar>
            <p class="type-caption">{{ $totals === null && $calculated === null ? __('store.cart.subtotal') : __('store.checkout.total') }}</p>
            <p class="type-price-lg" data-checkout-bar-total>{{ $payable }}</p>
            @if ($stage >= \App\Livewire\Store\CheckoutPage::STAGES)
                <p class="type-caption" role="status" wire:loading.delay.longest wire:target="submit" data-submit-slow>{{ __('ds2_checkout.still_processing') }}</p>
            @endif
            <x-slot:actions>
                @if ($stage < \App\Livewire\Store\CheckoutPage::STAGES)
                    <x-store.button type="button" variant="primary" wire:click="completeStage({{ $stage }})" data-focus-errors data-stage-continue>{{ $continueLabels[$stage] }}</x-store.button>
                @else
                    <x-store.button type="submit" variant="primary" size="lg" form="checkout-form" wire:loading.attr="aria-busy" wire:target="submit" aria-describedby="submit-notice">{{ $priceChanges !== [] || $totalChange !== null ? __('store.checkout.submit_confirm_prices') : __('checkout_legal.submit') }}</x-store.button>
                @endif
            </x-slot:actions>
        </x-store.bottom-bar>
    @endif
</div>
