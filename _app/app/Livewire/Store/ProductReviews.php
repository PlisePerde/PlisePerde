<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Enums\ReviewSort;
use App\Services\Reviews\ReviewService;
use App\Settings\GeneralSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The reviews of a product page (YRM-21, YRM-22): the first page is rendered with the page itself; the star and photo filters,
 * sorting and "show more" change the list in place. A filter never writes an address (URL-75), and one filter is on at a time, so
 * the count of the chosen row is always the number of reviews listed. An old photo filter address still arrives locked from the page.
 */
final class ProductReviews extends Component
{
    #[Locked]
    public int $productId;

    #[Locked]
    public bool $photosOnly = false;

    #[Locked]
    public ?int $stars = null;

    #[Locked]
    public int $pages = 1;

    public string $sort = 'newest';

    /**
     * The star filter of the summary: the same star again lets it go; a star without reviews changes nothing.
     */
    public function showStars(int $stars): void
    {
        if ($this->stars === $stars) {
            [$this->stars, $this->pages] = [null, 1];

            return;
        }

        if (app(ReviewService::class)->approvedCount($this->productId, stars: $stars) === 0) {
            return;
        }

        [$this->stars, $this->photosOnly, $this->pages] = [$stars, false, 1];
    }

    public function togglePhotos(): void
    {
        if (! $this->photosOnly && app(ReviewService::class)->withPhotosCount($this->productId) === 0) {
            return;
        }

        [$this->photosOnly, $this->stars, $this->pages] = [! $this->photosOnly, null, 1];
    }

    /**
     * The chip of the chosen filter: every review again, and the focus goes to the first one.
     */
    public function showAll(): void
    {
        [$this->photosOnly, $this->stars, $this->pages] = [false, null, 1];
        $this->dispatch('reviews-filter-cleared');
    }

    public function showMore(): void
    {
        $this->dispatch('reviews-loaded-more', first: $this->pages * config()->integer('reviews.page_size'));
        $this->pages++;
    }

    public function updatedSort(): void
    {
        $this->sort = (ReviewSort::tryFrom($this->sort) ?? ReviewSort::Newest)->value;
        $this->pages = 1;
    }

    public function render(ReviewService $reviews, GeneralSettings $general): View
    {
        $sort = ReviewSort::tryFrom($this->sort) ?? ReviewSort::Newest;
        $pageSize = config()->integer('reviews.page_size');
        $limit = max(1, $this->pages) * $pageSize;
        $total = $reviews->approvedCount($this->productId, $this->photosOnly, $this->stars);
        $withPhotos = $reviews->withPhotosCount($this->productId);

        return view('livewire.store.product-reviews', [
            'summary' => $reviews->summary($this->productId),
            'reviews' => $reviews->approved($this->productId, app()->getLocale(), $limit, $this->photosOnly, $sort, $this->stars),
            'total' => $total,
            'withPhotos' => $withPhotos,
            'hasMore' => $total > $limit,
            'pageSize' => $pageSize,
            'sortOptions' => array_combine(array_column(ReviewSort::cases(), 'value'), array_map(static fn (ReviewSort $option): string => __('product_reviews.sort.'.$option->value), ReviewSort::cases())),
            'filterLabel' => match (true) {
                $this->stars !== null => trans_choice('product_reviews.distribution.stars', $this->stars, ['count' => $this->stars]),
                $this->photosOnly => __('store.reviews.with_photos', ['count' => $withPhotos]),
                default => null,
            },
            'brandName' => $general->brand_name,
        ]);
    }
}
