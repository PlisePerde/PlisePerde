@php
    $locale = app()->getLocale();
    $choices = [
        \App\Services\Reviews\ReviewLedger::ALL => 'store.reviews_ledger.filter_all',
        \App\Services\Reviews\ReviewLedger::PRODUCTS => 'store.reviews_ledger.filter_products',
        \App\Services\Reviews\ReviewLedger::STORE => 'store.reviews_ledger.filter_store',
    ];
    $format = static fn (int $count): string => \Illuminate\Support\Number::format($count, locale: $locale);
@endphp
{{-- The review ledger (spec 109 design.md §3.1): the filter of the three kinds with their counts and the one order the list keeps, then the reviews month by month. From lg a month's name stands in a rail beside its reviews and stays in view while they pass; each review is one line of a hairline list, its margin (who and when) beside its words. --}}
<div class="flex min-w-0 flex-col gap-group" data-review-ledger data-kind="{{ $kind }}">
    <div class="flex min-w-0 flex-col gap-stack border-b border-border-subtle pb-group md:flex-row md:items-center md:justify-between">
        <div role="group" aria-label="{{ __('store.reviews_ledger.filter_label') }}" class="review-filter grid min-w-0 grid-cols-3 gap-px border border-border-strong bg-border-strong md:inline-grid md:w-auto">
            @foreach ($choices as $value => $label)
                <button type="button" class="review-filter-choice group flex min-h-11 min-w-0 flex-col items-center justify-center gap-0.5 px-3 py-1.5 text-center sm:flex-row sm:gap-2 md:px-4" wire:click="show('{{ $value }}')" aria-pressed="{{ $kind === $value ? 'true' : 'false' }}" data-review-filter="{{ $value }}">
                    <span class="type-label min-w-0 break-words">{{ __($label) }}</span>
                    <span class="type-caption tabular-nums group-aria-pressed:text-text-inverse" aria-hidden="true">{{ $format($counts[$value]) }}</span>
                    <span class="sr-only">{{ trans_choice('store.reviews.count', $counts[$value], ['count' => $format($counts[$value])]) }}</span>
                </button>
            @endforeach
        </div>
        <p class="type-caption inline-flex items-center gap-1.5"><x-store.icon name="bars-arrow-down" size="sm" />{{ __('store.reviews_ledger.order_note') }}</p>
    </div>

    <div class="flex min-w-0 flex-col gap-section transition-opacity duration-(--duration-base)" wire:loading.class="opacity-60" wire:target="show,showMore">
        @forelse ($months as $month => $group)
            @php($monthId = 'review-month-'.$month)
            <section class="review-month grid min-w-0 grid-cols-1 gap-stack lg:grid-cols-[var(--sidebar-width)_minmax(0,1fr)] lg:items-start lg:gap-group" aria-labelledby="{{ $monthId }}" wire:key="month-{{ $month }}-{{ $kind }}">
                <header class="review-month-rail flex min-w-0 items-baseline justify-between gap-group border-b border-border-strong pb-2 lg:sticky lg:top-stack lg:flex-col lg:items-start lg:gap-1 lg:border-b-0 lg:border-t-2 lg:border-text-strong lg:pt-stack lg:pb-0">
                    <h3 id="{{ $monthId }}" class="review-month-name type-section-title">{{ $group['label'] }}</h3>
                    <p class="type-caption tabular-nums">{{ trans_choice('store.reviews.count', $monthCounts[$month] ?? 0, ['count' => $format($monthCounts[$month] ?? 0)]) }}</p>
                </header>
                <ul role="list" class="grid min-w-0 grid-cols-1 gap-px border border-border-subtle bg-border-subtle">
                    @foreach ($group['entries'] as $entry)
                        <li class="flex min-w-0" wire:key="entry-{{ $entry['key'] }}"><x-store.review-entry :entry="$entry" class="flex-1" /></li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="type-description" data-review-ledger-empty>{{ __('store.reviews_ledger.empty') }}</p>
        @endforelse
    </div>

    @if ($total > 0)
        <div class="flex min-w-0 flex-col items-stretch gap-stack border-t border-border-subtle pt-group sm:flex-row sm:items-center sm:justify-between">
            <p class="type-caption tabular-nums" data-review-shown>{{ __('store.reviews_ledger.shown', ['shown' => $format($shown), 'total' => $format($total)]) }}</p>
            @if ($shown < $total)
                <x-store.button type="button" variant="secondary" class="w-full sm:w-auto" wire:click="showMore" wire:loading.attr="disabled" data-review-more>{{ __('product_reviews.more') }}</x-store.button>
            @endif
        </div>
    @endif
</div>
