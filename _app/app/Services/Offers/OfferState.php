<?php

declare(strict_types=1);

namespace App\Services\Offers;

use App\Enums\OfferDisplayState;
use App\Enums\PublicationStatus;
use App\Models\Offer;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * The state of an offer as the storefront sees it, and the names of its two sides in the shop's main language.
 */
final class OfferState
{
    /** @var array<int, array{name: string, published: bool, public_id: string}|null> */
    private array $products = [];

    public function __construct(private readonly Locales $locales) {}

    public function of(Offer $offer): OfferDisplayState
    {
        $now = now();

        return match (true) {
            ! (bool) $offer->getAttribute('is_active') => OfferDisplayState::Off,
            $offer->getAttribute('ends_at') !== null && $now->greaterThan((string) $offer->getAttribute('ends_at')) => OfferDisplayState::Ended,
            ! $this->isPublished((int) $offer->getAttribute('offer_product_id')) => OfferDisplayState::ProductUnpublished,
            $offer->getAttribute('starts_at') !== null && $now->lessThan((string) $offer->getAttribute('starts_at')) => OfferDisplayState::Scheduled,
            default => OfferDisplayState::Live,
        };
    }

    public function isPublished(int $productId): bool
    {
        return $this->product($productId)['published'] ?? false;
    }

    /**
     * @return array{name: string, published: bool, public_id: string}|null
     */
    public function product(int $productId): ?array
    {
        if (! array_key_exists($productId, $this->products)) {
            $locale = $this->locales->default()->code;
            $row = DB::table('products as p')->leftJoin('product_translations as t', static fn ($join) => $join->on('t.product_id', '=', 'p.id')->where('t.locale', $locale))
                ->where('p.id', $productId)->first(['p.public_id', 'p.status', 't.name']);
            $this->products[$productId] = $row === null ? null : ['name' => (string) ($row->name ?? $row->public_id), 'published' => $row->status === PublicationStatus::Published->value, 'public_id' => (string) $row->public_id];
        }

        return $this->products[$productId];
    }

    public function categoryName(int $categoryId): string
    {
        return (string) (DB::table('category_translations')->where('category_id', $categoryId)->where('locale', $this->locales->default()->code)->value('name') ?? '#'.$categoryId);
    }
}
