<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Support\ExportPasswordField;
use App\Models\User;
use App\Services\Audit\AuditLogExport;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Rmsramos\Activitylog\Resources\Activitylog\Pages\ListActivitylog;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads the audit log as the list is filtered now. Reading the log and `export_data` are both needed, asked again when the
 * download runs (docs/06-panels/blueprints/admin-security-staff-visits-2026-11-30.md §4).
 */
final class AuditLogExportAction
{
    public static function make(ListActivitylog $page): Action
    {
        return Action::make('exportAuditLog')
            ->label(__('audit_export.action'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->modalDescription(static fn (): string => (string) __('audit_export.hint', ['max' => config()->integer('audit_archive.export_row_limit')]))
            ->visible(static fn (): bool => self::allowed())
            ->schema([ExportPasswordField::make()])
            ->action(static function () use ($page): StreamedResponse {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::allowed(), 403);
                $query = $page->getFilteredTableQuery();
                abort_if(! $query instanceof Builder, 404);
                $filters = (array) $page->tableFilters;

                return response()->streamDownload(static function () use ($query, $filters, $actor): void {
                    $out = fopen('php://output', 'wb');

                    if ($out !== false) {
                        app(AuditLogExport::class)->write($query, $filters, $actor, $out);
                        fclose($out);
                    }
                }, 'audit-log-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            });
    }

    private static function allowed(): bool
    {
        return AuditLogResource::canViewAny() && (bool) Auth::user()?->can('export_data');
    }
}
