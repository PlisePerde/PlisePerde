@props(['choices' => []])

@if ($choices !== [])
    {{-- One form for the currency rows (spec 099): each row a submit button carrying the first country of its zone, the chosen row a marked line; it works without a script and stays light. --}}
    <form method="post" action="{{ route('region.select') }}" {{ $attributes }} data-region-form data-currency-choices>
        @csrf
        <input type="hidden" name="return" value="{{ app(\App\Services\Store\Language\LanguageTargets::class)->for(request())[app()->getLocale()] }}">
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
                        <button type="submit" name="country" value="{{ $choice['country'] }}" class="tap locale-row">
                            <bdi dir="ltr" class="currency-mark">{{ $choice['symbol'] }}</bdi>
                            <span class="min-w-0 flex-1 wrap-anywhere">{{ $choice['name'] }}</span>
                            <bdi dir="ltr" class="type-caption">{{ $choice['code'] }}</bdi>
                        </button>
                    @endif
                </li>
            @endforeach
        </ul>
    </form>
@endif
