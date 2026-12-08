@php
    $hasSuggestions = $groups !== [];
    $option = 0;
    $storePages = app(\App\Services\Routing\StorePages::class);
    $searchUrl = $storePages->url('search');
    // The popular searches load on the first focus, and only while they are not in the page already.
    $focusAttributes = new \Illuminate\View\ComponentAttributeBag($deferPopular ? ['wire:focus.once' => 'loadPopular'] : []);
    // The box under the phone app bar opens in place; only the others turn into a full-screen layer on a phone.
    $overlayAttributes = new \Illuminate\View\ComponentAttributeBag($inline ? [] : [
        'x-bind:class' => "overlay && 'pt-safe max-md:fixed max-md:inset-0 max-md:z-(--z-sheet) max-md:max-w-none max-md:bg-surface max-md:p-3'",
        'x-bind:data-overlay' => 'overlay', 'x-trap.inert.noautofocus.noreturn' => 'overlay', 'x-bind:role' => "overlay ? 'dialog' : null",
        'x-bind:aria-modal' => "overlay ? 'true' : null", 'x-bind:aria-label' => 'overlay ? '.\Illuminate\Support\Js::from(__('store.search')).' : null',
    ]);
    $queryUrl = $hasSuggestions || $empty ? $storePages->url('search', ['q' => $query]) : $searchUrl;
@endphp
<div @class(['relative min-w-0', 'max-w-xl' => ! $inline]) x-data="searchBox({ locale: @js($locale), recentLimit: {{ $recentLimit }}, minChars: {{ $minChars }}, inline: @js($inline) })" {{ $overlayAttributes }} x-on:click.outside="close()" x-on:focusout="leave($event)" x-on:keydown.escape="close()" x-effect="watchList(open, dismissed, recent.length, $wire.query)" data-search-box>
    <form method="get" action="{{ $searchUrl }}" role="search" class="flex gap-2" x-on:submit="remember()">
        @unless ($inline)
            <x-store.icon-button icon="x-mark" :label="__('search_results.close')" variant="outline" class="md:hidden" x-show="overlay" x-cloak x-on:click="leaveOverlay()" data-search-close />
        @endunless
        <label for="{{ $prefix }}q" class="sr-only">{{ __('store.search') }}</label>
        <div class="relative min-w-0 flex-1">
        <x-store.input name="q" :id="$prefix.'q'" type="search" x-ref="input" model="query" :debounce-ms="$debounce" x-on:focus="focus()" :attributes="$focusAttributes" x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)" x-on:input="typing()" x-on:keydown.enter="enter($event)" autocomplete="off" enterkeyhint="search" maxlength="{{ app(\App\Settings\SearchSettings::class)->max_query_length }}" role="combobox" aria-autocomplete="list" aria-expanded="{{ $hasSuggestions ? 'true' : 'false' }}" aria-controls="{{ $prefix.($hasSuggestions ? 'search-suggestions' : 'search-idle-list') }}" placeholder="{{ __('store.search_placeholder') }}" class="ps-3 pe-24 focus:ring-0" />
        <x-store.button type="submit" variant="primary" class="absolute inset-y-0 end-0" x-show="typed" x-cloak>{{ __('store.search') }}</x-store.button>
        </div>
    </form>
    @if ($limited)
        <p class="type-body absolute inset-x-0 top-full z-(--z-sheet) border border-border-subtle bg-surface p-card-compact" role="status" data-search-unavailable>{{ __('search_results.unavailable') }}</p>
    @endif
    <p class="type-body absolute inset-x-0 top-full z-(--z-sheet) border border-border-subtle bg-surface p-card-compact" role="status" x-show="failed" x-cloak>{{ __('search_results.unavailable') }}</p>
    @if ($hasSuggestions)
        <div id="{{ $prefix }}search-suggestions" wire:key="search-suggestions-list" role="listbox" aria-label="{{ __('store.search_suggestions') }}" x-show="! dismissed && longEnough()" class="pb-safe absolute inset-x-0 top-full z-(--z-sheet) max-h-[70dvh] overflow-y-auto overscroll-contain border border-border-subtle bg-surface" data-search-layer data-search-list>
            @foreach ($groups as $group => $items)
                <div role="group" aria-labelledby="{{ $prefix }}search-group-{{ $group }}" wire:key="search-group-{{ $group }}">
                    <p id="{{ $prefix }}search-group-{{ $group }}" role="presentation" class="type-eyebrow px-3 pt-3">{{ __('store.search_groups.'.$group) }}</p>
                    @foreach ($items as $item)
                        <div role="presentation" wire:key="search-item-{{ $group }}-{{ $loop->index }}-{{ $item['url'] }}" class="border-b border-border last:border-b-0">
                            <x-store.search-option :id="$prefix.'search-option-'.(++$option)" :item="$item" :product="$group === 'products'" x-on:click="remember(); $wire.recordPick({{ $total }})" />
                            @if (($item['notifyUrl'] ?? null) !== null)
                                @php($notifyLabel = trans('search_results.notify_for', ['name' => $item['name']]))
                                <x-store.link :id="$prefix.'search-option-'.(++$option)" role="option" aria-selected="false" tabindex="-1" :href="$item['notifyUrl']" :aria-label="$notifyLabel" class="tap type-label flex min-h-11 items-center px-3 underline aria-selected:bg-surface-sunken" data-search-notify>{{ __('store.stock_alert.card_link') }}</x-store.link>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
            <x-store.link :id="$prefix.'search-option-'.(++$option)" role="option" aria-selected="false" tabindex="-1" :href="$queryUrl" class="tap type-label flex min-h-11 items-center border-t border-border px-3 underline hover:bg-surface-muted aria-selected:bg-surface-sunken" wire:key="search-see-all" x-on:click="remember()" data-search-all>{{ __('search_results.see_all', ['count' => $total]) }}</x-store.link>
        </div>
    @elseif ($empty)
        <div id="{{ $prefix }}search-suggestions" wire:key="search-suggestions-empty" role="status" x-show="! dismissed && longEnough()" class="pb-safe type-body absolute inset-x-0 top-full z-(--z-sheet) border border-border-subtle bg-surface p-card-compact" data-search-layer data-search-empty>
            <p>{{ __('search_results.no_suggestions') }}</p>
            <x-store.link :href="$queryUrl" class="tap type-label mt-title-desc inline-flex min-h-11 items-center underline">{{ __('search_results.show_all') }}</x-store.link>
        </div>
    @endif
    <div x-show="open && ! longEnough()" x-cloak class="pb-safe absolute inset-x-0 top-full z-(--z-sheet) max-h-(--sheet-max-height) overflow-y-auto overscroll-contain border border-border-subtle bg-surface" data-search-layer data-search-idle>
        <div x-show="recent.length > 0" class="flex flex-wrap items-center justify-between gap-action px-3 pt-3">
            <p id="{{ $prefix }}search-recent-heading" class="type-eyebrow">{{ __('store.search_recent') }}</p>
            <x-store.button variant="link" x-on:click="forget(); $refs.input.focus()">{{ __('store.search_clear') }}</x-store.button>
        </div>
        <div id="{{ $prefix }}search-idle-list" role="listbox" aria-label="{{ __('search_results.idle_list') }}" data-search-list>
            <template x-if="recent.length > 0">
                <div role="group" aria-labelledby="{{ $prefix }}search-recent-heading" data-recent-searches>
                    <template x-for="(item, index) in recent" x-bind:key="item">
                        <a role="option" aria-selected="false" tabindex="-1" x-bind:id="'{{ $prefix }}search-recent-' + index" x-bind:href="'{{ $searchUrl }}?q=' + encodeURIComponent(item)" class="tap flex min-h-11 items-center border-b border-border px-3 break-words last:border-b-0 hover:bg-surface-muted aria-selected:bg-surface-sunken" x-text="item"></a>
                    </template>
                </div>
            </template>
            @if ($popular !== [])
                <div role="group" aria-labelledby="{{ $prefix }}search-popular-heading" id="{{ $prefix }}search-popular" wire:key="search-popular">
                    <p id="{{ $prefix }}search-popular-heading" role="presentation" class="type-eyebrow px-3 pt-3">{{ __('store.search_popular') }}</p>
                    @foreach ($popular as $item)
                        <div role="presentation" class="border-b border-border last:border-b-0"><x-store.search-option :id="$prefix.'search-popular-'.$loop->index" :item="$item" /></div>
                    @endforeach
                </div>
            @endif
            @if ($idle['products'] !== [])
                <div role="group" aria-labelledby="{{ $prefix }}search-idle-products-heading" wire:key="search-idle-products" data-search-idle-products>
                    <p id="{{ $prefix }}search-idle-products-heading" role="presentation" class="type-eyebrow px-3 pt-3">{{ __('search_results.popular_products') }}</p>
                    @foreach ($idle['products'] as $item)
                        <div role="presentation" class="border-b border-border last:border-b-0"><x-store.search-option :id="$prefix.'search-idle-product-'.$loop->index" :item="$item" :product="true" /></div>
                    @endforeach
                </div>
            @endif
            @if ($idle['categories'] !== [])
                <div role="group" aria-labelledby="{{ $prefix }}search-idle-categories-heading" wire:key="search-idle-categories" data-search-idle-categories>
                    <p id="{{ $prefix }}search-idle-categories-heading" role="presentation" class="type-eyebrow px-3 pt-3">{{ __('search_results.idle_categories') }}</p>
                    @foreach ($idle['categories'] as $item)
                        <div role="presentation" class="border-b border-border last:border-b-0"><x-store.search-option :id="$prefix.'search-idle-category-'.$loop->index" :item="$item" /></div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
