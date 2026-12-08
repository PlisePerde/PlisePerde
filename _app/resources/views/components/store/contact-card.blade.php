@props(['card'])

<ul class="card-grid grid grid-cols-1 md:grid-cols-2">
    @if ($card['phone'] !== '')
        <li class="card-tile flex min-w-0 flex-col gap-title-desc-tight p-card">
            <span class="type-eyebrow">{{ __('home_content.blocks.phone') }}</span>
            <a href="tel:{{ $card['phone_e164'] }}" class="tap type-card-title inline-flex min-h-11 min-w-0 items-center hover:text-action-primary"><bdi dir="ltr">{{ $card['phone'] }}</bdi></a>
        </li>
    @endif
    @if ($card['email'] !== '')
        <li class="card-tile flex min-w-0 flex-col gap-title-desc-tight p-card">
            <span class="type-eyebrow">{{ __('home_content.blocks.email') }}</span>
            <a href="mailto:{{ $card['email'] }}" class="tap type-card-title inline-flex min-h-11 min-w-0 items-center wrap-anywhere hover:text-action-primary">{{ $card['email'] }}</a>
        </li>
    @endif
    @if ($card['address'] !== '')
        <li class="card-tile flex min-w-0 flex-col gap-title-desc-tight p-card md:col-span-2">
            <span class="type-eyebrow">{{ __('content_cards.address') }}</span>
            <address class="type-body not-italic wrap-anywhere">{{ $card['brand'] }}, {{ $card['address'] }}</address>
        </li>
    @endif
</ul>
