@props(['menu' => [], 'categories' => []])

@php
    $contacts = app(\App\Services\Store\ShellContact::class)->links();
    $topMenu = app(\App\Services\Store\StoreNavigation::class)->topBar();
    $listed = array_column($menu, 'url');
    $extra = array_values(array_filter($categories, static fn (array $category): bool => ! in_array($category['url'], $listed, true)));
    $highlight = app(\App\Services\Store\HeaderHighlight::class)->current(app()->getLocale(), request()->getPathInfo());
@endphp

{{-- The drawer the app bar's hamburger opens (mobile-pwa.md): every category, the content pages of the header menu, the language choice and the contact links. It stays outside the persisted bar so its links and active state follow the page. --}}
<x-store.drawer name="shell-menu" :title="__('product_page.shell.menu')" side="left">
    @if ($menu !== [] || $extra !== [])
        <nav aria-label="{{ __('store.main_menu') }}">
            <ul role="list" class="flex flex-col">
                @foreach ([...$menu, ...$extra] as $item)
                    <li class="relative min-w-0 border-b border-border">
                        @php($picture = $item['picture'] ?? null)
                        <div @class(['flex min-w-0 items-center', 'pe-12' => ! empty($item['children'])])>
                            <x-store.link :href="$item['url']" :aria-current="($item['active'] ?? false) ? 'page' : null" class="tap type-body flex min-h-11 min-w-0 flex-1 items-center gap-3 break-words text-text-strong active:bg-surface-sunken">
                                @if ($picture instanceof \App\Data\Media\ResponsiveImage)
                                    <img src="{{ $picture->thumb }}" srcset="{{ $picture->srcset }}" sizes="40px" alt="{{ $picture->alt }}" @if (filled($picture->alt)) title="{{ $picture->alt }}" @endif aria-hidden="true" width="40" height="40" loading="lazy" decoding="async" class="size-10 shrink-0 border border-border object-cover">
                                @elseif (is_string($item['image'] ?? null))
                                    <img src="{{ $item['image'] }}" alt="" width="40" height="40" loading="lazy" decoding="async" class="size-10 border border-border object-cover">
                                @endif
                                {{ $item['label'] }}
                            </x-store.link>
                        </div>
                        @if (! empty($item['children']))
                            <details data-submenu class="group">
                                <summary class="tap disclosure-summary absolute inset-e-0 top-0 inline-flex size-11 cursor-pointer items-center justify-center text-text-body"><x-store.icon name="chevron-down" size="sm" class="group-open:rotate-180" /><span class="sr-only">{{ __('storefront_states.submenu', ['name' => $item['label']]) }}</span></summary>
                                <ul role="list" class="flex flex-col pb-2 ps-4">
                                    @foreach ($item['children'] as $child)
                                        <li><x-store.link :href="$child['url']" class="tap flex min-h-11 items-center text-sm break-words active:bg-surface-sunken">{{ $child['label'] }}</x-store.link></li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </li>
                @endforeach
                @if ($highlight !== null)
                    {{-- The highlighted link of the header menu closes the category list (ADR-0828). --}}
                    <li class="pt-3" data-header-highlight>
                        <x-store.link :href="$highlight['url']" :aria-current="$highlight['active'] ? 'page' : null" class="header-highlight header-highlight-row tap type-label">
                            <x-store.icon name="swatch" size="sm" />{{ $highlight['label'] }}
                        </x-store.link>
                    </li>
                @endif
            </ul>
        </nav>
    @endif
    @if ($topMenu !== [])
        <nav aria-label="{{ __('store.top_menu') }}" class="mt-6" data-shell-top-menu>
            <ul role="list" class="flex flex-col">
                @foreach ($topMenu as $item)
                    <li class="relative min-w-0">
                        <x-store.link :href="$item['url']" :prefetch="$item['url'] !== \App\Services\Content\LinkTarget::PLACEHOLDER" :target="$item['new_tab'] ? '_blank' : null" :rel="$item['external'] ? 'noopener' : null" @class(['tap type-body flex min-h-11 items-center break-words text-text-strong active:bg-surface-sunken', 'pe-12' => ! empty($item['children'])])>{{ $item['label'] }}</x-store.link>
                        @if (! empty($item['children']))
                            <details data-submenu class="group">
                                <summary class="tap disclosure-summary absolute inset-e-0 top-0 inline-flex size-11 cursor-pointer items-center justify-center text-text-body"><x-store.icon name="chevron-down" size="sm" class="group-open:rotate-180" /><span class="sr-only">{{ __('storefront_states.submenu', ['name' => $item['label']]) }}</span></summary>
                                <ul role="list" class="flex flex-col pb-2 ps-4">
                                    @foreach ($item['children'] as $child)
                                        <li><x-store.link :href="$child['url']" :target="$child['new_tab'] ? '_blank' : null" :rel="$child['external'] ? 'noopener' : null" class="tap drawer-sublink">{{ $child['label'] }}</x-store.link></li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif
    {{-- Shown by the script only where the shop can still be installed. --}}
    <div class="mt-6" data-install-entry hidden>
        <x-store.button variant="secondary" data-install-open><x-store.icon name="arrow-down-tray" size="sm" />{{ __('store.install_entry') }}</x-store.button>
    </div>
    <x-store.locale-menu variant="sheet" class="mt-6" />
    @if ($contacts !== [])
        <div class="mt-6 flex flex-col gap-1" data-shell-contact>
            <p class="type-eyebrow">{{ __('storefront_states.contact') }}</p>
            <ul role="list" class="flex flex-col">
                @foreach ($contacts as $contact)
                    <li><x-store.link :href="$contact['url']" rel="noopener" class="tap type-body flex items-center wrap-anywhere text-text-strong active:bg-surface-sunken">{{ $contact['label'] }}</x-store.link></li>
                @endforeach
            </ul>
        </div>
    @endif
</x-store.drawer>
