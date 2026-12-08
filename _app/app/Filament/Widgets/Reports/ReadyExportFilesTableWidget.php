<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AccountingExport;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Models\User;
use App\Services\Exports\AccountingExportFiles;
use App\Settings\GeneralSettings;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The signed-in staff member's finished queued exports, newest first, with the time the file is deleted; the key of a row is
 * the file name. Nothing here depends on the period, so the widget ignores the page filters.
 */
final class ReadyExportFilesTableWidget extends ReportTableWidget
{
    protected static function reportPage(): string
    {
        return AccountingExport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_export.ready_files'))
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('name')->label(__('admin_reports.accounting.file')),
                TextColumn::make('expires')->label(__('admin_export.expires')),
            ])
            ->recordActions([
                Action::make('download')->label(__('admin_export.download_file'))->link()
                    ->action(fn (array $record): StreamedResponse => app(AccountingExportFiles::class)->download($this->staff(), $record['name'])),
            ]);
    }

    /**
     * @return array<array-key, array<string, mixed>>
     */
    private function rows(): array
    {
        $timezone = app(GeneralSettings::class)->timezone;

        return collect(app(AccountingExportFiles::class)->list($this->staff()))->mapWithKeys(static fn (array $file): array => [$file['name'] => [
            'name' => $file['name'],
            'expires' => $file['expires_at']->setTimezone($timezone)->settings(['locale' => app()->getLocale()])->isoFormat('L LT'),
        ]])->all();
    }

    private function staff(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
