@props(['counts' => [], 'average' => null, 'urls' => [], 'selected' => null, 'clearUrl' => null, 'variant' => 'default', 'action' => null, 'photos' => 0, 'photosAction' => null, 'photosSelected' => false])

@php
    $locale = app()->getLocale();
    ['total' => $total, 'rows' => $rows] = app(\App\Services\Store\Shopping\RatingDistribution::class)->rows($counts);
    $figures = app(\App\Services\Store\Shopping\ShoppingFigures::class);
@endphp

@if ($variant === 'summary')
    @php
        $display = $average === null ? null : \App\Services\Reviews\RatingAverage::display($average, $locale);
        // A row filters only when it can change the list: it has reviews but not all of them; the chosen row stays a button so it can be let go.
        $filters = $action !== null && $total >= 2;
        $filterable = static fn (array $row): bool => $filters && (($row['count'] > 0 && $row['count'] < $total) || (int) $selected === $row['stars']);
        $interactive = collect($rows)->contains($filterable);
    @endphp
    {{-- The review summary of a product page: the boxed average with its stars, the total, and five rows (5 to 1 stars) with a thin dark bar and the count. A row that can narrow the list is a toggle button (aria-pressed) that runs the given Livewire action with its star; the chosen row turns dark and shows a cross. Filters never write an address (URL-75). Rows that cannot change the list stay plain and sit close. The photo row under a hairline narrows the list to reviews with photos. --}}
    <div {{ $attributes->class('flex min-w-0 flex-col gap-stack md:max-lg:grid md:max-lg:grid-cols-[var(--sidebar-width)_minmax(0,1fr)] md:max-lg:items-start md:max-lg:gap-x-10') }} data-rating-distribution data-variant="summary" data-total="{{ $total }}">
        @if ($total === 0)
            <p class="type-body text-text-muted" data-rating-empty>{{ __('shopping.rating.empty') }}</p>
        @else
            <div class="flex min-w-0 flex-col gap-title-desc" data-rating-score>
                @if ($display !== null)
                    <p class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="type-price-lg border border-border-strong px-2 tabular-nums" aria-hidden="true" data-rating-average>{{ $display }}</span>
                        <x-store.stars :value="$average" class="h-5" />
                        <span class="sr-only">{{ __('shopping.rating.average', ['average' => $display]) }}</span>
                    </p>
                @endif
                <p class="type-caption" data-rating-total>{{ trans_choice('shopping.rating.total', $total, ['count' => \Illuminate\Support\Number::format($total, locale: $locale)]) }}</p>
            </div>
            <div class="flex min-w-0 flex-col">
                <ul role="list" aria-label="{{ __('shopping.rating.label') }}" class="rating-rows" data-variant="summary" @if ($interactive) data-interactive @endif>
                    @foreach ($rows as $row)
                        @php
                            $pressed = (int) $selected === $row['stars'];
                            $count = \Illuminate\Support\Number::format($row['count'], locale: $locale);
                        @endphp
                        <li class="rating-row" data-rating-row="{{ $row['stars'] }}">
                            @php
                                ob_start();
                            @endphp
                            <span class="rating-figure inline-flex items-center gap-1"><span aria-hidden="true">{{ $row['stars'] }}</span><x-store.icon name="star" size="xs" /><span class="sr-only">{{ trans_choice('shopping.rating.stars', $row['stars'], ['count' => $row['stars']]) }}</span></span>
                            <progress class="rating-bar" max="{{ max(1, $total) }}" value="{{ $row['count'] }}" aria-hidden="true"></progress>
                            <span class="rating-figure justify-self-end"><span aria-hidden="true">{{ $count }}</span><span class="sr-only">{{ trans_choice('store.reviews.count', $row['count'], ['count' => $count]) }}</span></span>
                            @php
                                $cells = new \Illuminate\Support\HtmlString(ob_get_clean());
                            @endphp
                            @if ($filterable($row))
                                <button type="button" class="rating-row rating-lens items-center" wire:click="{{ $action }}({{ $row['stars'] }})" aria-pressed="{{ $pressed ? 'true' : 'false' }}" aria-label="{{ __('shopping.rating.filter', ['stars' => $row['stars'], 'count' => $count]) }}" data-rating-lens="{{ $row['stars'] }}">{{ $cells }}<x-store.icon :name="$pressed ? 'x-mark' : 'chevron-right'" size="xs" class="justify-self-end" data-rating-lens-mark /></button>
                            @else
                                <div @class(['rating-row items-center', 'rating-row-still' => $interactive])>{{ $cells }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($photosAction !== null && $photos > 0)
                    <div class="group-rule mt-action flex min-w-0 flex-col" data-review-photo-lens>
                        <button type="button" class="rating-lens flex items-center gap-action" wire:click="{{ $photosAction }}" aria-pressed="{{ $photosSelected ? 'true' : 'false' }}" data-rating-lens="photos">
                            <span class="type-label min-w-0 flex-1 break-words">{{ __('store.reviews.with_photos', ['count' => \Illuminate\Support\Number::format($photos, locale: $locale)]) }}</span>
                            <x-store.icon :name="$photosSelected ? 'x-mark' : 'chevron-right'" size="xs" data-rating-lens-mark />
                        </button>
                    </div>
                @endif
            </div>
        @endif
    </div>
@else
{{-- The review summary: the average, the total and five rows (5 to 1 stars) with a drawn bar, the count and the share. Every row is a list item whose words carry the numbers, so the bars are decoration; a row with a url filters the reviews by that star by a plain link. The rows share their columns, which are as wide as their words and wrap them in a narrow box. --}}
<div {{ $attributes->class('flex min-w-0 flex-col gap-stack') }} data-rating-distribution data-total="{{ $total }}">
    @if ($total === 0)
        <p class="type-body text-text-muted" data-rating-empty>{{ __('shopping.rating.empty') }}</p>
    @else
        <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1">
            @if ($average !== null)
                <p class="type-price-lg flex items-center gap-1" data-rating-average><x-store.icon name="star" class="fill-current" />{{ __('shopping.rating.average', ['average' => \App\Services\Reviews\RatingAverage::display($average, $locale)]) }}</p>
            @endif
            <p class="type-body text-text-muted" data-rating-total>{{ trans_choice('shopping.rating.total', $total, ['count' => \Illuminate\Support\Number::format($total, locale: $locale)]) }}</p>
        </div>
        <ul role="list" aria-label="{{ __('shopping.rating.label') }}" class="rating-rows type-body">
            @foreach ($rows as $row)
                @php
                    $url = $urls[$row['stars']] ?? null;
                    $active = (int) $selected === $row['stars'];
                    $label = trans_choice('shopping.rating.stars', $row['stars'], ['count' => $row['stars']]);
                @endphp
                <li class="rating-row" data-rating-row="{{ $row['stars'] }}" @if ($active) aria-current="true" @endif>
                    @php
                        $rowClasses = 'rating-row tap items-center'.($active ? ' bg-surface-muted font-medium' : '').($row['count'] === 0 ? ' text-text-muted' : '');
                        ob_start();
                    @endphp
                    <span class="min-w-0 break-words">{{ $label }}</span>
                    <svg viewBox="0 0 100 4" preserveAspectRatio="none" aria-hidden="true" class="h-2 w-full border border-border-subtle"><rect width="100" height="4" class="fill-surface-sunken" /><rect width="{{ $row['percent'] }}" height="4" class="fill-action-primary" /></svg>
                    <span class="min-w-0 text-end tabular-nums text-text-muted">{{ $row['count'] }} ({{ $figures->percent($row['percent']) }})</span>
                    @php
                        $cells = new \Illuminate\Support\HtmlString(ob_get_clean());
                    @endphp
                    @if ($url !== null && $row['count'] > 0)
                        <x-store.link :href="$url" aria-label="{{ __('shopping.rating.filter', ['stars' => $row['stars'], 'count' => $row['count']]) }}" :mark="false" class="{{ $rowClasses }} hover:bg-surface-muted">{{ $cells }}</x-store.link>
                    @else
                        <div class="{{ $rowClasses }}">{{ $cells }}</div>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($clearUrl !== null && $selected !== null)
            <x-store.link :href="$clearUrl" class="tap type-label inline-flex items-center underline" data-rating-clear>{{ __('shopping.rating.clear') }}</x-store.link>
        @endif
    @endif
</div>
@endif
