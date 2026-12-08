<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Pricing\PriceHistoryRecorder;

/**
 * Brings the append-only price history in step after a promotion started, ended or was edited: a campaign price enters the
 * history when it begins and leaves it when it ends, so the lowest price of the last thirty days always counts campaigns
 * (KMP-46…KMP-50, DBS-03-0174). The recorder writes a row only where the offered price really moved, so a run that finds
 * nothing new costs reads only.
 */
final readonly class PromotionPriceHistory
{
    private const int CHUNK = 100;

    public function __construct(private PriceHistoryRecorder $recorder) {}

    /**
     * @return int how many published products were checked
     */
    public function sync(): int
    {
        $checked = 0;

        Product::query()->where('status', PublicationStatus::Published->value)->chunkById(self::CHUNK, function ($products) use (&$checked): void {
            foreach ($products as $product) {
                $this->recorder->record($product);
                $checked++;
            }
        });

        return $checked;
    }
}
