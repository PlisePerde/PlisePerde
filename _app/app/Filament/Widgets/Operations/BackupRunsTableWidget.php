<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Operations;

use App\Filament\Pages\BackupArchive;
use App\Models\BackupRun;
use App\Services\Backup\BackupDestinations;
use App\Services\Invoicing\ProviderMessageRedactor;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Every backup run and its outcome per destination (DA-01). Read only: an archive is never offered for download (BCK-15).
 */
final class BackupRunsTableWidget extends TableWidget
{
    private const int ERROR_LENGTH = 200;

    // It belongs to the backup page only, never to the dashboard.
    #[\Override]
    protected static bool $isDiscovered = false;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return BackupArchive::canAccess();
    }

    public function table(Table $table): Table
    {
        abort_unless(self::canView(), 403);

        return $table
            ->query(BackupRun::query())
            ->heading(__('order_ops.backup_runs.heading'))
            ->defaultSort('started_at', 'desc')
            ->columns([
                TextColumn::make('started_at')->label(__('order_ops.backup_runs.started'))->dateTime()->sortable(),
                TextColumn::make('kind')->label(__('backup.page.type'))->formatStateUsing(static fn (string $state): string => self::word('backup.page.types.', $state)),
                TextColumn::make('trigger')->label(__('order_ops.backup_runs.trigger'))->formatStateUsing(static fn (string $state): string => self::word('order_ops.backup_runs.triggers.', $state)),
                TextColumn::make('destination_key')->label(__('backup.page.destination'))->formatStateUsing(static fn (string $state): string => BackupDestinations::label($state)),
                TextColumn::make('status')->label(__('backup.page.status'))->badge()->formatStateUsing(static fn (string $state): string => self::word('order_ops.backup_runs.statuses.', $state))
                    ->color(static fn (string $state): string => match ($state) {
                        'completed', 'succeeded' => 'success',
                        'failed' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('duration')->label(__('order_ops.backup_runs.duration'))->placeholder('—')
                    ->state(static fn (BackupRun $record): ?string => $record->finished_at === null || $record->started_at === null ? null : (string) __('admin_ops.recovery.seconds', ['count' => (int) $record->started_at->diffInSeconds($record->finished_at)])),
                TextColumn::make('size_bytes')->label(__('backup.page.size'))->placeholder('—')->formatStateUsing(static fn (int $state): string => (string) Number::fileSize($state)),
                TextColumn::make('error_message')->label(__('order_ops.backup_runs.error'))->placeholder('—')->wrap()->formatStateUsing(static fn (string $state): string => Str::limit(ProviderMessageRedactor::redact($state), self::ERROR_LENGTH)),
                IconColumn::make('restore_tested')->label(__('order_ops.backup_runs.restore_tested'))->boolean()->state(static fn (BackupRun $record): bool => $record->restore_tested_at !== null),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('backup.page.status'))->options(static fn (): array => BackupRun::query()->toBase()->distinct()->orderBy('status')->pluck('status', 'status')->map(static fn (mixed $status): string => self::word('order_ops.backup_runs.statuses.', (string) $status))->all()),
            ]);
    }

    private static function word(string $prefix, string $value): string
    {
        return trans()->has($prefix.$value) ? (string) __($prefix.$value) : $value;
    }
}
