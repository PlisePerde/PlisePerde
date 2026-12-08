@props(['items', 'title' => null, 'countUp' => false, 'columns' => 4, 'level' => 2, 'id' => null])

@php
    $headingId = $id ?? 'stats-'.substr(md5((string) $title.count($items)), 0, 8);
    $widths = [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3', 4 => 'sm:grid-cols-2 lg:grid-cols-4'];
    $trends = [
        'up' => ['icon' => 'arrow-trending-up', 'color' => 'text-success'],
        'down' => ['icon' => 'arrow-trending-down', 'color' => 'text-danger'],
        'flat' => ['icon' => 'minus', 'color' => 'text-text-muted'],
    ];
    $locale = app()->getLocale();
    $duration = config()->integer('corporate.count_up_milliseconds');
@endphp

{{-- Key figures as a definition list: the label is the term and the figure its definition. Counting up is opt in, starts when the figure is seen, and the final figure is in the page and read out at once. --}}
<section @if ($title !== null) aria-labelledby="{{ $headingId }}" @else aria-label="{{ __('corporate.statistics') }}" @endif {{ $attributes->class('flex min-w-0 flex-col gap-group') }} data-stats data-count-up="{{ $countUp ? 'true' : 'false' }}">
    @if ($title !== null)
        <x-store.title-block :title="$title" :level="$level" :id="$headingId" />
    @endif
    @if ($items === [])
        <x-store.empty-state :title="__('corporate.empty.title')" :description="__('corporate.empty.stats')" />
    @else
        <dl class="card-grid grid grid-cols-1 {{ $widths[$columns] ?? $widths[4] }}">
            @foreach ($items as $item)
                @php
                    $text = ($item['prefix'] ?? '').(is_int($item['value'] ?? null) ? \Illuminate\Support\Number::format($item['value'], locale: $locale) : (string) $item['value']).($item['suffix'] ?? '');
                    $counts = $countUp && is_int($item['value'] ?? null);
                    $trend = $trends[$item['trend'] ?? 'flat'] ?? $trends['flat'];
                @endphp
                <div class="card-tile flex min-w-0 flex-col-reverse justify-end gap-title-desc p-card" data-stat>
                    <dt class="type-caption">{{ $item['label'] }}</dt>
                    <dd class="flex min-w-0 flex-col gap-title-desc-tight wrap-anywhere">
                        @if ($counts)
                            <span class="type-price-lg" aria-hidden="true" x-data="storeCountUp(@js(['value' => $item['value'], 'text' => $text, 'locale' => $locale, 'duration' => $duration]))" x-text="shown">{{ $text }}</span>
                            <span class="sr-only">{{ $text }}</span>
                        @else
                            <span class="type-price-lg">{{ $text }}</span>
                        @endif
                        @if (($item['delta'] ?? null) !== null)
                            <span class="type-body inline-flex items-center gap-1 {{ $trend['color'] }}"><x-store.icon :name="$trend['icon']" size="sm" />{{ $item['delta'] }}<span class="sr-only"> ({{ __('corporate.trend.'.($item['trend'] ?? 'flat')) }})</span></span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif
</section>
