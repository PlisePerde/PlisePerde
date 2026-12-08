<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Models\Media;
use App\Services\Media\ResponsiveImages;
use App\Settings\LegalSettings;

/**
 * The legal guarantee notice of a language (H-02). The official artwork is the shop's upload; it is shown as it is, and a
 * language without a file shows nothing.
 */
final readonly class GuaranteeNotice
{
    public function __construct(private LegalSettings $legal, private ResponsiveImages $images) {}

    /**
     * @return array{image: ResponsiveImage, alt: string}|null
     */
    public function for(string $locale): ?array
    {
        $id = (int) ($this->legal->guarantee_notice_media_ids[$locale] ?? 0);
        $file = $id > 0 ? Media::query()->whereKey($id)->whereNull('trashed_at')->first() : null;
        $image = $file instanceof Media ? $this->images->for($file) : null;

        return $file instanceof Media && $image instanceof ResponsiveImage
            ? ['image' => $image, 'alt' => $file->localizedText('alt', $locale) ?? (string) __('eu_obligations.guarantee_notice', [], $locale)]
            : null;
    }
}
