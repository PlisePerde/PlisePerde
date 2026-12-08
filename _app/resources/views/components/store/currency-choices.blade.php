@props(['choices' => []])

@if ($choices !== [])
    @php($return = app(\App\Services\Store\Language\LanguageTargets::class)->for(request())[app()->getLocale()])

    <div {{ $attributes }} data-currency-choices>
        <p class="type-eyebrow locale-heading">{{ __('storefront_states.currency') }}</p>
        <ul role="list" class="flex flex-col">
            @foreach ($choices as $choice)
                <li>
                    @if ($choice['current'] || count($choices) === 1)
                        <span aria-current="true" class="locale-row">
                            <bdi dir="ltr" class="currency-mark">{{ $choice['symbol'] }}</bdi>
                            <span class="min-w-0 flex-1 wrap-anywhere">{{ $choice['name'] }}</span>
                            <bdi dir="ltr" class="type-caption">{{ $choice['code'] }}</bdi>
                            <x-store.icon name="check" size="sm" />
                            <span class="sr-only">{{ __('language_menu.selected') }}</span>
                        </span>
                    @else
                        <form method="post" action="{{ route('region.select') }}" data-region-form>
                            @csrf
                            <input type="hidden" name="country" value="{{ $choice['country'] }}">
                            <input type="hidden" name="return" value="{{ $return }}">
                            <button type="submit" class="tap locale-row">
                                <bdi dir="ltr" class="currency-mark">{{ $choice['symbol'] }}</bdi>
                                <span class="min-w-0 flex-1 wrap-anywhere">{{ $choice['name'] }}</span>
                                <bdi dir="ltr" class="type-caption">{{ $choice['code'] }}</bdi>
                            </button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif
