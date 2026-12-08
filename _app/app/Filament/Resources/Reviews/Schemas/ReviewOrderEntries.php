<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews\Schemas;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\Returns\ReturnDeliveryAge;
use App\Services\Reviews\ReviewLineSummary;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Where a review comes from: the order, the product, what was chosen and who bought it, each linked only for staff who may
 * open it (docs/06-panels/blueprints/admin-review.md, AB-04).
 */
final class ReviewOrderEntries
{
    /**
     * @return list<TextEntry>
     */
    public static function make(): array
    {
        $order = static fn (Review $record): ?Order => Order::query()->find($record->order_id);

        return [
            TextEntry::make('order_link')->label(__('admin.orders.number'))->placeholder('—')
                ->state(static fn (Review $record): ?string => $order($record)?->order_number)
                ->url(static function (Review $record) use ($order): ?string {
                    $found = $order($record);

                    return $found instanceof Order && OrderResource::canView($found) ? OrderResource::getUrl('view', ['record' => $found]) : null;
                }),
            TextEntry::make('product_link')->label(__('order_ops.moderation.product_page'))->placeholder('—')
                ->state(static fn (Review $record): string => (string) __('order_ops.moderation.open_product'))
                ->url(static function (Review $record): ?string {
                    $product = Product::query()->find($record->product_id);

                    return $product !== null && ProductResource::canEdit($product) ? ProductResource::getUrl('edit', ['record' => $product]) : null;
                }),
            TextEntry::make('choices')->label(__('quote_choices.choices'))->placeholder('—')->listWithLineBreaks()
                ->state(static fn (Review $record): array => app(ReviewLineSummary::class)->for([$record->order_item_id], app()->getLocale())[$record->order_item_id] ?? []),
            TextEntry::make('since_delivery')->label(__('order_ops.cod.since_delivery'))->placeholder('—')
                ->state(static fn (Review $record): ?string => app(ReturnDeliveryAge::class)->label($record->order_id)),
            TextEntry::make('customer_link')->label(__('admin.orders.customer'))->placeholder('—')
                ->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))
                ->state(static fn (Review $record): ?string => self::customer($record)?->name)
                ->url(static function (Review $record): ?string {
                    $customer = self::customer($record);

                    return $customer instanceof User && CustomerResource::canView($customer) ? CustomerResource::getUrl('view', ['record' => $customer]) : null;
                }),
        ];
    }

    private static function customer(Review $record): ?User
    {
        $id = DB::table('reviews')->where('id', $record->id)->value('user_id');

        return $id === null ? null : User::query()->find((int) $id);
    }
}
