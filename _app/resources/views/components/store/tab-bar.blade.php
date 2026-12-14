@props(['items'])

{{-- Persisted across wire:navigate swaps (PWA-08): resources/js/tab-bar.js moves aria-current and the cart badge to match the new page. --}}

<nav aria-label="{{ __('store.tab_bar') }}" {{ $attributes->class('shell-tab-bar pb-safe fixed inset-x-0 bottom-0 z-(--z-shell) border-t border-border bg-surface lg:hidden') }}>
    <ul role="list" class="grid {{ [3 => 'grid-cols-3', 4 => 'grid-cols-4', 5 => 'grid-cols-5'][count($items)] ?? 'grid-cols-5' }}">
        @foreach ($items as $item)
            @php($classes = 'tap type-nav-label relative flex min-h-tab-bar w-full min-w-0 flex-col items-center justify-center gap-0.5 py-1 text-center tracking-tight text-text-muted active:bg-surface-sunken aria-[current]:selected-underline aria-[current]:text-action-primary')
            <li class="flex min-w-0">
                @if (($item['sheet'] ?? null) !== null)
                    {{-- Opens the category sheet instead of leaving the page (PWA-05). --}}
                    <button type="button" data-shell-tab="{{ $loop->index }}" @if ($item['active'] ?? false) aria-current="page" @endif aria-haspopup="dialog" x-data="{ open: false }" x-bind:aria-expanded="open" x-on:{{ $item['sheet'] }}-closed.window="open = false" x-on:click="open = true; $dispatch('open-{{ $item['sheet'] }}', { trigger: $el })" class="{{ $classes }}">
                        <x-store.icon :name="$item['icon']" size="lg" />
                        <span class="max-w-full wrap-anywhere hyphens-auto">{{ $item['label'] }}</span>
                    </button>
                @else
                    <x-store.link :href="$item['url']" :data-shell-tab="$loop->index" :aria-current="($item['active'] ?? false) ? 'page' : null" :data-cart-label="($item['cart'] ?? false) ? __('storefront_states.cart_tab', ['label' => $item['label']]) : null" :data-cart-name="($item['cart'] ?? false) ? $item['label'] : null" :aria-label="($item['cart'] ?? false) ? (($item['badge'] ?? 0) > 0 ? str_replace(':count', (string) $item['badge'], __('storefront_states.cart_tab', ['label' => $item['label']])) : $item['label']) : null" :class="$classes">
                        <x-store.icon :name="$item['icon']" size="lg" />
                        <span class="max-w-full wrap-anywhere hyphens-auto">{{ $item['label'] }}</span>
                        @if (($item['cart'] ?? false) || ($item['badge'] ?? 0) > 0)
                            <span aria-hidden="true" @if ($item['cart'] ?? false) data-cart-badge @endif @if (($item['badge'] ?? 0) === 0) hidden @endif class="type-data absolute top-1 left-1/2 ms-2 bg-action-primary px-1 text-action-primary-fg"><span data-cart-badge-count>{{ $item['badge'] ?? 0 }}</span></span>
                        @endif
                    </x-store.link>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
