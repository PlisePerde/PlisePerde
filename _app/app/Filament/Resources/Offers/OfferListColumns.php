<?php

declare(strict_types=1);

namespace App\Filament\Resources\Offers;

use App\Enums\OfferDisplayState;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Offer;
use App\Models\Product;
use App\Services\Offers\OfferState;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What triggers an offer, what it proposes, whether visitors see it and when (BI-01, BI-02).
 */
final class OfferListColumns
{
    /**
     * @return list<TextColumn>
     */
    public static function make(): array
    {
        $state = app(OfferState::class);
        $name = static fn (?int $productId): string => $productId === null ? '—' : ($state->product($productId)['name'] ?? '—');

        return [
            TextColumn::make('pair')->label(__('order_ops.offer.pair'))->wrap()
                ->state(static function (Offer $record) use ($state, $name): string {
                    $trigger = $record->getAttribute('trigger_product_id');
                    $from = $trigger === null ? (string) __('order_ops.offer.category', ['name' => $state->categoryName((int) $record->getAttribute('trigger_category_id'))]) : $name((int) $trigger);

                    return $from.' → '.$name((int) $record->getAttribute('offer_product_id'));
                })
                ->url(static fn (Offer $record): ?string => self::productUrl($state, (int) $record->getAttribute('offer_product_id')))
                ->searchable(query: static fn (Builder $query, string $search): Builder => self::whereProductName($query, $search)),
            TextColumn::make('display_state')->label(__('admin_common.status'))->badge()->state(static fn (Offer $record): OfferDisplayState => $state->of($record)),
            TextColumn::make('starts_at')->label(__('admin.coupons.starts'))->dateTime()->placeholder('—'),
            TextColumn::make('ends_at')->label(__('admin.coupons.ends'))->dateTime()->placeholder('—'),
        ];
    }

    /**
     * @param  Builder<Offer>  $query
     * @return Builder<Offer>
     */
    private static function whereProductName(Builder $query, string $search): Builder
    {
        $products = DB::table('product_translations')->select('product_id')->whereLike('name', '%'.addcslashes($search, '%_\\').'%');

        return $query->where(static fn (Builder $match) => $match->whereIn('offers.trigger_product_id', $products)->orWhereIn('offers.offer_product_id', clone $products));
    }

    private static function productUrl(OfferState $state, int $productId): ?string
    {
        $publicId = $state->product($productId)['public_id'] ?? null;
        $product = $publicId === null ? null : Product::query()->where('public_id', $publicId)->first();

        return $product instanceof Product && ProductResource::canEdit($product) ? ProductResource::getUrl('edit', ['record' => $product]) : null;
    }
}
