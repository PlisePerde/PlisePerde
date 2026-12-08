@props(['offer' => null, 'id' => 'measure-guarantee'])

{{-- The shop's measure guarantee with its limits and its own wording (G-01). --}}
@if ($offer !== null)
    <section {{ $attributes->class('flex min-w-0 flex-col gap-title-desc') }} aria-labelledby="{{ $id }}-heading" data-measure-guarantee>
        <h2 id="{{ $id }}-heading" class="type-section-title">{{ __('measure_guarantee.title') }}</h2>
        <p class="type-body max-w-prose">{{ trans_choice('measure_guarantee.period', $offer['days'], ['days' => $offer['days']]) }}@if ($offer['maxUnits'] !== null) {{ trans_choice('measure_guarantee.units', $offer['maxUnits'], ['count' => $offer['maxUnits']]) }}@endif</p>
        <p class="type-body max-w-prose whitespace-pre-line break-words">{{ $offer['terms'] }}</p>
    </section>
@endif
