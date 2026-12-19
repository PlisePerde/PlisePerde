<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Localization\ShopClock;
use App\Services\Reviews\ReviewLedger;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The review ledger of the customer reviews page (spec 109): product and store reviews in one list, newest first, grouped by
 * the shop's calendar month. The filter only narrows the list to one kind and writes no address (URL-75); the first page is part
 * of the page itself (YRM-22), more come on request. Nothing here feeds structured data.
 */
final class ReviewLedgerList extends Component
{
    #[Locked]
    public int $pages = 1;

    #[Locked]
    public string $kind = ReviewLedger::ALL;

    public function show(string $kind): void
    {
        if (in_array($kind, ReviewLedger::KINDS, true)) {
            $this->kind = $kind;
            $this->pages = 1;
        }
    }

    public function showMore(): void
    {
        $this->pages++;
    }

    public function render(ReviewLedger $ledger, ShopClock $clock): View
    {
        $locale = app()->getLocale();
        $limit = max(1, $this->pages) * config()->integer('reviews.page_size');
        $counts = $ledger->counts($locale);
        $entries = $ledger->entries($this->kind, $limit, $locale);
        $months = [];

        foreach ($entries as $entry) {
            $month = $clock->monthKey($entry['date']);
            $months[$month] ??= ['label' => $clock->monthName($entry['date'], $locale), 'entries' => []];
            $months[$month]['entries'][] = $entry;
        }

        return view('livewire.store.review-ledger-list', [
            'counts' => $counts,
            'months' => $months,
            'monthCounts' => $ledger->monthCounts($this->kind, $locale),
            'shown' => count($entries),
            'total' => $counts[$this->kind],
        ]);
    }
}
