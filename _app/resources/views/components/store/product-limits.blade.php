@props(['text' => null])

{{-- What the product does not do, said before the order (U-08). --}}
@if (\App\Services\Content\RichText::plain($text) !== '')
    <section {{ $attributes->class('container-page flex min-w-0 flex-col gap-title-desc pb-section') }} aria-labelledby="limits-heading" data-product-limits>
        <h2 id="limits-heading" class="type-section-title">{{ __('wizard_details.limitations_title') }}</h2>
        <div class="rich-text max-w-(--container-prose)">{{ \App\Services\Content\RichText::render($text) }}</div>
    </section>
@endif
