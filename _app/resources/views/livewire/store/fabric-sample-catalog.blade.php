<div class="flex min-w-0 flex-col gap-group" data-sample-catalog>
    @if ($isEmpty)
        <x-store.empty-state :title="__('ds2_pages.empty_title.samples')" :description="__('samples.empty')">
            <x-store.button variant="primary" :href="app(\App\Services\Routing\StorePages::class)->url('contact')">{{ __('storefront_states.contact') }}</x-store.button>
        </x-store.empty-state>
    @else
        {{-- The pleats drawn over every plain colour: light on the upper face of a fold, shade under it, so a swatch reads as pleated fabric. --}}
        <svg aria-hidden="true" focusable="false" width="0" height="0" class="absolute">
            <defs>
                <linearGradient id="sample-pleat-fold" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" class="sample-pleat-light" stop-opacity="0.2" />
                    <stop offset="0.48" class="sample-pleat-light" stop-opacity="0" />
                    <stop offset="0.52" class="sample-pleat-shade" stop-opacity="0" />
                    <stop offset="1" class="sample-pleat-shade" stop-opacity="0.09" />
                </linearGradient>
                <pattern id="sample-pleats" width="120" height="8" patternUnits="userSpaceOnUse">
                    <rect width="120" height="8" fill="url(#sample-pleat-fold)" />
                </pattern>
            </defs>
        </svg>

        @if ($facts !== [])
            <ul role="list" @class(['grid gap-px border border-border bg-border', 'sm:grid-cols-2' => count($facts) === 2, 'sm:grid-cols-3' => count($facts) === 3]) data-sample-facts>
                @foreach ($facts as $fact)
                    <li class="flex min-w-0 items-center gap-stack bg-surface p-card-compact" data-sample-fact="{{ $fact['key'] }}">
                        <x-store.icon :name="$fact['icon']" size="md" class="text-text-strong" />
                        <span class="type-body min-w-0 break-words text-text-strong">{{ $fact['text'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="flex min-w-0 flex-col gap-stack" data-sample-filters>
            @if ($families !== [])
                <div class="flex min-w-0 flex-col gap-title-desc" role="group" aria-labelledby="sample-family-label">
                    <p id="sample-family-label" class="type-label text-text-strong">{{ __('samples.colour') }}</p>
                    <ul role="list" class="-mx-gutter flex gap-2 overflow-x-auto px-gutter pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0">
                        @foreach ($families as $choice)
                            <li class="shrink-0">
                                <x-store.chip :selected="$family === $choice['value']" wire:click="toggleFamily('{{ $choice['value'] }}')" data-sample-filter="family">
                                    <span class="inline-flex items-center gap-2">
                                        @if ($choice['hex'] !== null)
                                            <svg aria-hidden="true" viewBox="0 0 12 12" class="size-3 shrink-0"><circle cx="6" cy="6" r="5.5" fill="{{ $choice['hex'] }}" stroke="currentColor" stroke-opacity="0.25" /></svg>
                                        @endif
                                        {{ $choice['label'] }}
                                    </span>
                                </x-store.chip>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="flex min-w-0 flex-wrap items-end justify-between gap-stack">
                @if ($lights !== [])
                    <div class="flex min-w-0 flex-col gap-title-desc" role="group" aria-labelledby="sample-light-label">
                        <p id="sample-light-label" class="type-label text-text-strong">{{ __('samples.light') }}</p>
                        <ul role="list" class="flex flex-wrap gap-2">
                            @foreach ($lights as $value => $label)
                                <li><x-store.chip :selected="$light === $value" wire:click="toggleLight('{{ $value }}')" data-sample-filter="light">{{ $label }}</x-store.chip></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <x-store.field name="sample-search" :label="__('samples.search')" class="w-full min-w-0 sm:w-auto sm:min-w-72">
                    <x-store.input name="sample-search" type="search" wire:model.live.debounce.300ms="search" maxlength="60" />
                </x-store.field>
            </div>
        </div>

        @if ($fabrics === [])
            <div class="flex flex-col items-start gap-stack" data-sample-no-match>
                <p role="status" class="type-description">{{ __('samples.no_match') }}</p>
                <x-store.button type="button" variant="secondary" size="sm" wire:click="clearFilters">{{ __('samples.clear') }}</x-store.button>
            </div>
        @else
            <x-store.grid min="sm">
                @foreach ($fabrics as $fabric)
                    <li class="flex min-w-0 flex-col" wire:key="sample-{{ $fabric['key'] }}" data-sample="{{ $fabric['key'] }}" data-sample-state="{{ $fabric['state'] }}">
                        <div class="aspect-4/3 overflow-hidden border border-border">
                            @if ($fabric['image'] !== null)
                                <img src="{{ $fabric['image']->url }}" srcset="{{ $fabric['image']->srcset }}" sizes="(min-width: 1024px) 20vw, 50vw" alt="" width="{{ $fabric['image']->width }}" height="{{ $fabric['image']->height }}" loading="lazy" decoding="async" class="size-full object-cover">
                            @elseif ($fabric['colour'] !== null)
                                <svg aria-hidden="true" viewBox="0 0 120 120" preserveAspectRatio="none" class="size-full"><rect width="120" height="120" fill="{{ $fabric['colour'] }}" /><rect width="120" height="120" fill="url(#sample-pleats)" /></svg>
                            @endif
                        </div>
                        <div class="flex min-w-0 grow flex-col justify-between gap-action pt-stack">
                            <div class="flex min-w-0 flex-col gap-title-desc-tight">
                                <h2 class="type-item-title break-words">{{ $fabric['name'] }}</h2>
                                @if ($fabric['lightLabel'] !== null)
                                    <p class="type-caption text-text-muted">{{ $fabric['lightLabel'] }}</p>
                                @endif
                            </div>
                            @if ($fabric['state'] === 'chosen')
                                <p class="type-label inline-flex min-h-11 w-full items-center justify-center gap-2 bg-surface-inverse px-action text-text-inverse"><x-store.icon name="check" size="sm" />{{ __('samples.in_cart') }}<span class="sr-only">: {{ $fabric['name'] }}</span></p>
                            @elseif ($fabric['state'] === 'locked')
                                <x-store.button type="button" variant="secondary" class="w-full" disabled>{{ __('samples.locked') }}</x-store.button>
                            @else
                                <x-store.button type="button" variant="secondary" class="w-full" wire:click="request('{{ $fabric['key'] }}')" wire:loading.attr="disabled" wire:target="request('{{ $fabric['key'] }}')">{{ __('product_extras.sample_request') }}<span class="sr-only">: {{ $fabric['name'] }}</span></x-store.button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </x-store.grid>
        @endif

        @if ($chosen !== [])
            <x-store.bottom-bar :label="__('samples.tray')" :hide-at-lg="false" data-sample-tray>
                <div class="flex min-w-0 items-center gap-stack">
                    <ul role="list" class="flex shrink-0 -space-x-1" aria-hidden="true">
                        @foreach ($chosen as $pick)
                            <li class="size-7 overflow-hidden border border-surface outline outline-1 outline-border">
                                @if ($pick['image'] !== null)
                                    <img src="{{ $pick['image']->url }}" alt="" width="28" height="28" class="size-full object-cover">
                                @elseif ($pick['colour'] !== null)
                                    <svg viewBox="0 0 120 120" preserveAspectRatio="none" class="size-full"><rect width="120" height="120" fill="{{ $pick['colour'] }}" /><rect width="120" height="120" fill="url(#sample-pleats)" /></svg>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <p class="min-w-0" role="status">
                        <span class="type-label block text-text-strong">{{ $max === null ? trans_choice('samples.chosen_open', count($chosen), ['count' => count($chosen)]) : trans_choice('samples.chosen', count($chosen), ['count' => count($chosen), 'max' => $max]) }}</span>
                        @if ($isFull)
                            <span class="type-caption block text-text-muted">{{ __('samples.limit_reached') }}</span>
                        @endif
                    </p>
                </div>
                <x-slot:actions>
                    <x-store.button variant="primary" :href="app(\App\Services\Routing\StorePages::class)->url('cart')" data-sample-to-cart>
                        {{ __('samples.to_cart') }}
                        <x-store.icon name="arrow-right" size="sm" />
                    </x-store.button>
                </x-slot:actions>
            </x-store.bottom-bar>
        @endif
    @endif
</div>
