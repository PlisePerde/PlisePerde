@php($headingId = 'store-reviews-heading'.($number === '' ? '' : '-'.$number))
<section class="section-space-top min-w-0" aria-labelledby="{{ $headingId }}">
    <x-store.section-heading :title="$block['title'] ?? __('store.store_reviews.title')" :number="$number" :id="$headingId" />
    <x-store.store-rating class="pb-stack" />
    <ul class="card-grid grid grid-cols-1 md:grid-cols-3">
        @foreach ($block['reviews'] as $review)
            <li class="card-tile flex min-w-0 flex-col gap-title-desc p-card">
                <x-store.store-review-card :review="$review" />
            </li>
        @endforeach
    </ul>
</section>
