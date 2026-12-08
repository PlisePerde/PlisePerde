<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Exceptions\Pricing\BulkPriceException;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Support\BulkPricePreviewRows;
use App\Services\Audit\AuditLogger;
use App\Services\Pricing\BulkPriceChange;
use App\Services\Pricing\BulkPriceHistory;
use App\Services\Pricing\BulkPriceSchedule;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use stdClass;

/**
 * The history table of the bulk price page: past and waiting changes with their details, call-off and undo actions.
 */
trait ListsBulkPriceHistory
{
    abstract public static function canAccess(): bool;

    protected function historyTable(Table $table): Table
    {
        return $table
            ->records(function (int $page, int $recordsPerPage): LengthAwarePaginator {
                $rows = array_column($this->batches($page, $recordsPerPage), null, 'id');

                return new LengthAwarePaginator($rows, app(BulkPriceHistory::class)->count(), $recordsPerPage, $page);
            })
            ->columns([
                TextColumn::make('when')->label(__('admin_tables.bulk_price.when')),
                TextColumn::make('mode')->label(__('admin.bulk_price.mode'))->state(static fn (array $record): string => $record['mode'].' '.$record['value']),
                TextColumn::make('status')->label(__('admin_tables.bulk_price.status'))->badge()
                    ->description(static fn (array $record): ?string => $record['error']),
                TextColumn::make('note')->label(__('admin.orders.note'))->placeholder('—'),
                TextColumn::make('author')->label(__('order_ops.bulk_price.author')),
                TextColumn::make('products')->label(__('order_ops.bulk_price.products'))->numeric(),
                TextColumn::make('prices')->label(__('order_ops.bulk_price.prices'))->numeric(),
            ])
            ->recordActions([
                $this->detailsAction(),
                $this->pendingPreviewAction(),
                Action::make('cancel')->label(__('order_ops.bulk_price.cancel'))->color('danger')->requiresConfirmation()->modalDescription(__('order_ops.bulk_price.cancel_help'))
                    ->visible(static fn (array $record): bool => $record['scheduled'] && static::canAccess())
                    ->schema([Textarea::make('reason')->label(__('order_ops.bulk_price.cancel_reason'))->required()->maxLength(480)])
                    ->action(fn (array $record, array $data) => $this->cancelBatch($record['id'], (string) $data['reason'])),
                Action::make('revert')
                    ->label(__('admin.bulk_price.revert'))
                    ->color('danger')
                    ->visible(static fn (array $record): bool => $record['revertible'])
                    ->requiresConfirmation()
                    ->modalDescription(__('admin.bulk_price.revert_confirm'))
                    ->action(fn (array $record) => $this->revertBatch($record['id'])),
            ])
            ->paginated([10, 30])
            ->defaultPaginationPageOption(30);
    }

    /**
     * @return list<array{id: string, status: string, mode: string, value: string, note: string, error: string|null, scheduled: bool, when: string, revertible: bool, author: string, products: int, prices: int}>
     */
    public function batches(int $page = 1, int $perPage = 30): array
    {
        return array_map(static fn (stdClass $batch): array => [
            'id' => (string) $batch->public_id,
            'status' => (string) __('admin.bulk_price.statuses.'.$batch->status),
            'mode' => (string) __('admin.bulk_price.modes.'.$batch->mode),
            'value' => MinorUnitInput::format((int) $batch->value),
            'note' => (string) ($batch->note ?? ''),
            'error' => match (true) {
                $batch->status === 'failed' && is_string($batch->last_error) => $batch->last_error,
                $batch->status === 'cancelled' && is_string($batch->cancel_reason) => $batch->cancel_reason,
                default => null,
            },
            'scheduled' => $batch->status === 'scheduled',
            'when' => CarbonImmutable::parse((string) ($batch->applied_at ?? $batch->run_at ?? $batch->created_at), 'UTC')->setTimezone(app(GeneralSettings::class)->timezone)->settings(['locale' => app()->getLocale()])->isoFormat('L LT'),
            'revertible' => $batch->status === 'applied',
            'author' => (string) ($batch->author ?? '—'),
            'products' => (int) $batch->product_count,
            'prices' => (int) $batch->price_count,
        ], app(BulkPriceHistory::class)->page($page, $perPage));
    }

    private function detailsAction(): Action
    {
        return Action::make('details')->label(__('order_ops.bulk_price.details'))->color('gray')->slideOver()->modalSubmitAction(false)
            ->visible(static fn (): bool => static::canAccess())
            ->schema(fn (array $record): array => [
                $this->previewTable('items')->state(function () use ($record): array {
                    $this->authorizeAction();

                    return app(BulkPricePreviewRows::class)->describe(app(BulkPriceHistory::class)->items((string) $record['id'], config()->integer('panel_limits.bulk_price.history_detail_rows')));
                }),
            ]);
    }

    /**
     * What a waiting change would do with today's prices, so it can be judged before it runs.
     */
    private function pendingPreviewAction(): Action
    {
        return Action::make('pendingPreview')->label(__('order_ops.bulk_price.pending_preview'))->color('gray')->slideOver()->modalSubmitAction(false)
            ->visible(static fn (array $record): bool => $record['scheduled'] && static::canAccess())
            ->schema(fn (array $record): array => [
                $this->previewTable('pending')->state(function () use ($record): array {
                    $this->authorizeAction();
                    $rows = app(BulkPriceSchedule::class)->pendingPreview((string) $record['id']);

                    return app(BulkPricePreviewRows::class)->page($rows, 1);
                }),
            ]);
    }

    public function cancelBatch(string $publicId, string $reason): void
    {
        $actor = $this->authorizeAction();

        try {
            app(BulkPriceSchedule::class)->cancel($publicId, $reason, $actor->id);
            app(AuditLogger::class)->record('pricing', 'bulk_price_cancelled', 'Scheduled price change cancelled', ['batch' => $publicId, 'reason' => $reason], null, $actor);
            Notification::make()->title(__('order_ops.bulk_price.cancelled'))->success()->send();
        } catch (BulkPriceException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();
        }
    }

    public function revertBatch(string $publicId): void
    {
        $actor = $this->authorizeAction();

        try {
            app(BulkPriceChange::class)->revert($publicId);
            app(AuditLogger::class)->record('pricing', 'bulk_price_reverted', 'Bulk price change undone', ['batch' => $publicId], null, $actor);
            Notification::make()->title(__('admin.bulk_price.reverted'))->success()->send();
        } catch (BulkPriceException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();
        }
    }
}
