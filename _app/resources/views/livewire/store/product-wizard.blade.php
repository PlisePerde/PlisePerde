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
    // The step a summary row sends the customer back to, in the order of selections().
    $sizeStep = 0;
    $groupSteps = [];

    foreach ($steps as $index => $entry) {
        if ($entry['type'] === 'size') {
            $sizeStep = $index;
        }

        foreach ($entry['groupIds'] ?? [] as $groupId) {
            $groupSteps[$groupId] = $index;
        }
    }

    $changeSteps = [
        ...($product->type->requiresDimensions() ? [$sizeStep] : []),
        ...array_map(fn (array $row): ?int => $groupSteps[$row['group']->id] ?? null, array_values($this->visibleGroups())),
    ];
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
@endphp

{{-- On a phone the steps show one at a time with the price and a bar fixed to the bottom; from 768 px up they are an accordion with a price panel that stays in view, and without JavaScript every step is on the page (SHB-26). --}}
<div class="flex min-w-0 flex-col gap-form-section pb-24 md:pb-0" id="product-wizard" data-wizard data-step-count="{{ $stepCount }}" x-data="wizardSteps(@js($queryNames['step']))" x-intersect:enter="inView = true" x-intersect:leave="inView = false" x-on:resize.window="measure()">
    <noscript><x-store.alert data-wizard-noscript>{{ __('wizard.noscript') }}</x-store.alert></noscript>
    <p class="type-data md:hidden" data-wizard-counter aria-hidden="true" x-text="(step + 1) + ' / ' + total">1 / {{ $stepCount }}</p>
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
        @if ($entry['type'] === 'size')
            <x-store.wizard-step :index="$index" key="size" :title="__('store.wizard.size')" :summary="$entry['summary']" :valid="$entry['valid']" wire:key="step-size">
                @if (count($this->sizeUnits()) > 1)
                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('wizard_details.unit') }}" data-size-units>
                        @foreach ($this->sizeUnits() as $unitChoice)
                            <x-store.option-pill :selected="$this->unit() === $unitChoice" wire:click="useSizeUnit('{{ $unitChoice->value }}')" wire:key="unit-{{ $unitChoice->value }}">{{ $unitChoice->value }}</x-store.option-pill>
                        @endforeach
                    </div>
                @endif
                <div class="grid gap-field-gap sm:grid-cols-2" x-intersect:enter="sizeInView = true" x-intersect:leave="sizeInView = false">
                    <x-store.dimension-input name="widthInput" :label="__('store.wizard.width', ['unit' => $this->unit()->value])" :unit="$this->unit()->value" :min="$this->limitText($limits->minWidthMm)" :max="$this->limitText($limits->maxWidthMm)" :error="$namedSizeError('width')" model="widthInput" :debounce-ms="$debounceMs" autocomplete="off" />
                    <x-store.dimension-input name="heightInput" :label="__('store.wizard.height', ['unit' => $this->unit()->value])" :unit="$this->unit()->value" :min="$this->limitText($limits->minHeightMm)" :max="$this->limitText($limits->maxHeightMm)" :error="$namedSizeError('height')" model="heightInput" :debounce-ms="$debounceMs" autocomplete="off" enterkeyhint="done" />
                </div>
                @if ($this->threePointsOffered())
                    <details class="group/points border border-border p-action" data-three-points wire:ignore.self>
                        <summary class="tap type-label disclosure-summary flex cursor-pointer items-center justify-between gap-action text-text-strong"><span class="min-w-0 break-words">{{ __('wizard_details.three_points') }}</span><x-store.icon name="chevron-down" size="sm" class="accordion-icon group-open/points:rotate-180" /></summary>
                        <p class="type-body">{{ __('wizard_details.three_points_hint') }}</p>
                        <div class="grid gap-4 pt-3 sm:grid-cols-2">
                            @foreach (['width' => __('store.wizard.width', ['unit' => $this->unit()->value]), 'height' => __('store.wizard.height', ['unit' => $this->unit()->value])] as $axis => $axisLabel)
                                <x-store.fieldset :legend="$axisLabel" gap="gap-2">
                                    @foreach ([1, 2, 3] as $point)
                                        <label class="type-label flex min-w-0 flex-col gap-label">
                                            <span>{{ __('wizard_details.point', ['number' => $point]) }}<span class="sr-only">: {{ $axisLabel }}</span></span>
                                            <x-store.input :name="'sizePoints-'.$axis.'-'.$point" inputmode="decimal" autocomplete="off" wire:model="sizePoints.{{ $axis }}.{{ $point }}" />
                                        </label>
                                    @endforeach
                                    <x-store.button variant="secondary" size="sm" wire:click="useSmallestLength('{{ $axis }}')">{{ __('wizard_details.use_smallest') }}<span class="sr-only">: {{ $axisLabel }}</span></x-store.button>
                                </x-store.fieldset>
                            @endforeach
                        </div>
                    </details>
                @endif
                @foreach ($this->measureHelp() as $help)
                    <x-store.measure-help :help="$help" wire:key="measure-help-{{ $help['id'] }}" />
                @endforeach
                <x-store.measure-responsibility />
                @if ($breakdown && ($sizeNotice = $this->sizeRoundedNotice($breakdown)))
                    <p class="type-caption" data-size-rounded-notice>{{ $sizeNotice }}</p>
                @endif
                @if ($areaError = $this->areaError())
                    <p class="type-body text-danger" role="alert">{{ $areaError }}</p>
                @elseif ($limits->maxAreaMm2 !== null)
                    <p class="type-caption">{{ __('size_limits.max_area', ['area' => \Illuminate\Support\Number::format($this->squareMetres($limits->maxAreaMm2), 2, locale: $locale)]) }}</p>
                @endif
                @if ($fitting = $this->fittingModelsUrl())
                    <x-store.link :href="$fitting" standalone class="type-body w-fit underline" data-fitting-models>{{ __('wizard_details.fitting_models') }}</x-store.link>
                @endif
                @if ($colours = $this->previewColours())
                    <x-store.blind-preview :width-mm="$widthMm" :height-mm="$heightMm" :fabric="$colours['fabric']" :profile="$colours['profile']" />
                @endif
                <p class="type-caption">{{ __('store.wizard.price_for_default', ['width' => $this->centimetres($product->default_width_mm), 'height' => $this->centimetres($product->default_height_mm)]) }}</p>
                @if ($this->measuringGuide)
                    <x-store.button variant="link" class="tap w-fit" data-measuring-guide-open x-on:click="$dispatch('open-measuring-guide', { trigger: $el })">{{ __('wizard.guide_open') }}</x-store.button>
                    {{-- The full page opens in a new tab, so the sizes and choices already entered stay (ICR-22). --}}
                    <x-store.button variant="link" :href="$this->measuringGuide['url']" target="_blank" rel="noopener" :prefetch="false" :mark="false" class="tap w-fit" data-measuring-guide-link>{{ __('content_cards.how_to_measure') }}</x-store.button>
                @endif
            </x-store.wizard-step>
        @elseif ($entry['type'] === 'group')
            @php($rows = array_values(array_filter($this->visibleGroups(), fn (array $row): bool => in_array($row['group']->id, $entry['groupIds'], true))))
            @php($groupNames = array_map(fn (array $row): string => $row['group']->translatedOrDefault('name', $locale) ?? $row['group']->code_key, $rows))
            <x-store.wizard-step :index="$index" :key="'group-'.$rows[0]['group']->code_key" :title="implode(' · ', $groupNames)" :summary="$entry['summary']" :valid="$entry['valid']" wire:key="group-{{ $rows[0]['group']->code_key }}">
            @foreach ($rows as $step)
            @php($code = $step['group']->code_key)
            @php($isSwatch = $step['group']->display_mode === \App\Enums\OptionDisplayMode::Swatch)
            @php($isCard = $step['group']->display_mode === \App\Enums\OptionDisplayMode::Card)
            @php($lightClasses = $code === \App\Models\OptionGroup::FABRIC_CODE ? $this->lightClasses : [])
            @php($labelId = count($rows) === 1 ? 'wizard-group-'.$code : 'wizard-option-'.$code)
            @php($help = $step['group']->translated('help_text', $locale))
            @php($describedBy = trim((filled($help) ? 'help-wizard-'.$code : '').' '.(isset($groupErrors[$code]) ? 'error-wizard-'.$code : '')))
                @if (count($rows) > 1)
                    <h3 id="{{ $labelId }}" class="type-card-title break-words">{{ $groupNames[$loop->index] }}</h3>
                @endif
                <div class="flex flex-col gap-3" role="group" aria-labelledby="{{ $labelId }}" wire:key="fields-{{ $code }}" @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
                    @if (filled($help))
                        <div id="help-wizard-{{ $code }}" class="rich-text type-body max-w-(--container-prose)" data-group-help>{{ \App\Services\Content\RichText::render($help) }}</div>
                    @endif
                    @if (isset($droppedChoices[$code]))
                        <p role="status" class="type-body" data-dropped-choice>{{ $droppedChoices[$code] }}</p>
                    @endif
                    @if ($lightClasses !== [])
                        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('wizard_choices.light_filter') }}" data-light-filter>
                            <span class="type-body">{{ __('wizard_choices.light_filter') }}</span>
                            <x-store.option-pill :selected="$lightFilter === ''" wire:click="filterLight('')">{{ __('wizard_choices.light_all') }}</x-store.option-pill>
                            @foreach ($lightClasses as $class)
                                <x-store.option-pill :selected="$lightFilter === $class->value" wire:click="filterLight('{{ $class->value }}')" wire:key="light-{{ $class->value }}">{{ __('listing.light_labels.'.$class->value) }}</x-store.option-pill>
                            @endforeach
                        </div>
                    @endif
                    @php($families = $this->colourFamilies($step))
                    @if ($this->fabricSearchOffered($step))
                        <x-store.field name="fabricQuery" :label="__('wizard_details.fabric_search')" class="max-w-xs">
                            <x-store.input name="fabricQuery" type="search" autocomplete="off" maxlength="60" wire:model.live.debounce.300ms="fabricQuery" />
                        </x-store.field>
                    @endif
                    @if ($families !== [])
                        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('wizard_details.colour_filter') }}" data-colour-filter>
                            <span class="type-body">{{ __('wizard_details.colour_filter') }}</span>
                            <x-store.option-pill :selected="$colourFilter === ''" wire:click="filterColour('')">{{ __('wizard_details.colour_all') }}</x-store.option-pill>
                            @foreach ($families as $family)
                                <x-store.option-pill :selected="$colourFilter === $family->value" wire:click="filterColour('{{ $family->value }}')" wire:key="colour-{{ $family->value }}">{{ $family->getLabel() }}</x-store.option-pill>
                            @endforeach
                        </div>
                    @endif
                    @if ($this->shownOptions($step) === [])
                        <p role="status" class="type-body">{{ __('wizard_details.no_fabric_found') }}</p>
                    @endif
                    <div class="{{ $isCard ? 'grid grid-cols-2 gap-2' : 'flex flex-wrap gap-2' }}">
                        @foreach ($this->producible($this->shownOptions($step), $availability) as $option)
                            @php($selected = ($choices[$code] ?? null) === $option->value_key)
                            @php($reason = $reasons[$option->id] ?? null)
                            @php($isSoldOut = in_array($option->id, $soldOut, true))
                            @php($disabled = ($reason !== null || $isSoldOut) && ! $selected)
                            @php($name = $option->translatedOrDefault('name', $locale) ?? $option->value_key)
                            @php($effect = $effects[$option->id] ?? null)
                            @php($spoken = $name.($effect === null ? '' : ', '.$effect).($isSoldOut ? ', '.__('wizard.sold_out') : ''))
                            @php($described = $reason !== null ? 'reason-wizard-'.$option->id : null)
                            <span wire:key="option-{{ $option->id }}" data-option="{{ $option->value_key }}">
                                @php($swatch = $isSwatch || $isCard ? app(\App\Services\Media\ResponsiveImages::class)->for($option->getFirstMedia(\App\Models\Option::SWATCH_COLLECTION)) : null)
                                @if ($isCard)
                                    <x-store.option-card :name="$name" :description="\App\Services\Content\RichText::plain($option->translated('description', $locale))" :image="$swatch" :colour="$option->colour_hex" :effect="$effect" :sold-out="$isSoldOut" :selected="$selected" :disabled="$disabled" :title="$reason" :aria-describedby="$described" wire:click="choose({{ \Illuminate\Support\Js::from($code) }}, {{ \Illuminate\Support\Js::from($option->value_key) }})" />
                                @elseif ($isSwatch && ($swatch !== null || $option->colour_hex !== null))
                                    <x-store.swatch :label="$spoken" :color="$option->colour_hex" :image="$swatch" :selected="$selected" :disabled="$disabled" :title="$reason ?? ($isSoldOut ? __('wizard.sold_out') : null)" :aria-describedby="$described" wire:click="choose({{ \Illuminate\Support\Js::from($code) }}, {{ \Illuminate\Support\Js::from($option->value_key) }})">
                                        @if ($isSoldOut)
                                            <span class="type-caption" aria-hidden="true" data-sold-out>{{ __('wizard.sold_out') }}</span>
                                        @elseif ($effect !== null)
                                            <span class="type-caption tabular-nums" aria-hidden="true" data-price-effect>{{ $effect }}</span>
                                        @endif
                                    </x-store.swatch>
                                @else
                                    <x-store.option-pill :selected="$selected" :disabled="$disabled" :reason="$described === null && $isSoldOut ? __('wizard.sold_out') : null" :title="$reason" :aria-describedby="$described" class="gap-title-desc" wire:click="choose({{ \Illuminate\Support\Js::from($code) }}, {{ \Illuminate\Support\Js::from($option->value_key) }})">
                                        <span>{{ $name }}</span>
                                        @if ($isSoldOut)
                                            <span class="type-caption" data-sold-out>{{ __('wizard.sold_out') }}</span>
                                        @elseif ($effect !== null)
                                            <span class="type-caption tabular-nums" data-price-effect>{{ $effect }}</span>
                                        @endif
                                    </x-store.option-pill>
                                @endif
                            </span>
                        @endforeach
                    </div>
                    @foreach ($step['options'] as $option)
                        @if (($choices[$code] ?? null) === $option->value_key && in_array($option->id, $this->soldOutFabrics, true))
                            <p class="type-body" data-fabric-sold-out>{{ __('wizard_choices.sold_out_hint') }}</p>
                        @endif
                    @endforeach
                    @if ($this->hasConflict($step, $availability['blocked']))
                        <p class="type-body" data-choice-conflict="{{ $code }}">{{ __('wizard_choices.conflict') }}</p>
                    @endif
                    @if (isset($groupErrors[$code]))
                        <p id="error-wizard-{{ $code }}" class="type-body text-danger" role="alert"><span class="sr-only">{{ __('store.error_prefix') }}</span> {{ $groupErrors[$code] }}</p>
                    @endif
                    @php($blockedHere = array_filter($step['options'], fn ($option): bool => isset($reasons[$option->id])))
                    @if ($blockedHere !== [])
                        <ul class="type-caption flex flex-col gap-list-item" data-blocked-reasons>
                            @foreach ($blockedHere as $option)
                                <li id="reason-wizard-{{ $option->id }}">{{ $option->translatedOrDefault('name', $locale) ?? $option->value_key }}: {{ $reasons[$option->id] }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($isSwatch || ($isCard && $code === \App\Models\OptionGroup::FABRIC_CODE))
                        <p class="type-caption" data-colour-notice>{{ __('option_swatch.screen_notice') }}
                            @if ($this->sampleOffered)
                                <x-store.button variant="link" wire:click="requestSample" data-colour-sample-link>{{ __('product_extras.sample_request') }}</x-store.button>
                            @endif
                        </p>
                    @endif
                    @foreach ($this->producible($step['options'], $availability) as $option)
                        @if (($choices[$code] ?? null) === $option->value_key)
                            @if (! $isCard && filled($option->translated('description', $locale)))
                                <div class="rich-text type-body max-w-(--container-prose)" data-option-description>{{ \App\Services\Content\RichText::render($option->translated('description', $locale)) }}</div>
                            @endif
                            @if ($code === \App\Models\OptionGroup::FABRIC_CODE)
                                <x-store.fabric-facts :option="$option" :locale="$locale" :picture="app(\App\Services\Media\ResponsiveImages::class)->for($option->getFirstMedia(\App\Models\Option::SWATCH_COLLECTION))" />
                            @endif
                            @if (filled($option->translated('lot_note', $locale)))
                                <p class="type-caption" data-lot-note>{{ __('option_swatch.lot_label') }}: {{ $option->translated('lot_note', $locale) }}</p>
                            @endif
                        @endif
                    @endforeach
                </div>
            @endforeach
            </x-store.wizard-step>
        @elseif ($entry['type'] === 'services')
            <x-store.wizard-step :index="$index" key="services" :title="__('store.wizard.services.title')" :summary="$entry['summary']" :valid="true" wire:key="step-services" data-wizard-services>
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
            </x-store.wizard-step>
        @else
            <x-store.wizard-step :index="$index" key="summary" :title="__('store.wizard.summary')" :valid="$entry['valid']" :last="true" wire:key="step-summary" class="border border-border p-card">
                <dl class="type-body grid grid-cols-[minmax(0,auto)_minmax(0,1fr)] items-center gap-x-stack gap-y-title-desc-tight" data-wizard-selections>
                    @foreach ($this->selections() as $position => $row)
                        <dt class="min-w-0 break-words text-text-muted">{{ $row['label'] }}</dt>
                        <dd class="flex min-w-0 flex-wrap items-center justify-between gap-x-action">
                            <span class="min-w-0 break-words type-label text-text-strong">{{ $row['value'] }}</span>
                            @if (($changeSteps[$position] ?? null) !== null)
                                <x-store.button variant="link" class="tap" x-cloak x-on:click="go({{ $changeSteps[$position] }})" data-change-step="{{ $changeSteps[$position] }}">{{ __('ds2_forms.wizard.change') }}<span class="sr-only">: {{ $row['label'] }}</span></x-store.button>
                            @endif
                        </dd>
                    @endforeach
                </dl>
                <div class="flex min-w-0 flex-col gap-title-desc transition-opacity in-data-price-stale:opacity-50" wire:loading.attr="aria-busy" data-wizard-price>
                    {{-- Only the total is read out when it changes; the rest of the block is plain content. --}}
                    <p class="sr-only" role="status" aria-live="polite" data-price-total>@if ($barPrice !== null){{ __('ds2_forms.wizard.total', ['price' => $barPrice]) }}@endif</p>
                    <p class="type-caption" wire:loading.delay>{{ __('ds2_forms.wizard.updating') }}</p>
                    @if ($breakdown)
                        <x-store.price :amount="$this->money($totalShown)" :compare-at="$compareAt === null ? null : $this->money($compareAt)" size="lg" />
                        @if ($breakdown->isDealerPriced())
                            <p class="type-caption" data-dealer-price>{{ __('store.cart.dealer_price') }}</p>
                        @endif
                        @if ($this->deliveryRange)
                            <x-store.delivery-estimate :earliest="$this->deliveryRange['earliest']" :latest="$this->deliveryRange['latest']" :date-text="$this->delivery()" :live="false" />
                        @endif
                        @if ($this->chosenServices !== [])
                            <ul class="type-body flex flex-col gap-list-item" data-chosen-services>
                                @foreach ($this->chosenServices as $service)
                                    <li class="flex flex-wrap justify-between gap-x-stack"><span class="min-w-0 break-words">{{ $service['name'] }}</span><span class="tabular-nums">{{ $this->formatMoney($money($service['totalMinor'], $service['enteredMinor'] ?? null)) }}</span></li>
                                @endforeach
                                <li class="flex flex-wrap justify-between gap-x-stack border-t border-border pt-title-desc-tight type-price"><span class="min-w-0 break-words">{{ __('store.wizard.total_with_services') }}</span><span class="tabular-nums">{{ $this->formatMoney($this->money($totals['withServices'])) }}</span></li>
                            </ul>
                        @endif
                        @foreach ($this->priceNotices as $notice)
                            <p class="type-caption" data-price-notice>{{ $notice }}</p>
                        @endforeach
                        <p class="type-caption tabular-nums">{{ __('store.wizard.unit_price') }}: {{ $this->formatMoney($money($unitNet, $unitEntered)) }} × {{ $breakdown->quantity }}</p>
                        @php($detail = $this->priceDetail($breakdown))
                        <details class="group/detail type-body" data-price-detail wire:key="price-detail">
                            <summary class="tap disclosure-summary inline-flex cursor-pointer items-center gap-title-desc underline">{{ __('wizard.detail.title') }}<x-store.icon name="chevron-down" size="sm" class="accordion-icon group-open/detail:rotate-180" /></summary>
                            <dl class="flex flex-col gap-list-item pt-title-desc">
                                @foreach ($detail['rows'] as $row)
                                    <div class="flex flex-wrap justify-between gap-x-stack"><dt>{{ $row['label'] }}</dt><dd class="tabular-nums">{{ $row['amount'] }}</dd></div>
                                @endforeach
                                @if ($detail['retail'] !== null)
                                    <div class="flex flex-wrap justify-between gap-x-stack border-t border-border pt-1"><dt>{{ __('wizard.detail.retail_price') }}</dt><dd class="tabular-nums line-through">{{ $detail['retail'] }}</dd></div>
                                    <div class="flex flex-wrap justify-between gap-x-stack type-price"><dt>{{ __('store.cart.dealer_price') }}</dt><dd class="tabular-nums">{{ $detail['own'] }}</dd></div>
                                @else
                                    <div class="flex flex-wrap justify-between gap-x-stack border-t border-border pt-1 type-price"><dt>{{ __('store.wizard.unit_price') }}</dt><dd class="tabular-nums">{{ $detail['own'] }}</dd></div>
                                @endif
                                @if ($detail['vatLabel'] !== null)
                                    <p class="text-text-muted">{{ $detail['vatLabel'] }}</p>
                                @endif
                            </dl>
                        </details>
                    @elseif ($this->priceThrottled)
                        @if ($keptTotalMinor !== null)
                            <div class="state-muted" data-kept-price><x-store.price :amount="$this->money($keptTotalMinor)" size="lg" /></div>
                        @endif
                        <p class="type-body" role="status" wire:poll.5s data-price-throttled>{{ __('store.wizard.price_updating') }}</p>
                    @else
                        @if ($this->memberStartingPrice)
                            <x-store.price :amount="$this->memberStartingPrice" :starting-from="true" size="lg" />
                            <p class="type-caption" data-dealer-price>{{ __('store.cart.dealer_price') }}</p>
                        @elseif ($this->startingPrice)
                            <x-store.price :amount="$this->money($this->startingPrice->priceMinor)" :compare-at="$this->startingPrice->compareAtMinor === null ? null : $this->money($this->startingPrice->compareAtMinor)" :starting-from="true" size="lg" />
                            @if ($this->startingSizeLabel !== null)
                                <p class="type-caption" data-starting-size>{{ $this->startingSizeLabel }}</p>
                            @endif
                            @foreach ($this->priceNotices as $notice)
                                <p class="type-caption" data-price-notice>{{ $notice }}</p>
                            @endforeach
                        @endif
                        @if ($pricing['errors'] !== [])
                            <x-store.alert variant="danger" data-price-errors>
                                @foreach ($pricing['errors'] as $error)
                                    <p>{{ __('store.configuration.'.$error->code->value, $error->parameters) }}</p>
                                @endforeach
                            </x-store.alert>
                        @endif
                    @endif
                </div>
                @if (! $madeToMeasure && $this->inStock !== null)
                    <x-store.stock-line :in-stock="$this->inStock" :shipping-text="$this->inStock && $product->production_lead_days ? __('storefront_states.ships_in', ['days' => $product->production_lead_days]) : null" data-stock-line />
                @endif
                {{-- Sold out: another variant above, or the similar products further down (error-empty-states.md §4). --}}
                @if ($this->unavailable || $this->inStock === false)
                    <x-store.link href="#similar-heading" standalone class="type-body w-fit underline" x-show="hasSimilar" x-cloak data-similar-alternatives>{{ __('storefront_states.similar_alternatives') }}</x-store.link>
                @endif
                <x-store.quantity :quantity="$quantity" :max="$this->maxQuantity" />
                @if ($this->unavailable)
                    <x-store.stock-alert-form id="notify" action="notifyWhenBack" model="notifyEmail" :sent="$notifySent" />
                @else
                    <x-store.button variant="primary" size="lg" wire:click="addToCart" data-wizard-add data-add-to-cart data-focus-errors wire:loading.attr="aria-busy" wire:target="addToCart" :aria-disabled="$breakdown && $this->inStock !== false ? null : 'true'" :aria-describedby="$this->inStock === false ? 'add-blocked-reason' : null">{{ $this->isEditing() ? __('wizard.update_line') : __('store.cart.add') }}</x-store.button>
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
    @if ($barPrice !== null)
        <div class="sticky bottom-0 z-(--z-sticky) hidden flex-wrap items-center justify-between gap-stack border border-border bg-surface px-card py-action md:flex in-data-price-stale:opacity-50" data-wizard-price-panel x-show="desktop && step < total - 1 && ! sizeInView" x-cloak>
            <p class="type-price-lg min-w-0 break-words">{{ $barPrice }}</p>
            <x-store.button variant="secondary" x-on:click="go(total - 1)">{{ __('store.wizard.summary') }}</x-store.button>
        </div>
    @endif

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
                <x-store.button variant="primary" size="sm" data-wizard-add data-bar-twin="[data-wizard] [data-add-to-cart]" data-focus-errors x-show="step === total - 1" wire:click="addToCart" wire:loading.attr="aria-busy" wire:target="addToCart" :aria-disabled="$breakdown && $this->inStock !== false ? null : 'true'" :aria-describedby="$this->inStock === false ? 'add-blocked-reason-bar' : null">{{ $this->isEditing() ? __('wizard.update_line') : __('store.cart.add') }}</x-store.button>
            @endif
        </x-slot:actions>
    </x-store.bottom-bar>
</div>
