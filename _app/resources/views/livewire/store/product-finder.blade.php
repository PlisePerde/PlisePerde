<div class="flex min-w-0 flex-col gap-section">
    @if ($questions === [])
        <x-store.empty-state :title="__('ds2_pages.empty_title.finder')" :description="__('finder.empty')">
            <x-store.button variant="primary" :href="app(\App\Services\Routing\StorePages::class)->url('contact')">{{ __('storefront_states.contact') }}</x-store.button>
        </x-store.empty-state>
    @else
        @foreach ($questions as $question)
            <x-store.fieldset :legend="$loop->iteration.'. '.$question['name']" legend-class="type-card-title" gap="gap-3" wire:key="question-{{ $question['id'] }}">
                @if ($question['help'] !== null)
                    <p class="type-description">{{ $question['help'] }}</p>
                @endif
                <div class="flex flex-wrap gap-2">
                    @foreach ($question['options'] as $optionId => $label)
                        <x-store.option-pill :selected="($chosen[$question['id']] ?? null) === $optionId" class="min-h-11" wire:click="answer({{ $question['id'] }}, {{ $optionId }})" wire:key="answer-{{ $optionId }}">{{ $label }}</x-store.option-pill>
                    @endforeach
                    <x-store.option-pill :selected="! isset($chosen[$question['id']])" class="min-h-11" wire:click="skip({{ $question['id'] }})">{{ __('finder.any') }}</x-store.option-pill>
                </div>
            </x-store.fieldset>
        @endforeach

        <section class="flex min-w-0 flex-col gap-group" aria-labelledby="finder-results" aria-live="polite">
            <h2 id="finder-results" class="type-section-title">{{ __('finder.results') }}</h2>
            @if ($chosen === [])
                <p class="type-description">{{ __('finder.start') }}</p>
            @elseif ($cards === [])
                <p class="type-description" data-finder-none>{{ __('finder.none') }}</p>
            @else
                <x-store.grid>
                    @foreach ($cards as $card)
                        <li wire:key="found-{{ $card['publicId'] }}"><x-store.product-card :card="$card" :from-price="true" /></li>
                    @endforeach
                </x-store.grid>
            @endif
            @if ($chosen !== [])
                <x-store.button variant="link" class="min-h-11 w-fit" wire:click="restart">{{ __('finder.restart') }}</x-store.button>
            @endif
        </section>
    @endif
</div>
