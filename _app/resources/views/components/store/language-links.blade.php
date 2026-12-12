@props(['links' => []])

@if (count($links) > 1)
    <nav aria-label="{{ __('storefront_states.language') }}" {{ $attributes }} data-language-links>
        <p class="type-eyebrow locale-heading">{{ __('storefront_states.language') }}</p>
        <ul role="list" class="flex flex-col">
            @foreach ($links as $link)
                <li>
                    @if ($link['url'] !== null)
                        <a href="{{ $link['url'] }}" {{ app(\App\Services\Store\LinkNavigation::class)->prefetches($link['url']) ? 'wire:navigate.hover ' : '' }}hreflang="{{ $link['tag'] }}" lang="{{ $link['tag'] }}" @if ($link['current']) aria-current="true" @endif @isset($link['code']) data-language-target="{{ $link['code'] }}" @endisset class="tap locale-row">
                            <x-store.flag :tag="$link['tag']" />
                            <span class="min-w-0 flex-1 wrap-anywhere">{{ $link['name'] }}</span>
                            @if ($link['current'])
                                <x-store.icon name="check" size="sm" />
                            @endif
                        </a>
                    @else
                        {{-- No such page in that language: the button only says so, in that language, and leaves the visitor here. --}}
                        <button type="button" popovertarget="language-notice-{{ $link['code'] }}" lang="{{ $link['tag'] }}" class="tap locale-row" data-language-missing="{{ $link['code'] }}">
                            <x-store.flag :tag="$link['tag']" class="opacity-60" />
                            <span class="flex min-w-0 flex-1 flex-col wrap-anywhere">
                                <span>{{ $link['name'] }}</span>
                                <span class="type-caption text-text-muted">{{ __('language_menu.missing_hint', [], $link['code']) }}</span>
                            </span>
                        </button>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
@endif
