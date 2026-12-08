<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Cart;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\PriceDisplay;
use Livewire\Attributes\Locked;

/**
 * The amount the visitor confirms is the amount the page showed (SPT-36, KMP-25): when the server's total for the same choices is no
 * longer the one on the page (a campaign ended, a coupon changed), nothing is ordered and both amounts are shown for a new
 * confirmation. The component declares `formError` and `acceptedLegal`.
 */
trait ConfirmsCheckoutTotals
{
    /** The order total of the last render in minor units; null while the page could not calculate one. */
    #[Locked]
    public ?int $shownTotalMinor = null;

    /** @var array{old: string, new: string}|null */
    public ?array $totalChange = null;

    private function totalStillShown(Cart $cart, ?int $totalMinor): bool
    {
        $this->totalChange = null;

        if ($this->shownTotalMinor === null || $totalMinor === null || $this->shownTotalMinor === $totalMinor) {
            return true;
        }

        $this->totalChange = ['old' => $this->formatTotal($cart, $this->shownTotalMinor), 'new' => $this->formatTotal($cart, $totalMinor)];
        $this->shownTotalMinor = $totalMinor;
        $this->acceptedLegal = [];

        return false;
    }

    private function formatTotal(Cart $cart, int $minor): string
    {
        $display = app(PriceDisplay::class);

        return app(MoneyFormatter::class)->format($display->money($minor, $display->zone($cart)), app()->getLocale());
    }
}
