@props(['alternates' => []])

@php($menu = app(\App\Services\Store\StoreNavigation::class)->topBar())

{{-- The thin strip above the header: the top bar menu on the left; the social links, the language and the region on the right. --}}
<div {{ $attributes->class('border-b border-border bg-surface-muted') }} data-topbar>
    <div class="container-page flex min-h-11 flex-wrap items-center justify-between gap-x-4 gap-y-1 text-sm">
        @if ($menu !== [])
            <nav aria-label="{{ __('store.top_menu') }}" class="min-w-0" data-top-menu>
                <ul role="list" class="flex min-w-0 flex-wrap items-center gap-x-6">
                    @foreach ($menu as $item)
                        <li class="min-w-0">
                            <x-store.link :href="$item['url']" :prefetch="$item['url'] !== \App\Services\Content\LinkTarget::PLACEHOLDER" :aria-current="$item['active'] ? 'page' : null" :target="$item['new_tab'] ? '_blank' : null" :rel="$item['external'] ? 'noopener' : null" class="tap inline-flex min-h-11 max-w-full items-center wrap-anywhere {{ $item['active'] ? 'selected-underline text-text-strong' : 'text-text-body hover:text-text-strong' }}">{{ $item['label'] }}</x-store.link>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif
        <div class="ms-auto flex min-w-0 flex-wrap items-center justify-end gap-x-6 gap-y-1">
            <x-store.social-links link-class="text-text-body hover:text-text-strong" />
            <x-store.locale-menu :alternates="$alternates" />
            <x-store.region-selector />
        </div>
    </div>
</div>
