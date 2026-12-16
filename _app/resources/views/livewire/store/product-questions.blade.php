@php($locale = app()->getLocale())
{{-- The questions tab, in the same order as the reviews beside it (DS-45o): on the left how many questions are answered, how an answer arrives and the way to ask; on the right each question with the shop's answer in the reply box the reviews use, a quiet helpful vote, and the form at the end. The tab panel carries the heading. --}}
<x-store.columns layout="sidebar-left" class="lg:gap-x-10" aria-label="{{ __('store.questions.title') }}" data-product-questions>
    <div class="flex min-w-0 flex-col gap-stack lg:sticky lg:top-stack lg:low:static" data-question-summary>
        @if ($items !== [])
            <p class="flex min-w-0 flex-wrap items-center gap-x-title-desc gap-y-1">
                <span class="type-price-lg border border-border-strong px-2 tabular-nums" aria-hidden="true">{{ \Illuminate\Support\Number::format(count($items), locale: $locale) }}</span>
                <span class="type-caption" aria-hidden="true">{{ trans_choice('store.questions.answered', count($items)) }}</span>
                <span class="sr-only">{{ trans_choice('store.questions.count', count($items), ['count' => \Illuminate\Support\Number::format(count($items), locale: $locale)]) }}</span>
            </p>
        @else
            <p class="type-body text-text-strong">{{ __('store.questions.none') }}</p>
        @endif
        <p class="type-caption max-w-prose">{{ __('store.questions.lead') }}</p>
        <x-store.button variant="secondary" href="#ask-question" :prefetch="false" class="self-start" data-question-ask>{{ __('store.questions.ask') }}</x-store.button>
    </div>

    <div class="flex min-w-0 flex-col gap-section">
        @if ($voteNotice)
            <x-store.alert variant="danger">{{ $voteNotice }}</x-store.alert>
        @endif

        @if ($items !== [])
            <ul role="list" class="flex min-w-0 flex-col divide-y divide-border border-y border-border">
                @foreach ($items as $item)
                    <li class="min-w-0 py-group" wire:key="question-{{ $item['id'] }}" data-question>
                        <article class="flex min-w-0 flex-col gap-paragraph">
                            <div class="flex min-w-0 flex-col gap-title-desc-tight">
                                <h3 class="type-card-title break-words" lang="{{ $item['locale'] }}">{{ $item['question'] }}</h3>
                                <p class="type-caption flex min-w-0 flex-wrap gap-x-2">
                                    <span class="break-words">{{ $item['author'] }}</span>
                                    <span aria-hidden="true">·</span>
                                    <span>{{ app(\App\Services\Localization\ShopClock::class)->displayDate($item['asked']) }}</span>
                                    @if ($item['locale'] !== $locale)
                                        <span aria-hidden="true">·</span>
                                        <span>{{ __('product_reviews.written_in', ['language' => \App\Services\Localization\LanguageLabel::of($item['locale'], $locale)]) }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="card-tile flex min-w-0 flex-col gap-title-desc-tight p-card-compact" data-question-answer>
                                <p class="flex min-w-0 flex-wrap items-baseline gap-x-2 gap-y-1">
                                    <span class="type-label min-w-0 wrap-anywhere text-text-strong">{{ $brandName }}</span>
                                    <span class="type-caption">{{ __('store.store_reviews.reply') }}</span>
                                    <span class="type-caption" aria-hidden="true">·</span>
                                    <span class="type-caption">{{ app(\App\Services\Localization\ShopClock::class)->displayDate($item['date']) }}</span>
                                </p>
                                <p class="type-body break-words" lang="{{ $item['locale'] }}">{{ $item['answer'] }}</p>
                                @if ($item['edited'])
                                    <x-store.edited-notice />
                                @endif
                            </div>
                            <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1" wire:key="vote-{{ $item['id'] }}" data-question-vote>
                                <span class="type-caption w-full sm:w-auto">{{ __('store.questions.helpful_prompt') }}</span>
                                <span class="flex min-w-0 flex-wrap gap-x-2 max-sm:-ms-(--spacing-card-compact)"><x-store.button variant="ghost" size="sm" wire:click="vote({{ \Illuminate\Support\Js::from($item['id']) }}, true)"><x-store.icon name="hand-thumb-up" size="sm" />{{ __('store.questions.helpful') }} ({{ \Illuminate\Support\Number::format($item['helpful'], locale: $locale) }})</x-store.button>
                                <x-store.button variant="ghost" size="sm" wire:click="vote({{ \Illuminate\Support\Js::from($item['id']) }}, false)"><x-store.icon name="hand-thumb-down" size="sm" />{{ __('store.questions.unhelpful') }} ({{ \Illuminate\Support\Number::format($item['unhelpful'], locale: $locale) }})</x-store.button></span>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif

        <section id="ask-question" tabindex="-1" class="flex min-w-0 flex-col gap-stack focus-visible:focus-ring-inset" aria-labelledby="ask-question-title" data-question-form>
            <h3 id="ask-question-title" class="type-card-title break-words">{{ __('store.questions.form_title') }}</h3>
            <livewire:store.product-question-form :product-id="$productId" lazy />
        </section>
    </div>
</x-store.columns>
