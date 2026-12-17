@props(['choices' => [], 'columns' => false, 'return' => false])

@if ($choices !== [])
    {{-- The countries prices and delivery are worked out for (spec 099): one form, each row a submit button carrying its country, so the list works without a script and stays light. return is the address to come back to; left out it is this page, empty when the list is drawn outside a page (a Livewire update) and the script writes it on submit. --}}
    <form method="post" action="{{ route('region.select') }}" {{ $attributes }} data-region-form data-country-choices>
        @csrf
        <input type="hidden" name="return" value="{{ $return === false ? app(\App\Services\Store\Language\LanguageTargets::class)->for(request())[app()->getLocale()] : $return }}">
        <p class="type-eyebrow locale-heading">{{ __('language_menu.country') }}</p>
        <ul role="list" @class(['flex flex-col' => ! $columns, 'country-grid' => $columns])>
            @foreach ($choices as $choice)
                <li>
                    @if ($choice['current'])
                        <span aria-current="true" class="locale-row">
                            <x-store.country-flag :code="$choice['code']" />
                            <span class="min-w-0 flex-1 wrap-anywhere">{{ $choice['name'] }}</span>
                            <x-store.icon name="check" size="sm" />
                            <span class="sr-only">{{ __('language_menu.selected') }}</span>
                        </span>
                    @else
                        <button type="submit" name="country" value="{{ $choice['code'] }}" class="tap locale-row">
                            <x-store.country-flag :code="$choice['code']" />
                            <span class="min-w-0 flex-1 wrap-anywhere">{{ $choice['name'] }}</span>
                        </button>
                    @endif
                </li>
            @endforeach
        </ul>
    </form>
@endif
