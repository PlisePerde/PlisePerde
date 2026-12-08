<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionJobs\Actions;

use App\Enums\ProductionJobStatus;
use App\Models\ProductionJob;
use App\Models\User;
use App\Services\Production\BulkJobMoves;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * "Start" and "finish" for the selected jobs. The permission to change the order status and to update each single job is asked
 * again inside the action; a job without it is left untouched.
 */
final class BulkMoveActions
{
    /**
     * @return list<BulkAction>
     */
    public static function all(): array
    {
        return [
            self::make('bulkStart', Heroicon::OutlinedPlay, [ProductionJobStatus::Queued, ProductionJobStatus::Scheduled, ProductionJobStatus::Rework], ProductionJobStatus::InProgress),
            self::make('bulkFinish', Heroicon::OutlinedCheck, [ProductionJobStatus::InProgress], ProductionJobStatus::Done),
        ];
    }

    /**
     * @param  list<ProductionJobStatus>  $from
     */
    private static function make(string $name, Heroicon $icon, array $from, ProductionJobStatus $to): BulkAction
    {
        return BulkAction::make($name)
            ->label(__('production_bulk.'.Str::snake($name)))
            ->icon($icon)
            ->requiresConfirmation()
            ->modalDescription(__('production_bulk.'.Str::snake($name).'_hint', ['max' => config()->integer('panel_limits.production.bulk_jobs')]))
            ->visible(static fn (): bool => (bool) Auth::user()?->can('change_order_status'))
            ->deselectRecordsAfterCompletion()
            ->action(static function (Collection $records) use ($from, $to): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('change_order_status'), 403);

                if ($records->count() > config()->integer('panel_limits.production.bulk_jobs')) {
                    Notification::make()->danger()->title(__('production_bulk.too_many', ['max' => config()->integer('panel_limits.production.bulk_jobs')]))->send();

                    return;
                }

                $allowed = array_values($records->filter(static fn (mixed $job): bool => $job instanceof ProductionJob && $actor->can('update', $job))->all());
                $result = app(BulkJobMoves::class)->move($allowed, $from, $to, $actor->id);
                $skipped = $records->count() - count($allowed);
                $lines = [...$result['refused'], ...($skipped > 0 ? [(string) __('production_bulk.not_allowed', ['count' => $skipped])] : [])];

                $notification = Notification::make()->title(__('production_bulk.moved', ['count' => $result['moved']]));
                ($lines === [] ? $notification->success() : $notification->warning()->body(implode(' · ', array_map(e(...), $lines)))->persistent())->send();

                // Two lots of one fabric in one order can differ in shade (STK-33).
                if ($result['mixed_lots'] !== []) {
                    Notification::make()->warning()->title(__('admin_operations.production.mixed_lots', ['materials' => implode(', ', $result['mixed_lots'])]))->persistent()->send();
                }
            });
    }
}
