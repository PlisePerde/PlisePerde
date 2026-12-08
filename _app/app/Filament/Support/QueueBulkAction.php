<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Closure;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * One queue step for every selected row at once. Selecting is not authorizing: each record is checked again with `$may` and
 * is skipped when it is no longer in a state the step starts from; the notification says how many were handled and skipped.
 */
final class QueueBulkAction
{
    /**
     * @param  Closure(Model): bool  $may  the permission and state check of one record
     * @param  Closure(Model, array<array-key, mixed>): void  $step  the domain step, given the answers of the action's form when it has one; a refusal it throws counts the record as skipped
     * @param  Closure(): bool  $visible  whether the signed-in user may use the action at all
     * @param  class-string<\Throwable>  $refusal  the domain exception a step refuses with
     */
    public static function make(string $name, Closure $may, Closure $step, Closure $visible, string $refusal): BulkAction
    {
        return BulkAction::make($name)
            ->visible($visible)
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            ->action(static function (Collection $records, array $data) use ($may, $step, $refusal): void {
                $done = 0;
                $skipped = 0;

                foreach ($records as $record) {
                    if (! $record instanceof Model || ! $may($record)) {
                        $skipped++;

                        continue;
                    }

                    try {
                        $step($record, $data);
                        $done++;
                    } catch (\Throwable $exception) {
                        if (! $exception instanceof $refusal) {
                            throw $exception;
                        }

                        $skipped++;
                    }
                }

                Notification::make()->title(__('admin_queue_tables.bulk_result', ['done' => $done, 'skipped' => $skipped]))->{$done > 0 ? 'success' : 'warning'}()->send();
            });
    }
}
