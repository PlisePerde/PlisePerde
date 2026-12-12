<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Product;

/**
 * Stamps `video_added_at` (and the dates of the two how-to videos) when a video of a product is added or replaced and clears it when the
 * video is removed, so the structured data states the day the video came to the page and not the day of the last unrelated edit
 * (ADR-0797, ADR-0798).
 */
final class ProductVideoObserver
{
    public function saving(Product $product): void
    {
        if ($product->isDirty(['video_url', 'video_file'])) {
            $hasVideo = ($product->video_url !== null && $product->video_url !== '') || ($product->video_file !== null && $product->video_file !== '');
            $product->video_added_at = $hasVideo ? now() : null;
        }

        foreach (['measure', 'install'] as $key) {
            if ($product->isDirty("{$key}_video_url")) {
                $product->setAttribute("{$key}_video_added_at", filled($product->getAttribute("{$key}_video_url")) ? now() : null);
            }
        }
    }
}
