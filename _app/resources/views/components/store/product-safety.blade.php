@props(['warning' => null, 'notices' => [], 'id' => 'safety', 'bare' => false])

@php
    $content = app(\App\Services\Store\ProductSafetyContent::class)->for(is_string($warning) ? $warning : null, $notices);
@endphp
@if ($content !== null)
    {{-- Inside a tab the tab panel prints the heading; on its own the block is a section with one. --}}
    @if ($bare)
        <div {{ $attributes->class('flex min-w-0 flex-col gap-title-desc') }} data-product-safety>
    @else
        <section {{ $attributes->class('container-page flex min-w-0 flex-col gap-title-desc pb-section') }} aria-labelledby="{{ $id }}-heading">
            <h2 id="{{ $id }}-heading" class="type-section-title">{{ __('eu_obligations.safety_title') }}</h2>
    @endif
        @if ($content['manufacturer'] !== '')
            <p class="type-body max-w-prose break-words"><span class="type-label text-text-strong">{{ __('eu_obligations.safety_manufacturer') }}:</span> {{ $content['manufacturer'] }}</p>
        @endif
        @if ($content['operator'] !== '')
            <p class="type-body max-w-prose break-words"><span class="type-label text-text-strong">{{ __('eu_obligations.safety_operator') }}:</span> {{ $content['operator'] }}</p>
        @endif
        @if ($content['warning'] !== '')
            @if ($bare)
                <div class="type-body flex max-w-prose min-w-0 flex-col gap-title-desc-tight break-words border-s-2 border-border-emphasis ps-card" data-safety-warning><span class="type-label inline-flex items-center gap-1.5 text-text-strong"><x-store.icon name="exclamation-triangle" size="sm" class="shrink-0" />{{ __('eu_obligations.safety_warning') }}</span><div class="rich-text">{{ \App\Services\Content\RichText::render($content['warning']) }}</div></div>
            @else
            <div class="type-body max-w-prose min-w-0 break-words"><span class="type-label text-text-strong">{{ __('eu_obligations.safety_warning') }}:</span><div class="rich-text">{{ \App\Services\Content\RichText::render($content['warning']) }}</div></div>
            @endif
        @endif
        @foreach ($content['notices'] as $notice)
            <p class="type-body max-w-prose break-words border-s-2 border-border-emphasis ps-3" data-safety-notice="{{ $notice['key'] }}">
                {{ $notice['text'] }}
                @if ($notice['url'] !== null)
                    <x-store.link :href="$notice['url']" class="tap inline-flex items-center underline">{{ __('product_safety.more') }}</x-store.link>
                @endif
            </p>
        @endforeach
    @if ($bare)
        </div>
    @else
        </section>
    @endif
@endif
