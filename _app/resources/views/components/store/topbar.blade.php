@props(['alternates' => []])

@php($menu = app(\App\Services\Store\StoreNavigation::class)->topBar())

{{-- The thin strip above the header: the top bar menu on the left (an item with links under it opens a list, spec 099); the language, currency and country on the right. --}}
<div {{ $attributes->class('border-b border-border bg-surface-muted') }} data-topbar>
    <div class="container-page flex min-h-11 flex-wrap items-center justify-between gap-x-4 gap-y-1 text-sm">
        @if ($menu !== [])
            <nav aria-label="{{ __('store.top_menu') }}" class="min-w-0" data-top-menu>
                <ul role="list" class="flex min-w-0 flex-wrap items-center gap-x-6">
                    @foreach ($menu as $item)
                        @php($children = $item['children'] ?? [])
                        <li @class(['group relative flex min-w-0 items-center' => $children !== [], 'min-w-0' => $children === []]) @if ($children !== []) x-data="{ open: false }" x-on:keydown.escape="if (open) { open = false; $refs.toggle.focus() }" x-on:click.outside="open = false" data-top-submenu @endif>
                            <x-store.link :href="$item['url']" :prefetch="$item['url'] !== \App\Services\Content\LinkTarget::PLACEHOLDER" :aria-current="$item['active'] ? 'page' : null" :target="$item['new_tab'] ? '_blank' : null" :rel="$item['external'] ? 'noopener' : null" class="tap inline-flex min-h-11 max-w-full items-center wrap-anywhere {{ $item['active'] ? 'selected-underline text-text-strong' : 'text-text-body hover:text-text-strong' }}">{{ $item['label'] }}</x-store.link>
                            @if ($children !== [])
                                <button type="button" x-ref="toggle" class="tap inline-flex min-h-11 w-8 items-center justify-center text-text-body hover:text-text-strong" aria-expanded="false" aria-controls="top-submenu-{{ $loop->index }}" x-bind:aria-expanded="open" x-on:click="open = ! open" aria-label="{{ __('storefront_states.submenu', ['name' => $item['label']]) }}" data-submenu-toggle><x-store.icon name="chevron-down" size="size-4" x-bind:class="open && 'rotate-180'" /></button>
                                <ul id="top-submenu-{{ $loop->index }}" role="list" x-bind:class="{ 'flex!': open }" class="top-submenu group-focus-within:flex group-hover:flex">
                                    @foreach ($children as $child)
                                        <li><x-store.link :href="$child['url']" :aria-current="$child['active'] ? 'page' : null" :target="$child['new_tab'] ? '_blank' : null" :rel="$child['external'] ? 'noopener' : null" class="tap locale-row">{{ $child['label'] }}</x-store.link></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif
        <div class="ms-auto flex min-w-0 flex-wrap items-center justify-end gap-x-6 gap-y-1">
            <x-store.locale-menu :alternates="$alternates" />
        </div>
    </div>
</div>
