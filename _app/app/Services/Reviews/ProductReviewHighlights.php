<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\Media\ResponsiveImage;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Routing\ContentUrl;
use App\Services\Store\ProductCardMedia;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The product reviews of the home page (spec 087 design.md, "Ana sayfa değerlendirmeler bölümü"): the rating of every approved
 * review of a published product, and the latest of them with the product each one is about, so a visitor can go and see it.
 * Only products with an address in the language are taken; a review of a product that cannot be opened is not shown.
 */
final readonly class ProductReviewHighlights
{
    public function __construct(private ContentUrl $urls, private ProductCardMedia $pictures) {}

    /**
     * @return array{count: int, average: string}|null null without an approved review
     */
    public function summary(): ?array
    {
        $total = $this->approved()->selectRaw('COUNT(*) AS review_count, SUM(r.rating) AS rating_sum')->first();
        $count = (int) ($total->review_count ?? 0);

        return $total === null || $count === 0 ? null : ['count' => $count, 'average' => RatingAverage::decimal((int) $total->rating_sum, $count)];
    }

    /**
     * The newest reviews: those written in the page's language first (YRM-26), then those of made-to-measure blinds, which is what
     * the shop makes, ahead of samples and accessories.
     *
     * @return list<array{rating: int, title: string|null, body: string|null, author: string, date: string, locale: string, product: string, path: string, image: ResponsiveImage|null}>
     */
    public function latest(int $limit, string $locale): array
    {
        $rows = $this->approved()
            ->join('product_translations as t', static fn ($join) => $join->on('t.product_id', '=', 'r.product_id')->where('t.locale', $locale))
            ->join('slugs as s', static fn ($join) => $join->on('s.product_id', '=', 'r.product_id')->where('s.locale', $locale))
            ->orderByRaw('CASE WHEN r.locale = ? THEN 0 ELSE 1 END', [$locale])
            ->orderByRaw('CASE WHEN p.type = ? THEN 0 ELSE 1 END', [ProductType::MadeToMeasure->value])
            ->orderByDesc('r.id')->limit($limit)
            ->get(['r.product_id', 'r.rating', 'r.title', 'r.body', 'r.author_display_name', 'r.created_at', 'r.locale', 't.name', 's.slug']);
        $products = Product::query()->with('media')->whereIn('id', $rows->pluck('product_id')->unique()->all())->get()->keyBy('id');
        $reviews = [];

        foreach ($rows as $row) {
            $product = $products->get((int) $row->product_id);

            $reviews[] = [
                'rating' => (int) $row->rating,
                'title' => is_string($row->title) && $row->title !== '' ? ContactDetailMask::apply($row->title) : null,
                'body' => is_string($row->body) && $row->body !== '' ? ContactDetailMask::apply($row->body) : null,
                'author' => (string) $row->author_display_name,
                'date' => (string) $row->created_at,
                'locale' => (string) $row->locale,
                'product' => (string) $row->name,
                'path' => $this->urls->path((string) $row->slug, $locale),
                'image' => $product instanceof Product ? $this->pictures->card($product, (string) $row->name, $locale) : null,
            ];
        }

        return $reviews;
    }

    private function approved(): Builder
    {
        return DB::table('reviews as r')->join('products as p', 'p.id', '=', 'r.product_id')
            ->where('r.status', 'approved')->where('p.status', PublicationStatus::Published->value);
    }
}
