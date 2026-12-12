@php
    $locale = app()->getLocale();
    $pricing = $this->pricing;
    $money = fn (int $net, ?int $entered = null): \App\ValueObjects\Money => $this->money($this->shown($net, $entered));
    $product = $this->product;
    $limits = $this->sizeLimits();
    $availability = $this->availability();
    $steps = $this->wizardSteps();
    $stepCount = count($steps);
    $sizeErrors = $this->sizeErrors();
    // A size error names its field, so it still reads on its own in the error summary and in a toast.
    $namedSizeError = fn (string $field): ?string => $sizeErrors[$field] === null ? null : trans('store.wizard.'.$field, ['unit' => $this->unit()->value]).': '.$sizeErrors[$field];
    $groupErrors = $this->groupErrors();
    $reasons = $this->blockedReasons();
    $effects = $this->priceEffects;
    $soldOut = $this->unorderableForStock();
    $breakdown = $pricing['breakdown'];
    // Finished sizes are enough to add while the form for the next one is still empty; a half-filled form must be finished first.
    $canAdd = ($breakdown || ($this->lines !== [] && ! $this->currentMeasureHasInput())) && $this->inStock !== false;
    $debounceMs = app(\App\Settings\CatalogSettings::class)->wizard_price_debounce_ms;
    $queryNames = config()->array('wizard.query')[$locale] ?? config()->array('wizard.query')[app(\App\Services\Localization\Locales::class)->default()->code];

    if ($breakdown) {
        $sale = $this->saleFor($breakdown);
        $quantityNow = $breakdown->quantity;
        $unitNet = $sale ? $sale->netMinor : $breakdown->unitNetMinor;
        $unitEntered = $sale ? $sale->enteredMinor : $breakdown->enteredUnitMinor;
        $totals = $this->totalsFor($breakdown, $sale, $this->chosenServices);
        $totalShown = $totals['line'];
        $retailUnit = $this->retailUnitMinor($breakdown);
        $compareAt = $retailUnit !== null ? $retailUnit * $quantityNow : $totals['compareAt'];
        $barPrice = $this->formatMoney($this->money($totalShown));
    } elseif ($this->priceThrottled && $keptTotalMinor !== null) {
        $barPrice = $this->formatMoney($this->money($keptTotalMinor));
    } elseif ($this->memberStartingPrice) {
        $barPrice = __('store.starting_from', ['price' => $this->formatMoney($this->memberStartingPrice)]);
    } else {
        $barPrice = $this->startingPrice === null ? null : __('store.starting_from', ['price' => $this->formatMoney($this->money($this->startingPrice->priceMinor))]);
    }

    // A made-to-measure product shows no "starting from" price in the wizard: the bar and the panel hold a price only once a size is priced.
    if ($madeToMeasure && ! $breakdown && ! ($this->priceThrottled && $keptTotalMinor !== null)) {
        $barPrice = null;
    }
@endphp

{{-- On a phone the steps show one at a time with the price and a bar fixed to the bottom; from 768 px up they are an accordion with a price panel that stays in view, and without JavaScript every step is on the page (SHB-26). --}}
<div class="flex min-w-0 flex-col gap-form-section pb-24 md:pb-0" id="product-wizard" data-wizard data-step-count="{{ $stepCount }}" x-data="wizardSteps(@js($queryNames['step']))" x-intersect:enter="inView = true" x-intersect:leave="inView = false" x-on:resize.window="measure()" x-on:wizard-advance.window="advance()" x-on:wizard-restart.window="restart()" x-on:wizard-missing.window="showMissing($event.detail.target)">
    <noscript><x-store.alert data-wizard-noscript>{{ __('wizard.noscript') }}</x-store.alert></noscript>
    <p class="hidden" data-wizard-counter aria-hidden="true" x-text="(step + 1) + ' / ' + total">1 / {{ $stepCount }}</p>
    {{-- The bare "1 / 3" says nothing when it is read out, so assistive technology gets the words with it. --}}
    <p class="sr-only md:hidden" aria-current="step" data-wizard-counter-words data-template="{{ __('ds2_forms.wizard.step_of') }}" x-text="$el.dataset.template.replace(':current', step + 1).replace(':total', total)">{{ __('ds2_forms.wizard.step_of', ['current' => 1, 'total' => $stepCount]) }}</p>
    <x-store.alert variant="warning" data-network-notice hidden wire:ignore>{{ __('wizard.network') }}</x-store.alert>
    @if ($this->isEditing())
        <x-store.alert data-wizard-editing>{{ __('wizard.edit_notice') }}</x-store.alert>
    @elseif ($editNotice)
        <x-store.alert>{{ $editNotice }}</x-store.alert>
    @endif

    @if (! $madeToMeasure && $this->variantChoices !== [])
        {{-- A standard product is bought as a variant instead of a size (brief-adaptation.md row 3). --}}
        <section aria-labelledby="wizard-variant" class="flex flex-col gap-3">
            <h2 id="wizard-variant" class="type-section-title">{{ __('storefront_states.variant') }}</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($this->variantChoices as $variant)
                    @php($isChosen = ($variantKey !== '' ? $variantKey : $this->variantChoices[0]['key']) === $variant['key'])
                    <x-store.option-pill :selected="$isChosen" :disabled="$variant['soldOut'] && ! $isChosen" :reason="__('store.out_of_stock')" class="gap-title-desc" wire:click="chooseVariant({{ \Illuminate\Support\Js::from($variant['key']) }})" wire:key="variant-{{ $variant['key'] }}"><span>{{ $variant['label'] }}</span>@if ($variant['soldOut'])<span class="type-caption" aria-hidden="true" data-sold-out>{{ __('wizard.sold_out') }}</span>@endif</x-store.option-pill>
                @endforeach
            </div>
        </section>
    @endif

    @foreach ($steps as $index => $entry)
        @php($closesWizard = $madeToMeasure && $index === $stepCount - 1)
        @if ($entry['type'] === 'size')
            @php($mergedRows = array_values(array_filter($this->visibleGroups(), fn (array $row): bool => in_array($row['group']->id, $entry['groupIds'], true))))
            @php($mergedNames = array_map(fn (array $row): string => $row['group']->translatedOrDefault('name', $locale) ?? $row['group']->code_key, $mergedRows))
            <x-store.wizard-step :index="$index" key="size" :bare="true" :last="$closesWizard" :title="implode(' · ', [__('store.wizard.size'), ...$mergedNames])" :summary="$entry['summary']" :valid="$entry['valid']" wire:key="step-size">
                {{-- One card holds the whole size step like an accordion: the sizes already finished are short rows on top, the one being filled in is open under them (name, width, height, number, mounting, colours), and "add a size" closes it into a row and opens an empty one. --}}
                <div class="flex min-w-0 flex-col gap-field-gap border border-border bg-surface-muted/50 p-card" data-size-card>
                @include('livewire.store.wizard-lines', ['showTotal' => $closesWizard])
                @if (count($this->sizeUnits()) > 1)
                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('wizard_details.unit') }}" data-size-units>
                        @foreach ($this->sizeUnits() as $unitChoice)
                            <x-store.option-pill :selected="$this->unit() === $unitChoice" wire:click="useSizeUnit('{{ $unitChoice->value }}')" wire:key="unit-{{ $unitChoice->value }}">{{ $unitChoice->value }}</x-store.option-pill>
                        @endforeach
                    </div>
                @endif
                    @if (app(\App\Settings\CartSettings::class)->room_names_enabled)
                        <x-store.field name="roomName" :label="__('store.cart.room')" :hide-label="true">
                            <x-store.input name="roomName" list="room-suggestions" :placeholder="__('store.cart.room')" maxlength="120" autocomplete="off" enterkeyhint="done" wire:model.blur="roomName" x-on:input.debounce.500ms="$wire.rememberRoomName($el.value)" />
                        </x-store.field>
                        <datalist id="room-suggestions">
                            @foreach ($this->roomSuggestions() as $suggestion)
                                <option value="{{ $suggestion }}"></option>
                            @endforeach
                        </datalist>
                    @endif
                    {{-- Width and height take the room, the number stays as wide as its two buttons and the field; the number stretches to the height of the two fields. --}}
                    <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] items-stretch gap-field-gap" x-intersect:enter="sizeInView = true" x-intersect:leave="sizeInView = false">
                        @php($sizeLabels = ['width' => __('store.wizard.width', ['unit' => $this->unit()->value]), 'height' => __('store.wizard.height', ['unit' => $this->unit()->value])])
                        <x-store.dimension-input name="widthInput" :label="$sizeLabels['width']" :placeholder="$sizeLabels['width']" :hide-label="true" :tip="__('store.wizard.width_tip')" :decimals="$this->typedDecimals()" :mark="$this->typedDecimalMark()" :tip-lead="__('store.wizard.width_tip_lead')" :hide-hint="true" :unit="$this->unit()->value" :min="$this->limitText($limits->minWidthMm)" :max="$this->limitText($limits->maxWidthMm)" :error="$namedSizeError('width')" model="widthInput" :debounce-ms="$debounceMs" autocomplete="off" />
                        <x-store.dimension-input name="heightInput" :label="$sizeLabels['height']" :placeholder="$sizeLabels['height']" :hide-label="true" :tip="__('store.wizard.height_tip')" :decimals="$this->typedDecimals()" :mark="$this->typedDecimalMark()" :tip-lead="__('store.wizard.height_tip_lead')" :hide-hint="true" :unit="$this->unit()->value" :min="$this->limitText($limits->minHeightMm)" :max="$this->limitText($limits->maxHeightMm)" :error="$namedSizeError('height')" model="heightInput" :debounce-ms="$debounceMs" autocomplete="off" enterkeyhint="done" />
                        <x-store.quantity :quantity="$quantity" :max="$this->maxQuantity" :compact="true" class="[&_.quantity-input]:w-7.5 [&_button]:w-5.5 [&_button]:h-auto [&_div]:h-full [&_.tap]:min-h-0" />
                    </div>
                @foreach ($this->measureHelp() as $help)
                    <x-store.measure-help :help="$help" wire:key="measure-help-{{ $help['id'] }}" />
                @endforeach
                @if ($areaError = $this->areaError())
                    <p class="type-body text-danger" role="alert">{{ $areaError }}</p>
                @endif
                @if ($fitting = $this->fittingModelsUrl())
                    <x-store.link :href="$fitting" standalone class="type-body w-fit underline" data-fitting-models>{{ __('wizard_details.fitting_models') }}</x-store.link>
                @endif
                @php($colours = $this->previewColours())
                @php($helpVideos = app(\App\Services\Store\ProductVideo::class)->helpVideos($product))
                {{-- The how-to videos and the guide button open together once a size is typed. --}}
                @if ($colours)
                    <div class="grid gap-group" data-measure-aid>
                        <div class="flex min-w-0 flex-1 flex-col justify-center gap-title-desc">
                            @if ($helpVideos !== [])
                                {{-- One button opens the two how-to videos downward; they stay closed until asked for. --}}
                                <div x-data="{ open: false }" class="flex min-w-0 flex-col gap-title-desc">
                                    <x-store.button variant="secondary" class="w-full" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="wizard-help-videos" data-help-videos-toggle>{{ __('wizard.help_open') }}</x-store.button>
                                    <div id="wizard-help-videos" x-show="open" x-collapse x-cloak>
                                {{-- The two how-to videos stand side by side: picture on the start side, name beside it. --}}
                                <div class="grid grid-cols-2 items-stretch gap-title-desc">
                                @foreach ($helpVideos as $key => $video)
                                    <a href="{{ $video['watch'] }}" class="tap group flex h-full min-w-0 flex-row items-center gap-title-desc border border-border p-2 hover:bg-surface-sunken focus-visible:focus-ring" data-help-video="{{ $key }}" x-on:click.prevent="$dispatch('open-help-video-{{ $key }}', { trigger: $el })">
                                        <span class="relative block aspect-video w-8/25 shrink-0 overflow-hidden bg-scrim">
                                            <img src="{{ $video['cover'] }}" alt="" width="480" height="360" loading="lazy" decoding="async" class="size-full object-cover">
                                            <span class="absolute inset-0 grid place-items-center"><span class="grid size-6 place-items-center bg-surface text-text-strong sm:size-8"><x-store.icon name="play" size="sm" /></span></span>
                                        </span>
                                        <span class="flex min-w-0 flex-col gap-1">
                                            <span class="type-label break-words text-start text-text-strong">{{ __('store.help_videos.'.$key) }}</span>
                                        </span>
                                    </a>
                                @endforeach
                                </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
                @if ($entry['groupIds'] !== [] && $entry['sizeValid'])
                    @php($rows = $mergedRows)
                    @php($groupNames = $mergedNames)
                    @include('livewire.store.wizard-groups')
                @endif
                @include('livewire.store.wizard-price-line')
                </div>
                @if ($closesWizard && ($this->lines === [] || $this->currentMeasureHasInput()))
                    @include('livewire.store.wizard-price')
                @endif
                @if (($madeToMeasure && ! $this->isEditing()) || $closesWizard)
                    {{-- Where "Next" stood: the size step has no Next, a further size is added here. --}}
                    <x-slot:nav>
                        @if ($madeToMeasure && ! $this->isEditing() && ! $closesWizard)
                            <x-store.button variant="secondary" class="w-fit" wire:click="addMeasure" :aria-disabled="$entry['valid'] ? null : 'true'" data-add-measure><x-store.icon name="plus" size="sm" />{{ __('wizard.add_measure') }}</x-store.button>
                        @endif
                        @if ($closesWizard)
                            @include('livewire.store.wizard-actions')
                        @endif
                    </x-slot:nav>
                @endif
            </x-store.wizard-step>
        @elseif ($entry['type'] === 'group')
            @php($rows = array_values(array_filter($this->visibleGroups(), fn (array $row): bool => in_array($row['group']->id, $entry['groupIds'], true))))
            @php($groupNames = array_map(fn (array $row): string => $row['group']->translatedOrDefault('name', $locale) ?? $row['group']->code_key, $rows))
            <x-store.wizard-step :index="$index" :key="'group-'.$rows[0]['group']->code_key" :title="implode(' · ', $groupNames)" :summary="$entry['summary']" :valid="$entry['valid']" wire:key="group-{{ $rows[0]['group']->code_key }}" :last="$closesWizard">
            @include('livewire.store.wizard-groups')
            @if ($closesWizard)
                @if ($this->lines === [] || $this->currentMeasureHasInput())
                    @include('livewire.store.wizard-price')
                @endif
                <x-slot:nav>@include('livewire.store.wizard-actions')</x-slot:nav>
            @endif
            </x-store.wizard-step>
        @elseif ($entry['type'] === 'services')
            <x-store.wizard-step :index="$index" key="services" :title="__('store.wizard.services.title')" :summary="$entry['summary']" :valid="true" :last="$closesWizard" wire:key="step-services" data-wizard-services>
                <div class="grid gap-field-gap sm:grid-cols-2">
                    <x-store.field name="serviceProvinceId" :label="__('store.checkout.province')">
                        <x-store.select name="serviceProvinceId" wire:model.live="serviceProvinceId">
                            <option value="">—</option>
                            @foreach ($this->serviceProvinces as $province)
                                <option value="{{ $province->id }}">{{ $province->name }}</option>
                            @endforeach
                        </x-store.select>
                    </x-store.field>
                    <x-store.field name="serviceDistrictId" :label="__('store.checkout.district')">
                        <x-store.select name="serviceDistrictId" wire:model.live="serviceDistrictId">
                            <option value="">—</option>
                            @foreach ($this->serviceDistricts as $district)
                                <option value="{{ $district->id }}">{{ $district->name }}</option>
                            @endforeach
                        </x-store.select>
                    </x-store.field>
                </div>
                @foreach ($this->serviceOffers as $offer)
                    <div class="flex min-w-0 flex-col gap-title-desc-tight border border-border p-action" wire:key="service-{{ $offer->kind }}">
                        <x-store.checkbox name="wizard-service" :value="$offer->kind" :label="$offer->name" :muted="! $offer->available" :checked="in_array($offer->kind, $serviceKinds, true) && $offer->available" :disabled="! $offer->available" wire:click="toggleService({{ \Illuminate\Support\Js::from($offer->kind) }})">
                            <x-slot:trailing><span class="type-price shrink-0 text-end">{{ $this->formatMoney($money($offer->unitNetMinor, $offer->enteredUnitMinor)) }}{{ $offer->perUnit ? ' / '.__('store.wizard.services.per_unit') : '' }}</span></x-slot:trailing>
                        </x-store.checkbox>
                        @if (! $offer->available)
                            <p class="type-caption" role="note">
                                {{ __('store.wizard.services.'.$offer->unavailableReason, ['provinces' => $this->serviceProvinceNames]) }}
                                @if ($offer->unavailableReason === 'outside_area' && $this->whatsappLink !== null)
                                    <x-store.link class="underline" :href="$this->whatsappLink" rel="noopener">{{ __('store.appointment.whatsapp') }}</x-store.link>
                                @endif
                            </p>
                        @endif
                    </div>
                @endforeach
                @if ($closesWizard)
                    @if ($this->lines === [] || $this->currentMeasureHasInput())
                        @include('livewire.store.wizard-price')
                    @endif
                    <x-slot:nav>@include('livewire.store.wizard-actions')</x-slot:nav>
                @endif
            </x-store.wizard-step>
        @else
            <x-store.wizard-step :index="$index" key="summary" :title="__('store.wizard.summary')" :valid="$entry['valid']" :last="true" wire:key="step-summary" class="border border-border p-card">
                @include('livewire.store.wizard-lines', ['showTotal' => true])
                {{-- Finished sizes list their own choices above; a form that is still empty has nothing to show, so no "Not chosen" rows. --}}
                @if ($this->lines === [] || $this->currentMeasureHasInput())
                    <dl class="type-body grid grid-cols-[minmax(0,auto)_minmax(0,1fr)] items-center gap-x-stack gap-y-title-desc-tight" data-wizard-selections>
                        @foreach ($this->selections() as $row)
                            <dt class="min-w-0 break-words text-text-muted">{{ $row['label'] }}</dt>
                            <dd class="flex min-w-0 flex-wrap items-center justify-between gap-x-action">
                                <span class="min-w-0 break-words type-label text-text-strong">{{ $row['value'] }}</span>
                            </dd>
                        @endforeach
                    </dl>
                @endif
                @include('livewire.store.wizard-price')
                @if (! $madeToMeasure && $this->inStock !== null)
                    <x-store.stock-line :in-stock="$this->inStock" :shipping-text="$this->inStock && $product->production_lead_days ? __('storefront_states.ships_in', ['days' => app(\App\Services\Store\ProductLeadTime::class)->text($product)]) : null" data-stock-line />
                @endif
                {{-- Sold out: another variant above, or the similar products further down (error-empty-states.md §4). --}}
                @if ($this->unavailable || $this->inStock === false)
                    <x-store.link href="#similar-heading" standalone class="type-body w-fit underline" x-show="hasSimilar" x-cloak data-similar-alternatives>{{ __('storefront_states.similar_alternatives') }}</x-store.link>
                @endif
                @if ($addedQuantity !== null)
                    <x-store.added-to-cart-confirmation :name="$product->translatedOrDefault('name', $locale) ?? ''" :quantity="$addedQuantity" :cart-url="app(\App\Services\Routing\StorePages::class)->url('cart')" data-wizard-added />
                    <x-store.button variant="primary" size="lg" wire:click="startAnotherSize" data-add-another-size>{{ __('wizard.add_another_size') }}</x-store.button>
                @endif
                @if (! $madeToMeasure)
                    @if (app(\App\Settings\CartSettings::class)->room_names_enabled)
                        <x-store.field name="roomName" :label="__('store.cart.room')" :hide-label="true">
                            <x-store.input name="roomName" list="room-suggestions" :placeholder="__('store.cart.room')" maxlength="120" autocomplete="off" enterkeyhint="done" wire:model.blur="roomName" x-on:input.debounce.500ms="$wire.rememberRoomName($el.value)" />
                        </x-store.field>
                        <datalist id="room-suggestions">
                            @foreach ($this->roomSuggestions() as $suggestion)
                                <option value="{{ $suggestion }}"></option>
                            @endforeach
                        </datalist>
                    @endif
                    <x-store.quantity :quantity="$quantity" :max="$this->maxQuantity" />
                @endif
                @if ($this->unavailable)
                    <x-store.stock-alert-form id="notify" action="notifyWhenBack" model="notifyEmail" :sent="$notifySent" />
                @else
                    <x-store.button variant="primary" size="lg" wire:click="addToCart" data-wizard-add data-add-to-cart data-focus-errors wire:loading.attr="aria-busy" wire:target="addToCart" :aria-disabled="$canAdd ? null : 'true'" :aria-describedby="$this->inStock === false ? 'add-blocked-reason' : null">{{ $this->isEditing() ? __('wizard.update_line') : __('store.cart.add') }}</x-store.button>
                    @if ($this->inStock === false)
                        <p id="add-blocked-reason" class="type-caption">{{ __('store.checkout.out_of_stock') }}</p>
                    @endif
                @endif
                @if ($this->sampleOffered)
                    <x-store.button variant="secondary" wire:click="requestSample">{{ __('product_extras.sample_request') }}</x-store.button>
                    <x-store.sample-dispatch />
                @endif
                @if ($breakdown || ($widthMm !== null && $heightMm !== null))
                    <x-store.keep-configuration :name="trim(($product->translated('name', $locale) ?? '').' · '.$this->sizeSummary(), ' ·')" />
                @endif
            </x-store.wizard-step>
        @endif
    @endforeach

    {{-- The desktop price panel stays at the bottom of the product's right column while the earlier steps are open (SHB-26). --}}
    @if ($barPrice !== null && ! $madeToMeasure)
        <div class="sticky bottom-0 z-(--z-sticky) hidden flex-wrap items-center justify-between gap-stack border border-border bg-surface px-card py-action md:flex in-data-price-stale:opacity-50" data-wizard-price-panel x-show="desktop && step < total - 1 && ! sizeInView" x-cloak>
            <p class="type-price-lg min-w-0 break-words">{{ $barPrice }}</p>
            <x-store.button variant="secondary" x-on:click="go(total - 1)">{{ __('store.wizard.summary') }}</x-store.button>
        </div>
    @endif

    @foreach (app(\App\Services\Store\ProductVideo::class)->helpVideos($product) as $key => $video)
        <x-store.dialog name="help-video-{{ $key }}" :title="__('store.help_videos.'.$key)" size="xl">
            <template x-if="open">
                <iframe src="{{ $video['embed'] }}?autoplay=1&amp;rel=0" title="{{ __('store.help_videos.'.$key) }}" class="aspect-video w-full" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </template>
            <x-store.share-links :url="$video['watch']" :title="trim(($product->translatedOrDefault('name', $locale) ?? '').': '.__('store.help_videos.'.$key), ': ')" :networks="['whatsapp', 'email', 'facebook', 'x']" :heading="__('store.help_videos.share')" class="mt-stack" data-help-video-share="{{ $key }}" />
        </x-store.dialog>
    @endforeach

    @if ($this->measuringGuide)
        <x-store.drawer name="measuring-guide" :title="$this->measuringGuide['title']">
            <div class="flex min-w-0 flex-col gap-stack" data-measuring-guide>
                <x-store.content-blocks :blocks="$this->measuringGuide['blocks']" />
                <p><x-store.link :href="$this->measuringGuide['url']" standalone class="type-body underline">{{ __('store.wizard.how_to_measure') }}</x-store.link></p>
            </div>
        </x-store.drawer>
    @endif

    <x-store.bottom-bar :label="__('store.wizard.steps')" :hide-at-lg="false" class="md:hidden" x-cloak x-show="! desktop && inView" data-wizard-bar>
        @if ($barPrice !== null || (! $this->unavailable && $this->inStock === false))
            <div class="flex min-w-0 flex-col gap-title-desc-tight">
                @if ($barPrice !== null)
                    <p class="type-price-lg in-data-price-stale:opacity-50" data-wizard-bar-price>{{ $barPrice }}</p>
                @endif
                @if (! $this->unavailable && $this->inStock === false)
                    <p id="add-blocked-reason-bar" class="type-caption" x-show="step === total - 1">{{ __('store.checkout.out_of_stock') }}</p>
                @endif
            </div>
        @endif
        <x-slot:actions>
            <x-store.button variant="secondary" size="sm" x-on:click="back()" x-bind:disabled="step === 0">{{ __('store.wizard.back') }}</x-store.button>
            {{-- Never blocked: without a size it takes the shopper to the field that is missing (the width box first). --}}
            <x-store.button variant="primary" size="sm" data-bar-next x-show="step < total - 1" x-on:click="next()">{{ __('store.wizard.next') }}</x-store.button>
            @if (! $this->unavailable)
                {{-- The same button as in the summary step: the same state, the same reason, the same focus on errors. --}}
                <x-store.button variant="primary" size="sm" data-wizard-add data-bar-twin="[data-wizard] [data-add-to-cart]" data-focus-errors x-show="step === total - 1" wire:click="addToCart" wire:loading.attr="aria-busy" wire:target="addToCart" :aria-disabled="$canAdd ? null : 'true'" :aria-describedby="$this->inStock === false ? 'add-blocked-reason-bar' : null">{{ $this->isEditing() ? __('wizard.update_line') : __('store.cart.add') }}</x-store.button>
            @endif
        </x-slot:actions>
    </x-store.bottom-bar>
</div>
