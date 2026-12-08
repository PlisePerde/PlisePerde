<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Services\Merchant\MerchantFeeds;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every left-out and warned product of the feeds in one searchable, paged table with a link to the product (BB-04).
 */
final class MerchantIssueTable
{
    private const array REASON_GROUPS = ['excluded' => 'admin.merchant.reasons.', 'warning' => 'admin.merchant.warning_reasons.'];

    public static function make(Table $table): Table
    {
        return $table
            ->heading(__('order_ops.merchant.issues'))
            ->records(static function (?string $search, int $page, int $recordsPerPage, array $filters): LengthAwarePaginator {
                $rows = self::rows();

                foreach (['feed', 'kind', 'reason'] as $filter) {
                    $value = $filters[$filter]['value'] ?? null;
                    $rows = filled($value) ? $rows->where($filter, $value) : $rows;
                }

                if (filled($search)) {
                    $rows = $rows->filter(static fn (array $row): bool => mb_stripos($row['product'], $search) !== false);
                }

                return new LengthAwarePaginator($rows->forPage($page, $recordsPerPage)->all(), $rows->count(), $recordsPerPage, $page);
            })
            ->searchable()
            ->columns([
                TextColumn::make('product')->label(__('admin_tables.merchant.product'))->url(static fn (array $record): ?string => self::productUrl($record['product_id']))->wrap(),
                TextColumn::make('feed_label')->label(__('order_ops.merchant.feed')),
                TextColumn::make('kind')->label(__('order_ops.merchant.kind'))->badge()->color(static fn (string $state): string => $state === 'excluded' ? 'danger' : 'warning')
                    ->formatStateUsing(static fn (string $state): string => (string) __('order_ops.merchant.kinds.'.$state)),
                TextColumn::make('reason_label')->label(__('admin_tables.merchant.reason'))->wrap(),
            ])
            ->filters([
                SelectFilter::make('feed')->label(__('order_ops.merchant.feed'))->options(static fn (): array => self::rows()->pluck('feed_label', 'feed')->all()),
                SelectFilter::make('kind')->label(__('order_ops.merchant.kind'))->options(['excluded' => __('order_ops.merchant.kinds.excluded'), 'warning' => __('order_ops.merchant.kinds.warning')]),
                SelectFilter::make('reason')->label(__('admin_tables.merchant.reason'))->options(static fn (): array => self::rows()->pluck('reason_label', 'reason')->all()),
            ])
            ->emptyStateHeading(__('order_ops.merchant.no_issues'));
    }

    /**
     * "reason: count" of one list of a feed, the largest first.
     *
     * @param  list<array{reason: string}>  $items
     * @return list<string>
     */
    public static function summary(array $items, string $kind): array
    {
        $counts = array_count_values(array_column($items, 'reason'));
        arsort($counts);

        return array_map(static fn (string $reason, int $count): string => __(self::REASON_GROUPS[$kind].$reason).': '.$count, array_keys($counts), $counts);
    }

    /**
     * @return Collection<string, array{feed: string, feed_label: string, kind: string, reason: string, reason_label: string, product: string, product_id: string|null}>
     */
    private static function rows(): Collection
    {
        $service = app(MerchantFeeds::class);
        $rows = [];

        foreach ($service->definitions() as $key => $feed) {
            $status = $service->status($key);

            foreach (['excluded' => $status['excluded'] ?? [], 'warning' => $status['warnings'] ?? []] as $kind => $items) {
                foreach ($items as $index => $item) {
                    $rows[$key.':'.$kind.':'.$index] = [
                        'feed' => $key, 'feed_label' => $feed->country.' · '.$feed->locale, 'kind' => $kind, 'reason' => (string) $item['reason'],
                        'reason_label' => (string) __(self::REASON_GROUPS[$kind].$item['reason']), 'product' => (string) $item['product'], 'product_id' => $item['id'] ?? null,
                    ];
                }
            }
        }

        return new Collection($rows);
    }

    private static function productUrl(?string $publicId): ?string
    {
        $product = $publicId === null ? null : Product::query()->where('public_id', $publicId)->first();

        return $product instanceof Product && ProductResource::canEdit($product) ? ProductResource::getUrl('edit', ['record' => $product]) : null;
    }
}
