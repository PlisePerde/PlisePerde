@props(['left' => null, 'href' => null, 'phone' => null, 'phoneE164' => null, 'dismissible' => false])

{{-- Each line of the text is its own message (N-06); nothing slides by itself. A phone shows the first message alone and leaves the number to the app bar and the footer, so the bar stays one line. --}}
@php($messages = array_values(array_filter(array_map(trim(...), preg_split('/\R/u', (string) $left) ?: []))))
<div {{ $attributes->class('on-inverse bg-surface-inverse') }} @if ($dismissible) data-announcement="{{ substr(hash('sha256', (string) $left), 0, 16) }}" @endif role="region" aria-label="{{ __('store.announcement_region') }}" data-announcement-bar>
    <div class="container-page flex min-h-11 flex-wrap items-center justify-between gap-x-4">
        <p class="type-caption flex min-w-0 flex-1 flex-wrap items-center gap-x-6 text-text-inverse">
            @foreach ($messages as $message)
                @if ($href !== null && $loop->first)
                    <x-store.link :href="$href" class="tap inline-flex min-h-11 max-w-full items-center wrap-anywhere underline hover:no-underline">{{ $message }}</x-store.link>
                @else
                    <span @class(['min-w-0 wrap-anywhere py-1', 'max-md:hidden' => ! $loop->first])>{{ $message }}</span>
                @endif
            @endforeach
        </p>
        @if ($phone !== null || $dismissible)
            <div class="ms-auto flex items-center gap-3">
                @if ($phone !== null)
                    <a href="tel:{{ $phoneE164 }}" class="tap type-caption inline-flex min-h-11 items-center whitespace-nowrap text-text-inverse hover:underline max-md:hidden"><bdi dir="ltr">{{ $phone }}</bdi></a>
                @endif
                @if ($dismissible)
                    <button type="button" class="tap inline-flex size-11 items-center justify-center" aria-label="{{ __('store.close_announcement') }}" data-announcement-close><x-store.icon name="x-mark" size="sm" /></button>
                @endif
            </div>
        @endif
    </div>
</div>
