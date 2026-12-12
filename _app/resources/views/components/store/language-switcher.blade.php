@props(['alternates' => []])

@php
    $links = app(\App\Services\Store\LanguageSwitcher::class)->links($alternates);
@endphp

@if ($links !== [])
    <nav aria-label="{{ __('locale_suggestion.switcher') }}" {{ $attributes->class('border-t border-border bg-surface-muted') }}>
        <ul role="list" class="container-page flex flex-wrap gap-x-6 gap-y-1 py-3 text-sm text-text-body">
            @foreach ($links as $link)
                <li>
                    @if ($link['url'] !== null)
                        <a href="{{ $link['url'] }}" {{ app(\App\Services\Store\LinkNavigation::class)->prefetches($link['url']) ? 'wire:navigate.hover ' : '' }}hreflang="{{ $link['tag'] }}" lang="{{ $link['tag'] }}" @if ($link['current']) aria-current="true" @endif data-language-target="{{ $link['code'] }}" @class(['tap inline-flex min-h-11 min-w-11 items-center gap-2 hover:text-action-primary', 'font-semibold text-text-strong' => $link['current']])><x-store.flag :tag="$link['tag']" />{{ $link['name'] }}</a>
                    @else
                        <button type="button" popovertarget="language-notice-{{ $link['code'] }}" lang="{{ $link['tag'] }}" class="tap inline-flex min-h-11 min-w-11 items-center gap-2 hover:text-action-primary" data-language-missing="{{ $link['code'] }}"><x-store.flag :tag="$link['tag']" class="opacity-60" />{{ $link['name'] }}</button>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
@endif
