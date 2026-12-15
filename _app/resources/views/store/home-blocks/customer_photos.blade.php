@php($headingId = 'customer-photos-heading'.($number === '' ? '' : '-'.$number))
<section class="section-space-top min-w-0" aria-labelledby="{{ $headingId }}" data-customer-photos>
    <x-store.section-heading :title="$block['title'] ?? __('gallery.title')" :number="$number" :id="$headingId" />
    <ul role="list" class="store-grid grid gap-grid-gap md:grid-cols-4">
        @foreach ($block['photos'] as $photo)
            <li class="flex min-w-0 flex-col gap-title-desc-tight">
                <img src="{{ $photo['src'] }}" alt="{{ __('gallery.photo', ['product' => $photo['product']]) }}" @if (filled(__('gallery.photo', ['product' => $photo['product']]))) title="{{ __('gallery.photo', ['product' => $photo['product']]) }}" @endif width="600" height="600" loading="lazy" decoding="async" class="aspect-square w-full object-cover">
                @if ($photo['url'] !== null)
                    <x-store.link :href="$photo['url']" class="tap type-item-title inline-flex min-h-11 items-center break-words underline">{{ $photo['product'] }}</x-store.link>
                @endif
            </li>
        @endforeach
    </ul>
</section>
