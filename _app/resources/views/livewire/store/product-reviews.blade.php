@php($locale = app()->getLocale())
<x-store.columns layout="sidebar-left" class="lg:gap-x-10" data-product-reviews>
    <div class="min-w-0 lg:sticky lg:top-stack lg:low:static" data-testid="rating-summary">
        <x-store.rating-distribution variant="summary" :counts="$summary['distribution'] ?? []" :average="$summary['average'] ?? null" :selected="$stars" action="showStars" :photos="$withPhotos" photos-action="togglePhotos" :photos-selected="$photosOnly" data-testid="rating-distribution" />
    </div>
    <div class="flex min-w-0 flex-col gap-stack">
        <p class="sr-only" role="status" aria-live="polite" aria-atomic="true" data-review-status>{{ trans_choice('store.reviews.count', $total, ['count' => \Illuminate\Support\Number::format($total, locale: $locale)]) }}</p>
        <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-stack gap-y-2" data-review-toolbar>
            @if ($filterLabel !== null)
                <x-store.filter-chip :label="$filterLabel" wire:click="showAll" data-review-lens-chip />
            @endif
            <x-store.field name="review-sort" :label="__('product_reviews.sort.label')" class="ms-auto max-lg:hidden lg:flex-row lg:items-center lg:gap-action" data-review-sort>
                <x-store.select name="review-sort" :options="$sortOptions" :selected="$sort" wire:model.live="sort" data-testid="review-sort" />
            </x-store.field>
            <div class="ms-auto flex min-w-0 items-center gap-action lg:hidden" data-review-sort>
                <span id="review-sort-label" class="type-label break-words text-text-strong">{{ __('product_reviews.sort.label') }}</span>
                <x-store.button variant="secondary" size="sm" id="review-sort-button" aria-labelledby="review-sort-label review-sort-button" aria-haspopup="dialog" x-on:click="$dispatch('open-review-sort', { trigger: $el })" data-review-sort-button>{{ $sortOptions[$sort] }}<x-store.icon name="chevron-up-down" size="sm" /></x-store.button>
            </div>
        </div>
        <ul role="list" class="flex min-w-0 flex-col divide-y divide-border border-y border-border" wire:loading.class="opacity-60" wire:loading.attr="aria-busy" wire:target="showStars, togglePhotos, showAll, sort">
            @foreach ($reviews as $review)
                <li class="min-w-0 py-group focus-visible:focus-ring-inset" tabindex="-1" wire:key="review-{{ $review['id'] }}" data-testid="review" data-review-item>
                    <x-store.product-review :review="$review" :reply-author="$brandName" />
                </li>
            @endforeach
        </ul>
        @if ($total > $pageSize)
            <x-store.load-more id="reviews-more" class="self-center" :shown="count($reviews)" :total="$total" :action="$hasMore ? 'showMore' : null" data-testid="reviews-more" data-reviews-more />
        @endif
        <x-store.bottom-sheet name="review-sort" :title="__('product_reviews.sort.label')">
            <x-store.fieldset :legend="__('product_reviews.sort.label')" legend-hidden gap="gap-0">
                @foreach ($sortOptions as $value => $label)
                    <x-store.radio name="review-sort-sheet" :value="$value" :label="$label" :checked="$sort === $value" wire:model.live="sort" x-on:change="$dispatch('close-review-sort')" />
                @endforeach
            </x-store.fieldset>
        </x-store.bottom-sheet>
    </div>
</x-store.columns>
