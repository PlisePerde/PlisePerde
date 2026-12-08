@props(['warning' => null, 'notices' => [], 'id' => 'safety'])

@php
    $legal = app(\App\Settings\LegalSettings::class);
    $operator = array_filter([$legal->product_safety_operator_name, $legal->product_safety_operator_address, $legal->product_safety_operator_email], static fn (?string $value): bool => $value !== null && trim($value) !== '');
    $manufacturer = implode(', ', array_filter([trim((string) $legal->product_manufacturer), trim((string) $legal->product_manufacturer_email)], static fn (string $value): bool => $value !== ''));
    $warning = \App\Services\Content\RichText::clean(is_string($warning) ? $warning : null);
@endphp
@if ($operator !== [] || $manufacturer !== '' || $warning !== '' || $notices !== [])
    <section {{ $attributes->class('container-page flex min-w-0 flex-col gap-title-desc pb-section') }} aria-labelledby="{{ $id }}-heading">
        <h2 id="{{ $id }}-heading" class="type-section-title">{{ __('eu_obligations.safety_title') }}</h2>
        @if ($manufacturer !== '')
            <p class="type-body max-w-prose break-words"><span class="type-label text-text-strong">{{ __('eu_obligations.safety_manufacturer') }}:</span> {{ $manufacturer }}</p>
        @endif
        @if ($operator !== [])
            <p class="type-body max-w-prose break-words"><span class="type-label text-text-strong">{{ __('eu_obligations.safety_operator') }}:</span> {{ implode(', ', $operator) }}</p>
        @endif
        @if ($warning !== '')
            <div class="type-body max-w-prose min-w-0 break-words"><span class="type-label text-text-strong">{{ __('eu_obligations.safety_warning') }}:</span><div class="rich-text">{{ \App\Services\Content\RichText::render($warning) }}</div></div>
        @endif
        @foreach ($notices as $notice)
            <p class="type-body max-w-prose break-words border-s-2 border-border-emphasis ps-3" data-safety-notice="{{ $notice['key'] }}">
                {{ $notice['text'] }}
                @if ($notice['url'] !== null)
                    <x-store.link :href="$notice['url']" class="tap inline-flex items-center underline">{{ __('product_safety.more') }}</x-store.link>
                @endif
            </p>
        @endforeach
    </section>
@endif
