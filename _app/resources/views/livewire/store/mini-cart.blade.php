<div @if ($phone) data-shell-cart-count="{{ $this->count }}" @endif data-toast-surface="cart" x-data x-on:cart-line-added.window="if (window.matchMedia(@js($phone ? '(max-width: 1023px)' : '(min-width: 1024px)')).matches) { $wire.showAdded($event.detail?.line ?? null, $event.detail?.quantity ?? 1) }">
    {{-- Said once for screen readers when a product went into the cart (accessibility.md live regions). --}}
    <p class="sr-only" role="status" aria-live="polite">@if ($justAdded){{ __('store.cart.added') }}@endif</p>
    {{-- Read once for the panel and the preview; a page that opened neither holds no line of the cart. --}}
    @php $lines = $open || $previewing ? $this->lines() : []; @endphp
    @unless ($phone)
        @php
            $cartLabel = trans_choice('store.cart_with_count', $this->count, ['count' => $this->count]);
            $previewLimit = config()->integer('store.header_preview.limit');
        @endphp
        <x-store.header-flyout name="cart" :label="__('store_header.cart.label')">
            <x-slot:trigger>
                {{-- A press opens the whole cart panel; resting on the icon or focusing it shows the short preview. --}}
                <x-store.icon-button icon="shopping-bag" :label="$cartLabel" class="relative" wire:click="show" data-flyout-trigger aria-controls="header-flyout-cart" aria-expanded="false" x-bind:aria-expanded="shown">
                    @if ($this->count > 0)
                        <span aria-hidden="true" class="type-data absolute top-1 inset-e-0 bg-action-primary px-1 text-action-primary-fg">{{ $this->count }}</span>
                    @endif
                </x-store.icon-button>
            </x-slot:trigger>
            <div x-data x-on:header-flyout-shown.window="if ($event.detail === 'cart' && ! $wire.previewing) $wire.preview()" data-cart-preview>
                @if ($previewing)
                    <p class="type-card-title border-b border-border p-card-compact">{{ __('store.cart.title') }}</p>
                @endif
                @if (! $previewing)
                    <p class="header-flyout-loading" role="status"><x-store.spinner />{{ __('store_header.loading') }}</p>
                @elseif ($lines === [])
                    <p class="type-body p-card-compact" data-preview-empty>{{ __('store.cart.empty') }}</p>
                    <div class="header-flyout-actions">
                        <x-store.button :href="app(\App\Services\Routing\StorePages::class)->url('cart')" variant="secondary" class="w-full">{{ __('store.cart.go_to_cart') }}</x-store.button>
                    </div>
                @else
                    <ul role="list" class="header-flyout-list">
                        @foreach (array_slice($lines, 0, $previewLimit) as $line)
                            <li class="header-flyout-product" wire:key="preview-line-{{ $line['id'] }}" data-preview-item>
                                @unless ($line['service'])
                                    <x-store.line-picture :picture="$line['picture']" :colour="$line['colour']" />
                                @endunless
                                <div class="flex min-w-0 flex-1 flex-col gap-title-desc-tight">
                                    <p class="type-item-title wrap-anywhere">{{ $line['name'] }}</p>
                                    @if ($line['size'] !== null)
                                        <p class="type-data wrap-anywhere">{{ $line['size'] }}</p>
                                    @endif
                                    <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                                        <p class="type-caption tabular-nums">{{ __('store.quantity') }}: {{ $line['quantity'] }}</p>
                                        <p class="type-price tabular-nums">{{ $line['line'] }}</p>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <div class="header-flyout-actions">
                        @if (count($lines) > $previewLimit)
                            <p class="type-caption" data-preview-more>{{ trans_choice('store_header.cart.more_lines', count($lines) - $previewLimit, ['count' => count($lines) - $previewLimit]) }}</p>
                        @endif
                        @php
                            $vat = $this->vatSummary();
                            $previewRows = [['label' => __('store.cart.subtotal'), 'value' => $this->subtotal(), 'total' => $vat === null, 'data' => 'preview-subtotal'],
                                ...($vat === null ? [] : [['label' => __('store.tax.vat_row'), 'value' => $vat['vat'], 'data' => 'preview-vat'], ['label' => __('store.tax.total_with_vat'), 'value' => $vat['total'], 'total' => true, 'data' => 'preview-total']])];
                        @endphp
                        <x-store.summary-list :rows="$previewRows" />
                        <x-store.button :href="app(\App\Services\Routing\StorePages::class)->url('cart')" variant="primary" class="w-full">{{ __('store.cart.go_to_cart') }}</x-store.button>
                    </div>
                @endif
            </div>
        </x-store.header-flyout>
    @endunless

    @if ($open)
        {{-- Looked up among the visitor's own lines only, so a line taken out again drops its confirmation. --}}
        @php $added = $addedLineId === null ? null : collect($lines)->firstWhere('id', $addedLineId); @endphp
        @php $issues = $this->hasIssues(); @endphp
        @php $pages = app(\App\Services\Routing\StorePages::class); @endphp
        <div data-cart-sheet>
            <x-store.dialog name="mini-cart" :title="$justAdded && $added === null ? __('store.cart.added') : __('store.cart.title')" variant="sheet-drawer" close="close">
                <div class="flex min-w-0 flex-col gap-stack">
                    @if ($removedName !== null)
                        <x-store.cart-removed :name="$removedName" />
                    @endif
                    @if ($added !== null)
                        <x-store.added-to-cart-confirmation :announce="false" :name="$added['name']" :variant-summary="implode(', ', array_filter([$added['size'], ...$added['choices'], $added['room']])) ?: null" :quantity="$addedQuantity" :image="$added['picture']" />
                    @endif
                    @if ($lines === [])
                        <x-store.empty-state :title="__('ds2_pages.empty_title.cart')" :description="__('store.cart.empty')" :level="3">
                            <x-store.empty-cart-actions />
                        </x-store.empty-state>
                    @else
                        <ul role="list" class="flex min-w-0 flex-col gap-stack">
                            @foreach ($lines as $line)
                                <li class="min-w-0" wire:key="line-{{ $line['id'] }}">
                                    @php
                                        $lineIssues = $line['issue'] === null ? [] : [['message' => $line['issue'], 'url' => $line['fixUrl']]];
                                    @endphp
                                    <x-store.cart-line variant="compact" :name="$line['name']" :picture="$line['service'] ? null : ($line['picture'] ?? $line['colour'] ?? false)"
                                        :meta="[$line['service'] ? __('store.cart.service') : null, $line['size']]" :choices="$line['choices']"
                                        :unit-price="$line['unit'].($line['dealer'] ? ' · '.__('store.cart.dealer_price') : '')" :total="$line['line']"
                                        :issues="$lineIssues">
                                        <x-slot:notice>
                                            @include('store.checkout.line-notes', ['line' => $line])
                                        </x-slot:notice>
                                        <x-slot:quantity>
                                            @if ($line['service'])
                                                <p class="type-data">{{ __('store.quantity') }}: {{ $line['quantity'] }}</p>
                                            @else
                                                <x-store.quantity :compact="true" :item-name="$line['name']" :quantity="$line['quantity']" :decrease-action="'setQuantity('.$line['id'].', '.($line['quantity'] - 1).')'" :increase-action="'setQuantity('.$line['id'].', '.($line['quantity'] + 1).')'" :set-action="'setQuantity('.$line['id'].', :value)'" wire:key="mini-qty-{{ $line['id'] }}" wire:loading.attr="aria-busy" wire:target="setQuantity" />
                                            @endif
                                        </x-slot:quantity>
                                        <x-slot:actions>
                                            <x-store.button variant="link" wire:click="setQuantity({{ $line['id'] }}, 0)" data-remove-line>{{ $line['service'] ? __('store.cart.remove_service') : __('store.cart.remove') }}<span class="sr-only">: {{ $line['name'] }}</span></x-store.button>
                                        </x-slot:actions>
                                    </x-store.cart-line>
                                </li>
                            @endforeach
                        </ul>
                        @include('store.checkout.exempt-notice', ['lines' => $lines])
                    @endif
                </div>
                @if ($this->count > 0)
                    <x-slot:footer data-cart-sheet-actions>
                        @php
                            $subtotalRows = [['label' => __('store.cart.subtotal'), 'value' => $this->subtotal(), 'total' => true, 'data' => 'mini-subtotal']];
                        @endphp
                        <x-store.summary-list :rows="$subtotalRows" />
                        @if ($issues)
                            <x-store.alert variant="danger" data-mini-issues>{{ __('store.cart.fix_before_checkout') }}</x-store.alert>
                        @endif
                        <x-store.button :href="$pages->url('cart')" :variant="$issues ? 'primary' : 'secondary'" class="w-full">{{ __('store.cart.go_to_cart') }}</x-store.button>
                        @unless ($issues)
                            <x-store.button :href="$pages->url('checkout')" variant="primary" size="lg" class="w-full">{{ __('store.checkout.title') }}</x-store.button>
                        @endunless
                        @if ($justAdded)
                            <x-store.button type="button" variant="ghost" class="w-full" wire:click="close">{{ __('storefront_states.continue_shopping') }}</x-store.button>
                        @endif
                    </x-slot:footer>
                @endif
            </x-store.dialog>
        </div>
    @endif
</div>
