@props(['links' => null])

@php
    $links ??= [['target' => 'main', 'label' => __('store.skip_to_content')]];
    $element = count($links) > 1 ? 'nav' : 'div';
@endphp

{{-- The first stops of the keyboard path: each link is hidden until it has focus, then shows at the top of the page and moves focus to its target. The first link is always the main content; more can be added (navigation, search, footer) as long as the target exists on the page. --}}
<{{ $element }} {{ $attributes->class('contents') }} data-skip-links @if ($element === 'nav') aria-label="{{ __('layout.skip_links.label') }}" @endif>
    @foreach ($links as $link)
        <x-store.link :href="'#'.$link['target']" class="sr-only focus:not-sr-only focus:absolute focus:start-0 focus:top-0 focus:z-(--z-toast) focus:inline-flex focus:min-h-11 focus:items-center focus:bg-surface focus:p-3">{{ $link['label'] }}</x-store.link>
    @endforeach
</{{ $element }}>
