            {{-- Groups that share a step stand one under the other on every width. --}}
            <div @class(['grid gap-group'])>
            @foreach ($rows as $step)
            <div class="flex min-w-0 flex-col gap-3">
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
                    @php($cardGrids = [1 => 'grid-cols-1', 2 => 'grid-cols-2', 3 => 'grid-cols-3', 4 => 'grid-cols-4', 5 => 'grid-cols-4 md:grid-cols-5', 6 => 'grid-cols-4 md:grid-cols-6', 7 => 'grid-cols-4 md:grid-cols-7', 8 => 'grid-cols-4 md:grid-cols-8', 9 => 'grid-cols-4 md:grid-cols-9', 10 => 'grid-cols-4 md:grid-cols-10', 11 => 'grid-cols-4 md:grid-cols-11', 12 => 'grid-cols-4 md:grid-cols-12'])
                    <div @class(['flex flex-wrap gap-2' => ! $isCard, 'grid auto-rows-fr gap-2' => $isCard, $cardGrids[$step['group']->card_columns] ?? $cardGrids[3] => $isCard])>
                        @php($reserveImage = $isCard && collect($this->shownOptions($step))->contains(fn ($shown) => $shown->getFirstMedia(\App\Models\Option::SWATCH_COLLECTION) !== null || $shown->colour_hex !== null))
                        @foreach ($this->producible($this->shownOptions($step), $availability) as $option)
                            @php($selected = ($choices[$code] ?? null) === $option->value_key)
                            @php($reason = $reasons[$option->id] ?? null)
                            @php($isSoldOut = in_array($option->id, $soldOut, true))
                            @php($disabled = ($reason !== null || $isSoldOut) && ! $selected)
                            @php($name = $option->translatedOrDefault('name', $locale) ?? $option->value_key)
                            @php($effect = $effects[$option->id] ?? null)
                            @php($spoken = $name.($effect === null ? '' : ', '.$effect).($isSoldOut ? ', '.__('wizard.sold_out') : ''))
                            @php($described = $reason !== null ? 'reason-wizard-'.$option->id : null)
                            <span wire:key="option-{{ $option->id }}" data-option="{{ $option->value_key }}" @class(['block' => true, 'h-full' => $isCard])>
                                @php($swatch = $isSwatch || $isCard ? app(\App\Services\Media\ResponsiveImages::class)->for($option->getFirstMedia(\App\Models\Option::SWATCH_COLLECTION)) : null)
                                @if ($isCard)
                                    @php($hint = trim((string) $option->translated('tooltip', $locale)))
                                    <x-store.tooltip :id="'tip-option-'.$option->id" :text="$hint === '' ? null : $hint" class="h-full w-full">
                                    <x-store.option-card :reserve-image="$reserveImage" :name="$name" :description="\App\Services\Content\RichText::plain($option->translated('description', $locale))" :image="$swatch" :landscape="$step['group']->card_image_ratio === \App\Enums\OptionCardImageRatio::Landscape" :colour="$option->colour_hex" :effect="$hint === '' ? $effect : null" :sold-out="$isSoldOut" :selected="$selected" :disabled="$disabled" :title="$reason" :aria-describedby="$described" wire:click="choose({{ \Illuminate\Support\Js::from($code) }}, {{ \Illuminate\Support\Js::from($option->value_key) }})" />
                                    </x-store.tooltip>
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
            </div>
            @endforeach
            </div>
