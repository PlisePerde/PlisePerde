<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;
use App\Settings\CatalogSettings;
use Illuminate\Container\Attributes\Scoped;

/**
 * The library pictures a product or a category without one of its own shows (ADR-0822, DPX-01): the one place that reads the
 * catalog settings, once per request. A picture that is gone, in the bin or not an image counts as none.
 */
#[Scoped]
final class DefaultPictures
{
    /** @var array<int, Media|null> */
    private array $found = [];

    public function __construct(private readonly CatalogSettings $settings) {}

    public function product(): ?Media
    {
        return $this->find($this->settings->default_product_media_id);
    }

    public function category(): ?Media
    {
        return $this->find($this->settings->default_category_media_id);
    }

    private function find(?int $id): ?Media
    {
        if ($id === null) {
            return null;
        }

        if (! array_key_exists($id, $this->found)) {
            $this->found[$id] = Media::query()->notTrashed()->where('mime_type', 'like', 'image/%')->find($id);
        }

        return $this->found[$id];
    }
}
