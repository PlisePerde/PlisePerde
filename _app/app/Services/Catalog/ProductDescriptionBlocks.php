<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Contracts\ContentDocumentKeeper;
use App\Exceptions\Content\PageException;
use App\Models\Product;
use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichBlocks;
use App\Services\Media\MediaUsage;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The blocks below a product's description (headings, lists, tables, pictures, video, files), stored with the language's
 * other texts; only a language that has a translation row keeps them.
 */
final readonly class ProductDescriptionBlocks
{
    public function __construct(private MediaUsage $usage, private ContentDocumentKeeper $documents) {}

    /**
     * @param  array<string, array<int|string, mixed>>  $blocksByLocale  as the form's builder gave them
     *
     * @throws PageException
     */
    public function save(Product $product, array $blocksByLocale): void
    {
        foreach ($blocksByLocale as $locale => $blocks) {
            try {
                $document = PageBlocks::document($blocks);
            } catch (InvalidArgumentException) {
                throw PageException::tooLarge($locale);
            }

            $row = DB::table('product_translations')->where('product_id', $product->id)->where('locale', $locale);
            $previous = $row->value('content_blocks');
            $row->update(['content_blocks' => $document['blocks'] === [] ? null : $this->documents->keepUnchanged(is_string($previous) ? $previous : null, $document)]);
            $this->usage->sync($product, 'blocks.'.$locale, RichBlocks::mediaIds($document['blocks']));
        }

        // Written with the query builder (no model event): the product page, its mirror and the listings must not keep the old blocks.
        $versions = app(CacheVersions::class);
        $versions->bumpContentAfterCommit();
        $versions->bumpAfterCommit(ListingCatalog::CACHE_GROUP);

        $product->unsetRelation('translations');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function of(Product $product, string $locale): array
    {
        $document = $product->translation($locale)?->getAttribute('content_blocks');

        return is_array($document) ? array_values(array_filter((array) ($document['blocks'] ?? []), is_array(...))) : [];
    }
}
