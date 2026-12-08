@props(['counts' => [], 'average' => null, 'urls' => [], 'selected' => null, 'clearUrl' => null])

@php
    $locale = app()->getLocale();
    ['total' => $total, 'rows' => $rows] = app(\App\Services\Store\Shopping\RatingDistribution::class)->rows($counts);
    $figures = app(\App\Services\Store\Shopping\ShoppingFigures::class);
@endphp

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
