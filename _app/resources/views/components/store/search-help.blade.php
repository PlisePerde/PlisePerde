@props(['help'])

<section {{ $attributes->class('flex min-w-0 flex-col gap-group') }} aria-labelledby="search-help-heading" data-search-help>
    <h2 id="search-help-heading" class="type-section-title">{{ __('search_results.help_title') }}</h2>

    @if ($help['popular'] !== [])
        <div class="flex flex-col gap-title-desc">
            <h3 class="type-eyebrow">{{ __('search_results.popular') }}</h3>
            <ul role="list" class="flex flex-wrap gap-x-action gap-y-4">
                @foreach ($help['popular'] as $term)
                    <li class="min-w-0"><x-store.chip :href="$term['url']">{{ $term['name'] }}</x-store.chip></li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($help['products'] !== [])
        <div class="flex flex-col gap-stack">
            <h3 class="type-eyebrow">{{ __('search_results.best_sellers') }}</h3>
            <x-store.grid>
                @foreach ($help['products'] as $card)
                    <li><x-store.product-card :card="$card" :from-price="true" /></li>
                @endforeach
            </x-store.grid>
        </div>
    @endif

    <div class="flex flex-col gap-title-desc">
        <h3 class="type-eyebrow">{{ __('search_results.contact') }}</h3>
        <ul role="list" class="flex flex-col gap-list-item">
            @if ($help['whatsapp'] !== null)
                <li><x-store.link class="tap inline-flex items-center break-words underline" :href="$help['whatsapp']" rel="noopener" data-search-whatsapp>{{ __('search_results.whatsapp') }}</x-store.link></li>
            @endif
            @if ($help['phone'] !== null)
                <li><x-store.link class="tap inline-flex items-center break-words underline" :href="$help['phone']['url']">{{ __('search_results.call', ['phone' => $help['phone']['label']]) }}</x-store.link></li>
            @endif
            @if ($help['email'] !== null)
                <li><a class="tap inline-flex min-w-0 items-center break-all underline" href="mailto:{{ $help['email'] }}">{{ __('search_results.email', ['email' => $help['email']]) }}</a></li>
            @endif
        </ul>
    </div>
</section>
