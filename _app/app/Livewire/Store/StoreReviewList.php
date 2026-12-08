<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Reviews\StoreReviewService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The published store reviews of the customer reviews page (YRM-32): the first page with the page itself, more on request.
 * Store reviews never feed any structured data (YRM-33).
 */
final class StoreReviewList extends Component
{
    #[Locked]
    public int $pages = 1;

    public function showMore(): void
    {
        $this->pages++;
    }

    public function render(StoreReviewService $reviews): View
    {
        $limit = max(1, $this->pages) * config()->integer('reviews.page_size');
        $summary = $reviews->summary();

        return view('livewire.store.store-review-list', [
            'summary' => $summary,
            'reviews' => $reviews->latest($limit, app()->getLocale()),
            'hasMore' => $summary !== null && $summary['count'] > $limit,
        ]);
    }
}
