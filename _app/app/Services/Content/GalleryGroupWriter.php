<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\GalleryGroup;
use App\Models\Page;
use App\Services\Localization\TranslationWriter;
use Illuminate\Support\Facades\DB;

/**
 * Creates and changes a picture group of the gallery page together with its names, in one transaction (spec 095). A new group
 * goes to the end of the page's order.
 */
final readonly class GalleryGroupWriter
{
    private const array TRANSLATED = ['name'];

    public function __construct(private TranslationWriter $translations) {}

    /**
     * A name is plain text: tags are dropped and the ends trimmed before it is written, so a pasted fragment never reaches the page.
     *
     * @param  array<string, mixed>  $translations
     * @return array<string, mixed>
     */
    private function plain(array $translations): array
    {
        return array_map(static fn (mixed $row): mixed => is_array($row) && is_string($row['name'] ?? null) ? ['name' => trim(strip_tags($row['name']))] + $row : $row, $translations);
    }

    /**
     * @param  array<string, mixed>  $data  group columns
     * @param  array<string, mixed>  $translations  per language
     */
    public function create(Page $page, array $data, array $translations): GalleryGroup
    {
        return DB::transaction(function () use ($page, $data, $translations): GalleryGroup {
            $group = new GalleryGroup($data);
            $group->setAttribute('page_id', $page->getKey());
            $group->setAttribute('sort_order', (int) GalleryGroup::query()->where('page_id', $page->getKey())->max('sort_order') + 1);
            $group->save();
            $this->translations->write($group, $this->plain($translations), self::TRANSLATED);

            return $group;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $translations
     */
    public function update(GalleryGroup $group, array $data, array $translations): void
    {
        DB::transaction(function () use ($group, $data, $translations): void {
            $group->update($data);
            $this->translations->write($group, $this->plain($translations), self::TRANSLATED);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function translationsOf(GalleryGroup $group): array
    {
        return $this->translations->read($group, self::TRANSLATED);
    }
}
