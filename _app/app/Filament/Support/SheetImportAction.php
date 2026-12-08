<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Arr;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Reading a CSV or Excel file into records: what would happen is shown first, and a file with one bad line writes nothing.
 * The reader and the writer are services; this only carries the file to them and their answer to the screen.
 */
final class SheetImportAction
{
    private const int ERRORS_SHOWN = 10;

    /** The content types a CSV or Excel import takes; the file is read once and never stored. */
    public const array ACCEPTED_TYPES = ['text/csv', 'text/plain', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'];

    /**
     * @param  Closure(): bool  $allowed
     * @param  Closure(string, string): array{errors: list<array{line: int, code: string}>, new: int, changed: int, same: int, skipped?: int}  $preview
     * @param  Closure(string, string): array{errors: list<array{line: int, code: string}>, written: int, skipped?: int}  $apply
     */
    public static function make(string $name, string $help, Closure $allowed, Closure $preview, Closure $apply): Action
    {
        return Action::make($name)->label(__('order_ops.group_import.action'))->color('gray')
            ->visible($allowed)
            ->schema([
                FileUpload::make('file')->label(__('order_ops.group_import.file'))->helperText($help)->required()->live()->storeFiles(false)
                    ->acceptedFileTypes(self::ACCEPTED_TYPES)->maxSize(static fn (): int => intdiv(config()->integer('pricing.import_max_bytes'), 1024)),
                TextEntry::make('preview')->label(__('order_ops.group_import.preview'))->listWithLineBreaks()->placeholder('—')
                    ->state(static function (Get $get) use ($allowed, $preview): array {
                        $file = Arr::first(Arr::wrap($get('file')));

                        if (! $file instanceof TemporaryUploadedFile || ! $allowed()) {
                            return [];
                        }

                        $read = $preview($file->getRealPath(), $file->getClientOriginalExtension());

                        return $read['errors'] === []
                            ? array_values(array_filter([
                                (string) __('order_ops.group_import.counts', ['new' => $read['new'], 'changed' => $read['changed'], 'same' => $read['same']]),
                                self::skippedLine($read['skipped'] ?? 0),
                            ]))
                            : [(string) __('order_ops.group_import.refused'), ...self::lines($read['errors'])];
                    }),
            ])
            ->action(static function (array $data) use ($allowed, $apply): void {
                abort_unless($allowed(), 403);
                $file = Arr::first(Arr::wrap($data['file'] ?? null));

                if (! $file instanceof TemporaryUploadedFile) {
                    return;
                }

                $result = $apply($file->getRealPath(), $file->getClientOriginalExtension());

                $result['errors'] === []
                    ? Notification::make()->success()->title(__('order_ops.imports.done', ['count' => $result['written']]))->body(self::skippedLine($result['skipped'] ?? 0))->send()
                    : Notification::make()->danger()->persistent()->title(__('order_ops.group_import.refused'))->body(implode(' ', self::lines($result['errors'])))->send();
            });
    }

    /**
     * Rows an import left out on purpose (a bank statement's outgoing money), so a short count is not a surprise (T2-AFAR-013).
     */
    private static function skippedLine(int $skipped): ?string
    {
        return $skipped > 0 ? (string) __('order_ops.group_import.skipped', ['count' => $skipped]) : null;
    }

    /**
     * @param  list<array{line: int, code: string}>  $errors
     * @return list<string>
     */
    private static function lines(array $errors): array
    {
        return array_map(static fn (array $error): string => (string) __('order_ops.group_import.line', ['line' => $error['line'], 'problem' => __('order_ops.imports.problems.'.$error['code'])]), array_slice($errors, 0, self::ERRORS_SHOWN));
    }
}
