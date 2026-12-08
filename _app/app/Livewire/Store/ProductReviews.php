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
 * The reviews of a product page (YRM-21, YRM-22): the first page is rendered with the page itself, sorting and "show more"
 * load the rest. The photo filter stays an address of its own (URL-42), so it arrives locked from the page.
 */
final class ProductReviews extends Component
{
    #[Locked]
    public int $productId;

    #[Locked]
    public bool $photosOnly = false;

    #[Locked]
    public string $allUrl = '';

    #[Locked]
    public string $photosUrl = '';

    #[Locked]
    public int $pages = 1;

    public string $sort = 'newest';

    public function showMore(): void
    {
        $this->pages++;
    }

    public function updatedSort(): void
    {
        $this->pages = 1;
    }

    public function render(ReviewService $reviews, GeneralSettings $general): View
    {
        $sort = ReviewSort::tryFrom($this->sort) ?? ReviewSort::Newest;
        $limit = max(1, $this->pages) * config()->integer('reviews.page_size');
        $total = $reviews->approvedCount($this->productId, $this->photosOnly);

        return view('livewire.store.product-reviews', [
            'summary' => $reviews->summary($this->productId),
            'reviews' => $reviews->approved($this->productId, app()->getLocale(), $limit, $this->photosOnly, $sort),
            'withPhotos' => $reviews->withPhotosCount($this->productId),
            'hasMore' => $total > $limit,
            'sorts' => ReviewSort::cases(),
            'brandName' => $general->brand_name,
        ]);
    }
}
