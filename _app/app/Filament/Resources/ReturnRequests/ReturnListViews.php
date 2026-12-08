<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests;

use App\Enums\ReturnStatus;
use App\Models\ReturnRequest;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The return queue by what it waits for (docs/06-panels/blueprints/admin-return-request.md, P-06).
 */
final class ReturnListViews
{
    private const array VIEWS = [
        'decision' => [ReturnStatus::Requested, ReturnStatus::UnderReview, ReturnStatus::InfoRequested],
        'awaiting_product' => [ReturnStatus::Approved, ReturnStatus::AwaitingShipment],
        'inspection' => [ReturnStatus::Received],
        'refund' => [ReturnStatus::Inspected, ReturnStatus::RefundPending],
    ];

    /** What waits for the staff: a decision, an inspection or money to be paid back. */
    private const array ACTIONABLE = [ReturnStatus::Requested, ReturnStatus::UnderReview, ReturnStatus::Received, ReturnStatus::Inspected, ReturnStatus::RefundPending];

    /**
     * @return array<string, Tab>
     */
    public static function tabs(): array
    {
        $tabs = ['all' => Tab::make(__('order_ops.returns.tabs.all'))];

        foreach (self::VIEWS as $view => $statuses) {
            $tabs[$view] = Tab::make(__('order_ops.returns.tabs.'.$view))
                ->modifyQueryUsing(static fn (Builder $query): Builder => self::whereStatus($query, $statuses))
                ->badge(static fn (): ?int => self::whereStatus(ReturnRequest::query(), $statuses)->count() ?: null);
        }

        return $tabs;
    }

    /**
     * @return Builder<ReturnRequest>
     */
    public static function actionable(): Builder
    {
        return self::whereStatus(ReturnRequest::query(), self::ACTIONABLE);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<ReturnStatus>  $statuses
     * @return Builder<TModel>
     */
    private static function whereStatus(Builder $query, array $statuses): Builder
    {
        $query->getQuery()->whereIn('returns.status', array_map(static fn (ReturnStatus $status): string => $status->value, $statuses));

        return $query;
    }
}
