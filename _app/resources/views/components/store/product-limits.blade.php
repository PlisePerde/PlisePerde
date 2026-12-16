@props(['text' => null, 'bare' => false])

{{-- What the product does not do, said before the order (U-08). Inside a tab the tab panel prints the heading. --}}
@if (\App\Services\Content\RichText::plain($text) !== '')
    @if ($bare)
        <div {{ $attributes->class('rich-text max-w-prose border-s-2 border-border-emphasis ps-card') }} data-product-limits>{{ \App\Services\Content\RichText::render($text) }}</div>
    @else
        <section {{ $attributes->class('container-page flex min-w-0 flex-col gap-title-desc pb-section') }} aria-labelledby="limits-heading" data-product-limits>
            <h2 id="limits-heading" class="type-section-title">{{ __('wizard_details.limitations_title') }}</h2>
            <div class="rich-text max-w-(--container-prose)">{{ \App\Services\Content\RichText::render($text) }}</div>
        </section>
    @endif
@endif
