@props(['products' => [], 'variant' => 'featured', 'title' => null, 'layout' => 'grid', 'moreUrl' => null])

@php
    $keys = ['featured' => 'featured', 'related' => 'related', 'complementary' => 'complementary', 'recently-viewed' => 'recently_viewed'];
    $heading = $title ?? __('shopping.section.'.($keys[$variant] ?? 'featured'));
@endphp

{{-- A heading and a row of product cards for featured, related, complementary and recently viewed products; a list with no product draws nothing, so a page never shows an empty heading. A scroller is a focusable group that moves sideways by keyboard and snaps to a card. --}}
@if ($products !== [])
    <section {{ $attributes->class('flex min-w-0 flex-col') }} aria-label="{{ $heading }}" data-product-section="{{ $variant }}" data-layout="{{ $layout }}">
        <x-store.section-heading :title="$heading" :link="$moreUrl" :link-label="__('shopping.section.view_all')" />
        @if ($layout === 'scroller')
            <ul role="list" tabindex="0" aria-label="{{ $heading }}" class="card-grid relative flex snap-x snap-mandatory overflow-x-auto overscroll-x-contain focus-visible:focus-ring-inset">
                @foreach ($products as $product)
                    <li class="w-56 max-w-5/6 shrink-0 snap-start sm:w-64"><x-store.product-card :card="$product" /></li>
                @endforeach
            </ul>
        @else
            <x-store.grid>
                @foreach ($products as $product)
                    <li><x-store.product-card :card="$product" /></li>
                @endforeach
            </x-store.grid>
        @endif
    </section>
@endif
