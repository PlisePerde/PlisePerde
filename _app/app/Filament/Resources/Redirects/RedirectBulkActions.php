<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects;

use App\Exceptions\Routing\RedirectImportException;
use App\Models\Redirect;
use App\Services\Audit\AuditLogger;
use App\Services\Routing\RedirectBulk;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bulk entry and export of redirects (BW-04).
 */
final class RedirectBulkActions
{
    /**
     * @return list<Action>
     */
    public static function make(): array
    {
        return [
            Action::make('bulkEntry')->label(__('order_ops.redirects.bulk'))->color('gray')
                ->visible(static fn (): bool => (bool) Auth::user()?->can('create', Redirect::class))
                ->schema([Textarea::make('lines')->label(__('order_ops.redirects.lines'))->helperText(__('order_ops.redirects.lines_hint'))->required()->rows(14)])
                ->action(static function (array $data, Action $action): void {
                    abort_unless((bool) Auth::user()?->can('create', Redirect::class), 403);

                    try {
                        $count = app(RedirectBulk::class)->write((string) $data['lines'], Auth::id() === null ? null : (int) Auth::id());
                    } catch (RedirectImportException $exception) {
                        $reasons = array_map(static fn (int $line, string $reason): string => (string) __('order_ops.redirects.errors.'.$reason, ['line' => $line]), array_keys($exception->lines), $exception->lines);
                        Notification::make()->danger()->persistent()->title(__('order_ops.calendar.refused'))->body($reasons === [] ? (string) __('order_ops.calendar.errors.empty') : implode(' ', $reasons))->send();
                        $action->halt();

                        return;
                    }

                    app(AuditLogger::class)->record('routing', 'redirects_imported', 'Redirects entered in bulk', ['count' => $count], null, Auth::user());
                    Notification::make()->success()->title(__('order_ops.redirects.written', ['count' => $count]))->send();
                }),
            Action::make('export')->label(__('order_ops.stock.export'))->color('gray')
                ->visible(static fn (): bool => RedirectResource::canViewAny())
                ->action(static function (): StreamedResponse {
                    abort_unless(RedirectResource::canViewAny(), 403);
                    app(AuditLogger::class)->record('export', 'redirects_exported', 'Redirects exported', [], null, Auth::user());
                    $csv = app(RedirectBulk::class)->csv();

                    return response()->streamDownload(static function () use ($csv): void {
                        echo $csv;
                    }, 'redirects.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
        ];
    }
}
