<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Models\Media;
use App\Services\Cache\RequestMemo;
use App\Services\Media\ResponsiveImages;
use App\Settings\AppearanceSettings;

/**
 * The payment and trust marks the shop chose from its library, in the chosen order, for the footer and the order button
 * (N-05, S-07). A file that left the library is skipped.
 */
final readonly class PaymentMarks
{
    public function __construct(private AppearanceSettings $appearance, private ResponsiveImages $images, private RequestMemo $memo) {}

    /**
     * @return list<array{image: ResponsiveImage, alt: string}>
     */
    public function for(string $locale): array
    {
        return $this->memo->remember('payment-marks:'.$locale, function () use ($locale): array {
            $ids = array_map(intval(...), $this->appearance->payment_mark_media_ids);
            $media = $ids === [] ? collect() : Media::query()->whereIn('id', $ids)->whereNull('trashed_at')->get()->keyBy('id');
            $marks = [];

            foreach ($ids as $id) {
                $file = $media->get($id);
                $image = $file instanceof Media ? $this->images->for($file) : null;

                if ($file instanceof Media && $image instanceof ResponsiveImage) {
                    $marks[] = ['image' => $image, 'alt' => $file->localizedText('alt', $locale) ?? $file->name];
                }
            }

            return $marks;
        });
    }
}
